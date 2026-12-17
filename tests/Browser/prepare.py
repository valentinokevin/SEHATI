"""Prepare a private copy for browser verification. No runtime catalog override is registered."""
import hashlib
import json
import os
from pathlib import Path
import shutil
import subprocess
import sys
import tempfile

ROOT = Path(__file__).resolve().parents[2]


def blob(data):
    return hashlib.sha1(f'blob {len(data)}\0'.encode() + data).hexdigest()


def prepare():
    subprocess.run(['php', str(ROOT / 'tests/Browser/environment.php'), 'check'], cwd=ROOT, check=True)
    target = Path(tempfile.mkdtemp(prefix='sehati-f42-browser-'))
    try:
        for directory in ['app', 'bootstrap', 'config', 'database', 'public', 'resources', 'routes', 'vendor']:
            shutil.copytree(ROOT / directory, target / directory)
        (target / 'storage/framework/views').mkdir(parents=True, mode=0o700)
        (target / 'storage/framework/sessions').mkdir()
        (target / 'storage/framework/cache').mkdir()
        (target / 'storage/logs').mkdir()
        shutil.copytree(ROOT / 'tests/Browser', target / 'tests/Browser')
        for name in ['composer.json', 'phpunit.xml', '.env.testing']:
            shutil.copyfile(ROOT / name, target / name)
            (target / name).chmod(0o600)

        fixture = json.loads((ROOT / 'tests/Browser/fixtures/p02-adult.json').read_text())
        subject = fixture['subject_ref']
        identity = fixture['identity']
        nik = identity['synthetic_identity']
        alias = fixture['account_alias']
        key = fixture['fixture_id']
        assert len(nik) == 16 and nik.startswith('0000009') and identity['birth_date'] == '1996-01-15'

        def edit(name, before, after):
            path = target / name
            original = path.read_text()
            assert original.count(before) == 1, name
            path.write_text(original.replace(before, after))

        def add_row(name, row):
            path = target / 'database/fixtures/identity_v1' / name
            data = json.loads(path.read_text())
            assert subject not in {r.get('subject_ref') for r in data['rows']}
            assert nik not in path.read_text()
            data['rows'].append(row)
            path.write_text(json.dumps(data, indent=4) + '\n')

        add_row('authorization.json', {'subject_ref': subject, 'synthetic_identity': nik, 'mode': 'WARGA_SELF',
                'account_alias': alias, 'relationship': None, 'child_identity': None, 'guardian_subject_ref': None})
        add_row('dukcapil_reference.json', {'subject_ref': subject, 'identity': identity})
        add_row('ocr_cases.json', {'case_key': key, 'subject_ref': subject, 'method': 'MOCK_OCR', 'extracted': identity})
        add_row('provider_behavior.json', {'case_key': key, 'behavior': 'LOOKUP'})
        edit('app/Services/Auth/SyntheticNik.php', "'P03'=>'0000000000000003',",
             f"'P03'=>'0000000000000003',\n        '{subject}'=>'{nik}',")
        edit('app/Integrations/Identity/IdentityData.php', "'0000000000000099'], true",
             f"'0000000000000099','{nik}'], true")
        edit('app/Integrations/Identity/AuthorizationRegistry.php', "        'A01' =>",
             f"        '{subject}' => ['{nik}', 'WARGA_SELF', '{alias}', null],\n        'A01' =>")
        source = target / 'database/fixtures/scenarios.json'
        data = json.loads(source.read_text())
        data['fixtures'].append({**data['fixtures'][1], 'key': subject, 'name': identity['name']})
        old = blob(source.read_bytes())
        source.write_text(json.dumps(data, indent=2) + '\n')
        edit('database/seeders/ScenarioFixtureSeeder.php', old, blob(source.read_bytes()))
        edit('database/seeders/ScenarioFixtureSeeder.php', "['P01','P02','P03']) throw",
             f"['P01','P02','P03','{subject}']) throw")
        edit('database/seeders/ScenarioFixtureSeeder.php', "['P01','P02','P03']\n",
             f"['P01','P02','P03','{subject}']\n")
        manifest = target / 'database/fixtures/scenario_seed_manifest.json'
        data = json.loads(manifest.read_text())
        data['scenarios'][subject] = {'patient_id': fixture['patient_id'], 'email': alias}
        old = blob(manifest.read_bytes())
        manifest.write_text(json.dumps(data, indent=2) + '\n')
        edit('database/seeders/SyntheticLoginIdentity.php', old, blob(manifest.read_bytes()))
        assert (target / 'app/Services/EWS/RuleCatalog.php').read_bytes() == (ROOT / 'app/Services/EWS/RuleCatalog.php').read_bytes()
        assert stat_private(target)
        return target
    except BaseException:
        shutil.rmtree(target)
        raise


def stat_private(path):
    return path.stat().st_mode & 0o077 == 0 and path.stat().st_uid == os.getuid()


if __name__ == '__main__':
    assert len(sys.argv) == 1
    print(prepare())
