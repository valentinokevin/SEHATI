<?php
declare(strict_types=1);

namespace App\Integrations\Identity;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/** Synthetic identity only; no authentication or account claims. */
final readonly class IdentityData
{
    private function __construct(
        public string $syntheticIdentity,
        public string $name,
        public ?string $birthDate,
        public ?string $sex,
    ) {}

    public static function fromArray(array $data, ?DateTimeImmutable $today = null): self
    {
        CatalogFormat::exact($data, ['synthetic_identity','name','birth_date','sex']);
        $id = $data['synthetic_identity'];
        if (!is_string($id) || !in_array($id, ['0000000000000001','0000000000000002','0000000000000003','0000000000000101','0000000000000201','0000000000000099'], true)) {
            throw new InvalidArgumentException('Invalid synthetic identity.');
        }
        $name = $data['name'];
        if (!is_string($name) || !preg_match('//u', $name) || preg_match('/[\p{C}]/u', $name)) {
            throw new InvalidArgumentException('Invalid fixture name.');
        }
        $name = trim($name);
        if ($name === '' || preg_match_all('/./us', $name) > 255) throw new InvalidArgumentException('Invalid fixture name.');
        $dob = $data['birth_date'];
        if ($dob !== null) {
            if (!is_string($dob) || !preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $dob)) throw new InvalidArgumentException('Invalid fixture birth date.');
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $dob, new DateTimeZone('UTC'));
            $limit = ($today ?? new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->setTimezone(new DateTimeZone('Asia/Jakarta'))->format('Y-m-d');
            if ($date === false || $date->format('Y-m-d') !== $dob || $dob < '0001-01-01' || $dob > $limit) throw new InvalidArgumentException('Invalid fixture birth date.');
        }
        $sex = $data['sex'];
        if (!in_array($sex, ['F','M',null], true)) throw new InvalidArgumentException('Invalid fixture sex.');
        return new self($id, $name, $dob, $sex);
    }

    public function matches(self $other): bool
    {
        return $this->syntheticIdentity === $other->syntheticIdentity && $this->name === $other->name
            && $this->birthDate === $other->birthDate && $this->sex === $other->sex;
    }
}
