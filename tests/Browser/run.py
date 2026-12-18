"""Actual WebKit verification against the local PHP router, with committed PostgreSQL evidence."""
import base64
import json
import os
import selectors
from pathlib import Path
import shutil
import socket
import subprocess
import sys
import time
import urllib.request
import uuid
import xml.etree.ElementTree as XML

from prepare import ROOT, prepare

API = """
const response = await fetch(path, {method: body === null ? 'GET':'POST', credentials:'same-origin',
 headers:{'Accept':'application/json','Content-Type':'application/json',
 'X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},
 ...(body === null ? {} : { body:JSON.stringify(body) })});
const data = await response.json();
return {status:response.status,data:data.data};
"""
NORMAL = {
    'danger_signs': dict.fromkeys(['reported_danger_signs', 'unresponsive', 'severe_breathing_difficulty',
        'central_cyanosis', 'active_seizure', 'heavy_bleeding', 'acute_chest_pain', 'acute_abdominal_pain',
        'persistent_severe_headache', 'vision_changes'], False),
    'symptoms': {'unexplained_complaint': False, 'unaddressed_control': False, 'no_individual_oxygen_target_reported': True},
    'condition_change': 'UNCHANGED',
}
UNITS = dict(systolic='mmHg', diastolic='mmHg', spo2='%', pulse='bpm', temperature='°C', weight='kg', height='cm')


