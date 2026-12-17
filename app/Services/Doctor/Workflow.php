<?php

declare(strict_types=1);

namespace App\Services\Doctor;

use App\Models\{User, Visit};
use Illuminate\Support\Facades\{DB, Gate};
use Illuminate\Support\Str;

final class Workflow
{
    public function run(User $actor, Visit $locator, string $kind, array $data): array
    {
        return DB::transaction(function () use ($actor, $locator, $kind, $data) {
            DB::statement("SET LOCAL lock_timeout = '3s'");
            if ($data['action'] === 'COMPLETE_VISIT') {
                DB::table('kiosks')->where('id', $locator->kiosk_id)->lockForUpdate()->first();
            }
            DB::table('users')->where('id', $actor->id)->lock('for no key update')->first();
            DB::table('doctor_profiles')->where('user_id', $actor->id)->lockForUpdate()->first();
            $visit = Visit::query()->whereKey($locator->id)->lockForUpdate()->firstOrFail();
            abort_unless(Gate::forUser($actor)->allows('review', $visit)
                && Visit::query()->withScreeningConsent()->whereKey($visit->id)->exists(), 403);
            abort_if($visit->status->value === 'CANCELLED' || $visit->kiosk_id !== $locator->kiosk_id, 409);

            $hash = hash('sha256', json_encode([$kind, $visit->id, $data], JSON_THROW_ON_ERROR));
            $prior = DB::table('audit_logs')->where('correlation_id', $data['request_id'])
                ->where('actor_user_id', $actor->id)->where('action', 'like', 'F6_%')->first();
            if ($prior) {
                $metadata = json_decode($prior->metadata, true, 16, JSON_THROW_ON_ERROR);
                abort_unless(hash_equals($metadata['request_hash'], $hash), 409);
                return $metadata['result'];
            }

            [$result, $metadata] = match ($kind) {
                'review' => $this->review($actor, $visit, $data),
                'prescription' => [$this->prescription($actor, $visit, $data), []],
                'referral' => [$this->referral($actor, $visit, $data), ['reason'=>$data['reason']]],
            };
            DB::table('audit_logs')->insert([
                'actor_type' => 'HUMAN', 'actor_user_id' => $actor->id,
                'action' => 'F6_'.strtoupper($kind).'_'.$data['action'],
                'resource_type' => $data['action'] === 'COMPLETE_VISIT' ? 'visit' : $kind,
                'resource_id' => $result['id'], 'correlation_id' => $data['request_id'], 'occurred_at' => now()->toIso8601String(),
                'metadata' => json_encode(['visit_id' => $visit->id, 'request_hash' => $hash, 'result' => $result] + $metadata, JSON_THROW_ON_ERROR),
            ]);

            return $result;
        });
    }

    private function review(User $actor, Visit $visit, array $data): array
    {
        $latest = DB::table('doctor_reviews')->where('visit_id', $visit->id)->orderByDesc('revision')->first();
        abort_unless(($latest?->revision ?? 0) === $data['expected_revision'], 409);
        $action = $data['action'];
        $stamp = now()->toIso8601String();
        if ($action === 'COMPLETE_VISIT') {
            abort_unless($latest?->status === 'COMPLETED' && $latest->doctor_user_id === $actor->id
                && $visit->status->value === 'IN_PROGRESS'
                && !DB::table('prescriptions')->where('visit_id', $visit->id)->where('status', 'DRAFT')->exists()
                && !DB::table('kiosk_sessions')->where('visit_id', $visit->id)->whereNull('closed_at')->exists()
                && !DB::table('appointments')->where('visit_id', $visit->id)->whereIn('status', ['BOOKED','IN_PROGRESS'])->exists(), 409);
            DB::table('visits')->where('id', $visit->id)->update(['status'=>'COMPLETED','completed_at'=>$stamp,'updated_at'=>$stamp]);
            return [['id'=>$visit->id,'status'=>'COMPLETED'], []];
        }
        abort_unless(match ($action) {
            'START' => !$latest || $latest->status === 'PENDING' || $latest->doctor_user_id !== $actor->id,
            'SAVE', 'FINALIZE' => $latest?->doctor_user_id === $actor->id && $latest->status === 'IN_REVIEW',
            'CORRECT' => $latest?->doctor_user_id === $actor->id && $latest->status === 'COMPLETED',
        }, 409);
        $complete = in_array($action, ['FINALIZE','CORRECT'], true);
        $row = [
            'id'=>(string) Str::uuid(), 'visit_id'=>$visit->id, 'doctor_user_id'=>$actor->id, 'prior_review_id'=>$latest?->id,
            'revision'=>($latest?->revision ?? 0) + 1, 'status'=>$complete ? 'COMPLETED' : 'IN_REVIEW',
            'instructions'=>$data['instructions'] ?? null, 'follow_up'=>$data['follow_up'] ?? null,
            'revision_reason'=>$latest ? ($data['revision_reason'] ?? $action) : null,
            'started_at'=>$action === 'START' ? $stamp : $latest->started_at,
            'completed_at'=>$complete ? $stamp : null,
        ];
        DB::table('doctor_reviews')->insert($row);
        return [array_intersect_key($row, array_flip(['id','revision','status'])),
            array_intersect_key($data, array_flip(['assessment','disposition','revision_reason']))];
    }

