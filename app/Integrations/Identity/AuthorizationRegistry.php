<?php
declare(strict_types=1);

namespace App\Integrations\Identity;

use App\Enums\Role;
use InvalidArgumentException;
use DateTimeImmutable;

/** Synthetic eligibility only; never an authentication or patient-access policy. */
final class AuthorizationRegistry
{
    /** Exact synthetic subject eligibility, never a login or patient-access grant. */
    private const SUBJECTS = [
        'P01' => ['0000000000000001', 'WARGA_SELF', 'warga@example.test', null],
        'P02' => ['0000000000000002', 'WARGA_SELF', 'warga-p02@example.test', null],
        'P03' => ['0000000000000003', 'WARGA_SELF', 'warga-p03@example.test', null],
        'A01' => ['0000000000000101', 'KADER_RECORDED_SUBJECT', 'kader@example.test', null],
        'C01' => ['0000000000000201', 'GUARDIAN', 'warga@example.test', 'MOTHER'],
    ];

    private array $subjects = [];

    public function __construct(array $rows, ?DateTimeImmutable $today = null)
    {
        if (count($rows) !== count(self::SUBJECTS)) throw new InvalidArgumentException('Invalid synthetic subject set.');
        $identities = [];
        foreach (CatalogFormat::unique($rows, 'subject_ref') as $ref => $row) {
            CatalogFormat::exact($row, ['subject_ref','synthetic_identity','mode','account_alias','relationship','child_identity','guardian_subject_ref']);
            $id = $row['synthetic_identity'];
            $mode = $row['mode'];
            $alias = $row['account_alias'];
            $relation = $row['relationship'];
            if (!is_string($id) || (self::SUBJECTS[$ref] ?? null) !== [$id, $mode, $alias, $relation] || isset($identities[$id])
                || !is_string($alias) || !preg_match('/^[a-z][a-z0-9-]{0,63}@example\.test$/D', $alias)
                || !in_array($mode, ['WARGA_SELF','KADER_RECORDED_SUBJECT','GUARDIAN'], true)
                || ($mode === 'GUARDIAN' ? $relation !== 'MOTHER' : $relation !== null)
                || ($mode === 'KADER_RECORDED_SUBJECT' && $alias !== 'kader@example.test')) {
                throw new InvalidArgumentException('Invalid synthetic eligibility catalog.');
            }
            if ($mode === 'GUARDIAN') {
                if (!is_array($row['child_identity'])) throw new InvalidArgumentException('Missing synthetic child identity.');
                $child = IdentityData::fromArray($row['child_identity'], $today);
                if ($child->syntheticIdentity !== $id || $row['guardian_subject_ref'] !== 'P01' || $child->name !== 'Demo Child C01' || $child->birthDate !== '2019-05-01' || $child->sex !== 'F' || $row['child_identity'] !== ['synthetic_identity'=>$id,'name'=>'Demo Child C01','birth_date'=>'2019-05-01','sex'=>'F']) throw new InvalidArgumentException('Child identity mismatch.');
            } elseif ($row['child_identity'] !== null || $row['guardian_subject_ref'] !== null) throw new InvalidArgumentException('Unexpected child identity.');
            $identities[$id] = true;
            $this->subjects[$ref] = $row;
        }
    }

    public function subject(string $ref): array
    {
        return $this->subjects[$ref] ?? throw new InvalidArgumentException('Unknown synthetic subject.');
    }

    public function allows(string $ref, string $mode, string $accountAlias, Role $role, ?string $relationship = null): bool
    {
        $row = $this->subjects[$ref] ?? null;
        return $row !== null && $row['mode'] === $mode && $row['account_alias'] === $accountAlias
            && $role === ($mode === 'KADER_RECORDED_SUBJECT' ? Role::KADER : Role::WARGA)
            && $row['relationship'] === $relationship;
    }

    public function refs(): array { return array_keys($this->subjects); }
}
