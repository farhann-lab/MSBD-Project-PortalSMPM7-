<?php

namespace App\Support;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;

final class StoredProcedureError
{
    public static function message(QueryException $exception, string $fallback, bool $reportBindings = true): string
    {
        if (($exception->errorInfo[0] ?? null) === '45000' && ! empty($exception->errorInfo[2])) {
            return $exception->errorInfo[2];
        }

        if ($reportBindings) {
            report($exception);
        } else {
            Log::error($fallback, [
                'sqlstate' => $exception->errorInfo[0] ?? null,
                'kode_driver' => $exception->errorInfo[1] ?? null,
            ]);
        }

        return $fallback;
    }
}
