<?php

namespace App\Http\Requests;

use App\Enums\Department;
use App\Enums\Gender;
use App\Enums\StudentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Optional — auto-generated when omitted.
            'student_number' => ['nullable', 'string', 'max:20', 'unique:students,student_number'],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'gender' => ['required', Rule::enum(Gender::class)],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'nationality_id' => ['required', 'integer', 'exists:nationalities,id'],
            'supervisor_id' => ['nullable', 'integer', 'exists:users,id'],
            // Auto-generated as <username>@domain by StudentCredentialService.
            'email' => ['nullable', 'email', 'max:255', 'unique:students,email'],
            'phone' => ['nullable', 'string', 'max:255'],
            'photo_url' => ['nullable', 'url', 'max:255'],
            'status' => ['sometimes', Rule::enum(StudentStatus::class)],
            // Optional — a random department is assigned when omitted.
            'department' => ['nullable', Rule::enum(Department::class)],
        ];
    }
}
