<?php

declare(strict_types=1);
namespace Tests\Feature;

use App\Models\{Appointment, AssistanceRequest, AuditLog, Consent, ConsultationRecord, Device, DoctorAvailabilitySlot, DoctorProfile, DoctorReview, EwsAssessment, EwsFinding, IdentityVerification, KaderAssignment, Kiosk, KioskServiceDay, KioskSession, Measurement, PatientGuardian, PatientHealthProfile, PatientProfile, Prescription, PrescriptionItem, Referral, SynchronizationRecord, User, Visit, VisitSymptom};
use Database\Seeders\{ScenarioFixtureSeeder, SeedSafety};
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;
use Tests\TestCase;

/** PostgreSQL structural and behavioral acceptance only. No clinical/authorization claims. */
final class DatabaseIntegrityTest extends TestCase
{
    private Connection $db;
    private array $contract;
    private bool $started = false;

    protected function setUp(): void
    {
        parent::setUp();
        $this->db = SeedSafety::testing();
        $this->contract = json_decode(file_get_contents(database_path('fixtures/database_schema_contract.json')), true, 512, JSON_THROW_ON_ERROR);
        $this->assertCount(33, $this->contract['tables']);
        $this->assertSame(0, $this->db->transactionLevel());
        $this->db->beginTransaction();
        $this->started = true;
        $lock = $this->db->selectOne('SELECT pg_try_advisory_xact_lock(613120261224) AS acquired');
        $this->assertTrue((bool) $lock->acquired, 'Another integrity test is active');
        foreach (array_keys($this->contract['tables']) as $table) {
            $this->assertSame(0, $this->db->table($table)->count(), 'Nonempty test table: '.$table);
        }
    }

    protected function tearDown(): void
    {
        try {
            if ($this->started) {
                $this->db->rollBack(0);
                foreach (array_keys($this->contract['tables']) as $table) {
                    $this->assertSame(0, $this->db->table($table)->count(), 'Residual test data: '.$table);
                }
            }
        } finally { parent::tearDown(); }
    }

    private function make(string $class, array $attrs): Model
    {
        $record = new $class();
        $record->forceFill($attrs);
        $this->assertTrue($record->save());
        return $record->refresh();
    }

