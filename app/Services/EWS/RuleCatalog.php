<?php

declare(strict_types=1);

namespace App\Services\EWS;

use InvalidArgumentException;
use stdClass;

final readonly class RuleCatalog
{
    private const AGGREGATE = 'EWS-37-11';
    private const COLORS = ['Merah' => 'RED', 'Kuning' => 'YELLOW', 'Hijau' => 'GREEN', '—' => null];

    private function __construct(
        public string $release,
        public string $digest,
        private array $source,
        private array $rules,
    ) {}

    public static function load(): self
    {
        $directory = database_path('fixtures');

        return self::fromJson(
            file_get_contents($directory.'/ews_rules.json'),
            file_get_contents($directory.'/ews_predicates_v1.json'),
            file_get_contents($directory.'/ews_release_manifest.json'),
        );
    }

    public static function fromJson(string $sourceJson, string $predicateJson, string $manifestJson): self
    {
        [$source,$definition,$manifest] = array_map(self::decode(...), [$sourceJson,$predicateJson,$manifestJson]);
        self::keys($source, ['executable','scope','rules']);
        self::keys($definition, ['semantics','references','rules']);
        self::keys($manifest, ['release','sha256']);
        self::require($source->executable === false && $source->scope === 'Academic specification only; no clinical use'
            && is_array($source->rules) && $definition->semantics === 'ews-pure-v2' && $definition->rules instanceof stdClass
            && $definition->references instanceof stdClass
            && is_string($manifest->release) && preg_match('/^[a-z0-9][a-z0-9.-]{0,39}$/D', $manifest->release) === 1
            && is_string($manifest->sha256) && preg_match('/^[a-f0-9]{64}$/D', $manifest->sha256) === 1);

        self::keys($definition->references, array_keys(ReferenceAvailability::CONTRACTS));
        foreach (ReferenceAvailability::CONTRACTS as $id => [$type,$unit,$confirm]) {
            $reference = $definition->references->$id;
            self::keys($reference, ['version','availability','type','unit','confirmation']);
            self::require($reference->version === null && $reference->availability === 'unavailable'
                && $reference->type === $type && $reference->unit === $unit && $reference->confirmation === $confirm);
        }

        $ids = array_merge(
            array_map(static fn ($n) => sprintf('EWS-36-%02d', $n), range(1, 24)),
            array_map(static fn ($n) => sprintf('EWS-37-%02d', $n), range(1, 11)),
        );
        self::require(array_column($source->rules, 'id') === $ids);
        self::keys($definition->rules, $ids);
        $rows = $rules = [];
        foreach ($source->rules as $row) {
            self::keys($row, ['id','parameter','age','condition','operator','threshold','guard','level','source_condition',
                'response','source','clinical_validation','version']);
            foreach (get_object_vars($row) as $key => $value) {
                self::require($key === 'clinical_validation' ? $value === false : is_string($value) && trim($value) !== '');
            }
            $id = $row->id;
            $rule = $definition->rules->$id;
            self::keys($rule, ['classification','applies','predicate','guard','required_facts']);
            $expectedSource = 'SRC-02 Tabel 3.'.substr($id, 5, 1).' baris '.(int) substr($id, -2);
            self::require($row->version === '1.0-demo' && $row->source === $expectedSource && array_key_exists($row->level, self::COLORS)
                && in_array($rule->classification, ['direct','human_confirmation','reference','context'], true)
                && ($rule->classification === 'context') === ($row->level === '—')
                && ($id === self::AGGREGATE) === ($row->level === 'Hijau'));
            foreach (['applies','predicate','guard'] as $field) {
                RuleCondition::validate($rule->$field, $id === self::AGGREGATE);
            }
            self::require(is_array($rule->required_facts) && ($id !== self::AGGREGATE || $rule->required_facts === []));
            foreach ($rule->required_facts as $fact) {
                RuleCondition::validate(['fact', $fact]);
            }
            $rows[$id] = (array) $row;
            $rules[$id] = (array) $rule;
        }

        $digest = self::digestFor($manifest->release, $sourceJson, $predicateJson);
        self::require(hash_equals($manifest->sha256, $digest));

        return new self($manifest->release, $digest, $rows, $rules);
    }

    public static function digestFor(string $release, string $sourceJson, string $predicateJson): string
    {
        // Pin the pure semantics implementation as well as the source and typed data.
        $implementation = [];
        foreach ([self::class, RuleCondition::class, ProfileContext::class, ReferenceAvailability::class] as $class) {
            $implementation[$class] = hash_file('sha256', (new \ReflectionClass($class))->getFileName());
        }
        $payload = (object) ['release' => $release, 'source' => self::decode($sourceJson),
            'definition' => self::decode($predicateJson), 'units' => (object) RuleCondition::UNITS,
            'implementation' => (object) $implementation];

        return hash('sha256', json_encode(self::canonical($payload), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private static function canonical(mixed $value): mixed
    {
        if ($value instanceof stdClass) {
            $entries = get_object_vars($value);
            ksort($entries, SORT_STRING);
            return (object) array_map(self::canonical(...), $entries);
        }
        return is_array($value) ? array_map(self::canonical(...), $value) : $value;
    }

    private static function decode(string $json): stdClass
    {
        $data = json_decode($json, false, 32, JSON_THROW_ON_ERROR);
        self::require($data instanceof stdClass);
        // With syntax validated, only an object key can be a JSON string followed by ':'.
        $matched = preg_match_all(<<<'REGEX'
~"(?:[^"\\]++|\\.)*"|[{}]~s
REGEX, $json, $tokens, PREG_OFFSET_CAPTURE);
        self::require($matched !== false);
        $stack = [];
        foreach ($tokens[0] as [$token,$offset]) {
            if ($token === '{') {
                $stack[] = [];
            } elseif ($token === '}') {
                array_pop($stack);
            } else {
                $next = $offset + strlen($token);
                $next += strspn($json, " \n\r\t", $next);
                if (($json[$next] ?? null) === ':') {
                    $key = json_decode($token, true, 2, JSON_THROW_ON_ERROR);
                    $scope = count($stack) - 1;
                    self::require(!isset($stack[$scope][$key]));
                    $stack[$scope][$key] = true;
                }
            }
        }

        return $data;
    }

    private static function keys(mixed $object, array $expected): void
    {
        self::require($object instanceof stdClass && count(get_object_vars($object)) === count($expected)
            && !array_diff($expected, array_keys(get_object_vars($object))));
    }

    private static function require(bool $condition): void
    {
        if (!$condition) {
            throw new InvalidArgumentException('Invalid or unpinned EWS catalog.');
        }
    }

    public function rules(): array
    {
        return $this->source;
    }

    public function definition(string $id): array
    {
        self::require(isset($this->rules[$id]));

        return $this->rules[$id];
    }

    public function evaluate(string $id, ProfileContext $profile, array $measurements, array $facts,
        ?ReferenceAvailability $references = null): array
    {
        self::require($id !== self::AGGREGATE);

        return $this->result($id, $profile, $measurements, $facts, $references ?? ReferenceAvailability::unavailable());
    }

    /**
     * Pure aggregate gate. Supply all preceding rule results after resolving the
     * RED and YELLOW guard facts. Clinical evidence and staff facts are supplied by the caller.
     */
    public function green(array $results, ?bool $complete, ?bool $staffConcern, ?bool $confirmationRequired,
        ?bool $staffConfirmed, array $requiredContextRules = ['EWS-36-23', 'EWS-36-24']): array
    {
        self::require(!array_diff($requiredContextRules, ['EWS-36-23', 'EWS-36-24']));
        $alerts = $unresolved = false;
        foreach ($this->source as $id => $source) {
            if ($id === self::AGGREGATE || ($source['level'] === '—' && !in_array($id, $requiredContextRules, true))) {
                continue;
            }
            $result = $results[$id] ?? [];
            if (($result['id'] ?? null) !== $id || ($result['catalog_digest'] ?? null) !== $this->digest
                || !in_array($result['outcome'] ?? null, ['match','no_match','not_applicable'], true)) {
                $unresolved = true;
            }
            if ($source['level'] === '—') {
                if (($result['outcome'] ?? null) === 'no_match') {
                    $complete = false;
                }
            } elseif (($result['outcome'] ?? null) === 'match') {
                $alerts = true;
            }
        }

        return $this->result(self::AGGREGATE, null, [], [
            'complete_valid_evidence' => $complete, 'staff_concern' => $staffConcern,
            'relevant_rules_resolved' => $unresolved ? null : true, 'eligible_alert' => $alerts,
            'staff_confirmation_required' => $confirmationRequired, 'staff_confirmed' => $staffConfirmed,
        ], ReferenceAvailability::unavailable());
    }

    private function result(string $id, ?ProfileContext $profile, array $measurements, array $facts,
        ReferenceAvailability $references): array
    {
        $rule = $this->definition($id);
        $source = $this->source[$id];
        $reasons = [];
        $applies = RuleCondition::evaluate($rule['applies'], $profile, $measurements, $facts, $references, $reasons);
        $local = $guard = $evidenceValid = null;
        if ($applies === true) {
            $validity = [];
            foreach ($rule['required_facts'] as $fact) {
                $valid = RuleCondition::evaluate(['fact', $fact], $profile, $measurements, $facts, $references, $reasons);
                $validity[] = $valid;
                if ($valid === false) {
                    $reasons[] = 'evidence_unsuitable:'.$fact;
                }
            }
            $evidenceValid = RuleCondition::all($validity);
            $local = RuleCondition::evaluate($rule['predicate'], $profile, $measurements, $facts, $references, $reasons);
            if ($local === true) {
                $guard = RuleCondition::evaluate($rule['guard'], $profile, $measurements, $facts, $references, $reasons);
                if ($guard === false) {
                    $reasons[] = 'guard_not_satisfied';
                }
            }
        }
        $outcome = match (true) {
            $applies === false => 'not_applicable',
            $applies === null || $evidenceValid !== true || $local === null || ($local === true && $guard === null) => 'not_evaluable',
            $local && $guard => 'match',
            default => 'no_match',
        };
        $level = self::COLORS[$source['level']];

        return ['id' => $id, 'classification' => $rule['classification'], 'level' => $level,
            'applicable' => $applies, 'local_match' => $local, 'guard_satisfied' => $guard, 'required_facts_valid' => $evidenceValid,
            'eligible' => $level === null ? false : (match ($outcome) {
                'match' => true, 'not_evaluable' => null, default => false,
            }),
            'outcome' => $outcome, 'reasons' => array_values(array_unique($reasons)),
            'catalog_release' => $this->release, 'catalog_digest' => $this->digest,
            'source_version' => $source['version'], 'source' => $source['source'],
            'clinical_validation' => false, 'reference_versions' => $references->versions()];
    }
}
