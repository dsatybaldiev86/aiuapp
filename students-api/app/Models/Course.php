<?php

namespace App\Models;

use App\Enums\Department;
use App\Enums\GradingType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Course extends Model
{
    protected $fillable = [
        'code',
        'credits',
        'title_en',
        'department',
        'grading_type',
        'manually_entering_grade',
    ];

    protected function casts(): array
    {
        return [
            'credits' => 'integer',
            'department' => Department::class,
            'grading_type' => GradingType::class,
            'manually_entering_grade' => 'boolean',
        ];
    }

    public function prerequisites(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'course_prerequisite', 'course_id', 'prerequisite_id')
            ->withPivot('type');
    }

    public function prerequisitesOneOf(): BelongsToMany
    {
        return $this->prerequisites()->wherePivot('type', 'one_of');
    }

    public function prerequisitesAll(): BelongsToMany
    {
        return $this->prerequisites()->wherePivot('type', 'all');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        return $query->where(fn (Builder $q) => $q
            ->where('code', 'ilike', '%' . $term . '%')
            ->orWhere('title_en', 'ilike', '%' . $term . '%'));
    }
}
