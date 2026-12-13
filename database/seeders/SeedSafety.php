<?php
declare(strict_types=1);
namespace Database\Seeders;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** No writes before validating effective configuration AND actual server identity. */
final class SeedSafety
{
    public static function testing(): Connection { return self::guard(false); }
    public static function accounts(): Connection { return self::guard(true); }
    private static function guard(bool $allowLocal): Connection
    {
        $testing = app()->environment('testing');
        if (!$testing && (!$allowLocal || !app()->environment('local'))) {
            throw new RuntimeException('Synthetic seeding is not allowed in this environment.');
        }
        $database = $testing ? 'sehati_test' : 'sehati_dev';
        $role = $testing ? 'postgres' : 'sehati_dev_app';
        $c = config('database.connections.pgsql');
        if (app()->configurationIsCached() || config('database.default') !== 'pgsql'
            || ($c['driver'] ?? null) !== 'pgsql' || ($c['host'] ?? null) !== '127.0.0.1'
            || (string) ($c['port'] ?? '') !== '5432' || ($c['database'] ?? null) !== $database
            || ($c['username'] ?? null) !== $role || !empty($c['url'])
            || ($testing && (($c['sslmode'] ?? null) !== 'disable'
                || config('app.debug') !== false || config('session.driver') !== 'array'
                || config('cache.default') !== 'array' || config('queue.default') !== 'sync'))) {
            throw new RuntimeException('Synthetic seeding blocked: effective database configuration mismatch.');
        }
        $address = '127.0.0.1';
        if ($testing && getenv('GITHUB_ACTIONS') === 'true') {
            $address = getenv('SEHATI_CI_DB_SERVER_ADDR');
            if (!filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                throw new RuntimeException('Synthetic seeding blocked: missing CI service address.');
            }
        }
        $db = DB::connection();
        $actual = $db->selectOne("SELECT current_database() AS db, current_user AS role, host(inet_server_addr()) AS addr, inet_server_port() AS port, current_schema() AS schema, current_setting('server_version_num')::int AS version, pg_is_in_recovery() AS recovery");
        if ($actual->db !== $database || $actual->role !== $role || $actual->addr !== $address
            || (int) $actual->port !== 5432 || $actual->schema !== 'public'
            || (int) $actual->version < 160000 || (int) $actual->version >= 170000 || (bool) $actual->recovery) {
            throw new RuntimeException('Synthetic seeding blocked: actual database identity mismatch.');
        }
        return $db;
    }
}
