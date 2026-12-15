<?php
declare(strict_types=1);

namespace App\Integrations\Identity;

use InvalidArgumentException;
use RuntimeException;

/** Internal fixture-only parser. Never receive a path or catalog from an HTTP request. */
final class CatalogFormat
{
    public static function exact(array $row, array $keys): void
    {
        $actual = array_keys($row);
        sort($actual); sort($keys);
        if ($actual !== $keys) throw new InvalidArgumentException('Invalid fixture fields.');
    }

    public static function rows(string $directory, string $file): array
    {
        $path = $directory.'/'.$file;
        if (!is_file($path) || is_link($path) || is_link($directory) || filesize($path) > 65536) {
            throw new RuntimeException('Invalid fixture catalog file.');
        }
        $raw = file_get_contents($path);
        if ($raw === false) throw new RuntimeException('Fixture catalog unavailable.');
        $data = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
        if (!is_array($data)) throw new InvalidArgumentException('Invalid catalog.');
        // Immutable versioned fixture files use canonical JSON. A round-trip rejects
        // duplicate object members (which json_decode otherwise silently overwrites).
        $canonical = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n";
        if ($raw !== $canonical) throw new InvalidArgumentException('Noncanonical or ambiguous fixture JSON.');
        self::exact($data, ['version','simulated','mode','rows']);
        if ($data['version'] !== 'F2-G1-v3' || $data['simulated'] !== true || $data['mode'] !== 'fixture_only'
            || !is_array($data['rows']) || !array_is_list($data['rows']) || $data['rows'] === []) {
            throw new InvalidArgumentException('Invalid fixture catalog metadata.');
        }
        return $data['rows'];
    }

    public static function key(mixed $key): string
    {
        if (!is_string($key) || !preg_match('/^[A-Z][A-Z0-9_]{1,63}$/D', $key)) {
            throw new InvalidArgumentException('Invalid fixture key.');
        }
        return $key;
    }

    public static function unique(array $rows, string $key): array
    {
        if (!array_is_list($rows) || $rows === []) throw new InvalidArgumentException('Invalid fixture rows.');
        $index = [];
        foreach ($rows as $row) {
            if (!is_array($row)) throw new InvalidArgumentException('Invalid fixture row.');
            $id = self::key($row[$key] ?? null);
            if (isset($index[$id])) throw new InvalidArgumentException('Duplicate fixture key.');
            $index[$id] = $row;
        }
        return $index;
    }
}