    /** Reuse the F1.2.2 passing synthetic graph; all writes are inside the outer transaction. */
    private function graph(): array
    {
        $t = '2026-12-11T06:00:00+00:00';
        $slot = '2026-12-14T13:00:00+07:00';
        $end = '2026-12-14T13:30:00+07:00';
        $hash = hash('sha256', 'synthetic-model-test');
        $w = $this->make(User::class, ['name'=>'Test Warga','email'=>'model-w@example.test','password'=>'SyntheticTestPassword123','role'=>'WARGA']);
        $k = $this->make(User::class, ['name'=>'Test Kader','email'=>'model-k@example.test','password'=>'SyntheticTestPassword123','role'=>'KADER']);
        $d = $this->make(User::class, ['name'=>'Test Dokter','email'=>'model-d@example.test','password'=>'SyntheticTestPassword123','role'=>'DOKTER']);
        $doctor = $this->make(DoctorProfile::class, ['user_id'=>$d->id,'professional_title'=>'Demo']);
        $patient = $this->make(PatientProfile::class, ['user_id'=>$w->id,'name'=>'Synthetic Adult','sex'=>'F','birth_date'=>'1990-01-01','synthetic_identity'=>'SYNTHETIC-MODEL-001']);
        $child = $this->make(PatientProfile::class, ['name'=>'Synthetic Child','sex'=>'M','birth_date'=>'2020-01-01']);
        $kiosk = $this->make(Kiosk::class, ['code'=>'MODEL-K01','name'=>'Synthetic Kiosk','location'=>'Demo','status'=>'ACTIVE','connectivity'=>'ONLINE','connectivity_observed_at'=>'2026-12-11T13:00:00+07:00']);
        $assignment = $this->make(KaderAssignment::class, ['user_id'=>$k->id,'kiosk_id'=>$kiosk->id]);
        $device = $this->make(Device::class, ['kiosk_id'=>$kiosk->id,'code'=>'MODEL-D01','device_type'=>'PULSE_OXIMETER','status'=>'READY']);
        $health = $this->make(PatientHealthProfile::class, ['patient_profile_id'=>$patient->id,'recorded_by_user_id'=>$k->id,'version'=>1,'conditions'=>[],'allergies'=>null,'is_pregnant'=>false,'oxygen_target_min'=>'95.00','oxygen_target_max'=>'100.00','recorded_at'=>$t]);
        $day = $this->make(KioskServiceDay::class, ['kiosk_id'=>$kiosk->id,'service_date'=>'2026-12-14','screening_enabled'=>true,'consultation_enabled'=>true]);
        // A second date for the same kiosk must never satisfy the appointment's calendar lookup.
        $otherDay = $this->make(KioskServiceDay::class, ['kiosk_id'=>$kiosk->id,'service_date'=>'2026-12-15','screening_enabled'=>true]);
        $availability = $this->make(DoctorAvailabilitySlot::class, ['doctor_user_id'=>$doctor->user_id,'start_at'=>$slot,'end_at'=>$end,'is_available'=>true]);
        $visit = $this->make(Visit::class, ['patient_profile_id'=>$patient->id,'kiosk_id'=>$kiosk->id,'doctor_user_id'=>$doctor->user_id,'patient_health_profile_id'=>$health->id,'screening_plan'=>(object)['parameters'=>['spo2']]]);
        $otherVisit = $this->make(Visit::class, ['patient_profile_id'=>$child->id,'kiosk_id'=>$kiosk->id]);
        $session = $this->make(KioskSession::class, ['kiosk_id'=>$kiosk->id,'opened_by_user_id'=>$k->id,'closed_by_user_id'=>$k->id,'patient_profile_id'=>$patient->id,'visit_id'=>$visit->id,'kind'=>'SCREENING','opened_at'=>$t,'closed_at'=>'2026-12-11T06:20:00+00:00','close_reason'=>'COMPLETED']);
        $consent = $this->make(Consent::class, ['kiosk_session_id'=>$session->id,'actor_user_id'=>$k->id,'consenter_user_id'=>$w->id,'consenter_capacity'=>'SELF','patient_profile_id'=>$patient->id,'purpose'=>'IDENTITY','policy_version'=>'demo-1','accepted'=>true,'decided_at'=>$t]);
        $verification = $this->make(IdentityVerification::class, ['patient_profile_id'=>$patient->id,'actor_user_id'=>$w->id,'kiosk_session_id'=>$session->id,'consent_id'=>$consent->id,'fixture_key'=>'TEST-FIXTURE','method'=>'MOCK_OCR','status'=>'VERIFIED','outcome_code'=>'SUCCESS','verified_at'=>$t,'created_at'=>$t,'expires_at'=>'2026-12-11T06:15:00+00:00']);
        $guardianSession = $this->make(KioskSession::class, ['kiosk_id'=>$kiosk->id,'opened_by_user_id'=>$k->id,'closed_by_user_id'=>$k->id,'patient_profile_id'=>$child->id,'kind'=>'SCREENING','opened_at'=>$t,'closed_at'=>'2026-12-11T06:20:00+00:00','close_reason'=>'COMPLETED']);
        $guardianConsent = $this->make(Consent::class, ['kiosk_session_id'=>$guardianSession->id,'actor_user_id'=>$k->id,'consenter_user_id'=>$w->id,'consenter_capacity'=>'GUARDIAN','patient_profile_id'=>$child->id,'purpose'=>'GUARDIAN','policy_version'=>'demo-1','accepted'=>true,'decided_at'=>$t]);
        $guardian = $this->make(PatientGuardian::class, ['patient_profile_id'=>$child->id,'guardian_user_id'=>$w->id,'verified_by_user_id'=>$k->id,'consent_id'=>$guardianConsent->id,'relationship'=>'Parent','verified_at'=>$t]);
        $screeningConsent = $this->make(Consent::class, ['kiosk_session_id'=>$session->id,'actor_user_id'=>$k->id,'consenter_user_id'=>$w->id,'consenter_capacity'=>'SELF','patient_profile_id'=>$patient->id,'visit_id'=>$visit->id,'purpose'=>'SCREENING','policy_version'=>'demo-1','accepted'=>true,'decided_at'=>$t]);
        $symptom = $this->make(VisitSymptom::class, ['visit_id'=>$visit->id,'recorded_by_user_id'=>$k->id,'revision'=>1,'symptoms'=>(object)[],'danger_signs'=>(object)['demo'=>false],'observed_at'=>$t]);
        $m1 = $this->make(Measurement::class, ['visit_id'=>$visit->id,'device_id'=>$device->id,'parameter'=>'spo2','unit'=>'%','source'=>'SIMULATED','method'=>'demo','quality'=>'RETRY_REQUIRED','error_reason'=>'synthetic retry','measured_at'=>$t,'payload_hash'=>$hash]);
        $attempt = new class extends Model {
            protected $table = 'measurement_retry_attempts';
            public $incrementing = false;
            public $timestamps = false;
        };
        $attempt->forceFill(['id' => (string) Str::uuid(), 'visit_id' => $visit->id, 'device_id' => $device->id,
            'requested_by_user_id' => $w->id, 'measurement_group' => 'PULSE_OXIMETER', 'attempt_number' => 0,
            'started_at' => $t, 'deadline_at' => '2026-12-11T06:00:30+00:00'])->save();
        $eventId = (string) Str::uuid();
        $m2 = $this->make(Measurement::class, ['id'=>$eventId,'visit_id'=>$visit->id,'device_id'=>$device->id,'recorded_by_user_id'=>$k->id,'prior_event_id'=>$m1->id,'parameter'=>'spo2','value'=>'96.0000','unit'=>'%','source'=>'SIMULATED','method'=>'demo','quality'=>'VALID','measured_at'=>$t,'payload_hash'=>hash('sha256','retry')]);
        $assessment = $this->make(EwsAssessment::class, ['visit_id'=>$visit->id,'revision'=>1,'rule_version'=>'1.0-demo','completeness'=>'INCOMPLETE','evaluation_status'=>'PARTIAL','input_snapshot'=>(object)['rule_evaluations'=>[]],'missing_data'=>['temperature'],'assessed_at'=>$t]);
        $assessment2 = $this->make(EwsAssessment::class, ['visit_id'=>$visit->id,'revision'=>2,'rule_version'=>'1.0-demo','completeness'=>'INCOMPLETE','evaluation_status'=>'PARTIAL','level'=>'YELLOW','input_snapshot'=>(object)[],'missing_data'=>['temperature'],'assessed_at'=>$t]);
        $finding = $this->make(EwsFinding::class, ['ews_assessment_id'=>$assessment2->id,'rule_code'=>'MODEL-TEST','level'=>'YELLOW','evidence_snapshot'=>(object)[],'message'=>'Synthetic persistence test only']);
        $resolvedHelp = $this->make(AssistanceRequest::class, ['kiosk_id'=>$kiosk->id,'kiosk_session_id'=>$session->id,'visit_id'=>$visit->id,'requested_by_user_id'=>$w->id,'acknowledged_by_user_id'=>$k->id,'resolved_by_user_id'=>$k->id,'reason'=>'Synthetic test','status'=>'RESOLVED','requested_at'=>$t,'received_at'=>$t,'acknowledged_at'=>$t,'resolved_at'=>$t,'resolution_note'=>'Synthetic test','payload_hash'=>$hash]);
        $preHelp = $this->make(AssistanceRequest::class, ['kiosk_id'=>$kiosk->id,'reason'=>'Synthetic before identification','requested_at'=>$t,'payload_hash'=>hash('sha256','pre-visit')]);
        $booking = $this->make(Appointment::class, ['visit_id'=>$visit->id,'patient_profile_id'=>$patient->id,'kiosk_id'=>$kiosk->id,'doctor_user_id'=>$doctor->user_id,'availability_slot_id'=>$availability->id,'service_date'=>'2026-12-14','booked_by_user_id'=>$w->id,'start_at'=>$slot,'end_at'=>$end,'booked_at'=>$t,'status'=>'IN_PROGRESS','joined_at'=>$slot]);
        $activeSession = $this->make(KioskSession::class, ['kiosk_id'=>$kiosk->id,'opened_by_user_id'=>$w->id,'patient_profile_id'=>$patient->id,'visit_id'=>$visit->id,'appointment_id'=>$booking->id,'kind'=>'CONSULTATION','opened_at'=>$slot]);
        $consultation = $this->make(ConsultationRecord::class, ['appointment_id'=>$booking->id,'doctor_user_id'=>$doctor->user_id,'revision'=>1,'notes'=>'Synthetic test','recorded_at'=>$slot]);
        $review = $this->make(DoctorReview::class, ['visit_id'=>$visit->id,'doctor_user_id'=>$doctor->user_id,'revision'=>1,'status'=>'COMPLETED','instructions'=>'Synthetic test only','started_at'=>$t,'completed_at'=>$t]);
        $review2 = $this->make(DoctorReview::class, ['visit_id'=>$visit->id,'doctor_user_id'=>$doctor->user_id,'prior_review_id'=>$review->id,'revision'=>2,'revision_reason'=>'Synthetic correction']);
        $rx = $this->make(Prescription::class, ['visit_id'=>$visit->id,'doctor_review_id'=>$review->id,'doctor_user_id'=>$doctor->user_id,'version'=>1,'status'=>'ISSUED','issued_at'=>$t]);
        $item = $this->make(PrescriptionItem::class, ['prescription_id'=>$rx->id,'line_number'=>1,'medication_name'=>'TEST ITEM — NOT A MEDICATION','dosage_text'=>'Not for use']);
        $rx2 = $this->make(Prescription::class, ['visit_id'=>$visit->id,'doctor_review_id'=>$review->id,'doctor_user_id'=>$doctor->user_id,'prior_prescription_id'=>$rx->id,'version'=>2,'revision_reason'=>'Synthetic correction']);
        $referral = $this->make(Referral::class, ['visit_id'=>$visit->id,'doctor_user_id'=>$doctor->user_id,'doctor_review_id'=>$review->id,'facility_name'=>'Synthetic facility','reason'=>'Synthetic test','referred_at'=>$t]);
        $sync = $this->make(SynchronizationRecord::class, ['visit_id'=>$visit->id,'device_id'=>$device->id,'event_type'=>'measurement','payload_version'=>'1','target_type'=>'measurement','target_id'=>$m2->id,'payload_hash'=>$hash,'original_at'=>$t]);
        $humanAudit = $this->make(AuditLog::class, ['actor_type'=>'HUMAN','actor_user_id'=>$k->id,'action'=>'model.test','resource_type'=>'visit','resource_id'=>$visit->id,'correlation_id'=>(string) Str::uuid(),'metadata'=>(object)['simulated'=>true]]);
        $deviceAudit = $this->make(AuditLog::class, ['actor_type'=>'DEVICE','actor_device_id'=>$device->id,'action'=>'model.test','resource_type'=>'measurement','resource_id'=>$m2->id,'correlation_id'=>(string) Str::uuid()]);


        $this->db->table('password_reset_tokens')->insert(['email'=>'integrity@example.test','token'=>'synthetic-inert']);
        $this->db->table('sessions')->insert(['id'=>'integrity-session','payload'=>'synthetic-inert','last_activity'=>0]);
        $this->db->table('cache')->insert(['key'=>'integrity-cache','value'=>'synthetic','expiration'=>0]);
        $this->db->table('cache_locks')->insert(['key'=>'integrity-lock','owner'=>'synthetic','expiration'=>0]);
        $this->db->table('personal_access_tokens')->insert(['tokenable_type'=>Device::class,'tokenable_id'=>$device->id,'name'=>'inert-test-hash','token'=>hash('sha256','synthetic-inert-no-token-issued')]);
        return compact('w', 'k', 'd', 'doctor', 'patient', 'child', 'kiosk', 'assignment', 'device', 'health', 'day', 'otherDay', 'availability', 'visit', 'otherVisit', 'session', 'consent', 'verification', 'guardianSession', 'guardianConsent', 'guardian', 'screeningConsent', 'symptom', 'm1', 'm2', 'attempt', 'assessment', 'assessment2', 'finding', 'resolvedHelp', 'preHelp', 'booking', 'activeSession', 'consultation', 'review', 'review2', 'rx', 'item', 'rx2', 'referral', 'sync', 'humanAudit', 'deviceAudit');
    }

