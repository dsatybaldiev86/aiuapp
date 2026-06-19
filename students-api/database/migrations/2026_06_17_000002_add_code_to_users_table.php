<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('code', 7)->nullable()->unique()->after('id');
        });

        // Backfill: <2-digit registration year><5-digit sequence>, sequence per year.
        $counters = [];
        foreach (DB::table('users')->orderBy('id')->get(['id', 'created_at']) as $u) {
            $yy = Carbon::parse($u->created_at ?? now())->format('y');
            $counters[$yy] = ($counters[$yy] ?? 0) + 1;
            $code = $yy . str_pad((string) $counters[$yy], 5, '0', STR_PAD_LEFT);
            DB::table('users')->where('id', $u->id)->update(['code' => $code]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropColumn('code');
        });
    }
};
