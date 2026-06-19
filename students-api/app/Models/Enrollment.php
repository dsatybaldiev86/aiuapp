<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Enrollment extends Model
{
    protected $table = 'course_section_student';

    protected $fillable = [
        'course_section_id',
        'student_id',
        'status',
        'reviewed_by',
        'remarks',
        'reviewed_at',
        'acknowledged_at',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
            'acknowledged_at' => 'datetime',
        ];
    }

    public const ACTIVE = ['pending', 'supervisor_approved', 'approved'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function courseSection(): BelongsTo
    {
        return $this->belongsTo(CourseSection::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