    private function row(Model $m): array
    {
        return (array) $this->db->table($m->getTable())->where($m->getKeyName(), $m->getKey())->first();
    }

    private function change(Model $m, array $delta): int
    {
        return $this->db->table($m->getTable())->where($m->getKeyName(), $m->getKey())->update($delta);
    }

    /** Clone with a new PK; no Eloquent mutation hooks or validation can mask SQL enforcement. */
    private function duplicate(Model $m, array $delta = []): bool
    {
        $row = $this->row($m);
        unset($row[$m->getKeyName()]);
        if (!$m->getIncrementing()) $row[$m->getKeyName()] = (string) Str::uuid();
        return $this->db->table($m->getTable())->insert(array_replace($row, $delta));
    }

    /** Expected failures must be PostgreSQL errors, not application exceptions. Roll back a savepoint every time. */
    private function rejects(string $state, ?string $constraint, callable $operation, string $label): void
    {
        $level = $this->db->transactionLevel();
        $this->db->beginTransaction();
        $error = null;
        try { $operation(); }
        catch (QueryException $e) { $error = $e; }
        finally { $this->db->rollBack($level); }
        $this->assertInstanceOf(QueryException::class, $error, $label.': expected SQL rejection');
        $this->assertSame($state, (string) ($error->errorInfo[0] ?? ''), $label.': wrong SQLSTATE');
        if ($constraint !== null) {
            // First diagnostic line contains the name; do not match the SQL or a value from DETAIL.
            $diagnostic = explode("\n", (string) ($error->errorInfo[2] ?? ''))[0];
            $this->assertStringContainsString('"'.$constraint.'"', $diagnostic, $label.': wrong named constraint');
        }
        $this->assertSame($level, $this->db->transactionLevel(), $label.': savepoint level');
        $this->assertSame(1, (int) $this->db->selectOne('SELECT 1 AS ok')->ok, $label.': connection must remain usable');
    }

