<?php

namespace App\Models;

use App\Enums\Department;
use App\Enums\Gender;
use App\Enums\StudentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Laravel\Sanctum\HasApiTokens;

class Student extends Model
{
    use HasApiTokens, HasFactory;

    /**
     * Credential fields are set only by StudentCredentialService, never mass-assigned.
     */
    protected $hidden = [
        'password_hash',
    ];

    /**
     * In-memory defaults so a freshly created model matches the DB-level default
     * (status column defaults to 'active') before it is re-fetched.
     */
    protected $attributes = [
        'status' => 'active',
    ];

    protected $fillable = [
        'student_number',
        'first_name',
        'last_name',
        'gender',
        'date_of_birth',
        'nationality_id',
        'email',
        'phone',
        'photo_url',
        'status',
        'department',
        'supervisor_id',
    ];

    protected function casts(): array
    {
        return [
            'gender' => Gender::class,
            'status' => StudentStatus::class,
            'department' => Department::class,
            'date_of_birth' => 'date:Y-m-d',
            'is_temporary_password' => 'boolean',
            'credentials_generated_at' => 'datetime',
            'last_login' => 'datetime',
        ];
    }

    public function nationality(): BelongsTo
    {
        return $this->belongsTo(Nationality::class);
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    public function courseSections(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(CourseSection::class, 'course_section_student')
            ->withPivot('status', 'remarks')
            ->withTimestamps();
    }

    /**
     * Case-insensitive partial match across name + email, backed by the pg_trgm GIN index.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->whereRaw("lower(first_name || ' ' || last_name) like ?", ['%' . mb_strtolower($term) . '%'])
                ->orWhere('email', 'ilike', '%' . $term . '%')
                ->orWhere('student_number', 'ilike', '%' . $term . '%');
        });
    }

    public function scopeStatus(Builder $query, ?string $status): Builder
    {
        return $status ? $query->where('status', $status) : $query;
    }
}
