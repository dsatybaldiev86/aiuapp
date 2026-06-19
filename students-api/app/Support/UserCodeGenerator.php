<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Generates a user code: <2-digit registration year><5-digit sequence>,
 * e.g. "2600001". The sequence resets per year.
 *
 * MUST be called inside a DB transaction (takes a per-year advisory lock so
 * concurrent registrations can't produce duplicate codes).
 */
class UserCodeGenerator
{
    public function next(?Carbon $registeredAt = null): string
    {
        $yy = ($registeredAt ?? now())->format('y');

        DB::select('SELECT pg_advisory_xact_lock(?)', [crc32('user_code:' . $yy)]);

        $maxSeq = (int) User::query()
            ->where('code', 'like', $yy . '%')
            ->whereRaw('char_length(code) = 7')
            ->selectRaw('coalesce(max(cast(substr(code, 3) as integer)), 0) as seq')
            ->value('seq');

        return $yy . str_pad((string) ($maxSeq + 1), 5, '0', STR_PAD_LEFT);
    }
}
