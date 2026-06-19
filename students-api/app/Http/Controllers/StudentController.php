<?php

namespace App\Http\Controllers;

use App\Enums\Department;
use App\Http\Requests\StoreStudentRequest;
use App\Http\Requests\UpdateStudentRequest;
use App\Http\Resources\StudentResource;
use App\Models\Student;
use App\Support\StudentCredentialService;
use App\Support\StudentImporter;
use App\Support\StudentNumberGenerator;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentController extends Controller
{
    private const SORTABLE = ['student_number', 'first_name', 'last_name', 'date_of_birth', 'status', 'created_at'];

    /**
     * GET /api/students
     * Filters: ?search= ?status= ?nationality_id=
     * Sort:    ?sort=last_name&direction=asc
     * Paging:  ?per_page=15  (max 100)
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $sort = in_array($request->query('sort'), self::SORTABLE, true)
            ? $request->query('sort')
            : 'created_at';

        $direction = $request->query('direction') === 'asc' ? 'asc' : 'desc';

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        $students = Student::query()
            ->with(['nationality', 'supervisor'])
            ->search($request->query('search'))
            ->status($request->query('status'))
            ->when($request->filled('nationality_id'), fn ($q) => $q->where('nationality_id', $request->integer('nationality_id')))
            ->orderBy($sort, $direction)
            ->orderBy('id', $direction) // tiebreaker for stable paging
            ->paginate($perPage)
            ->withQueryString();

        return StudentResource::collection($students);
    }

    /**
     * POST /api/students
     */
    public function store(StoreStudentRequest $request): StudentResource
    {
        $data = $request->validated();

        $student = DB::transaction(function () use ($data) {
            if (empty($data['student_number'])) {
                $data['student_number'] = app(StudentNumberGenerator::class)->next();
            }

            if (empty($data['department'])) {
                $data['department'] = Arr::random(Department::values());
            }

            $student = new Student($data);

            // Silently generate & store credentials on creation (no PDF here).
            // Plain password is intentionally discarded.
            app(StudentCredentialService::class)->generateFor($student);
            $student->save();

            return $student;
        });

        // Reload so DB-side defaults (e.g. status) are reflected in the response.
        $student->refresh();

        return new StudentResource($student->load(['nationality', 'supervisor']));
    }

    /**
     * GET /api/students/{student}
     */
    public function show(Student $student): StudentResource
    {
        return new StudentResource($student->load(['nationality', 'supervisor']));
    }

    /**
     * PUT/PATCH /api/students/{student}
     */
    public function update(UpdateStudentRequest $request, Student $student): StudentResource
    {
        $student->update($request->validated());

        return new StudentResource($student->load(['nationality', 'supervisor']));
    }

    /**
     * DELETE /api/students/{student}
     */
    public function destroy(Student $student): \Illuminate\Http\Response
    {
        $student->delete();

        return response()->noContent();
    }

    /**
     * DELETE /api/students  (bulk)
     * Body: { "ids": [1, 2, 3] }
     * Deletes all matching students in a single query.
     */
    public function destroyMany(Request $request): \Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $deleted = Student::whereIn('id', $validated['ids'])->delete();

        return response()->json(['deleted' => $deleted]);
    }

    /**
     * POST /api/students/import
     * Multipart body: file=<xlsx|xls|csv>
     * Returns { imported, failed, errors: [{ row, messages }] }.
     */
    public function import(Request $request): \Illuminate\Http\JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:5120'],
        ]);

        $importer = new StudentImporter();
        $summary = $importer->import($request->file('file')->getRealPath());

        return response()->json($summary);
    }

    /**
     * POST /api/students/{student}/credentials
     * Regenerates the student's password (and creates a username if missing),
     * then streams a downloadable welcome PDF containing the plain-text password.
     * The plain password is generated → hashed for DB → handed to the PDF → discarded.
     */
    public function credentials(Student $student): \Symfony\Component\HttpFoundation\Response
    {
        $plainPassword = DB::transaction(function () use ($student) {
            $plain = app(StudentCredentialService::class)->generateFor($student);
            $student->save();

            return $plain;
        });

        $pdf = Pdf::loadView('pdf.credentials', [
            'student' => $student,
            'password' => $plainPassword,
            'appName' => config('portal.app_name'),
            'portalUrl' => config('portal.url'),
            'adminContact' => config('portal.admin_contact'),
            'generatedAt' => now(),
        ]);

        // Content-Disposition: attachment
        return $pdf->download("credentials-{$student->student_number}.pdf");
    }

    /**
     * GET /api/students/template
     * Streams an .xlsx template with the expected columns + example rows.
     */
    public function template(): StreamedResponse
    {
        $headers = StudentImporter::COLUMNS;

        $examples = [
            ['John', 'Doe', 'male', '2003-09-15', 'United States', '+1 202 555 0100', 'COM', 'active', ''],
            ['Jane', 'Roe', 'female', '2002-05-22', 'France', '', 'MAT', '', ''],
        ];

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Students');
        $sheet->fromArray($headers, null, 'A1');
        $sheet->fromArray($examples, null, 'A2');

        // Bold header row + sensible column widths.
        $colCount = count($headers);
        $lastCol = Coordinate::stringFromColumnIndex($colCount);
        $sheet->getStyle("A1:{$lastCol}1")->getFont()->setBold(true);
        for ($c = 1; $c <= $colCount; $c++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setAutoSize(true);
        }
        // Keep the date column (D = date_of_birth) as text so "2003-09-15" is not reformatted.
        $sheet->getStyle('D2:D1000')->getNumberFormat()->setFormatCode('@');

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, 'students_import_template.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
