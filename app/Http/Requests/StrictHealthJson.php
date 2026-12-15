<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Services\Patient\PatientServiceException as Guard;

final class StrictHealthJson
{
    public const MAX_BYTES = 16384;

    public static function parse(#[\SensitiveParameter] string $raw, string $media, bool $query): array
    {
        Guard::require(strlen($raw) <= self::MAX_BYTES, 413);
        Guard::require((bool) preg_match('~^application/json(?:\s*;\s*charset\s*=\s*(?:utf-8|"utf-8"))?$~iD', trim($media)), 415);
        Guard::require(! $query);
        try {
            // At most root -> changes -> collection. Decode objects separately from lists.
            $root = json_decode($raw, false, 4, JSON_THROW_ON_ERROR);
            Guard::require($root instanceof \stdClass && (array) $root !== []);
            self::uniqueMembers($raw);

            return (array) $root;
        } catch (\JsonException) {
            throw new Guard(422);
        }
    }

    // Syntax has already been checked. Only a string followed by ':' can be a key.
    // Decode each key before comparing so Unicode escapes cannot hide duplicates.
    private static function uniqueMembers(#[\SensitiveParameter] string $raw): void
    {
        $seen = [];
        for ($i = 0, $n = strlen($raw); $i < $n; $i++) {
            if ($raw[$i] === '{') {
                $seen[] = [];
            } elseif ($raw[$i] === '}') {
                array_pop($seen);
            } elseif ($raw[$i] === '"') {
                $start = $i;
                while ($raw[++$i] !== '"') {
                    if ($raw[$i] === '\\') {
                        $i++;
                    }
                }
                $next = $i + 1;
                $next += strspn($raw, " \r\n\t", $next);
                if (($raw[$next] ?? '') === ':') {
                    $key = json_decode(substr($raw, $start, $i - $start + 1), false, 2, JSON_THROW_ON_ERROR);
                    $depth = count($seen) - 1;
                    Guard::require(! isset($seen[$depth][$key]));
                    $seen[$depth][$key] = true;
                }
            }
        }
    }

    public static function text(#[\SensitiveParameter] mixed $value, int $max): void
    {
        Guard::require(is_string($value) && mb_check_encoding($value, 'UTF-8')
            && mb_strlen($value, 'UTF-8') <= $max && preg_match('/\S/u', $value) === 1
            && preg_match('/[\p{Cc}\p{Cf}]/u', $value) === 0);
    }
}
