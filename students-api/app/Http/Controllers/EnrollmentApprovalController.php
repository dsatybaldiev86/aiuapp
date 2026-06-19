<?php

namespace App\Http\Controllers;

use App\Models\CourseSection;
use App\Models\Enrollment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EnrollmentApprovalController extends Controller
{
    /**
     * GET /api/enrollments/pending?supervisor_id=
     *
     * Requests awaiting the given supervisor's review, grouped per student so
     * a student's whole course selection can be approved/rejected in one action.
     */
    public function pending(Request $request)
    {
        $supervisorId = $request->integer('supervisor_id');
        if (! $supervisorId) {
            return [];
        }

        return Enrollment::with(['student', 'courseSection.course'])
            ->where('status', 'pending')
            ->whereHas('student', fn ($q) => $q->where('supervisor_id', $supervisorId))
            ->get()
            ->groupBy('student_id')
            ->map(function ($group) {
                $student = $group->first()->student;

                return [
                    'student_id' => $student?->id,
                    'student' => $student ? "{$student->first_name} {$student->last_name}" : null,
                    'student_number' => $student?->student_number,
                    'department' => $student?->department?->value,
                    'requested_at' => $group->max('created_at')?->toIso8601String(),
                    'sections' => $group
                        ->sortBy('id')
                        ->map(fn (Enrollment $e) => [
                            'id' => $e->id,
                            'course_section' => $this->sectionLabel($e->courseSection),
                            'course_title' => $e->courseSection?->course?->title_en,
                        ])->values(),
                ];
            })
            ->sortByDesc('requested_at')
            ->values();
    }

    /**
     * POST /api/enrollments/approve  { reviewer_id?, ids: [int, ...] }
     *
     * Approves every listed (still-pending) request in one go.
     */
    public function approve(Request $request)
    {
        $data = $this->validateBatch($request);

        $count = DB::transaction(fn () => Enrollment::whereIn('id', $data['ids'])
            ->where('status', 'pending')
            ->update([
                'status' => 'supervisor_approved',
                'reviewed_by' => $data['reviewer_id'] ?? null,
                'remarks' => null,
                'reviewed_at' => now(),
                'acknowledged_at' => null,
            ]));

        return response()->json(['message' => 'Approved', 'count' => $count]);
    }

    /**
     * POST /api/enrollments/reject  { reviewer_id?, ids: [int, ...], remarks }
     *
     * Rejects every listed request, recording the supervisor's reason on each.
     */
    public function reject(Request $request)
    {
        $data = $this->validateBatch($request, [
            'remarks' => ['required', 'string', 'max:1000'],
        ]);

        $count = DB::transaction(fn () => Enrollment::whereIn('id', $data['ids'])
            ->where('status', 'pending')
            ->update([
                'status' => 'rejected',
                'reviewed_by' => $data['reviewer_id'] ?? null,
                'remarks' => $data['remarks'],
                'reviewed_at' => now(),
                'acknowledged_at' => null,
            ]));

        return response()->json(['message' => 'Rejected', 'count' => $count]);
    }

    /**
     * @param  array<string, mixed>  $extra  Additional validation rules.
     * @return array<string, mixed>
     */
    private function validateBatch(Request $request, array $extra = []): array
    {
        return $request->validate(array_merge([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
            'reviewer_id' => ['nullable', 'integer'],
        ], $extra));
    }

    private function sectionLabel(?CourseSection $section): ?string
    {
        if (! $section) {
            return null;
        }

        $code = $section->course?->code;

        return $code
            ? "{$code} Section {$section->section_number}"
            : "Section {$section->section_number}";
    }
}
