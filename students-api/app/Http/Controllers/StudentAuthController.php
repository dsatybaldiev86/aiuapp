<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class StudentAuthController extends Controller
{
    /**
     * POST /api/student/login  { username, password }
     * Authenticates against the students table and issues a Sanctum token
     * (tagged with the 'student' ability to distinguish it from admin tokens).
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $student = Student::where('username', $credentials['username'])->first();

        if (! $student || ! $student->password_hash || ! Hash::check($credentials['password'], $student->password_hash)) {
            throw ValidationException::withMessages([
                'username' => ['The provided credentials are incorrect.'],
            ]);
        }

        $student->forceFill(['last_login' => now()])->save();

        $token = $student->createToken('student-portal', ['student'])->plainTextToken;

        return response()->json([
            'token' => $token,
            'student' => $this->profile($student),
        ]);
    }

    /**
     * GET /api/student/me  (auth:sanctum, must be a Student token)
     */
    public function me(Request $request)
    {
        $student = $request->user();
        abort_unless($student instanceof Student, 403);

        return response()->json(['student' => $this->profile($student)]);
    }

    /**
     * POST /api/student/change-password  (auth:sanctum, must be a Student token)
     */
    public function changePassword(Request $request)
    {
        $student = $request->user();
        abort_unless($student instanceof Student, 403);

        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (! Hash::check($data['current_password'], $student->password_hash)) {
            throw ValidationException::withMessages([
                'current_password' => ['Current password is incorrect.'],
            ]);
        }

        $student->forceFill([
            'password_hash' => Hash::make($data['password']),
            'is_temporary_password' => false,
        ])->save();

        return response()->json(['message' => 'Password updated successfully']);
    }

    /**
     * Read-only profile payload for the student portal.
     */
    private function profile(Student $student): array
    {
        $student->loadMissing('nationality');

        return [
            'id' => $student->id,
            'student_number' => $student->student_number,
            'first_name' => $student->first_name,
            'last_name' => $student->last_name,
            'email' => $student->email,
            'gender' => $student->gender?->value,
            'date_of_birth' => $student->date_of_birth?->format('Y-m-d'),
            'department' => $student->department?->value,
            'status' => $student->status?->value,
            'nationality' => $student->nationality?->name,
            'enrolled_at' => $student->created_at?->toIso8601String(),
            'is_temporary_password' => $student->is_temporary_password,
            'last_login' => $student->last_login?->toIso8601String(),
        ];
    }
}