    public function test_catalog_matches_approved_schema_and_named_constraint_keys(): void
    {
        $tables = $this->contract['tables'];
        $actual = $this->db->select("SELECT tablename FROM pg_tables WHERE schemaname='public'");
        $this->assertEqualsCanonicalizing([...array_keys($tables), 'migrations'], array_column($actual, 'tablename'));
        $this->assertSame($this->contract['migrations'], $this->db->table('migrations')->orderBy('id')->pluck('migration')->all());
        $count = 0;
        foreach ($tables as $table => $s) {
            $rows = $this->db->select("SELECT a.attname AS name, format_type(a.atttypid,a.atttypmod) AS type, a.attnotnull AS required, pg_get_expr(d.adbin,d.adrelid) AS default_expr FROM pg_attribute a JOIN pg_class c ON c.oid=a.attrelid JOIN pg_namespace n ON n.oid=c.relnamespace LEFT JOIN pg_attrdef d ON d.adrelid=a.attrelid AND d.adnum=a.attnum WHERE n.nspname='public' AND c.relname=? AND a.attnum>0 AND NOT a.attisdropped", [$table]);
            $actual = array_column($rows, null, 'name');
            $this->assertEqualsCanonicalizing(array_column($s['columns'],'name'), array_keys($actual), $table);
            foreach ($s['columns'] as $column) {
                $r = $actual[$column['name']];
                $label = $table.'.'.$column['name'];
                $this->assertSame($column['type'], str_replace(['character varying','timestamp(0) without time zone','timestamp(0) with time zone'],['varchar','timestamp(0)','timestamptz(0)'],$r->type), $label);
                $this->assertSame($column['nullable']==='N', (bool) $r->required, $label);
                $expected = $column['default'];
                $expr = $r->default_expr;
                if ($expected === '—') $this->assertNull($expr, $label);
                elseif ($expected === 'identity/sequence') $this->assertStringStartsWith('nextval(', (string) $expr, $label);
                elseif ($expected === 'CURRENT_TIMESTAMP') $this->assertSame('CURRENT_TIMESTAMP', $expr, $label);
                else {
                    $normalized = preg_replace('/::[a-z][a-z0-9_ ]*(?:\(\d+\))?$/i', '', (string) $expr);
                    $this->assertSame($expected, trim($normalized, "'"), $label);
                }
                $count++;
            }
            $pk = $this->db->select("SELECT a.attname AS name FROM pg_constraint p JOIN pg_class c ON c.oid=p.conrelid JOIN pg_namespace n ON n.oid=c.relnamespace JOIN pg_attribute a ON a.attrelid=c.oid AND a.attnum=ANY(p.conkey) WHERE n.nspname='public' AND c.relname=? AND p.contype='p'", [$table]);
            $this->assertSame([$s['pk']], array_column($pk,'name'), $table);
        }
        $this->assertSame(367,$count);
        $this->assertCount(209, $this->contract['constraints']);
        $this->assertCount(12,$this->contract['baseline_constraints']);
        foreach ($this->contract['constraints'] + $this->contract['baseline_constraints'] as $name => $expected) {
            $r = $this->db->selectOne("SELECT p.contype AS kind,p.convalidated AS validated,p.condeferrable AS deferrable,p.confdeltype AS del,p.confupdtype AS upd, parent.relname AS parent, pn.nspname AS parent_schema, to_json(ARRAY(SELECT a.attname FROM unnest(p.conkey) WITH ORDINALITY k(num,ord) JOIN pg_attribute a ON a.attrelid=p.conrelid AND a.attnum=k.num ORDER BY k.ord))::text AS cols, to_json(ARRAY(SELECT a.attname FROM unnest(p.confkey) WITH ORDINALITY k(num,ord) JOIN pg_attribute a ON a.attrelid=p.confrelid AND a.attnum=k.num ORDER BY k.ord))::text AS parent_cols FROM pg_constraint p JOIN pg_class c ON c.oid=p.conrelid JOIN pg_namespace n ON n.oid=c.relnamespace LEFT JOIN pg_class parent ON parent.oid=p.confrelid LEFT JOIN pg_namespace pn ON pn.oid=parent.relnamespace WHERE n.nspname='public' AND c.relname=? AND p.conname=?", [$expected['table'],$name]);
            $this->assertNotNull($r,$name);
            $this->assertSame($expected['kind'],$r->kind,$name);
            $this->assertTrue((bool)$r->validated,$name);
            $this->assertFalse((bool)$r->deferrable,$name);
            if (isset($expected['columns'])) $this->assertSame($expected['columns'],json_decode($r->cols,true),$name);
            if ($expected['kind']==='f') {
                $this->assertSame('public',$r->parent_schema,$name);
                $this->assertSame($expected['parent'],$r->parent,$name);
                $this->assertSame($expected['parent_columns'],json_decode($r->parent_cols,true),$name);
                $this->assertSame('r',$r->del,$name);
                $this->assertSame('a',$r->upd,$name);
            }
        }
        $this->assertCount(79,$this->contract['indexes']);
        foreach ($this->contract['indexes'] as $name=>$expected) {
            $r=$this->db->selectOne("SELECT i.indisunique AS unique_flag,i.indisvalid AS valid,i.indisready AS ready,pg_get_expr(i.indpred,i.indrelid) AS predicate,to_json(ARRAY(SELECT a.attname FROM unnest(i.indkey) WITH ORDINALITY k(num,ord) JOIN pg_attribute a ON a.attrelid=i.indrelid AND a.attnum=k.num ORDER BY k.ord))::text AS cols FROM pg_index i JOIN pg_class ix ON ix.oid=i.indexrelid JOIN pg_class c ON c.oid=i.indrelid JOIN pg_namespace n ON n.oid=c.relnamespace WHERE n.nspname='public' AND c.relname=? AND ix.relname=?",[$expected['table'],$name]);
            $this->assertNotNull($r,$name);
            $this->assertSame($expected['unique'],(bool)$r->unique_flag,$name);
            $this->assertTrue((bool)$r->valid && (bool)$r->ready,$name);
            $this->assertSame($expected['columns'],json_decode($r->cols,true),$name);
            $this->assertSame($expected['predicate']!==null,$r->predicate!==null,$name);
        }
    }