class Scenario:
    coverage = 'browser-hosted API integration'

    def __init__(self, root, binary, tag, env, setup):
        self.root, self.tag, self.env, self.setup = root, tag, env, setup
        self.evidence = binary.parent
        with socket.socket() as sock:
            sock.bind(('127.0.0.1', 0))
            self.port = sock.getsockname()[1]
        self.url = f'http://127.0.0.1:{self.port}'
        self.server = subprocess.Popen(['php', '-S', f'127.0.0.1:{self.port}', '-t', 'public', 'tests/Browser/router.php'],
                                       cwd=root, env=env, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
        self.browser = subprocess.Popen([str(binary)], stdin=subprocess.PIPE, stdout=subprocess.PIPE, text=True)
        for _ in range(100):
            try:
                with urllib.request.urlopen(self.url + '/warga/login', timeout=1) as response:
                    if response.status == 200:
                        return
            except OSError:
                time.sleep(.1)
        self.close()
        raise AssertionError('Guarded browser server did not start')

    def close(self):
        self.browser.stdin.close()
        try:
            self.browser.wait(timeout=8)
        except subprocess.TimeoutExpired:
            self.browser.terminate()
            self.browser.wait(timeout=5)
        self.server.terminate()
        self.server.wait(timeout=5)

    def command(self, context, **command):
        self.browser.stdin.write(json.dumps(dict(context=context, **command)) + '\n')
        self.browser.stdin.flush()
        with selectors.DefaultSelector() as ready:
            ready.register(self.browser.stdout, selectors.EVENT_READ)
            assert ready.select(timeout=35), 'WebKit command timed out'
            result = json.loads(self.browser.stdout.readline())
        assert 'error' not in result, 'WebKit command failed'
        return result.get('result')

    def go(self, actor, path):
        return self.command(actor, url=self.url + path)

    def js(self, actor, script, **args):
        return self.command(actor, script=script, args=args)

    def api(self, actor, path, body=None, status=200):
        result = self.js(actor, API, path='/api/v1/' + path, body=body)
        assert result['status'] == status, f'{path.split("/")[-1]} expected HTTP {status}, received {result["status"]}'
        return result.get('data')

    def login(self, actor, nik=None):
        path = '/login' if actor == 'staff' else '/warga/login'
        self.go(actor, path)
        user = {'email':'kader@example.test'} if actor == 'staff' else {'nik':nik}
        result = self.js(actor, """
            const response = await fetch(path, {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
                body:new URLSearchParams({...user,password,_token:document.querySelector('meta[name=csrf-token]').content})});
            return response.url.endsWith(expected);
        """, path=path, user=user, password=self.setup['password'],
          expected='/kader/kiosk/activate' if actor == 'staff' else '/warga/home')
        assert result, 'Normal login failed'
        self.go(actor, '/kader/kiosk/activate' if actor == 'staff' else '/warga/home')

    def reauthenticate(self):
        self.go('citizen','/warga/history/verify')
        self.js('citizen', """
            const response = await fetch('/warga/history/verify',{method:'POST',
                headers:{'Content-Type':'application/json','Accept':'application/json',
                'X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},
                body:JSON.stringify({password})});
            return response.status;
        """, password=self.setup['password']) == 200 or (_ for _ in ()).throw(AssertionError('History reauthentication failed'))
        self.go('citizen','/warga/home')

    def enroll(self, subject, fixture_id, nik):
        self.go('citizen', '/warga/login')
        pairing = self.api('citizen','enrollment/pairing/start',{},201)['pairing_id']
        code = self.api('staff','enrollment/pairing/authorize',
                        {'pairing_id':pairing,'kiosk_id':self.setup['kiosk'],'subject_ref':subject},201)['pairing_code']
        assert self.js('citizen', """
            const form = document.querySelector('[data-screening-step=enrollment]');
            for (const [key, value] of Object.entries(fields)) form.elements[key].value = value;
            form.elements.accepted.checked = true;
            form.querySelector('[value=verify]').click();
            const status = form.querySelector('[role=status]');
            for (let i=0; i<150 && status.textContent !== 'Identitas terverifikasi. Buat kata sandi.'; i++)
                await new Promise(resolve => setTimeout(resolve, 100));
            return status.textContent === 'Identitas terverifikasi. Buat kata sandi.';
        """, fields={'pairing_id':pairing,'pairing_code':code,'fixture_id':fixture_id}), 'Restricted enrollment form did not verify'
        assert self.js('citizen', """
            const form = document.querySelector('[data-screening-step=enrollment]');
            form.elements.password.value = password;
            form.elements.password_confirmation.value = password;
            return !!form.querySelector('[value=complete]');
        """, password=self.setup['password'])
        self.api('citizen','enrollment/complete',{'pairing_id':pairing,'password':self.setup['password'],
                 'password_confirmation':self.setup['password']},201)
        self.login('citizen', nik)
        self.reauthenticate()
        code = self.api('staff',f'kiosk-sessions/{pairing}/binding-codes',{'confirmed':True},201)['binding_code']
        return self.api('citizen','screening/contexts',{'context_id':pairing,'binding_code':code,'confirmed':True})

    def existing(self):
        self.login('citizen','0000000000000001')
        self.reauthenticate()
        handoff = self.api('staff','identity/contexts',{'kiosk_id':self.setup['kiosk'],'mode':'WARGA_SELF',
            'subject_ref':'P01','participant_user_id':self.setup['citizen']},201)
        context = handoff['context_id']
        consent = self.api('citizen','identity/consents',{'context_id':context,'handoff_token':handoff['handoff_token'],
            'accepted':True,'policy_version':'identity-demo-v1'},201)['consent_id']
        verification = self.api('citizen','identity/verifications',{'context_id':context,'consent_id':consent,'fixture_id':'P01_OK'},201)
        body = {'context_id':context,'consent_id':consent,'verification_id':verification['verification_id']}
        mask = self.api('citizen','identity/patients/resolve',body)['masked_profile']
        self.api('citizen','identity/patients/confirm',{**body,'patient_id':mask['patient_id'],'confirmed':True})
        return self.api('citizen','screening/contexts',{'context_id':context,'confirmed':True})

    def open_attempt(self, visit, group):
        attempt = self.api('citizen',f'visits/{visit}/measurement-attempts',{'group':group,
            'device_id':self.setup['device'],'request_id':str(uuid.uuid4())})['attempt_id']
        return attempt

    def ingest(self, visit, group, values, invalid=False):
        attempt = self.open_attempt(visit, group)
        for key, value in values.items():
            record = {'event_id':str(uuid.uuid4()),'visit_id':visit,'device_id':self.setup['device'],
                      'parameter':key,'value':value,'unit':UNITS[key],'quality':'VALID',
                      'measured_at':'2026-12-14T01:30:00Z','retry_attempt_id':attempt}
            if group in {'BLOOD_PRESSURE', 'PULSE_OXIMETER'}:
                record['acquisition_id'] = attempt
            if invalid:
                record.update(quality='RETRY_REQUIRED', value=None, error_code='DEVICE_ERROR')
            request = urllib.request.Request(self.url + '/api/v1/iot/measurements', json.dumps(record).encode(), {
                'Authorization':'Bearer ' + self.setup['bearer'], 'Content-Type':'application/json',
                'Accept':'application/json',
            })
            with urllib.request.urlopen(request, timeout=6) as response:
                assert response.status == 201
                assert 'level' not in json.loads(response.read()).get('data', {})

    def accept(self, ctx, answers, early):
        accepted = self.api('citizen','visits',{'context_id':ctx['context_id'],'decision_ref':ctx['decision_ref'],
            'policy_version':ctx['policy_version'],'accepted':True,'answers':answers},201)
        return accepted

    def start_visit(self, ctx, visit):
        plan = self.api('citizen',f'visits/{visit}/start',{'context_id':ctx['context_id'],'expected_version':0,
            'changes':{'is_pregnant':False,'is_postpartum':False,'special_conditions':[]}})
        return plan

    def confirm(self, result_path, staff, observations):
        self.api('staff',result_path+'/confirmations',{'expected_revision':staff['revision'],'observations':observations})

    def run(self):
        self.login('staff')
        variant = json.loads((self.root/'tests/Browser/fixtures/p02-adult.json').read_text())
        if self.tag == 'P02-ORIGINAL':
            ctx = self.enroll('P02','P02_OK','0000000000000002')
        elif self.tag.startswith('P02-ADULT'):
            ctx = self.enroll(variant['subject_ref'],variant['fixture_id'],variant['identity']['synthetic_identity'])
        else:
            ctx = self.existing()

        early = self.tag.startswith('P03-') and self.tag != 'P03-MEASUREMENT'
        answers = {**NORMAL, 'danger_signs':{**NORMAL['danger_signs'], 'unresponsive':early}}
        accepted = self.accept(ctx, answers, early)
        visit = accepted['visit_id']
        result_path = f'visits/{visit}/ews'
        if early:
            self.verify_result(visit,'RED',['EWS-37-01'], guidance=True)
            if isinstance(self, UiScenario):
                self.assistance(visit)
            elif self.tag == 'P03-EARLY':
                path = f'visits/{visit}/assistance'
                assert self.api('citizen',path,{'action':'STATUS'}) == {'exact':None,'active':None}
                body = {'request_id':str(uuid.uuid4()),'reason':'REQUEST_KADER'}
                row = self.api('citizen',path,body)
                assert self.api('citizen',path,{'action':'STATUS','request_id':row['id']})['exact']['status'] == 'REQUESTED'
                kiosk = f"kiosks/{self.setup['kiosk']}/assistance"
                for action, expected in [('ACKNOWLEDGE','ACKNOWLEDGED'),('RESOLVE','RESOLVED')]:
                    assert self.api('staff',kiosk,{'request_id':row['id'],'action':action})['status'] == expected
                assert self.api('citizen',path,body)['status'] == 'RESOLVED'
                assert self.database_report(visit)['request_audits'] == 1
            return

        plan = self.start_visit(ctx, visit)
        if self.tag == 'P02-ORIGINAL':
            assert plan['status'] == 'PENDING' and 'AGE_UNKNOWN' in plan['plan']['unresolved']
            report = self.database_report(visit)
            assert report['dob'] is None and not report['plan'] and report['level'] is None
            return

        assert plan['status'] == 'IN_PROGRESS'
        fixture = json.loads((ROOT/'database/fixtures/scenarios.json').read_text())['fixtures']
        fixture_key = {'P01':'P01','P03-MEASUREMENT':'P03'}.get(self.tag,'P02')
        values = dict(next(row['measurements'] for row in fixture if row['key'] == fixture_key))
        if self.tag == 'P02-ADULT-YELLOW':
            values.update(systolic=120, diastolic=80)
        self.ingest(visit,'BLOOD_PRESSURE',{k:values[k] for k in ['systolic','diastolic']})
        if self.tag == 'P02-ADULT-INCOMPLETE':
            assert self.api('citizen',result_path)['level'] is None
            self.ingest(visit,'PULSE_OXIMETER',{'spo2':None},invalid=True)
            partial = self.api('citizen',result_path)
            assert partial['level'] is None and partial['data_quality']['SPO2'] == 'retry_required'
        self.ingest(visit,'PULSE_OXIMETER',{k:values[k] for k in ['spo2','pulse']})
        for key in ('temperature','weight','height'):
            if values[key] is not None and not (self.tag == 'P09-EXHAUSTION' and key == 'temperature'):
                self.ingest(visit,key,{key:values[key]})
        if self.tag == 'P03-MEASUREMENT':
            for _ in range(3):
                self.ingest(visit,'temperature',{'temperature':None},invalid=True)
        if self.tag == 'P09-EXHAUSTION':
            for _ in range(3):
                self.open_attempt(visit, 'temperature')
                subprocess.run(['php','tests/Browser/environment.php','timeout'],cwd=self.root,env=self.env,check=True)
            self.exhaustion(visit)
            return
        staff = self.api('staff',result_path)
        observations = {key:{'scope':scope,'value':key not in ['staff_concern','urgent_observation','suitable_probe']
                       or (key == 'suitable_probe' and self.tag != 'P02-ADULT-INCOMPLETE')}
                        for key,scope in staff['confirmation_scopes'].items()}
        if self.tag == 'P02-ADULT-INCOMPLETE':
            assert self.api('citizen',result_path)['level'] is None
            self.api('staff',result_path+'/confirmations',{'expected_revision':staff['revision'],
                'observations':{'suitable_probe':{'scope':'0'*64,'value':True}}},409)
            self.api('staff',result_path+'/confirmations',{'expected_revision':staff['revision'],
                'observations':{'global_red':{'scope':'0'*64,'value':False}}},422)
        self.confirm(result_path, staff, observations)
        expected = {'P01':('YELLOW',['EWS-36-02','EWS-36-14','EWS-37-07']),
                    'P02-ADULT-GREEN':('GREEN',['EWS-37-11']),
                    'P02-ADULT-YELLOW':('YELLOW',['EWS-36-02']),
                    'P02-ADULT-INCOMPLETE':(None,[]),
                    'P03-MEASUREMENT':('RED',['EWS-36-01','EWS-36-15','EWS-36-14'])}[self.tag]
        self.verify_result(visit,*expected,guidance=self.tag=='P03-MEASUREMENT')
        if self.tag.startswith('P02-ADULT'):
            assert self.database_report(visit)['dob'] == variant['identity']['birth_date']
        if self.tag == 'P03-MEASUREMENT':
            assert self.api('citizen',result_path)['data_quality']['TEMPERATURE'] == 'unavailable'
            if isinstance(self, UiScenario):
                self.assistance(visit)

    def database_report(self, visit):
        return json.loads(subprocess.check_output(['php','tests/Browser/environment.php','report',visit], cwd=self.root, env=self.env))

    def verify_result(self, visit, level, codes, guidance=False):
        result = self.api('citizen',f'visits/{visit}/ews')
        assert result['level'] == level, 'API returned a different EWS level'
        assert set(codes) <= {f['rule_id'] for f in result['findings']}, 'Expected findings are missing'
        if self.coverage == 'browser-hosted API integration':
            self.go('citizen','/warga/ews/result')

        def assert_rendered():
            values = {code: str(row['value']).rstrip('0').rstrip('.') if '.' in str(row['value']) else str(row['value'])
                      for code, row in (result['measurements'] or {}).items()}
            values['BP'] = ' / '.join(values.pop(code, '—') for code in ('SBP','DBP'))
            assert self.js('citizen', """
                const node = document.querySelector('[data-ews-screen]');
                const desc = node.querySelector('[data-ews-description]');
                for(let i=0;i<120 && (!node.hasAttribute('data-level') || desc.textContent.includes('Memuat'));i++)
                    await new Promise(resolve=>setTimeout(resolve,100));
                return node.dataset.level === expected
                    && node.querySelector('[data-ews-revision]').textContent.includes('Revisi ' + revision)
                    && codes.every(code => node.querySelector('[data-ews-findings]').textContent.includes(code))
                    && Object.entries(values).every(([code,value]) =>
                        node.querySelector('[data-measurement="' + code + '"]').textContent === value)
                    && (!guidance || !node.querySelector('[data-ews-help]').hidden)
                    && !/Memuat|tidak dapat dimuat/.test(desc.textContent);
            """, expected=level or '', guidance=guidance, revision=result['revision'], codes=codes, values=values), \
                'Rendered color, revision, findings or values differ from the API'
        assert_rendered()
        if self.coverage == 'rendered UI interaction':
            self.capture('result')
            if self.tag == 'P01':
                self.capture('findings', '[data-ews-findings]')
        self.js('citizen',"sessionStorage.setItem('sehati_ews_level','kuning'); return true;")
        self.go('citizen','/warga/ews/result?level=GREEN')
        assert_rendered()
        persisted = self.database_report(visit)
        assert persisted['level'] == level and persisted['revision'] == result['revision'] and set(codes) <= set(persisted['findings'])


class UiScenario(Scenario):
    coverage = 'rendered UI interaction'
    steps = ()

    def click(self, actor, selector, fields=None, form=None):
        assert self.js(actor, """
            const root = form ? document.querySelector(form) : document;
            if (!root) return false;
            for (const [name, value] of Object.entries(fields)) {
                const field = root.querySelector('[name="' + name + '"]');
                if (!field) return false;
                if (field.type === 'checkbox') field.checked = value;
                else field.value = value;
                field.dispatchEvent(new Event('change', {bubbles:true}));
            }
            const button = root.querySelector(selector);
            if (!button || button.disabled || !button.getClientRects().length || button.hidden) return false;
            setTimeout(() => button.click(), 10);
            return true;
        """, selector=selector, fields=fields or {}, form=form), f'{self.tag}: rendered control missing ({selector})'

    def until(self, actor, expression, label):
        for _ in range(100):
            try:
                if self.js(actor, 'return Boolean(' + expression + ');'):
                    self.steps = (*self.steps, label)
                    return
            except (AssertionError, ValueError):
                pass
            time.sleep(.08)
        raise AssertionError(f'{self.tag}: {label} did not complete')

    def step(self, actor, step, selector, fields=None):
        self.click(actor, selector, fields, f'[data-screening-step="{step}"]')

    def login(self, actor, nik=None):
        path = '/login' if actor == 'staff' else '/warga/login'
        self.go(actor, path)
        user = {'email': 'kader@example.test'} if actor == 'staff' else {'nik': nik}
        self.click(actor, 'button', dict(user, password=self.setup['password']), 'form[action$="' + path + '"]')
        target = '/kader/kiosk/activate' if actor == 'staff' else '/warga/home'
        self.until(actor, 'location.pathname === ' + json.dumps(target), actor + ' login form')

    def reauthenticate(self):
        self.go('citizen','/warga/history/verify')
        self.click('citizen', 'button', {'password':self.setup['password']}, 'form[action$="/warga/history/verify"]')
        self.until('citizen', 'location.pathname === "/warga/history/index"', 'reauthentication form')

    def enroll(self, subject, fixture_id, nik):
        self.go('citizen','/warga/login')
        self.step('citizen','enrollment','[value=begin]')
        self.until('citizen','document.querySelector("[name=pairing_id]").value.length === 36','pairing start form')
        pairing = self.js('citizen','return document.querySelector("[name=pairing_id]").value;')
        self.step('staff','authorize','button[type=submit]',{'pairing_id':pairing,'kiosk_id':self.setup['kiosk'],'subject_ref':subject})
        self.until('staff','document.querySelector("[data-screening-step=authorize] [role=status]").textContent.includes("Kode pasangan")','staff pairing form')
        code = self.js('staff','return document.querySelector("[data-screening-step=authorize] [role=status]").textContent.split(" · ")[1];')
        self.step('citizen','enrollment','[value=verify]',{'pairing_id':pairing,'pairing_code':code,'fixture_id':fixture_id,'accepted':True})
        self.until('citizen','document.querySelector("[data-screening-step=enrollment] [role=status]").textContent.includes("Identitas terverifikasi")','enrollment verification form')
        self.step('citizen','enrollment','[value=complete]',{'password':self.setup['password'],'password_confirmation':self.setup['password']})
        self.until('citizen','document.querySelector("[name=pairing_id]")?.value === ""','account creation redirect')
        self.login('citizen',nik)
        self.reauthenticate()
        code = self.api('staff',f'kiosk-sessions/{pairing}/binding-codes',{'confirmed':True},201)['binding_code']
        self.go('citizen','/warga/profile/confirm')
        self.step('citizen','bind','button[type=submit]',{'context_id':pairing,'binding_code':code})
        self.until('citizen','document.querySelector("[data-screening-step=bind] [role=status]").textContent.includes("aktif")','screening bind form')
        return self.api('citizen','screening/context')

    def existing(self):
        self.login('citizen','0000000000000001')
        self.reauthenticate()
        self.go('staff', '/kader/kiosk/activate')
        assert self.js('staff', '''
            const root = document.querySelector('[data-kiosk-operations]');
            root.querySelector('[name=kiosk_id]').value = kiosk;
            root.querySelector('[data-kiosk-refresh]').click();
            return true;
        ''', kiosk=self.setup['kiosk'])
        self.until('staff',
            'document.querySelector("[data-kiosk-details]").textContent.includes("Kios: ACTIVE") && !document.querySelector("[data-kiosk-close]").disabled',
            'K01 operational status')

        self.js('staff', '''
            window.confirm = () => true;
            document.querySelector('[data-kiosk-close]').click();
            return true;
        ''')
        self.until('staff',
            'document.querySelector("[data-kiosk-details]").textContent.includes("Kios: INACTIVE") && !document.querySelector("[data-kiosk-activate]").disabled',
            'K01 closure')

        self.click('staff', '[data-kiosk-activate]')
        self.until('staff',
            'document.querySelector("[data-kiosk-details]").textContent.includes("Kios: ACTIVE") && !document.querySelector("[data-kiosk-reserve]").disabled',
            'K01 activation')

        assert self.js('staff', '''
            const form = document.querySelector('[data-kiosk-reservation-form]');
            form.elements.participant_user_id.value = citizen;
            form.elements.subject_ref.value = 'P01';
            form.requestSubmit();
            return true;
        ''', citizen=self.setup['citizen'])

        self.until('staff',
            '!document.querySelector("[data-kiosk-handoff]").hidden && document.querySelector("[data-handoff-context]").textContent.length === 36 && document.querySelector("[data-handoff-token]").textContent.length > 0',
            'K01 rendered identity handoff')

        self.until('staff',
            '!document.querySelector("[data-kiosk-cancel]").disabled && !document.querySelector("[data-kiosk-refresh]").disabled',
            'K01 reservation refresh completed')

        self.js('staff', '''
            window.confirm = () => true;
            document.querySelector('[data-kiosk-cancel]').click();
            return true;
        ''')
        self.until('staff',
            'document.querySelector("[data-kiosk-handoff]").hidden && document.querySelector("[data-handoff-token]").textContent === "" && !document.querySelector("[data-kiosk-reserve]").disabled',
            'K01 cancellation and handoff cleanup')

        assert self.js('staff', '''
            const form = document.querySelector('[data-kiosk-reservation-form]');
            form.elements.participant_user_id.value = citizen;
            form.elements.subject_ref.value = 'P01';
            form.requestSubmit();
            return true;
        ''', citizen=self.setup['citizen'])

        self.until('staff',
            '!document.querySelector("[data-kiosk-handoff]").hidden && document.querySelector("[data-handoff-context]").textContent.length === 36 && document.querySelector("[data-handoff-token]").textContent.length > 0',
            'K01 reservation after cancellation')

        print('K01 cancellation, token cleanup and re-reservation: PASS', flush=True)

        handoff = self.js('staff', '''
            return {
                context_id: document.querySelector('[data-handoff-context]').textContent,
                handoff_token: document.querySelector('[data-handoff-token]').textContent
            };
        ''')
        print('K01 operations, closure, activation and rendered identity handoff: PASS', flush=True)
        self.go('citizen','/warga/identity/identify')
        self.step('citizen','identify','button[type=submit]',{'context_id':handoff['context_id'],
            'handoff_token':handoff['handoff_token'],'accepted':True,'fixture_id':'P01_OK'})
        self.until('citizen','document.querySelector("[data-confirm-profile]")?.hidden === false','existing patient identity form')
        self.step('citizen','identify','[data-confirm-profile]')
        self.until('citizen','location.pathname === "/warga/profile/confirm"','canonical patient confirmation and binding')
        return self.api('citizen','screening/context')


    def accept(self, ctx, answers, early):
        self.click('citizen','a[href$="/warga/screening/symptoms"]')
        self.until('citizen','location.pathname === "/warga/screening/symptoms"','symptom navigation')
        fields = {key:'yes' if value else 'no' for key,value in {**answers['danger_signs'],**answers['symptoms']}.items()}
        fields['condition_change'] = answers['condition_change']
        self.step('citizen','consent','[data-show-consent]',fields)
        self.until('citizen','document.querySelector("[data-consent-step]").hidden === false','consent sheet')
        self.step('citizen','consent','#consentNextBtn',{'accepted':True})
        target = '/warga/ews/result' if early else '/warga/screening/plan'
        self.until('citizen','location.pathname === ' + json.dumps(target),'consent submission')
        return self.api('citizen','screening/context')

    def start_visit(self, ctx, visit):
        self.step('citizen','plan','button[type=submit]',{'version':0,'pregnancy':'no','postpartum':'no','special':'no'})
        if self.tag == 'P02-ORIGINAL':
            self.until('citizen','document.querySelector("[data-screening-step=plan] [role=status]").textContent.includes("AGE_UNKNOWN")','blocked age-unknown plan')
            return {'status':self.api('citizen','screening/context')['status'],'plan':{'unresolved':['AGE_UNKNOWN']}}
        self.until('citizen','location.pathname === "/warga/screening/measurement"','routine plan submission')
        plan = self.api('citizen','screening/context')
        assert len(plan['plan']['required']) == 7
        return plan

    def open_attempt(self, visit, group):
        status = 'document.querySelector("[data-screening-step=attempt] [role=status]").textContent'
        previous = self.js('citizen',f'return {status};')
        self.step('citizen','attempt','button[type=submit]',{'group':group,'device_id':self.setup['device']})
        self.until('citizen',f'{status}.includes("Pengukuran aktif") && {status} !== {json.dumps(previous)}','measurement attempt form')
        return self.js('citizen',f'return {status}.split(" · ")[1];')

    def confirm(self, result_path, staff, observations):
        self.go('staff','/kader/assistance/show')
        self.step('staff','confirm','[value=read]',{'visit_id':staff['visit_id']})
        self.until('staff','document.querySelector("[data-screening-step=confirm]").dataset.expectedRevision === '
                   + json.dumps(str(staff['revision'])),'review of current revision')
        self.step('staff','confirm','[value=save]',{k:'yes' if v['value'] else 'no' for k,v in observations.items()})
        self.until('staff','document.querySelector("[data-screening-step=confirm] [role=status]").textContent.includes('
                   + json.dumps('Revisi ' + str(staff['revision']+1)) + ')','operator confirmation form')
        self.click('citizen','#nextStepBtn')
        self.until('citizen','location.pathname === "/warga/screening/validate"','measurement validation navigation')
        self.step('citizen','validation','button[type=submit]')
        self.until('citizen','document.querySelector("[data-process-result]").hidden === false','server validation result')
        if self.tag == 'P01':
            self.capture('validation')
        self.click('citizen','[data-process-result]')
        self.until('citizen','location.pathname === "/warga/ews/processing"','processing navigation')
        self.until('citizen','document.querySelector("[data-ews-result-link]")?.hidden === false','server processing summary')
        if self.tag == 'P01':
            self.capture('processing')
        self.click('citizen','[data-ews-result-link]')
        self.until('citizen','location.pathname === "/warga/ews/result"','result navigation')

    def capture(self, label, focus=None):
        self.js('citizen', """
            for (const node of document.querySelectorAll('[data-visit-label]')) node.textContent = 'Simulasi';
            if (focus) document.querySelector(focus).scrollIntoView({block:'center'});
            else window.scrollTo(0,0);
            return true;
        """, focus=focus)
        images = self.evidence / 'screenshots'
        images.mkdir(exist_ok=True)
        png = self.command('citizen', snapshot=True)
        (images / (self.tag + '-' + label + '.png')).write_bytes(base64.b64decode(png,validate=True))

    def exhaustion(self, visit):
        path = f'visits/{visit}'
        assert self.api('citizen',path+'/validation')['unavailable'] == ['TEMPERATURE']
        report = self.database_report(visit)
        row, = report['assistance']
        assert row['reason'] == 'MEASUREMENT_EXHAUSTED'
        assert report['temperature_attempts'] == ['TIMED_OUT'] * 3
        unavailable, = report['temperature_events']
        assert unavailable['quality'] == 'UNAVAILABLE'
        self.go('staff','/kader/assistance/show')
        self.click('staff','button[type=submit]',{'kiosk':self.setup['kiosk']},'[data-assistance-inbox] form')
        self.until('staff','document.querySelector("[data-assistance-transition=REQUESTED]")','sensor exhaustion inbox')
        self.click('staff','[data-assistance-transition=REQUESTED]')
        self.until('staff','document.querySelector("[data-assistance-transition=ACKNOWLEDGED]")','sensor exhaustion acknowledgment')
        self.api('staff',path+'/manual-measurements',{'request_id':str(uuid.uuid4()), 'group':'temperature',
            'reason':'SENSOR_EXHAUSTED', 'values':{'temperature':'36.70'}},201)
        self.click('staff','[data-assistance-transition=ACKNOWLEDGED]')
        self.until('staff','document.querySelector("[data-assistance-inbox] [role=status]").textContent.includes("ditangani")',
                   'sensor exhaustion resolution')
        assert self.database_report(visit)['assistance'][0]['status'] == 'RESOLVED'
        assert 'TEMPERATURE' in self.api('citizen',path+'/validation')['valid']
        manual, = [event for event in self.database_report(visit)['temperature_events'] if event['source'] == 'MANUAL']
        assert manual['prior_event_id'] == unavailable['id'] and manual['quality'] == 'VALID'
        assert self.api('citizen',path+'/ews')['data_quality']['TEMPERATURE'] == 'valid'
        print('P09 timeout reconciler ran three times under the guarded clock. Manual recovery used the authorized API and retained the unavailable predecessor.', flush=True)

    def assistance(self, visit):
        before = self.database_report(visit)
        self.click('citizen','[data-ews-help] a')
        self.until('citizen','location.pathname === "/warga/emergency/help"','W18M assistance navigation')
        self.go('citizen','/warga/emergency/help')
        state = lambda value: 'document.querySelector("[data-assistance-status]").dataset.state === ' + json.dumps(value)
        self.until('citizen',state('NOT_SENT'),'read-only W20 initialization')
        assert all(row['reason'] != 'REQUEST_KADER' for row in self.database_report(visit)['assistance'])
        mode = self.tag.removeprefix('P03-')
        if mode == 'CONFLICT-SEPARATE':
            path = f'visits/{visit}/assistance'
            separate = self.api('staff',path,{'request_id':str(uuid.uuid4()),'reason':'REQUEST_KADER'})
            self.click('citizen','[data-assistance-send]')
            self.until('citizen','document.querySelector("[data-assistance-status]").textContent.includes("Permintaan lain")'
                       ' && document.querySelector("[data-assistance-send]").disabled','automatic read-only conflict recovery')
            self.capture('separate-active')
            report = self.database_report(visit)
            assert report['assistance'] == [{'id':separate['id'],'reason':'REQUEST_KADER','status':'REQUESTED'}]
            assert report['request_audits'] == before['request_audits'] + 1
            return

        def offline_refresh(lifecycle):
            self.until('citizen','document.querySelector("[data-assistance]").getAttribute("aria-busy") === "false"',
                       'completed assistance status read')
            self.js('citizen',"Object.defineProperty(navigator,'onLine',{configurable:true,value:false}); return true;")
            self.click('citizen','[data-assistance-refresh]')
            self.until('citizen',state(lifecycle) + ' && document.querySelector("[data-assistance-status]").textContent'
                       '.includes("belum dapat diperbarui")','offline preserves ' + lifecycle)
            if lifecycle == 'RESOLVED':
                self.capture('confirmed-offline')
            self.js('citizen',"delete navigator.onLine; window.dispatchEvent(new Event('online')); return true;")
            self.until('citizen',state(lifecycle) + ' && !document.querySelector("[data-assistance-status]").textContent'
                       '.includes("belum dapat diperbarui")','authoritative reconnect for ' + lifecycle)

        if mode == 'OFFLINE-BEFORE-SEND':
            self.js('citizen', "Object.defineProperty(navigator,'onLine',{configurable:true,value:false}); return true;")
            self.click('citizen','[data-assistance-send]')
            self.until('citizen',state('NOT_SENT'),'offline without submission')
            assert self.database_report(visit)['assistance'] == before['assistance']
            self.capture('not-sent')
            return
        if mode in ('DISCONNECT-IN-FLIGHT', 'COMMIT-RESPONSE-LOSS', 'SESSION-ISOLATION'):
            self.js('citizen', """
                window.originalAssistanceFetch = window.fetch;
                window.fetch = async (url, options) => {
                    const body = JSON.parse(options.body || '{}');
                    if (!String(url).endsWith('/assistance') || body.reason !== 'REQUEST_KADER')
                        return window.originalAssistanceFetch(url, options);
                    window.attemptedAssistance = body;
                    if (mode === 'DISCONNECT-IN-FLIGHT') throw new TypeError('Disconnected');
                    const response = await window.originalAssistanceFetch(url, options);
                    if (mode === 'SESSION-ISOLATION') {
                        document.querySelector('[data-assistance-send]').click();
                        const logout = document.querySelector('[data-screening-logout]');
                        logout.addEventListener('submit', event => event.preventDefault(), {once:true});
                        logout.querySelector('button').click();
                        return response;
                    }
                    throw new TypeError('Response lost after commit');
                };
                return true;
            """, mode=mode)
        self.click('citizen','[data-assistance-send]')
        if mode == 'SESSION-ISOLATION':
            self.until('citizen',state('LOCAL'),'rendered logout clears an in-flight response')
            assert self.database_report(visit)['request_audits'] == before['request_audits'] + 1
            self.click('citizen','a[href$="/warga/ews/result"]')
            self.until('citizen','location.pathname === "/warga/ews/result"','return to W18M')
            self.click('citizen','[data-leave-screening]')
            self.until('citizen','location.pathname === "/warga/identity/choose"','rendered patient-switch navigation')
            self.click('citizen','[data-screening-logout] button')
            self.until('citizen','location.pathname === "/warga/login"','logout clears assistance view')
            return
        if mode in ('DISCONNECT-IN-FLIGHT', 'COMMIT-RESPONSE-LOSS'):
            self.until('citizen',state('UNKNOWN'),'uncertain request outcome')
            self.capture('unknown')
            report = self.database_report(visit)
            assert report['request_audits'] == before['request_audits'] + (mode == 'COMMIT-RESPONSE-LOSS')
            self.js('citizen',"window.fetch=window.originalAssistanceFetch; window.dispatchEvent(new Event('online')); return true;")
            if mode == 'DISCONNECT-IN-FLIGHT':
                self.until('citizen','document.querySelector("[data-assistance-status]").textContent.includes("permintaan yang sama")',
                           'read-only recovery after a lookup miss')
                assert self.database_report(visit)['assistance'] == before['assistance']
                self.click('citizen','[data-assistance-send]')
        self.until('citizen',state('REQUESTED'),'recorded assistance')
        self.capture('requested')
        if mode == 'CONFIRMED-OFFLINE':
            offline_refresh('REQUESTED')
        report = self.database_report(visit)
        row, = [row for row in report['assistance'] if row['reason'] == 'REQUEST_KADER']
        assert report['request_audits'] == before['request_audits'] + 1
        if mode in ('COMMIT-RESPONSE-LOSS','DISCONNECT-IN-FLIGHT'):
            sent = self.js('citizen','return window.attemptedAssistance;')
            assert row['id'] == sent['request_id']
            assert self.api('citizen',f'visits/{visit}/assistance',sent)['id'] == row['id']
            assert self.database_report(visit)['request_audits'] == report['request_audits']
        self.go('staff','/kader/assistance/show')
        self.click('staff','button[type=submit]',{'kiosk':self.setup['kiosk']},'[data-assistance-inbox] form')
        self.until('staff','document.querySelector("[data-assistance-transition=REQUESTED]")','assigned kiosk inbox')
        self.click('staff','[data-assistance-reason=REQUEST_KADER] [data-assistance-transition=REQUESTED]')
        self.until('staff','document.querySelector("[data-assistance-transition=ACKNOWLEDGED]")','Kader acknowledgment')
        if mode == 'CONFIRMED-OFFLINE':
            self.click('citizen','[data-assistance-refresh]')
            self.until('citizen',state('ACKNOWLEDGED'),'authoritative acknowledgment')
            offline_refresh('ACKNOWLEDGED')
        self.click('staff','[data-assistance-transition=ACKNOWLEDGED]')
        self.until('staff','document.querySelector("[data-assistance-inbox] [role=status]").textContent.includes("ditangani")','Kader resolution')
        self.click('citizen','[data-assistance-refresh]')
        self.until('citizen',state('RESOLVED'),'authoritative resolved state')
        if mode == 'CONFIRMED-OFFLINE':
            offline_refresh('RESOLVED')
        final = self.database_report(visit)
        assert final['revision'] == before['revision'] and final['findings'] == before['findings'] and final['status'] == before['status']
        assert next(item for item in final['assistance'] if item['id'] == row['id'])['status'] == 'RESOLVED'

    def verify_session_transition(self):
        assert self.js('citizen', """
            const root = document.querySelector('[data-ews-screen]');
            const originalFetch = window.fetch;
            let release;
            const hold = new Promise(resolve => { release = resolve; });
            let blocked = false;
            window.fetch = async (url, options) => {
                const response = await originalFetch(url, options);
                if (String(url).endsWith('/ews')) {
                    blocked = true;
                    await hold;
                }
                return response;
            };
            try {
                root.querySelector('[data-ews-refresh]').click();
                for (let i=0; i<100 && !blocked; i++) await new Promise(resolve=>setTimeout(resolve,50));
                if (!blocked) return false;
                const link = root.querySelector('[data-leave-screening]');
                link.addEventListener('click', event => event.preventDefault(), {once:true});
                link.click();
                release();
                await new Promise(resolve=>setTimeout(resolve,180));
                return root.dataset.level === '' && !sessionStorage.getItem('sehati_ews_level')
                    && root.querySelector('[data-ews-revision]').textContent === '';
            } finally {
                release();
                window.fetch = originalFetch;
            }
        """), 'Late API response survived the actual leave-screening control'
        self.steps = (*self.steps, 'patient-switch control clears delayed EWS result')
        self.click('citizen','[data-leave-screening]')
        self.until('citizen','location.pathname === "/warga/identity/choose"','patient-switch navigation')
        self.click('citizen','[data-screening-logout] button')
        self.until('citizen','location.pathname === "/warga/login"','logout navigation')
        self.api('citizen','screening/context',status=401)

    def availability(self):
        self.login('staff')
        context = self.existing()
        visit = self.accept(context, NORMAL, False)['visit_id']
        subprocess.run(['php','tests/Browser/environment.php','availability',visit],cwd=self.root,env=self.env,check=True)
        self.go('citizen','/warga/telemedicine/choose')
        self.until('citizen','document.querySelector("[data-availability-status]").textContent.includes("6 slot")'
                   ' && !document.querySelector("[data-availability-occupied]").hidden','W23 authoritative availability and occupancy')
        self.click('citizen','[data-availability-link]')
        count = lambda n: f'document.querySelectorAll("[data-availability-slot]").length === {n}'
        self.until('citizen',count(6),'W24 six slots')
        self.capture('six-slots')

        def date(actor, day):
            assert self.js(actor, """
                const field = document.querySelector('[data-availability-date]');
                if (!field.getClientRects().length || field.disabled) return false;
                field.value = day;
                field.dispatchEvent(new Event('change', {bubbles:true}));
                return true;
            """,day=day) is True

        self.click('citizen','[data-availability-day="2026-12-15"]')
        self.until('citizen',count(6) + ' && document.querySelector("[data-availability-status]").textContent.includes("2026-12-15")',
                   'future date has six slots while kiosk remains occupied')
        expected = self.api('citizen',f'slots?visit_id={visit}&date=2026-12-15')
        visible = self.js('citizen','return [...document.querySelectorAll("[data-availability-slot]")].map(n=>Number(n.dataset.availabilitySlot));')
        assert expected['kiosk_occupied'] and visible == [row['slot_id'] for row in expected['slots']]
        assert self.js('citizen','return document.querySelector("#confirmScheduleBtn").disabled;')
        self.click('citizen','[data-availability-slot]')
        self.until('citizen','document.querySelector("[data-availability-selection]").textContent.includes("13:00")'
                   ' && !document.querySelector("#confirmScheduleBtn").disabled','rendered selection enables explicit booking')
        date('citizen','2026-12-16')
        self.until('citizen',count(3) + ' && document.querySelector("[data-availability-selection]").textContent.includes("Belum")',
                   'booked and disabled slots excluded and selection cleared')
        self.capture('filtered-slots')
        assert self.js('citizen',"""
            window.originalAvailabilityFetch = window.fetch;
            window.fetch = (url, options) => String(url).includes('/api/v1/slots?') ?
                Promise.reject(new TypeError('Interrupted read')) : window.originalAvailabilityFetch(url, options);
            return true;
        """)
        date('citizen','2026-12-17')
        self.until('citizen',count(0) + ' && document.querySelector("[data-availability-status]").textContent.includes("tidak dapat")',
                   'failed availability read clears slots')
        self.js('citizen','window.fetch=window.originalAvailabilityFetch; return true;')
        date('citizen','2026-12-15')
        self.until('citizen',count(6),'successful refresh')
        self.click('citizen','[data-screening-logout] button')
        self.until('citizen','location.pathname === "/warga/login"','logout clears Visit availability')

        self.go('doctor','/login')
        self.click('doctor','button',{'email':'availability-doctor@example.test','password':self.setup['password']},'form[action$="/login"]')
        self.until('doctor','location.pathname !== "/login"','doctor login form')
        self.go('doctor','/dokter/appointment/index')
        date('doctor','2026-12-16')
        self.until('doctor','document.querySelectorAll(".appointment-slot").length === 6'
                   ' && document.querySelectorAll(".reservation-card").length === 1','D08 own-doctor schedule and one scoped booking')
        own = self.api('doctor','doctor/appointments?date=2026-12-16')
        assert len(own['slots']) == 6 and len(own['appointments']) == 1
        assert self.js('doctor','return document.querySelector(".reservation-card").textContent.includes("13:00");')
        png = self.command('doctor', snapshot=True)
        (self.evidence/'screenshots'/'F51-AVAILABILITY-doctor.png').write_bytes(base64.b64decode(png,validate=True))

    def booking_telemedicine(self):
        self.login('staff')
        ctx = self.existing()
        visit = self.accept(ctx, NORMAL, False)['visit_id']
        subprocess.run(['php','tests/Browser/environment.php','availability',visit],cwd=self.root,env=self.env,check=True)
        self.go('citizen','/warga/telemedicine/choose')
        self.click('citizen','[data-availability-link]')
        self.until('citizen','document.querySelectorAll("[data-availability-slot]").length === 6','P04 authoritative W24 slots')
        self.click('citizen','[data-availability-slot]')
        self.until('citizen','!document.querySelector("#confirmScheduleBtn").disabled','P04 slot selection')
        self.click('citizen','#confirmScheduleBtn')
        self.until('citizen','document.querySelector("[data-booking-result] a")','P04 rendered booking confirmation')
        locator = self.js('citizen','return new URL(document.querySelector("[data-booking-result] a").href).searchParams.get("appointment");')
        self.capture('booking')
        self.click('citizen','[data-booking-result] a')
        self.until('citizen','location.pathname === "/warga/telemedicine/session"','P04 booking opens the reserved session')
        pending = self.api('citizen',f'appointments/{locator}/session')
        assert pending['status'] == 'BOOKED' and not pending['can_join']
        report = self.database_report(visit)
        assert report['appointment_states'] == ['BOOKED'] and report['consultation_records'] == 0

        self.go('staff','/kader/kiosk/activate')
        self.click('staff','button[type=submit]',{'appointment':locator},'[data-consultation-handover]')
        self.until('staff','document.querySelector("[data-consultation-handover] [role=status]").textContent.includes("diserahkan")',
                   'P04 rendered Kader handover')
        assert self.database_report(visit)['consultation_open'] == 0
        (self.root/'browser-clock').write_text(str(4 * 3600 + 30 * 60))

        self.login('citizen','0000000000000001')
        self.go('citizen','/warga/telemedicine/session?appointment='+locator)
        self.until('citizen','!document.querySelector("[data-consultation-action=JOIN]").disabled','P04 authorized entry at slot start')
        self.click('citizen','[data-consultation-action=JOIN]')
        state = 'document.querySelector("[data-consultation-status]").dataset.state === '
        self.until('citizen',state+'"IN_PROGRESS"','P04 rendered simulated join')
        assert self.database_report(visit)['consultation_open'] == 1

        self.go('doctor','/login')
        self.click('doctor','button',{'email':'availability-doctor@example.test','password':self.setup['password']},'form[action$="/login"]')
        self.until('doctor','location.pathname !== "/login"','P06 doctor login')
        self.go('doctor','/dokter/appointment/index')
        self.until('doctor','document.querySelector(".reservation-card a")','P06 own appointment on rendered schedule')
        self.click('doctor','.reservation-card a')
        self.until('doctor',state+'"IN_PROGRESS"','P06 scoped simulated consultation')
        self.click('doctor','[data-consultation-action=JOIN]')
        self.until('doctor','document.querySelector("[data-consultation-status]").dataset.lastAction === "JOIN"',
                   'P06 authorized doctor join')
        self.js('doctor','document.querySelector("[data-consultation-notes]").value="Synthetic browser note"; return true;')
        self.click('doctor','[data-consultation-action=COMPLETE]')
        self.until('doctor',state+'"COMPLETED"','P06 rendered completion')
        self.click('citizen','[data-consultation-refresh]')
        self.until('citizen',state+'"COMPLETED"','P04 rendered completed state')
        report = self.database_report(visit)
        assert report['consultation_open'] == 0 and report['consultation_records'] == 1
        assert report['appointment_states'] == ['COMPLETED']
        assert self.api('doctor',f'appointments/{locator}/session')['status'] == 'COMPLETED'
        self.capture('completed')

    def doctor_workflow(self):
        self.login('staff')
        context = self.existing()
        red = self.accept(context, {**NORMAL, 'danger_signs':{**NORMAL['danger_signs'], 'unresponsive':True}}, True)['visit_id']
        def fixture(action, visit):
            return json.loads(subprocess.check_output(['php','tests/Browser/environment.php',action,visit],cwd=self.root,env=self.env))
        yellow = fixture('doctor-fixture',red)['yellow']
        pre_red = fixture('doctor-report',red)
        pre_yellow = fixture('doctor-report',yellow)
        assert pre_red['level'] == 'RED' and pre_yellow['level'] == 'YELLOW'

        self.go('doctor','/login')
        self.click('doctor','button',{'email':'workflow-doctor@example.test','password':self.setup['password']},'form[action$="/login"]')
        self.until('doctor','location.pathname === "/dokter/dashboard"','P05/P07 doctor login and dashboard')
        self.until('doctor','document.querySelector("[data-queue-list] article")?.textContent.includes("RED")','P07 RED priority on dashboard')
        self.click('doctor','a[href$="/dokter/queue/index"]')
        self.until('doctor','location.pathname === "/dokter/queue/index" && document.querySelectorAll("[data-queue-list] article").length === 2',
                   'assigned doctor queue')
        self.click('doctor','[data-queue-list] article:nth-child(2) a')
        self.until('doctor','document.querySelector("[data-doctor-content]").textContent.includes("EWS otomatis · YELLOW")','P05 YELLOW detail')
        self.click('doctor','[data-doctor-links] a[href*="/dokter/review/edit"]')
        self.until('doctor','document.querySelector("[data-doctor-form] [value=START]")?.disabled === false','P05 manual review ready')
        self.click('doctor','[data-doctor-form] [value=START]')
        self.until('doctor','document.querySelector("[data-doctor-form] [value=FINALIZE]")?.disabled === false','P05 review started')
        self.click('doctor','[value=FINALIZE]',{'assessment':'Synthetic clinician assessment','instructions':'Synthetic patient instructions',
                   'follow_up':'Synthetic follow-up','disposition':'DIRECT_ASSESSMENT'},'[data-doctor-form]')
        self.until('doctor','document.querySelector("[data-doctor-content]").textContent.includes("COMPLETED")','P05 finalized review')
        self.click('doctor','[data-doctor-links] a[href*="/dokter/prescription/edit"]')
        self.until('doctor','document.querySelector("[data-doctor-form] [value=DRAFT]")?.disabled === false','P05 manual prescription form')
        self.click('doctor','[value=DRAFT]',{'medication_name':'Synthetic item','dosage_text':'Synthetic dose','frequency_text':'Synthetic frequency'},
                   '[data-doctor-form]')
        self.until('doctor','document.querySelector("[data-doctor-form] [value=ISSUE]")?.disabled === false','P05 persisted prescription draft')
        correction = self.tag == 'F6-RX-CORRECTION'
        if correction:
            self.click('doctor','[data-doctor-links] a[href*="/dokter/review/edit"]')
            self.until('doctor','document.querySelector("[data-doctor-form] [value=CORRECT]")?.disabled === false && '
                       'document.querySelector("[data-doctor-form] [value=COMPLETE_VISIT]").disabled','draft blocks completion')
            self.click('doctor','[value=CORRECT]',{'assessment':'Synthetic clinician revision','instructions':'Synthetic revised instructions',
                       'follow_up':'Synthetic follow-up','disposition':'DIRECT_ASSESSMENT','revision_reason':'Synthetic clarification'},
                       '[data-doctor-form]')
            self.until('doctor','document.querySelector("[data-doctor-content]").textContent.includes("Synthetic revised instructions")',
                       'rendered review correction')
            self.click('doctor','[data-doctor-links] a[href*="/dokter/prescription/edit"]')
            self.until('doctor','document.querySelector("[data-doctor-content]").textContent.includes("Draf merujuk") && '
                       'document.querySelector("[data-doctor-form] [value=ISSUE]").disabled && '
                       '!document.querySelector("[data-doctor-form] [value=CANCEL]").disabled','stale draft cannot be issued')
            self.click('doctor','[value=CANCEL]',{'reason':'Synthetic stale draft cancellation'},'[data-doctor-form]')
            self.until('doctor','document.querySelector("[data-doctor-form] [value=DRAFT]")?.disabled === false',
                       'cancel stale draft with its linked review')
            self.click('doctor','[value=DRAFT]',{'medication_name':'Synthetic replacement item','dosage_text':'Synthetic dose',
                       'frequency_text':'Synthetic frequency'},'[data-doctor-form]')
            self.until('doctor','document.querySelector("[data-doctor-form] [value=ISSUE]")?.disabled === false',
                       'replacement draft on current finalized review')
        self.click('doctor','[value=ISSUE]',{'confirmed':True},'[data-doctor-form]')
        self.until('doctor','document.querySelector("[data-doctor-content]").textContent.includes("ISSUED")','P05 explicit issuance')
        self.click('doctor','[data-doctor-links] a[href*="/dokter/review/edit"]')
        self.until('doctor','document.querySelector("[data-doctor-form] [value=COMPLETE_VISIT]")?.disabled === false','P05 completion eligible')
        self.click('doctor','[data-doctor-form] [value=COMPLETE_VISIT]')
        self.until('doctor','document.querySelector("[data-doctor-form] [value=COMPLETE_VISIT]")?.disabled === true','P05 authoritative completion')
        self.go('citizen','/warga/review/instructions?visit='+yellow)
        instruction = 'Synthetic revised instructions' if correction else 'Synthetic patient instructions'
        item = 'Synthetic replacement item' if correction else 'Synthetic item'
        self.until('citizen','document.querySelector("[data-doctor-content]").textContent.includes(' + json.dumps(instruction) + ') && '
                   'document.querySelector("[data-doctor-content]").textContent.includes(' + json.dumps(item) + ')',
                   'authorized Warga display of current issued prescription')
        self.capture('issued-simulation')
        after_yellow = fixture('doctor-report',yellow)
        assert after_yellow['reviews'] == (['IN_REVIEW','COMPLETED','COMPLETED'] if correction else ['IN_REVIEW','COMPLETED'])
        assert sorted(after_yellow['prescriptions']) == (['CANCELLED','ISSUED'] if correction else ['ISSUED'])
        assert after_yellow['status'] == 'COMPLETED' and after_yellow['ews_hash'] == pre_yellow['ews_hash']
        if correction:
            return

        self.go('doctor','/dokter/queue/index')
        self.until('doctor','document.querySelector("[data-queue-list] article")?.textContent.includes("RED")','P07 RED remains first')
        self.click('doctor','[data-queue-list] article:first-child a')
        self.until('doctor','document.querySelector("[data-doctor-content]").textContent.includes("EWS otomatis · RED")','P07 assigned RED detail')
        self.click('doctor','[data-doctor-links] a[href*="/dokter/referral/edit"]')
        self.until('doctor','document.querySelector("[data-doctor-form] [value=RECORD]")?.disabled === false','P07 referral form')
        self.click('doctor','[value=RECORD]',{'facility_name':'Synthetic facility','reason':'Synthetic referral decision'},'[data-doctor-form]')
        self.until('doctor','document.querySelector("[data-doctor-content]").textContent.includes("RECORDED")','P07 recorded simulated referral')
        self.click('doctor','[data-doctor-links] a[href*="/dokter/review/edit"]')
        self.until('doctor','document.querySelector("[data-doctor-form] [value=START]")?.disabled === false','P07 review ready')
        self.click('doctor','[data-doctor-form] [value=START]')
        self.until('doctor','document.querySelector("[data-doctor-form] [value=FINALIZE]")?.disabled === false','P07 started review')
        self.click('doctor','[value=FINALIZE]',{'assessment':'Synthetic RED assessment','instructions':'Synthetic RED instructions',
                   'follow_up':'Synthetic RED follow-up','disposition':'REFERRAL'},'[data-doctor-form]')
        self.until('doctor','document.querySelector("[data-doctor-content]").textContent.includes("COMPLETED")','P07 finalized review')
        after_red = fixture('doctor-report',red)
        assert after_red['reviews'] == ['IN_REVIEW','COMPLETED'] and after_red['referrals'] == ['RECORDED']
        assert after_red['prescriptions'] == [] and after_red['ews_hash'] == pre_red['ews_hash']

    def f7_history_sync(self):
        self.login('staff')
        ctx = self.existing()
        active = self.accept(ctx, NORMAL, False)['visit_id']
        self.start_visit(ctx, active)
        attempt = self.open_attempt(active, 'temperature')
        event = {'event_id':str(uuid.uuid4()),'visit_id':active,'device_id':self.setup['device'],
                 'parameter':'temperature','unit':'°C','value':36.5,'quality':'VALID',
                 'measured_at':'2026-12-14T08:30:00+07:00','retry_attempt_id':attempt}
        page = '/warga/sync/status?visit=' + active
        self.go('citizen', page)
        status = 'document.querySelector("[data-sync-message]").textContent'
        self.until('citizen','!document.querySelector("[data-sync-controls]").hidden','W21 bound synthetic queue')
        assert self.js('citizen', """
            document.querySelector('[data-sync-event]').value = JSON.stringify(event);
            return true;
        """, event=event)
        self.click('citizen','[data-sync-save]')
        self.until('citizen',status+'.includes("IndexedDB selesai")','IndexedDB transaction before local-save confirmation')
        assert self.js('citizen', """
            return await new Promise(resolve => {
                const req = indexedDB.open('sehati-synthetic-sync-v1', 1);
                req.onsuccess = () => {
                    const db = req.result;
                    const row = db.transaction('queue').objectStore('queue').get('current');
                    row.onsuccess = () => {
                        resolve(row.result.events.length === 1 && !row.result.events[0].body && !!row.result.events[0].cipher);
                        db.close();
                    };
                };
            });
        """)
        self.go('citizen', page)
        self.until('citizen','document.querySelector("[data-sync-queue]").textContent.includes("menunggu pengiriman")',
                   'same-session persisted queue reload')
        def send():
            self.js('citizen', 'document.querySelector("[data-sync-token]").value = token; return true;', token=self.setup['bearer'])
            self.click('citizen','[data-sync-send]')
        self.js('citizen',"Object.defineProperty(navigator,'onLine',{configurable:true,value:false}); return true;")
        send()
        self.until('citizen', status+'.includes("Offline")','disconnect before transmission')
        self.js('citizen', """
            delete navigator.onLine;
            window.realFetch = window.fetch;
            window.fetch = async (url, options) => {
                if (!String(url).endsWith('/sync/events')) return window.realFetch(url, options);
                window.sent = JSON.parse(options.body).event_id;
                throw new TypeError('Disconnected in transmission');
            };
            return true;
        """)
        send()
        self.until('citizen',status+'.includes("belum diketahui")','disconnect during transmission')
        assert self.api('citizen',f'visits/{active}/sync')['events']['data'] == []
        time.sleep(2.2)
        self.js('citizen', """
            window.fetch = async (url, options) => {
                if (!String(url).endsWith('/sync/events')) return window.realFetch(url, options);
                window.replayMatches = window.sent === JSON.parse(options.body).event_id;
                const response = await window.realFetch(url, options);
                window.committed = response.ok;
                throw new TypeError('Committed response lost');
            };
            window.dispatchEvent(new Event('online'));
            return true;
        """)
        (self.root/'browser-clock').write_text('2')
        send()
        self.until('citizen','window.committed && window.replayMatches && '+status+'.includes("belum diketahui")',
                   'real PostgreSQL commit with dropped response')
        ack = self.api('citizen',f'visits/{active}/sync')['events']['data']
        assert len(ack) == 1 and ack[0]['id'] == event['event_id'] and ack[0]['original_at'] != ack[0]['received_at']
        time.sleep(4.2)
        self.js('citizen',"window.fetch = window.realFetch; return true;")
        send()
        self.until('citizen',status+'.includes("dikonfirmasi SEHATI") && !document.querySelector("[data-sync-queue]").textContent',
                   'same-UUID ACK clears IndexedDB payload')
        self.until('citizen','document.querySelector("[data-sync-server]").textContent.includes("Mock RME NOT_SENT")',
                   'W21 shows separate canonical states')
        self.capture('w21')
        self.js('citizen','document.querySelector("[data-sync-event]").value = JSON.stringify(event); return true;',
                event={**event, 'event_id':str(uuid.uuid4())})
        self.click('citizen','[data-sync-save]')
        self.until('citizen',status+'.includes("IndexedDB selesai")','unacknowledged synthetic event for logout cleanup')
        self.click('citizen','[data-screening-logout] button')
        self.until('citizen','location.pathname === "/warga/login"','logout submits after IndexedDB cleanup')
        assert self.js('citizen', """
            return await new Promise(resolve => {
                const req = indexedDB.open('sehati-synthetic-sync-v1', 1);
                req.onsuccess = () => {
                    const db = req.result;
                    const row = db.transaction('queue').objectStore('queue').get('current');
                    row.onsuccess = () => { resolve(!row.result?.owner && !row.result?.events); db.close(); };
                };
            });
        """)
        command = ['php','tests/Browser/environment.php']
        old = json.loads(subprocess.check_output(command+['doctor-fixture',active],cwd=self.root,env=self.env))['yellow']
        subprocess.run(command+['f7-history',active,old],cwd=self.root,env=self.env,check=True)

        self.login('citizen','0000000000000001')
        self.go('citizen','/warga/history/show?visit='+old)
        self.until('citizen','location.pathname === "/warga/history/verify"','direct W30 requires W28 verification')
        self.api('citizen',f'visits/{old}/ews',status=403)
        self.reauthenticate()
        history_link = 'a[href*="/warga/history/show?visit="]'
        self.until('citizen','document.querySelectorAll(' + json.dumps(history_link) + ').length === 2',
                   'W29 two separate canonical Visits')
        self.click('citizen','a[href*="'+old+'"]')
        self.until('citizen','document.body.textContent.includes("08:29:00 WIB") && '
                   'document.body.textContent.includes("Synthetic historical issued prescription") && '
                   '!document.body.textContent.includes("Mock RME NOT_SENT")','W30 original timestamp and separate records')
        self.capture('w30')

        self.go('doctor','/login')
        self.click('doctor','button',{'email':'workflow-doctor@example.test','password':self.setup['password']},'form[action$="/login"]')
        self.until('doctor','location.pathname === "/dokter/dashboard"','assigned doctor login')
        self.go('doctor','/dokter/history/index')
        self.click('doctor','a[href*="'+old+'"]')
        self.until('doctor','document.body.textContent.includes("Synthetic historical finalized instruction") && '
                   'document.body.textContent.includes("Synthetic historical issued prescription") && '
                   'document.body.textContent.includes("ews-demo-2")','D11 to D12 finalized evidence and provenance')
        self.go('doctor','/dokter/history/show?visit='+active)
        self.click('doctor','form[action$="/sync"] button')
        self.until('doctor','document.body.textContent.includes("SEHATI SYNCED · Mock RME FAILED")','independent mock failure')
        self.click('doctor','form[action$="/sync"] button')
        self.until('doctor','document.body.textContent.includes("SEHATI SYNCED · Mock RME ACCEPTED")','controlled mock retry')

    def f7_lifecycle_corrections(self):
        self.login('staff')
        ctx = self.existing()
        active = self.accept(ctx, NORMAL, False)['visit_id']
        self.start_visit(ctx, active)
        attempt = self.open_attempt(active, 'temperature')
        page = '/warga/sync/status?visit=' + active
        status = 'document.querySelector("[data-sync-message]").textContent'
        self.go('citizen', page)
        self.until('citizen','!document.querySelector("[data-sync-controls]").hidden','W21 active lease')

        def delayed_frame():
            self.js('citizen', """
                document.querySelector('iframe[data-race]')?.remove();
                const html = await (await fetch(location.href, {cache:'no-store'})).text();
                const patch = '<script>const nativeImport = crypto.subtle.importKey.bind(crypto.subtle);'
                    + ' crypto.subtle.importKey = async (...args) => {'
                    + ' if (args[2] === "AES-GCM") await new Promise(resolve => window.releaseQueueImport = resolve);'
                    + ' try { return await nativeImport(...args); } finally { window.queueImportReturned = true; }'
                    + ' };</' + 'script>';
                const frame = document.createElement('iframe');
                frame.dataset.race = 'true';
                frame.srcdoc = html.replace('<head>', '<head>' + patch);
                document.body.append(frame);
                return true;
            """)
            self.until('citizen','typeof document.querySelector("iframe[data-race]")?.contentWindow?.releaseQueueImport === "function"',
                       'real W21 initialization paused before IndexedDB ownership transaction')

        storage = """
            const db = await new Promise((resolve, reject) => {
                const req = indexedDB.open('sehati-synthetic-sync-v1', 1);
                req.onsuccess = () => resolve(req.result);
                req.onerror = reject;
            });
            try {
                return await new Promise((resolve, reject) => {
                    const tx = db.transaction('queue', 'readwrite');
                    const store = tx.objectStore('queue');
                    const req = store.get('current');
                    let row;
                    req.onsuccess = () => {
                        row = req.result;
                        if (replacement) store.put(replacement, 'current');
                    };
                    tx.oncomplete = () => resolve(row);
                    tx.onabort = reject;
                });
            } finally { db.close(); }
        """
        # A real transaction commits scoped invalidation while crypto initialization is suspended.
        delayed_frame()
        self.js('citizen', """
            const frame = document.querySelector('iframe[data-race]').contentWindow;
            frame.dispatchEvent(new frame.Event('sehati-context-changed'));
            return true;
        """)
        self.until('citizen',status+'.includes("Antrean ditutup")','same-scope invalidation reaches the other rendered tab')
        tombstone = self.js('citizen', storage, replacement=None)
        assert tombstone.get('lease') and not tombstone.get('owner') and not tombstone.get('events')
        self.js('citizen','document.querySelector("iframe[data-race]").contentWindow.releaseQueueImport(); return true;')
        self.until('citizen','document.querySelector("iframe[data-race]").contentWindow.queueImportReturned','delayed crypto released after invalidation')
        assert self.js('citizen', storage, replacement=None) == tombstone
        assert self.js('citizen','return document.querySelector("iframe[data-race]").contentDocument.querySelector("[data-sync-controls]").hidden;')

        self.go('citizen', page)
        self.until('citizen','!document.querySelector("[data-sync-controls]").hidden','fresh authorized lease after discard')
        delayed_frame()
        newer = {'scope':'fixture-newer-context','owner':'fixture-newer-owner','lease':str(uuid.uuid4()),
                 'expires':int(time.time()*1000)+60000,'events':[{'id':str(uuid.uuid4()),'state':'pending'}]}
        self.js('citizen', storage, replacement=newer)
        self.js('citizen','document.querySelector("iframe[data-race]").contentWindow.releaseQueueImport(); return true;')
        self.until('citizen','document.querySelector("iframe[data-race]").contentDocument.querySelector("[data-sync-message]")'
                   '.textContent.includes("belum dapat diperiksa")','competing IndexedDB lease rejects delayed acquisition')
        self.js('citizen', """
            const frame = document.querySelector('iframe[data-race]').contentWindow;
            frame.dispatchEvent(new frame.Event('sehati-context-changed'));
            return true;
        """)
        self.until('citizen',status+'.includes("Antrean ditutup")','stale tab cleanup reached its own scope only')
        assert self.js('citizen', storage, replacement=None) == newer

        self.go('citizen', page)
        self.until('citizen','!document.querySelector("[data-sync-controls]").hidden','real session replaces competing test lease')
        event = {'event_id':str(uuid.uuid4()),'visit_id':active,'device_id':self.setup['device'],
                 'parameter':'temperature','unit':'°C','value':36.5,
                 'quality':'VALID','measured_at':'2026-12-14T08:30:00+07:00','retry_attempt_id':attempt}
        self.js('citizen','document.querySelector("[data-sync-event]").value = JSON.stringify(event); return true;',event=event)
        self.click('citizen','[data-sync-save]')
        self.until('citizen',status+'.includes("IndexedDB selesai")','payload persisted before send')
        self.js('citizen', """
            document.querySelector('[data-sync-token]').value = token;
            const realFetch = window.fetch;
            window.fetch = async (url, options) => {
                const response = await realFetch(url, options);
                if (!String(url).endsWith('/sync/events')) return response;
                window.committed = response.ok;
                throw new TypeError('Committed response lost');
            };
            return true;
        """, token=self.setup['bearer'])
        (self.root/'browser-clock').write_text('2')
        self.click('citizen','[data-sync-send]')
        self.until('citizen','window.committed && '+status+'.includes("belum diketahui")','commit with dropped response')
        self.api('staff',f'kiosk-sessions/{ctx["context_id"]}/handover',{'reason':'SESSION_LOST'})
        self.js('citizen',"window.dispatchEvent(new Event('online')); return true;")
        self.until('citizen',status+'.includes("tanpa konfirmasi pengiriman")','handover discards local payload independently')
        assert not self.js('citizen', storage, replacement=None).get('events')
        self.click('citizen','[data-screening-logout] button')
        self.until('citizen','location.pathname === "/warga/login"','logout ends previous history proof')
        self.login('citizen','0000000000000001')
        self.api('citizen',f'visits/{active}/sync?event='+event['event_id'],status=403)
        self.reauthenticate()
        self.go('citizen', page)
        self.click('citizen','button[type=submit]',{'sync-receipt-id':event['event_id']},'[data-sync-receipt-form]')
        receipt = 'document.querySelector("[data-sync-receipt-result]").textContent'
        self.until('citizen',receipt+'.includes("SEHATI SYNCED")',
                   'exact committed acknowledgement recovered after reauthentication')
        first = self.api('citizen',f'visits/{active}/sync?event='+event['event_id'])['acknowledgement']
        assert first['original_at'] != first['received_at']
        text = self.js('citizen','return document.querySelector("[data-sync-receipt-result]").textContent;')
        assert first['original_at'] in text and first['received_at'] in text
        self.capture('exact-receipt')
        self.click('citizen','button[type=submit]',{'sync-receipt-id':str(uuid.uuid4())},'[data-sync-receipt-form]')
        self.until('citizen',receipt+'.includes("Tidak ada konfirmasi")','absent event has no acknowledgement')

    def run(self):
        if self.tag == 'F7-LIFECYCLE-CORRECTIONS':
            self.f7_lifecycle_corrections()
            print(self.tag + ' controls · ' + ', '.join(dict.fromkeys(self.steps)), flush=True)
            return
        if self.tag == 'F7-HISTORY-SYNC-RME':
            self.f7_history_sync()
            print(self.tag + ' controls · ' + ', '.join(dict.fromkeys(self.steps)), flush=True)
            return
        if self.tag in ('F6-P05-P07','F6-RX-CORRECTION'):
            self.doctor_workflow()
            print(self.tag + ' controls · ' + ', '.join(dict.fromkeys(self.steps)), flush=True)
            return
        if self.tag == 'P04-P06':
            self.booking_telemedicine()
            print(self.tag + ' controls · ' + ', '.join(dict.fromkeys(self.steps)), flush=True)
            return
        if self.tag == 'F51-AVAILABILITY':
            self.availability()
            print(self.tag + ' controls · ' + ', '.join(dict.fromkeys(self.steps)), flush=True)
            return
        super().run()
        if self.tag == 'P01':
            self.verify_session_transition()
        if self.tag == 'P02-ORIGINAL':
            self.capture('age-unknown')
        print(self.tag + ' controls · ' + ', '.join(dict.fromkeys(self.steps)), flush=True)


def main():
    evidence = Path(sys.argv[1]).resolve()
    scenarios = sys.argv[2:] or ['P01','P02-ORIGINAL','P02-ADULT-GREEN','P02-ADULT-YELLOW',
                                 'P02-ADULT-INCOMPLETE','P03-EARLY','P03-MEASUREMENT']
    root = prepare()
    env = dict(os.environ)
    env.update({e.attrib['name']:e.attrib['value'] for e in XML.parse(root/'phpunit.xml').findall('php/env')})
    env['APP_KEY'] = 'base64:' + base64.b64encode(os.urandom(32)).decode()
    try:
        shutil.copytree(evidence/'build', root/'public/build', dirs_exist_ok=True)
        for tag in scenarios:
            (root/'browser-clock').unlink(missing_ok=True)
            subprocess.run(['php','tests/Browser/environment.php','seed'],cwd=root,env=env,check=True)
            assert (root/'browser-state.json').is_file(), 'Guarded browser fixture setup failed'
            host = None
            try:
                setup = json.loads((root/'browser-state.json').read_text())
                host = (Scenario if env.get('SEHATI_BROWSER_API_ONLY') == '1' else UiScenario)(root,evidence/'webkit',tag,env,setup)
                host.run()
                print(tag + ' PASS · ' + host.coverage + ' · WebKit and PostgreSQL', flush=True)
            finally:
                if host:
                    host.close()
                subprocess.run(['php','tests/Browser/environment.php','clean'],cwd=root,env=env,check=True)
    finally:
        if not (root/'browser-state.json').exists():
            shutil.rmtree(root)


if __name__ == '__main__':
    main()
