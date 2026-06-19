<?php

namespace App\Support;

use App\Models\Student;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Single source of truth for generating student portal credentials.
 * Used both on student creation (silently) and on the manual "Generate
 * Credentials" admin action (which also produces the welcome PDF).
 */
class StudentCredentialService
{
    /**
     * Generate (or reset) credentials on the given student instance.
     *
     * - Username is created only if the student doesn't already have one
     *   (regeneration keeps the same username and just resets the password).
     * - A fresh random password is generated, hashed onto the model, and the
     *   plain text is RETURNED ONLY (never stored or logged).
     *
     * This method does NOT persist — the caller saves within its own transaction.
     *
     * @return string The plain-text password (hand straight to the PDF, then discard).
     */
    public function generateFor(Student $student): string
    {
        if (empty($student->username)) {
            $student->username = $this->uniqueUsername($student->first_name, $student->last_name);
        }

        // Institutional email mirrors the username: <username>@<domain>.
        $student->email = $student->username . '@' . config('portal.student_email_domain');

        $plainPassword = $this->randomPassword();

        $student->password_hash = Hash::make($plainPassword);
        $student->is_temporary_password = true;
        $student->credentials_generated_at = now();

        return $plainPassword;
    }

    /**
     * Build a unique username: first initial + last name, lowercased & ASCII-only.
     * Collisions get an incrementing numeric suffix (jdoe, jdoe1, jdoe2, ...).
     */
    public function uniqueUsername(string $firstName, string $lastName): string
    {
        $base = $this->normalize(mb_substr(trim($firstName), 0, 1) . trim($lastName));

        if ($base === '') {
            $base = 'student';
        }

        $username = $base;
        $suffix = 0;

        while (Student::where('username', $username)->exists()) {
            $suffix++;
            $username = $base . $suffix;
        }

        return $username;
    }

    /**
     * Transliterate non-ASCII (José -> jose), lowercase, and strip anything
     * that isn't a-z/0-9 (spaces, hyphens, apostrophes: O'Brien -> obrien).
     */
    private function normalize(string $value): string
    {
        return preg_replace('/[^a-z0-9]/', '', Str::lower(Str::ascii($value)));
    }

    /**
     * Cryptographically secure 8-character alphanumeric password.
     * Str::random() uses random_bytes() internally and returns [A-Za-z0-9].
     */
    private function randomPassword(int $length = 8): string
    {
        return Str::random($length);
    }
}