    public function test_positive_graph_and_all_required_column_rejections(): void
    {
        $this->graph();
        $count=0;
        foreach ($this->contract['tables'] as $table=>$s) {
            $row=$this->db->table($table)->first();
            $this->assertNotNull($row,$table.': positive insert');
            foreach ($s['columns'] as $column) {
                if ($column['nullable']!=='N') continue;
                $field=$column['name']; $pk=$s['pk'];
                $this->rejects('23502',$field,fn()=>$this->db->table($table)->where($pk,$row->$pk)->update([$field=>null]),$table.'.'.$field);
                $count++;
            }
        }
        $this->assertSame(237,$count);
    }

    public function test_each_of_112_check_constraints_rejects_targeted_invalid_row(): void
    {
        $g=$this->graph();
        $cases=json_decode(file_get_contents(database_path('fixtures/database_constraint_cases.json')),true,512,JSON_THROW_ON_ERROR);
        $names=array_keys(array_filter($this->contract['constraints'],fn($c)=>$c['kind']==='c'));
        $this->assertCount(120,$cases);
        $this->assertEqualsCanonicalizing($names,array_keys($cases));
        foreach ($cases as $name=>$case) {
            $m=$g[$case['record']];
            $this->assertSame($this->contract['constraints'][$name]['table'],$m->getTable(),$name);
            $delta=$case['changes'];
            foreach ($delta as $key=>$value) if (is_array($value)) $delta[$key]=$g[$value['ref']]->getAttribute($value['key']);
            $this->rejects('23514',$name,fn()=>$this->change($m,$delta),$name);
        }
        // Synthetic persisted shape only; these are not outputs of an implemented EWS engine.
        $this->assertTrue($this->duplicate($g['assessment'],['revision'=>3,'level'=>'RED']));
        $this->assertTrue($this->duplicate($g['assessment'],['revision'=>4,'level'=>'GREEN','completeness'=>'COMPLETE','evaluation_status'=>'EVALUATED','missing_data'=>'[]']));
    }

    /** Additional valid parent rows used to isolate composite and resource conflicts. */
    private function alternatives(array $g): array
    {
        $d2=$this->make(User::class,['name'=>'Synthetic Other Doctor','email'=>'integrity-d2@example.test','password'=>Str::random(32),'role'=>'DOKTER']);
        $doctor2=$this->make(DoctorProfile::class,['user_id'=>$d2->id,'professional_title'=>'Demo']);
        $kiosk2=$this->make(Kiosk::class,['code'=>'INTEGRITY-K02','name'=>'Synthetic second kiosk','location'=>'Demo']);
        $kioskNoDay=$this->make(Kiosk::class,['code'=>'INTEGRITY-K03','name'=>'Synthetic kiosk without calendar','location'=>'Demo']);
        $day2=$this->make(KioskServiceDay::class,['kiosk_id'=>$kiosk2->id,'service_date'=>'2026-12-14','screening_enabled'=>true,'consultation_enabled'=>true]);
        $slot2=$this->make(DoctorAvailabilitySlot::class,['doctor_user_id'=>$doctor2->user_id,'start_at'=>'2026-12-14T13:00:00+07:00','end_at'=>'2026-12-14T13:30:00+07:00','is_available'=>true]);
        $otherReview=$this->make(DoctorReview::class,['visit_id'=>$g['otherVisit']->id,'doctor_user_id'=>$g['doctor']->user_id,'revision'=>1]);
        $otherRx=$this->make(Prescription::class,['visit_id'=>$g['otherVisit']->id,'doctor_review_id'=>$otherReview->id,'doctor_user_id'=>$g['doctor']->user_id,'version'=>1]);
        return compact('doctor2','kiosk2','kioskNoDay','day2','slot2','otherReview','otherRx');
    }

