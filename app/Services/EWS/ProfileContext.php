<?php

declare(strict_types=1);

namespace App\Services\EWS;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

final readonly class ProfileContext
{
    public const SELECTORS = [
        'adult', 'adolescent', 'nonpregnant', 'pregnant', 'maternal', 'pediatric_bp', 'age_12_plus',
        'under_1', 'non_neonatal', 'age_1_to_4', 'age_5_to_11', 'oxygen_without_individual_target',
        'under_3_months', 'age_3_to_6_months', 'over_50', 'age_20_plus', 'age_5_to_19', 'under_5',
    ];

    private ?\DateInterval $age;
    private ?bool $withinPostpartumYear;

    public function __construct(
        public string $referenceDate,
        public ?string $birthDate = null,
        public ?string $sex = null,
        public ?bool $pregnant = null,
        public ?bool $postpartum = null,
        public ?string $deliveryDate = null,
        public ?bool $neonatal = null,
        public string $oxygenTarget = 'unknown',
    ) {
        if (!in_array($oxygenTarget, ['none_confirmed', 'individual', 'unknown'], true)
            || !in_array($sex, [null, 'F', 'M'], true)) {
            throw new InvalidArgumentException('Unsupported profile context.');
        }
        $reference = self::date($referenceDate);
        $birth = $birthDate === null ? null : self::date($birthDate);
        $delivery = $deliveryDate === null ? null : self::date($deliveryDate);
        if (($birth && $birth > $reference) || ($delivery && $delivery > $reference)
            || ($delivery && $birth && $delivery < $birth)) {
            throw new InvalidArgumentException('Inconsistent profile chronology.');
        }
        $this->age = $birth?->diff($reference);
        $this->withinPostpartumYear = match (true) {
            $postpartum === null => null,
            $postpartum === false && !$delivery => false,
            !$delivery => null,
            // A leap-day anniversary needs an explicit source interpretation.
            $delivery->format('m-d') === '02-29' && in_array($reference->format('m-d'), ['02-28','03-01'], true)
                && (int) $reference->format('Y') === (int) $delivery->format('Y') + 1 => null,
            default => self::postpartumWindow($delivery->diff($reference), $postpartum),
        };
    }

    private static function postpartumWindow(\DateInterval $elapsed, bool $postpartum): ?bool
    {
        if ($elapsed->y === 1 && $elapsed->m === 0 && $elapsed->d === 0) {
            return null;
        }
        if ($elapsed->y === 0) {
            return $postpartum ? true : null;
        }
        return false;
    }

    private static function date(string $date): DateTimeImmutable
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date, new DateTimeZone('Asia/Jakarta'));
        if (!$parsed || $parsed->format('Y-m-d') !== $date || str_starts_with($date, '0000')) {
            throw new InvalidArgumentException('Expected a calendar date.');
        }

        return $parsed;
    }

    public function sameFacts(self $other): bool
    {
        return [$this->referenceDate, $this->birthDate, $this->sex, $this->pregnant, $this->postpartum,
            $this->deliveryDate, $this->neonatal, $this->oxygenTarget]
            === [$other->referenceDate, $other->birthDate, $other->sex, $other->pregnant, $other->postpartum,
                $other->deliveryDate, $other->neonatal, $other->oxygenTarget];
    }

    /** @return array{0: ?bool, 1: ?string} */
    public function select(string $selector): array
    {
        if (!in_array($selector, self::SELECTORS, true)) {
            throw new InvalidArgumentException('Unsupported profile selector.');
        }
        $years = $this->age?->y;
        $months = $years === null ? null : $years * 12 + $this->age->m;
        $result = match ($selector) {
            'pregnant' => $this->pregnant,
            'nonpregnant' => $this->pregnant === null ? null : !$this->pregnant,
            'maternal' => RuleCondition::any([$this->pregnant, $this->withinPostpartumYear]),
            'non_neonatal' => $this->neonatal === false ? true : null,
            'oxygen_without_individual_target' => $this->oxygenTarget === 'none_confirmed' ? true : null,
            default => $years === null ? null : match ($selector) {
                'adult' => $years >= 18,
                'adolescent' => $years >= 13 && $years < 18,
                'pediatric_bp' => $years >= 1 && $years < 13,
                'age_12_plus' => $years >= 12,
                'under_1' => $years < 1,
                'age_1_to_4' => $years >= 1 && $years < 5,
                'age_5_to_11' => $years >= 5 && $years < 12,
                'under_3_months' => $months < 3,
                'age_3_to_6_months' => $months === 6 ? null : $months >= 3 && $months < 6,
                'over_50' => $years === 50 ? null : $years > 50,
                'age_20_plus' => $years >= 20,
                'age_5_to_19' => $years >= 5 && $years < 20,
                'under_5' => $years < 5,
                default => throw new InvalidArgumentException('Unsupported profile selector.'),
            },
        };

        return [$result, $result !== null ? null : match ($selector) {
            'maternal' => 'maternal_context_unknown',
            'pregnant', 'nonpregnant' => 'pregnancy_unknown',
            'non_neonatal' => $this->neonatal === true ? 'neonatal_assessment_unavailable' : 'neonatal_context_unknown',
            'oxygen_without_individual_target' => $this->oxygenTarget === 'individual'
                ? 'individual_oxygen_assessment_unavailable' : 'oxygen_target_unknown',
            default => $years === null ? 'age_unknown' : 'age_boundary_unresolved',
        }];
    }
}
