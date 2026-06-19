<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\CourseSectionController;
use App\Http\Controllers\EnrollmentApprovalController;
use App\Http\Controllers\NationalityController;
use App\Http\Controllers\SemesterController;
use App\Http\Controllers\StudentAuthController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentEnrollmentController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => ['status' => 'ok']);

// Admin authentication
Route::post('login', [AuthController::class, 'login']);
Route::middleware('auth:sanctum')->group(function () {
    Route::get('me', [AuthController::class, 'me']);
    Route::post('logout', [AuthController::class, 'logout']);
});

// Student portal — authenticated via the unified /login endpoint (student token).
Route::middleware('auth:sanctum')->group(function () {
    Route::get('student/me', [StudentAuthController::class, 'me']);
    Route::post('student/change-password', [StudentAuthController::class, 'changePassword']);

    // Course-section selection (enrollment)
    Route::get('student/sections', [StudentEnrollmentController::class, 'index']);
    Route::post('student/sections/acknowledge', [StudentEnrollmentController::class, 'acknowledge']);
    Route::post('student/sections/{section}/enroll', [StudentEnrollmentController::class, 'enroll']);
    Route::delete('student/sections/{section}/enroll', [StudentEnrollmentController::class, 'drop']);
});

// Bulk delete (single request) — must be declared before the apiResource.
Route::delete('students', [StudentController::class, 'destroyMany']);

// Excel import + downloadable template — declared before apiResource so the
// literal segments aren't captured by students/{student}.
Route::get('students/template', [StudentController::class, 'template']);
Route::post('students/import', [StudentController::class, 'import']);

// Generate (reset) credentials + download welcome PDF (admin action).
Route::post('students/{student}/credentials', [StudentController::class, 'credentials']);

Route::apiResource('students', StudentController::class);

// Masquerade (impersonation) — declared before the users apiResource.
Route::post('users/{user}/masquerade', [UserController::class, 'masquerade']);
Route::get('users/options', [UserController::class, 'options']);
Route::apiResource('users', UserController::class);

// Courses ("Main Course")
Route::get('courses/options', [CourseController::class, 'options']);
Route::apiResource('courses', CourseController::class);

// Course sections (offerings per semester)
Route::apiResource('course-sections', CourseSectionController::class)->except(['show']);

// Enrollment approvals (supervisor review queue) — grouped per student,
// approved/rejected in a single batch action.
Route::get('enrollments/pending', [EnrollmentApprovalController::class, 'pending']);
Route::post('enrollments/approve', [EnrollmentApprovalController::class, 'approve']);
Route::post('enrollments/reject', [EnrollmentApprovalController::class, 'reject']);

// Semesters (current-term configuration)
Route::get('semesters/current', [SemesterController::class, 'current']);
Route::post('semesters/{semester}/set-current', [SemesterController::class, 'setCurrent']);
Route::get('semesters', [SemesterController::class, 'index']);
Route::post('semesters', [SemesterController::class, 'store']);

Route::get('roles', fn () => \App\Models\Role::orderBy('name')->get(['id', 'slug', 'name']));
Route::get('nationalities', [NationalityController::class, 'index']);