    public function test_composite_foreign_keys_reject_mismatched_existing_parents(): void
    {
        $g=$this->graph(); $a=$this->alternatives($g);
        $cases=[
            ['fk_visits_05','otherVisit',['patient_health_profile_id'=>$g['health']->id]],
            ['fk_appointments_01','booking',['patient_profile_id'=>$g['child']->id]],
            ['fk_appointments_05','booking',['availability_slot_id'=>$a['slot2']->id]],
            ['fk_appointments_06','booking',['kiosk_id'=>$a['kioskNoDay']->id]],
            ['fk_measurements_04','m2',['parameter'=>'pulse']],
            ['fk_measurement_retry_attempt','m2',['visit_id'=>$g['otherVisit']->id,'prior_event_id'=>null,'retry_attempt_id'=>$g['attempt']->id]],
            ['fk_doctor_reviews_03','review2',['prior_review_id'=>$a['otherReview']->id]],
            ['fk_prescriptions_02','rx',['doctor_review_id'=>$a['otherReview']->id]],
            ['fk_prescriptions_04','rx2',['prior_prescription_id'=>$a['otherRx']->id]],
            ['fk_referrals_03','referral',['doctor_review_id'=>$a['otherReview']->id]],
        ];
        $expected=array_keys(array_filter($this->contract['constraints'],fn($c)=>$c['kind']==='f' && count($c['columns'])>1));
        $this->assertEqualsCanonicalizing($expected,array_column($cases,0));
        foreach ($cases as [$name,$record,$delta]) {
            $this->rejects('23503',$name,fn()=>$this->change($g[$record],$delta),$name);
        }
    }

