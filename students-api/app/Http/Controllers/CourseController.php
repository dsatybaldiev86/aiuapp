<?php

namespace App\Http\Controllers;

use App\Enums\Department;
use App\Enums\GradingType;
use App\Http\Resources\CourseResource;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CourseController extends Controller
{
    /**
     * GET /api/courses  ?search= ?department= ?per_page=
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max((int) $request->query('per_page', 15), 1), 200);

        $courses = Course::query()
            ->with(['prerequisitesOneOf', 'prerequisitesAll'])
            ->search($request->query('search'))
            ->when($request->filled('department'), fn ($q) => $q->where('department', $request->query('department')))
            ->orderBy('code')
            ->paginate($perPage)
            ->withQueryString();

        return CourseResource::collection($courses);
    }

    /**
     * GET /api/courses/options — lightweight list for prerequisite pickers.
     */
    public function options()
    {
        return Course::orderBy('code')->get(['id', 'code', 'title_en']);
    }

    public function store(Request $request): CourseResource
    {
        $data = $this->validateData($request, creating: true);

        $course = DB::transaction(function () use ($data) {
            $course = Course::create($data);
            $this->syncPrerequisites($course, $data['prerequisites_one_of'] ?? [], $data['prerequisites_all'] ?? []);

            return $course;
        });

        return new CourseResource($course->load(['prerequisitesOneOf', 'prerequisitesAll']));
    }

    public function show(Course $course): CourseResource
    {
        return new CourseResource($course->load(['prerequisitesOneOf', 'prerequisitesAll']));
    }

    public function update(Request $request, Course $course): CourseResource
    {
        $data = $this->validateData($request, creating: false, course: $course);

        DB::transaction(function () use ($course, $data) {
            $course->update($data);
            if (array_key_exists('prerequisites_one_of', $data) || array_key_exists('prerequisites_all', $data)) {
                $this->syncPrerequisites($course, $data['prerequisites_one_of'] ?? [], $data['prerequisites_all'] ?? []);
            }
        });

        return new CourseResource($course->load(['prerequisitesOneOf', 'prerequisitesAll']));
    }

    public function destroy(Course $course): \Illuminate\Http\Response
    {
        $course->delete();

        return response()->noContent();
    }

    private function validateData(Request $request, bool $creating, ?Course $course = null): array
    {
        $req = $creating ? 'required' : 'sometimes';

        return $request->validate([
            'code' => [$req, 'string', 'max:50', Rule::unique('courses', 'code')->ignore($course?->id)],
            'credits' => [$req, 'integer', 'min:0', 'max:99'],
            'title_en' => [$req, 'string', 'max:255'],
            'department' => [$req, Rule::in(Department::values())],
            'grading_type' => [$req, Rule::in(GradingType::values())],
            'manually_entering_grade' => ['boolean'],
            'prerequisites_one_of' => ['array'],
            'prerequisites_one_of.*' => ['integer', 'exists:courses,id'],
            'prerequisites_all' => ['array'],
            'prerequisites_all.*' => ['integer', 'exists:courses,id'],
        ]);
    }

    private function syncPrerequisites(Course $course, array $oneOf, array $all): void
    {
        $course->prerequisites()->detach();

        foreach (array_unique($oneOf) as $id) {
            if ((int) $id !== $course->id) {
                $course->prerequisites()->attach($id, ['type' => 'one_of']);
            }
        }
        foreach (array_unique($all) as $id) {
            if ((int) $id !== $course->id) {
                $course->prerequisites()->attach($id, ['type' => 'all']);
            }
        }
    }
}
