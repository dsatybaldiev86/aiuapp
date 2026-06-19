<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CourseSectionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $code = $this->course?->code;

        return [
            'id' => $this->id,
            'course_id' => $this->course_id,
            'course_code' => $code,
            'course_title' => $this->course?->title_en,
            'section_number' => $this->section_number,
            'course_section' => $code ? "{$code} Section {$this->section_number}" : "Section {$this->section_number}",
            'instructor_id' => $this->instructor_id,
            'instructor' => $this->instructor?->name,
            'supervisor_id' => $this->supervisor_id,
            'supervisor' => $this->supervisor?->name,
            'restrict_group' => $this->restrict_group,
            'suggestion_group' => $this->suggestion_group,
            'faculty' => $this->faculty,
            'available_seats' => $this->available_seats,
            'registers' => $this->students_count ?? $this->students()->count(),
            'semester_id' => $this->semester_id,
            'semester' => $this->semester?->name,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
