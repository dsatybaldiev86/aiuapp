<?php

namespace App\Support;

use App\Enums\Department;
use App\Enums\Gender;
use App\Enums\StudentStatus;
use App\Models\Nationality;
use App\Models\Student;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Throwable;

class StudentImporter
{
    /** Columns expected in the upload (heading row). Email is auto-generated. */
    public const COLUMNS = [
        'first_name', 'last_name', 'gender', 'date_of_birth',
        'nationality', 'phone', 'department', 'status', 'student_number',
    ];

    public int $imported = 0;

    /** @var array<int, array{row:int, messages:array<int,string>}> */
    public array $errors = [];

    /** @var array<string,int> lowercase nationality name => id */
    private array $nationalityByName = [];

    /** @var array<int,bool> valid nationality ids */
    private array $nationalityIds = [];

    /** @var array<string,bool> student numbers already seen in this file */
    private array $seenNumbers = [];

    public function import(string $path): array
    {
        $nationalities = Nationality::query()->get(['id', 'name']);
        $this->nationalityByName = $nationalities->mapWithKeys(fn ($n) => [mb_strtolower($n->name) => $n->id])->all();
        $this->nationalityIds = $nationalities->pluck('id')->mapWithKeys(fn ($id) => [$id => true])->all();

        $rows = IOFactory::load($path)->getActiveSheet()->toArray(null, true, true, false);

        if (count($rows) < 1) {
            return $this->summary();
        }

        $header = array_map(fn ($h) => $this->normalizeKey((string) $h), $rows[0]);

        for ($i = 1, $n = count($rows); $i < $n; $i++) {
            $raw = $rows[$i];

            // Skip blank rows.
            if (count(array_filter($raw, fn ($v) => $v !== null && trim((string) $v) !== '')) === 0) {
                continue;
            }

            $this->processRow($i + 1, $this->mapRow($header, $raw));
        }

        return $this->summary();
    }

    private function mapRow(array $header, array $raw): array
    {
        $data = [];
        foreach ($header as $idx => $key) {
            if ($key === '') {
                continue;
            }
            $value = $raw[$idx] ?? null;
            $data[$key] = is_string($value) ? trim($value) : $value;
        }

        return $data;
    }

    private function processRow(int $rowNum, array $data): void
    {
        // Resolve nationality (accept the country name or a numeric id).
        $nationalityId = $this->resolveNationality($data['nationality'] ?? null);

        $payload = [
            'first_name' => $data['first_name'] ?? null,
            'last_name' => $data['last_name'] ?? null,
            'gender' => isset($data['gender']) ? mb_strtolower((string) $data['gender']) : null,
            'date_of_birth' => $this->normalizeDate($data['date_of_birth'] ?? null),
            'nationality_id' => $nationalityId,
            'phone' => $data['phone'] ?: null,
            'department' => isset($data['department']) && $data['department'] !== '' ? mb_strtoupper((string) $data['department']) : null,
            'status' => isset($data['status']) && $data['status'] !== '' ? mb_strtolower((string) $data['status']) : null,
            'student_number' => isset($data['student_number']) && $data['student_number'] !== '' ? (string) $data['student_number'] : null,
        ];

        $messages = [];

        // Unknown nationality (name given but not matched).
        if ($nationalityId === null && ! empty($data['nationality'])) {
            $messages[] = "Unknown nationality '{$data['nationality']}'";
        }

        // Within-file duplicate check.
        if ($payload['student_number'] && isset($this->seenNumbers[$payload['student_number']])) {
            $messages[] = 'Duplicate student number within the file';
        }

        $validator = Validator::make($payload, [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'gender' => ['required', Rule::enum(Gender::class)],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'nationality_id' => ['required', 'integer', 'exists:nationalities,id'],
            'phone' => ['nullable', 'string', 'max:255'],
            'department' => ['nullable', Rule::enum(Department::class)],
            'status' => ['nullable', Rule::enum(StudentStatus::class)],
            'student_number' => ['nullable', 'string', 'max:20', 'unique:students,student_number'],
        ]);

        $messages = array_merge($messages, $validator->errors()->all());

        if (! empty($messages)) {
            $this->errors[] = ['row' => $rowNum, 'messages' => array_values(array_unique($messages))];

            return;
        }

        try {
            DB::transaction(function () use ($payload) {
                if (empty($payload['student_number'])) {
                    $payload['student_number'] = app(StudentNumberGenerator::class)->next();
                }
                if (empty($payload['department'])) {
                    $payload['department'] = Arr::random(Department::values());
                }
                if (empty($payload['status'])) {
                    $payload['status'] = StudentStatus::Active->value;
                }

                $student = new Student($payload);

                // Silently generate & store credentials (no PDF on import).
                app(StudentCredentialService::class)->generateFor($student);
                $student->save();
            });

            if ($payload['student_number']) {
                $this->seenNumbers[$payload['student_number']] = true;
            }
            $this->imported++;
        } catch (Throwable $e) {
            $this->errors[] = ['row' => $rowNum, 'messages' => ['Could not save: ' . $e->getMessage()]];
        }
    }

    private function resolveNationality(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value)) {
            $id = (int) $value;

            return isset($this->nationalityIds[$id]) ? $id : null;
        }

        return $this->nationalityByName[mb_strtolower(trim((string) $value))] ?? null;
    }

    private function normalizeDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        // Excel stores dates as numeric serials.
        if (is_numeric($value)) {
            try {
                return ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
            } catch (Throwable) {
                // fall through to string parsing
            }
        }

        try {
            return Carbon::parse((string) $value)->format('Y-m-d');
        } catch (Throwable) {
            return (string) $value; // let validation flag it
        }
    }

    private function normalizeKey(string $key): string
    {
        return str_replace([' ', '-'], '_', mb_strtolower(trim($key)));
    }

    private function summary(): array
    {
        return [
            'imported' => $this->imported,
            'failed' => count($this->errors),
            'errors' => $this->errors,
        ];
    }
}
