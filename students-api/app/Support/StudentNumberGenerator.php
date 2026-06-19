<?php

namespace App\Support;

use App\Models\Student;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class StudentNumberGenerator
{
    /**
     * Build the next student number: <2-digit year><6-digit sequence>, e.g. "26000001".
     * The sequence resets per enrolment year.
     *
     * MUST be called inside a DB transaction — it takes a transaction-level advisory
     * lock so concurrent inserts in the same year cannot produce duplicate numbers.
     */
    public function next(?Carbon $enrolledAt = null): string
    {
        $year = ($enrolledAt ?? now())->format('y');

        // Serialize generation per-year. Lock auto-releases at COMMIT/ROLLBACK.
        DB::select('SELECT pg_advisory_xact_lock(?)', [$this->lockKey($year)]);

        $maxSeq = (int) Student::query()
            ->where('student_number', 'like', $year.'%')
            ->whereRaw('char_length(student_number) = 8')
            ->selectRaw('coalesce(max(cast(substr(student_number, 3) as integer)), 0) as seq')
            ->value('seq');

        return $year.str_pad((string) ($maxSeq + 1), 6, '0', STR_PAD_LEFT);
    }

    private function lockKey(string $year): int
    {
        // Stable 32-bit key derived from the year bucket.
        return crc32('student_number:'.$year);
    }
}
