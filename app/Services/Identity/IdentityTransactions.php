<?php

declare(strict_types=1);
namespace App\Services\Identity;

use Illuminate\Support\Facades\DB;

/** Never expose SQL bindings or automatically repeat a state-changing transaction. */
final class IdentityTransactions
{
    public static function outside(): void
    {
        if(DB::transactionLevel()!==0)throw new \LogicException('Identity service requires no outer transaction.');
    }
    public static function run(callable $callback): mixed
    {
        try { return DB::transaction($callback,1); }
        catch (\PDOException $e) {
            $state=(string)($e->errorInfo[0]??$e->getCode());
            throw new IdentityServiceException(in_array($state,['55P03','40P01','40001'],true)?409:503);
        }
    }
}