    private function prescription(User $actor, Visit $visit, array $data): array
    {
        $action = $data['action'];
        if ($action !== 'CANCEL') {
            // The caller holds the Visit lock also used to append review revisions.
            $latest = DB::table('doctor_reviews')->where('visit_id', $visit->id)->orderByDesc('revision')->first();
            abort_unless($latest?->id === $data['review_id'] && $latest->doctor_user_id === $actor->id
                && $latest->status === 'COMPLETED', 409);
        }
        $query = DB::table('prescriptions')->where('visit_id', $visit->id);
        $stamp = now()->toIso8601String();
        if ($action === 'DRAFT' || $action === 'CORRECT') {
            abort_if((clone $query)->where('status', 'DRAFT')->exists(), 409);
            $active = (clone $query)->where('status', 'ISSUED')->first();
            abort_unless($action === 'DRAFT' ? !$active : $active && $active->id === $data['prescription_id']
                && $active->doctor_user_id === $actor->id, 409);
            $id = (string) Str::uuid();
            $parent = $active;
            if ($active) {
                while ($child = (clone $query)->where('prior_prescription_id', $parent->id)->first()) {
                    abort_unless($child->status === 'CANCELLED' && $child->doctor_user_id === $actor->id, 409);
                    $parent = $child;
                }
            }
            $version = ($parent?->version ?? 0) + 1;
            DB::table('prescriptions')->insert(['id'=>$id,'visit_id'=>$visit->id,'doctor_review_id'=>$data['review_id'],
                'doctor_user_id'=>$actor->id,'prior_prescription_id'=>$parent?->id,'version'=>$version,
                'instructions'=>$data['instructions'] ?? null,'revision_reason'=>$data['reason'] ?? null]);
            foreach ($data['items'] as $index => $item) {
                DB::table('prescription_items')->insert($item + ['prescription_id'=>$id,'line_number'=>$index + 1]);
            }
            return ['id'=>$id,'version'=>$version,'status'=>'DRAFT'];
        }
        $row = (clone $query)->where('id', $data['prescription_id'])->where('doctor_user_id', $actor->id)->first();
        abort_unless($row, 403);
        abort_unless($row->doctor_review_id === $data['review_id'], $action === 'ISSUE' ? 409 : 403);
        if ($action === 'ISSUE') {
            abort_unless($data['confirmed'] === true && $row->status === 'DRAFT'
                && DB::table('prescription_items')->where('prescription_id', $row->id)->exists(), 409);
            $active = (clone $query)->where('status', 'ISSUED')->first();
            $ancestor = $row->prior_prescription_id;
            while ($ancestor && $ancestor !== $active?->id) {
                $parent = (clone $query)->where('id', $ancestor)->where('status', 'CANCELLED')->first();
                abort_unless($parent && $parent->version < $row->version, 409);
                $ancestor = $parent->prior_prescription_id;
            }
            abort_unless($active?->id === $ancestor, 409);
            if ($active) {
                (clone $query)->where('id', $active->id)->update(['status'=>'CANCELLED','cancelled_at'=>$stamp,
                    'cancellation_reason'=>'SUPERSEDED_BY_'.$row->id,'updated_at'=>$stamp]);
            }
            $change = ['status'=>'ISSUED','issued_at'=>$stamp];
        } else {
            abort_unless(in_array($row->status, ['DRAFT','ISSUED'], true), 409);
            abort_if((clone $query)->where('prior_prescription_id', $row->id)->where('status', 'DRAFT')->exists(), 409);
            $change = ['status'=>'CANCELLED','cancelled_at'=>$stamp,'cancellation_reason'=>$data['reason']];
        }
        (clone $query)->where('id', $row->id)->update($change + ['updated_at'=>$stamp]);
        return ['id'=>$row->id,'version'=>$row->version,'status'=>$change['status']];
    }

    private function referral(User $actor, Visit $visit, array $data): array
    {
        $query = DB::table('referrals')->where('visit_id', $visit->id);
        $action = $data['action'];
        $stamp = now()->toIso8601String();
        if ($action === 'RECORD') {
            abort_if((clone $query)->where('status', 'RECORDED')->exists(), 409);
            $review = DB::table('doctor_reviews')->where('visit_id', $visit->id)->where('doctor_user_id', $actor->id)
                ->where('status', 'COMPLETED')->orderByDesc('revision')->value('id');
            $id = (string) Str::uuid();
            DB::table('referrals')->insert(['id'=>$id,'visit_id'=>$visit->id,'doctor_user_id'=>$actor->id,'doctor_review_id'=>$review,
                'facility_name'=>$data['facility_name'],'reason'=>$data['reason'],
                'instructions'=>$data['instructions'] ?? null,'referred_at'=>$stamp]);
            return ['id'=>$id,'status'=>'RECORDED','simulated'=>true];
        }
        $row = (clone $query)->where('id', $data['referral_id'])->where('doctor_user_id', $actor->id)->first();
        abort_unless($row, 403);
        abort_unless($row->status === 'RECORDED', 409);
        $change = $action === 'RESOLVE' ? ['status'=>'RESOLVED','resolved_at'=>$stamp,'resolution_note'=>$data['reason']]
            : ['status'=>'CANCELLED'];
        (clone $query)->where('id', $row->id)->update($change + ['updated_at'=>$stamp]);
        return ['id'=>$row->id,'status'=>$change['status'],'simulated'=>true];
    }
}