    public function test_single_foreign_keys_and_restrictive_deletion(): void
    {
        $g=$this->graph();
        $badInt=9000000000000000000; $badUuid='00000000-0000-4000-8000-000000000001';
        // Only isolate keys where another overlapping FK cannot report first. Other keys are catalog-verified.
        $cases=[
            ['patient_profiles_user_id_foreign','child',['user_id'=>$badInt]],
            ['kader_assignments_user_id_foreign','assignment',['user_id'=>$badInt]],
            ['kader_assignments_kiosk_id_foreign','assignment',['kiosk_id'=>$badInt]],
            ['visits_patient_profile_id_foreign','otherVisit',['patient_profile_id'=>$badUuid]],
            ['visits_kiosk_id_foreign','otherVisit',['kiosk_id'=>$badInt]],
            ['fk_devices_01','device',['kiosk_id'=>$badInt]],
            ['fk_patient_health_profiles_01','health',['patient_profile_id'=>$badUuid]],
            ['fk_patient_health_profiles_02','health',['recorded_by_user_id'=>$badInt]],
            ['fk_kiosk_service_days_01','otherDay',['kiosk_id'=>$badInt]],
            ['fk_doctor_availability_slots_01','availability',['doctor_user_id'=>$badInt]],
            ['fk_visits_04','otherVisit',['doctor_user_id'=>$g['w']->id]],
            ['fk_appointments_07','booking',['booked_by_user_id'=>$badInt]],
            ['fk_appointments_08','booking',['status'=>'CANCELLED','joined_at'=>null,'cancelled_at'=>'2026-12-11T06:00:00+00:00','cancelled_by_user_id'=>$badInt,'cancellation_reason'=>'Synthetic']],
            ['fk_kiosk_sessions_01','session',['kiosk_id'=>$badInt]],
            ['fk_kiosk_sessions_02','session',['opened_by_user_id'=>$badInt]],
            ['fk_kiosk_sessions_03','session',['closed_by_user_id'=>$badInt]],
            ['fk_kiosk_sessions_04','session',['patient_profile_id'=>$badUuid]],
            ['fk_kiosk_sessions_05','session',['visit_id'=>$badUuid]],
            ['fk_kiosk_sessions_06','activeSession',['appointment_id'=>$badUuid]],
            ['fk_consents_01','consent',['kiosk_session_id'=>$badUuid]],
            ['fk_consents_02','consent',['actor_user_id'=>$badInt]],
            ['fk_consents_03','consent',['consenter_user_id'=>$badInt]],
            ['fk_consents_04','consent',['patient_profile_id'=>$badUuid]],
            ['fk_consents_05','screeningConsent',['visit_id'=>$badUuid]],
            ['fk_identity_verifications_01','verification',['patient_profile_id'=>$badUuid]],
            ['fk_identity_verifications_02','verification',['actor_user_id'=>$badInt]],
            ['fk_identity_verifications_03','verification',['kiosk_session_id'=>$badUuid]],
            ['fk_identity_verifications_04','verification',['consent_id'=>$badUuid]],
            ['fk_patient_guardians_01','guardian',['patient_profile_id'=>$badUuid]],
            ['fk_patient_guardians_02','guardian',['guardian_user_id'=>$badInt]],
            ['fk_patient_guardians_03','guardian',['verified_by_user_id'=>$badInt]],
            ['fk_patient_guardians_04','guardian',['consent_id'=>$badUuid]],
            ['fk_visit_symptoms_01','symptom',['visit_id'=>$badUuid]],
            ['fk_visit_symptoms_02','symptom',['recorded_by_user_id'=>$badInt]],
            ['fk_measurements_01','m2',['visit_id'=>$badUuid,'prior_event_id'=>null]],
            ['fk_measurements_02','m2',['device_id'=>$badInt]],
            ['fk_measurements_03','m2',['recorded_by_user_id'=>$badInt]],
            ['fk_ews_assessments_01','assessment',['visit_id'=>$badUuid]],
            ['fk_ews_findings_01','finding',['ews_assessment_id'=>$badUuid]],
            ['fk_assistance_requests_01','resolvedHelp',['kiosk_id'=>$badInt]],
            ['fk_assistance_requests_02','resolvedHelp',['kiosk_session_id'=>$badUuid]],
            ['fk_assistance_requests_03','resolvedHelp',['visit_id'=>$badUuid]],
            ['fk_assistance_requests_04','resolvedHelp',['requested_by_user_id'=>$badInt]],
            ['fk_assistance_requests_05','resolvedHelp',['acknowledged_by_user_id'=>$badInt]],
            ['fk_assistance_requests_06','resolvedHelp',['resolved_by_user_id'=>$badInt]],
            ['fk_consultation_records_01','consultation',['appointment_id'=>$badUuid]],
            ['fk_consultation_records_02','consultation',['doctor_user_id'=>$badInt]],
            ['fk_doctor_reviews_02','review2',['doctor_user_id'=>$badInt]],
            ['fk_prescription_items_01','item',['prescription_id'=>$badUuid]],
            ['fk_referrals_01','referral',['visit_id'=>$badUuid,'doctor_review_id'=>null]],
            ['fk_referrals_02','referral',['doctor_user_id'=>$badInt]],
            ['fk_synchronization_records_01','sync',['visit_id'=>$badUuid]],
            ['fk_synchronization_records_02','sync',['device_id'=>$badInt]],
            ['fk_audit_logs_01','humanAudit',['actor_user_id'=>$badInt]],
            ['fk_audit_logs_02','deviceAudit',['actor_device_id'=>$badInt]],
        ];
        // Avoid two simultaneous violations on review.visit_id (its revision FK overlaps). Use an unreferenced first revision.
        $orphanReview=$this->make(DoctorReview::class,['visit_id'=>$g['otherVisit']->id,'doctor_user_id'=>$g['doctor']->user_id,'revision'=>1]);
        $g['orphanReview']=$orphanReview;
        $cases[]=['fk_doctor_reviews_01','orphanReview',['visit_id'=>$badUuid]];
        // A referenced composite parent cannot change its referenced key without triggering an incoming FK.
        // Use unreferenced auxiliary rows instead for these two keys.
        $health2=$this->make(PatientHealthProfile::class,['patient_profile_id'=>$g['child']->id,'version'=>1,'recorded_by_user_id'=>$g['k']->id,'recorded_at'=>'2026-12-11T06:00:00+00:00']);
        $unusedSlot=$this->make(DoctorAvailabilitySlot::class,['doctor_user_id'=>$g['doctor']->user_id,'start_at'=>'2026-12-14T14:00:00+07:00','end_at'=>'2026-12-14T14:30:00+07:00']);
        $g['health2']=$health2; $g['unusedSlot']=$unusedSlot;
        foreach ($cases as &$case) {
            if ($case[0]==='fk_patient_health_profiles_01') $case[1]='health2';
            if ($case[0]==='fk_doctor_availability_slots_01') $case[1]='unusedSlot';
        }
        unset($case);
        foreach ($cases as [$name,$record,$delta]) $this->rejects('23503',$name,fn()=>$this->change($g[$record],$delta),$name);
        $this->rejects('23503','fk_doctor_profiles_01',fn()=>$this->db->table('doctor_profiles')->insert(['user_id'=>$badInt]),'shared PK orphan');
        // Deletion probes target parents with exactly one inbound reference in the fixture graph.
        $this->rejects('23503','fk_measurements_04',fn()=>$this->db->table('measurements')->where('id',$g['m1']->id)->delete(),'preserve prior event');
        $this->rejects('23503','fk_ews_findings_01',fn()=>$this->db->table('ews_assessments')->where('id',$g['assessment2']->id)->delete(),'preserve EWS finding parent');
    }

