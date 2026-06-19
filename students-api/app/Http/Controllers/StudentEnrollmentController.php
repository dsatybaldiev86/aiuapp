<?php

namespace App\Http\Controllers;

use App\Models\CourseSection;
use App\Models\Enrollment;
use App\Models\Semester;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class StudentEnrollmentController extends Controller
{
    /**
     * GET /api/student/sections — sections offered this semester, with the
     * student's request status for each.
     */
    public function index(Request $request)
    {
        $student = $this->student($request);
        $current = Semester::where('is_current', true)->first();

        $enrollmentBySection = Enrollment::where('student_id', $student->id)
            ->get(['course_section_id', 'status', 'remarks', 'acknowledged_at'])
            ->keyBy('course_section_id');

        $sections = $current
            ? CourseSection::with(['course', 'instructor'])
                ->withCount(['students as registers' => fn ($q) => $q->where('course_section_student.status', '!=', 'rejected')])
                ->where('semester_id', $current->id)
                ->orderBy('course_id')->orderBy('section_number')->get()
            : collect();

        return [
            'semester' => $current?->name,
            'sections' => $sections->map(function (CourseSection $s) use ($enrollmentBySection) {
                $code = $s->course?->code;
                $enrollment = $enrollmentBySection[$s->id] ?? null;

                return [
                    'id' => $s->id,
                    'course_code' => $code,
                    'course_title' => $s->course?->title_en,
                    'course_section' => $code ? "{$code} Section {$s->section_number}" : "Section {$s->section_number}",
                    'instructor' => $s->instructor?->name,
                    'faculty' => $s->faculty,
                    'available_seats' => $s->available_seats,
                    'registers' => $s->registers,
                    'is_full' => $s->registers >= $s->available_seats,
                    'status' => $enrollment?->status,
                    'remarks' => $enrollment?->remarks,
                    // A decision the student hasn't dismissed yet (drives the notices).
                    'unseen' => in_array($enrollment?->status, ['supervisor_approved', 'rejected'], true)
                        && $enrollment?->acknowledged_at === null,
                ];
            })->values(),
        ];
    }

    /**
     * POST /api/student/sections/{section}/enroll — submit an enrollment request.
     */
    public function enroll(Request $request, CourseSection $section)
    {
        $student = $this->student($request);
        $current = Semester::where('is_current', true)->first();

        if (! $current || $section->semester_id !== $current->id) {
            throw ValidationException::withMessages(['section' => ['This section is not open for the current semester.']]);
        }

        $existing = Enrollment::where('course_section_id', $section->id)->where('student_id', $student->id)->first();
        if ($existing && in_array($existing->status, Enrollment::ACTIVE, true)) {
            throw ValidationException::withMessages(['section' => ['You already have a request for this section.']]);
        }

        $sameCourse = Enrollment::where('student_id', $student->id)
            ->whereIn('status', Enrollment::ACTIVE)
            ->whereHas('courseSection', fn ($q) => $q->where('semester_id', $current->id)->where('course_id', $section->course_id))
            ->exists();
        if ($sameCourse) {
            throw ValidationException::withMessages(['section' => ['You already have a request for another section of this course.']]);
        }

        $active = Enrollment::where('course_section_id', $section->id)->whereIn('status', Enrollment::ACTIVE)->count();
        if ($active >= $section->available_seats) {
            throw ValidationException::withMessages(['section' => ['This section is full.']]);
        }

        // updateOrCreate allows re-requesting after a rejection.
        Enrollment::updateOrCreate(
            ['course_section_id' => $section->id, 'student_id' => $student->id],
            ['status' => 'pending', 'reviewed_by' => null, 'remarks' => null, 'reviewed_at' => null, 'acknowledged_at' => null]
        );

        return response()->json(['message' => 'Enrollment request submitted']);
    }

    /**
     * POST /api/student/sections/acknowledge  { section_ids: [int, ...] }
     *
     * Marks the supervisor's decision(s) as seen so the dashboard notice clears.
     * Stays dismissed until a new decision resets acknowledged_at.
     */
    public function acknowledge(Request $request)
    {
        $student = $this->student($request);

        $data = $request->validate([
            'section_ids' => ['required', 'array', 'min:1'],
            'section_ids.*' => ['integer'],
        ]);

        Enrollment::where('student_id', $student->id)
            ->whereIn('course_section_id', $data['section_ids'])
            ->update(['acknowledged_at' => now()]);

        return response()->json(['message' => 'Acknowledged']);
    }

    /**
     * DELETE /api/student/sections/{section}/enroll — withdraw the request.
     */
    public function drop(Request $request, CourseSection $section)
    {
        $student = $this->student($request);
        Enrollment::where('course_section_id', $section->id)->where('student_id', $student->id)->delete();

        return response()->json(['message' => 'Request withdrawn']);
    }

    private function student(Request $request): Student
    {
        $student = $request->user();
        abort_unless($student instanceof Student, 403);

        return $student;
    }
}
