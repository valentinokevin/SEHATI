<?php
declare(strict_types=1);

namespace App\Integrations\Identity;

use DateTimeImmutable;
use InvalidArgumentException;

/** Load all four catalogs atomically; no database, HTTP, auth or request dependencies. */
final class FixtureRegistry
{
    private array $cases = [];
    private array $reference = [];
    public readonly AuthorizationRegistry $authorization;

    public static function fromDirectory(string $directory, ?DateTimeImmutable $today = null): self
    {
        return new self(
            CatalogFormat::rows($directory, 'ocr_cases.json'),
            CatalogFormat::rows($directory, 'dukcapil_reference.json'),
            CatalogFormat::rows($directory, 'provider_behavior.json'),
            CatalogFormat::rows($directory, 'authorization.json'),
            $today,
        );
    }

    public function __construct(array $cases, array $reference, array $behavior, array $authorization, ?DateTimeImmutable $today = null)
    {
        $this->authorization = new AuthorizationRegistry($authorization, $today);
        $refs = CatalogFormat::unique($reference, 'subject_ref');
        foreach ($refs as $subject => $row) {
            CatalogFormat::exact($row, ['subject_ref','identity']);
            if (!is_array($row['identity'])) throw new InvalidArgumentException('Invalid reference identity.');
            $data = IdentityData::fromArray($row['identity'], $today);
            $auth = $this->authorization->subject($subject);
            if ($auth['mode'] === 'GUARDIAN' || $auth['synthetic_identity'] !== $data->syntheticIdentity || isset($this->reference[$data->syntheticIdentity])) {
                throw new InvalidArgumentException('Invalid or duplicate provider reference.');
            }
            $this->reference[$data->syntheticIdentity] = $data;
        }
        foreach ($this->authorization->refs() as $subject) {
            $auth = $this->authorization->subject($subject);
            if (($auth['mode'] !== 'GUARDIAN') !== isset($refs[$subject])) throw new InvalidArgumentException('Missing or unexpected reference subject.');
        }
        $behaviors = CatalogFormat::unique($behavior, 'case_key');
        foreach ($behaviors as $row) {
            CatalogFormat::exact($row, ['case_key','behavior']);
            if (!in_array($row['behavior'], ['LOOKUP','TIMEOUT','UNAVAILABLE'], true)) throw new InvalidArgumentException('Invalid provider behavior.');
        }
        $used = []; $subjectsSeen = [];
        foreach (CatalogFormat::unique($cases, 'case_key') as $key => $row) {
            CatalogFormat::exact($row, ['case_key','subject_ref','method','extracted']);
            $subject = CatalogFormat::key($row['subject_ref']);
            $auth = $this->authorization->subject($subject);
            $method = $row['method'];
            $raw = $row['extracted'];
            $data = null; $behaviorValue = null;
            if ($method === 'GUARDIAN') {
                if ($auth['mode'] !== 'GUARDIAN' || $raw !== null || isset($behaviors[$key])) throw new InvalidArgumentException('Invalid guardian fixture.');
            } elseif ($method === 'MOCK_OCR') {
                if ($auth['mode'] === 'GUARDIAN') throw new InvalidArgumentException('Guardian cannot use OCR.');
                if ($raw !== null) {
                    if (!is_array($raw) || !isset($behaviors[$key])) throw new InvalidArgumentException('Missing provider behavior.');
                    $data = IdentityData::fromArray($raw, $today);
                    $behaviorValue = $behaviors[$key]['behavior'];
                    $used[$key] = true;
                    // Only the explicitly approved absent-reference case may use a noncanonical identity.
                    if ($data->syntheticIdentity !== $auth['synthetic_identity'] && !(
                        $key === 'P01_NOT_FOUND' && $subject === 'P01' && $data->syntheticIdentity === '0000000000000099'
                        && $behaviorValue === 'LOOKUP' && !isset($this->reference[$data->syntheticIdentity])
                    )) throw new InvalidArgumentException('Cross-subject fixture identity.');
                } elseif (isset($behaviors[$key])) throw new InvalidArgumentException('Failed OCR cannot invoke provider.');
            } else throw new InvalidArgumentException('Invalid fixture method.');
            $subjectsSeen[$subject] = true;
            $this->cases[$key] = new FixtureCase($key, $subject, $method, $data, $behaviorValue);
        }
        if (array_diff_key($behaviors, $used) || array_diff($this->authorization->refs(), array_keys($subjectsSeen))) {
            throw new InvalidArgumentException('Orphan fixture mapping.');
        }
    }

    public function resolve(mixed $key): FixtureCase
    {
        $key = CatalogFormat::key($key);
        return $this->cases[$key] ?? throw new InvalidArgumentException('Unknown fixture case.');
    }

    public function requireTrusted(FixtureCase $case): void
    {
        if (($this->cases[$case->key] ?? null) !== $case) throw new InvalidArgumentException('Untrusted fixture descriptor.');
    }

    public function referenceFor(string $syntheticIdentity): ?IdentityData
    {
        return $this->reference[$syntheticIdentity] ?? null;
    }
}
