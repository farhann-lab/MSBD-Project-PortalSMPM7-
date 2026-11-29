<?php

namespace App\Support;

use Illuminate\Database\QueryException;

final class StoredProcedureError
{
    public static function message(QueryException $exception, string $fallback): string
    {
        if (($exception->errorInfo[0] ?? null) === '45000' && ! empty($exception->errorInfo[2])) {
            return $exception->errorInfo[2];
        }

        report($exception);

        return $fallback;
    }
}
