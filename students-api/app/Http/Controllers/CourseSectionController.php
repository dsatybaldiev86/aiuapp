<?php

namespace App\Http\Controllers;

use App\Http\Resources\CourseSectionResource;
use App\Models\CourseSection;
use App\Models\Semester;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

class CourseSectionController extends Controller
{
    /**
     * GET /api/course-sections  ?semester_id= (defaults to current) ?search=
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $semesterId = $request->integer('semester_id')
            ?: optional(Semester::where('is_current', true)->first())->id;

        $perPage = min(max((int) $request->query('per_page', 50), 1), 200);

        $sections = CourseSection::query()
            ->with(['course', 'semester', 'instructor', 'supervisor'])
            ->withCount('students')
            ->when($semesterId, fn ($q) => $q->where('semester_id', $semesterId))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->query('search') . '%';
                $q->whereHas('course', fn ($c) => $c->where('code', 'ilike', $term)->orWhere('title_en', 'ilike', $term));
            })
            ->orderBy('course_id')
            ->orderBy('section_number')
            ->paginate($perPage)
            ->withQueryString();

        return CourseSectionResource::collection($sections);
    }

    public function store(Request $request): CourseSectionResource
    {
        $data = $this->validateData($request);
        $this->assertUnique($data, null);

        $section = CourseSection::create($data);

        return new CourseSectionResource($section->load(['course', 'semester', 'instructor', 'supervisor'])->loadCount('students'));
    }

    public function update(Request $request, CourseSection $courseSection): CourseSectionResource
    {
        $data = $this->validateData($request);
        $this->assertUnique($data, $courseSection->id);

        $courseSection->update($data);

        return new CourseSectionResource($courseSection->load(['course', 'semester', 'instructor', 'supervisor'])->loadCount('students'));
    }

    public function destroy(CourseSection $courseSection): \Illuminate\Http\Response
    {
        $courseSection->delete();

        return response()->noContent();
    }

    private function validateData(Request $request): array
    {
        return $request->validate([
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'semester_id' => ['required', 'integer', 'exists:semesters,id'],
            'section_number' => ['required', 'integer', 'min:1', 'max:99'],
            'instructor_id' => ['nullable', 'integer', 'exists:users,id'],
            'supervisor_id' => ['nullable', 'integer', 'exists:users,id'],
            'restrict_group' => ['nullable', 'string', 'max:255'],
            'suggestion_group' => ['nullable', 'string', 'max:255'],
            'faculty' => ['nullable', 'string', 'max:255'],
            'available_seats' => ['required', 'integer', 'min:0', 'max:100000'],
        ]);
    }

    private function assertUnique(array $data, ?int $ignoreId): void
    {
        $exists = CourseSection::where('course_id', $data['course_id'])
            ->where('semester_id', $data['semester_id'])
            ->where('section_number', $data['section_number'])
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'section_number' => ['This section already exists for the course in this semester.'],
            ]);
        }
    }
}
