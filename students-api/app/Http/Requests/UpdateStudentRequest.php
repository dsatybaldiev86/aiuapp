<?php

namespace App\Http\Requests;

use App\Enums\Department;
use App\Enums\Gender;
use App\Enums\StudentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $studentId = $this->route('student')?->id;

        return [
            'student_number' => ['sometimes', 'string', 'max:20', Rule::unique('students', 'student_number')->ignore($studentId)],
            'first_name' => ['sometimes', 'string', 'max:255'],
            'last_name' => ['sometimes', 'string', 'max:255'],
            'gender' => ['sometimes', Rule::enum(Gender::class)],
            'date_of_birth' => ['sometimes', 'date', 'before:today'],
            'nationality_id' => ['sometimes', 'integer', 'exists:nationalities,id'],
            'supervisor_id' => ['nullable', 'integer', 'exists:users,id'],
            'email' => ['sometimes', 'email', 'max:255', Rule::unique('students', 'email')->ignore($studentId)],
            'phone' => ['nullable', 'string', 'max:255'],
            'photo_url' => ['nullable', 'url', 'max:255'],
            'status' => ['sometimes', Rule::enum(StudentStatus::class)],
            'department' => ['sometimes', Rule::enum(Department::class)],
        ];
    }
}
