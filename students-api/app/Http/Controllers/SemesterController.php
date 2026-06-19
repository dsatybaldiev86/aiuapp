<?php

namespace App\Http\Controllers;

use App\Models\Semester;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SemesterController extends Controller
{
    /**
     * GET /api/semesters — chronological list.
     */
    public function index()
    {
        return Semester::query()
            ->orderBy('year')
            ->orderByRaw("CASE term WHEN 'spring' THEN 1 WHEN 'summer' THEN 2 WHEN 'fall' THEN 3 ELSE 9 END")
            ->get();
    }

    /**
     * GET /api/semesters/current — the active semester (or null).
     */
    public function current()
    {
        return Semester::where('is_current', true)->first();
    }

    /**
     * POST /api/semesters  { term, year }
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'term' => ['required', 'in:spring,summer,fall'],
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
        ]);

        if (Semester::where('term', $data['term'])->where('year', $data['year'])->exists()) {
            throw ValidationException::withMessages(['year' => ['This semester already exists.']]);
        }

        return response()->json(Semester::create($data), 201);
    }

    /**
     * POST /api/semesters/{semester}/set-current — make this the active semester.
     */
    public function setCurrent(Semester $semester)
    {
        DB::transaction(function () use ($semester) {
            Semester::where('is_current', true)->update(['is_current' => false]);
            $semester->update(['is_current' => true]);
        });

        return $semester->fresh();
    }
}
