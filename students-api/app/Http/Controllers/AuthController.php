<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * POST /api/login
     * Body: { email, password }   (email may be an email, username, or student number)
     *
     * Unified sign-in for everyone. Staff/admins live in the users table,
     * students in the students table — both carry Sanctum tokens, so a single
     * endpoint can authenticate either and return one normalised principal.
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $login = $credentials['email'];

        // 1) Staff / admin user (email or username).
        $user = User::where('email', $login)->orWhere('username', $login)->first();
        if ($user && Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'token' => $user->createToken('dashboard')->plainTextToken,
                'user' => $this->userPayload($user),
            ]);
        }

        // 2) Student (username, email, or student number).
        $student = Student::where('username', $login)
            ->orWhere('email', $login)
            ->orWhere('student_number', $login)
            ->first();
        if ($student && $student->password_hash && Hash::check($credentials['password'], $student->password_hash)) {
            $student->forceFill(['last_login' => now()])->save();

            return response()->json([
                'token' => $student->createToken('student-portal', ['student'])->plainTextToken,
                'user' => $this->studentPayload($student),
            ]);
        }

        throw ValidationException::withMessages([
            'email' => ['The provided credentials are incorrect.'],
        ]);
    }

    /**
     * GET /api/me  (auth:sanctum) — works for both users and students.
     */
    public function me(Request $request)
    {
        $principal = $request->user();

        $payload = $principal instanceof Student
            ? $this->studentPayload($principal)
            : $this->userPayload($principal);

        return response()->json(['user' => $payload]);
    }

    /**
     * POST /api/logout  (auth:sanctum) — revokes the current token (user or student).
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out']);
    }

    private function userPayload(User $user): array
    {
        $user->loadMissing('roles');

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'kind' => 'user',
            'roles' => $user->roles->pluck('slug')->values(),
            'role_labels' => $user->roles->pluck('name')->values(),
            'is_admin' => $user->isAdminLevel(),
            'is_student' => false,
            'student_number' => null,
            'department' => $user->department,
            'is_temporary_password' => false,
        ];
    }

    private function studentPayload(Student $student): array
    {
        return [
            'id' => $student->id,
            'name' => trim($student->first_name.' '.$student->last_name),
            'email' => $student->email,
            'kind' => 'student',
            'roles' => ['student'],
            'role_labels' => ['Student'],
            'is_admin' => false,
            'is_student' => true,
            'student_number' => $student->student_number,
            'department' => $student->department?->value,
            'is_temporary_password' => (bool) $student->is_temporary_password,
        ];
    }
}