    public function test_primary_keys_unique_constraints_and_partial_resource_indexes(): void
    {
        $g=$this->graph(); $a=$this->alternatives($g);
        $cases=[
            ['users_email_unique','w',[]],
            ['kiosks_code_unique','kiosk',[]],
            ['patient_profiles_user_id_unique','patient',['synthetic_identity'=>'INTEGRITY-OTHER-ID']],
            ['patient_profiles_synthetic_identity_unique','patient',['user_id'=>null]],
            ['kader_assignments_user_id_kiosk_id_unique','assignment',[]],
            ['uq_devices_01','device',[]],
            ['uq_patient_health_profiles_01','health',[]],
            ['uq_kiosk_service_days_01','day',[]],
            ['uq_doctor_availability_slots_01','availability',[]],
            ['uq_visit_symptoms_01','symptom',[]],
            ['uq_ews_assessments_01','assessment',[]],
            ['uq_ews_findings_01','finding',[]],
            ['uq_consultation_records_01','consultation',[]],
            ['uq_doctor_reviews_01','review',[]],
            ['uq_prescription_items_01','item',[]],
            ['uq_patient_guardians_01','guardian',[]],
            ['uq_prescriptions_02','rx2',[]],
            ['uq_kiosk_sessions_01','activeSession',[]],
        ];
        foreach ($cases as [$name,$record,$delta]) $this->rejects('23505',$name,fn()=>$this->duplicate($g[$record],$delta),$name);
        $this->rejects('23505','users_pkey',fn()=>$this->duplicate($g['w'],['id'=>$g['w']->id,'email'=>'integrity-duplicate-pk@example.test']),'bigint PK');
        $this->rejects('23505','measurements_pkey',fn()=>$this->duplicate($g['m2'],['id'=>$g['m2']->id,'parameter'=>'pulse','prior_event_id'=>null]),'duplicate event UUID');
        $this->rejects('23505','sessions_pkey',fn()=>$this->db->table('sessions')->insert(['id'=>'integrity-session','payload'=>'other','last_activity'=>0]),'string PK');
        $this->rejects('23505','personal_access_tokens_token_unique',fn()=>$this->db->table('personal_access_tokens')->insert(['tokenable_type'=>Device::class,'tokenable_id'=>$g['device']->id,'name'=>'duplicate-inert','token'=>hash('sha256','synthetic-inert-no-token-issued')]),'inert token hash unique');
        $base=['status'=>'BOOKED','joined_at'=>null];
        $otherPatient=['visit_id'=>$g['otherVisit']->id,'patient_profile_id'=>$g['child']->id];
        $otherDoctor=['doctor_user_id'=>$a['doctor2']->user_id,'availability_slot_id'=>$a['slot2']->id];
        $otherKiosk=['kiosk_id'=>$a['kiosk2']->id];
        // Exactly one active resource is duplicated in each negative probe.
        $this->rejects('23505','uq_appointments_01',fn()=>$this->duplicate($g['booking'],$base+$otherPatient+$otherKiosk),'doctor collision');
        $this->rejects('23505','uq_appointments_02',fn()=>$this->duplicate($g['booking'],$base+$otherPatient+$otherDoctor),'kiosk collision');
        $this->rejects('23505','uq_appointments_03',fn()=>$this->duplicate($g['booking'],$base+$otherDoctor+$otherKiosk),'patient collision');
        // Valid independent booking and inactive historical booking can coexist (physical schema only).
        $this->assertTrue($this->duplicate($g['booking'],$base+$otherPatient+$otherDoctor+$otherKiosk));
        $this->assertTrue($this->duplicate($g['booking'],['status'=>'CANCELLED','joined_at'=>null,'cancelled_at'=>'2026-12-11T06:00:00+00:00','cancelled_by_user_id'=>$g['w']->id,'cancellation_reason'=>'Synthetic historical booking']));
        $this->assertTrue($this->duplicate($g['booking'],['status'=>'NO_SHOW','joined_at'=>null,'no_show_at'=>'2026-12-14T13:10:00+07:00']));
        $this->assertTrue($this->duplicate($g['booking'],['status'=>'COMPLETED','completed_at'=>'2026-12-14T13:30:00+07:00']));
        $this->assertSame(5,$this->db->table('appointments')->count());
        $this->assertSame(1,$this->change($g['activeSession'],['closed_at'=>'2026-12-14T13:30:00+07:00','closed_by_user_id'=>$g['k']->id,'close_reason'=>'COMPLETED']));
        $this->assertTrue($this->duplicate($g['session'],['closed_at'=>null,'closed_by_user_id'=>null,'close_reason'=>null]));
        $this->assertSame(1,$this->db->table('kiosk_sessions')->where('kiosk_id',$g['kiosk']->id)->whereNull('closed_at')->count());
        $this->assertTrue($this->duplicate($g['guardian'],['revoked_at'=>'2026-12-11T06:30:00+00:00','revocation_reason'=>'Synthetic historical guardian']));
        $this->assertSame(1,$this->db->table('patient_guardians')->whereNull('revoked_at')->count());
    }

    public function test_approved_scenario_inputs_repeat_without_persisted_clinical_results(): void
    {
        config(['sehati.demo_password'=>Str::random(32)]);
        (new ScenarioFixtureSeeder())->run();
        $counts=['users'=>5,'doctor_profiles'=>1,'kiosks'=>1,'kader_assignments'=>1,'devices'=>5,'kiosk_service_days'=>1,'doctor_availability_slots'=>6,'patient_profiles'=>3,'patient_health_profiles'=>3,'visits'=>3,'kiosk_sessions'=>3,'consents'=>3,'visit_symptoms'=>3,'measurements'=>21];
        $before=$this->snapshot();
        (new ScenarioFixtureSeeder())->run();
        $this->assertSame($before,$this->snapshot());
        foreach (array_keys($this->contract['tables']) as $table) $this->assertSame($counts[$table]??0,$this->db->table($table)->count(),$table);
        $this->assertSame(59,array_sum($counts));
        [$source,$manifest]=ScenarioFixtureSeeder::catalog();
        foreach ($source['fixtures'] as $f) {
            $m=$manifest['scenarios'][$f['key']];
            foreach ($f['measurements'] as $parameter=>$expected) {
                $row=$this->db->table('measurements')->where('id',$m['events'][$parameter])->first();
                $this->assertNotNull($row);
                $this->assertSame($expected===null?null:number_format((float)$expected,4,'.',''),$row->value===null?null:number_format((float)$row->value,4,'.',''));
                $this->assertSame($expected===null?'UNAVAILABLE':'VALID',$row->quality);
            }
        }
    }

    private function snapshot(): array
    {
        $out=[];
        foreach (array_keys($this->contract['tables']) as $table) {
            $rows=$this->db->table($table)->get()->map(fn($row)=>json_encode($row,JSON_THROW_ON_ERROR))->all();
            sort($rows);
            $out[$table]=hash('sha256',json_encode($rows,JSON_THROW_ON_ERROR));
        }
        return $out;
    }
}
