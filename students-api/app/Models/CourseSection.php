<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class CourseSection extends Model
{
    protected $fillable = [
        'course_id',
        'semester_id',
        'section_number',
        'instructor_id',
        'supervisor_id',
        'restrict_group',
        'suggestion_group',
        'faculty',
        'available_seats',
    ];

    protected function casts(): array
    {
        return [
            'section_number' => 'integer',
            'available_seats' => 'integer',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'course_section_student')->withTimestamps();
    }
}
