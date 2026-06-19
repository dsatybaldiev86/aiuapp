<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CourseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'credits' => (int) $this->credits,
            'title_en' => $this->title_en,
            'department' => $this->department?->value,
            'grading_type' => $this->grading_type?->value,
            'grading_type_label' => $this->grading_type?->label(),
            'manually_entering_grade' => (bool) $this->manually_entering_grade,
            'prerequisites_one_of' => $this->whenLoaded('prerequisitesOneOf', fn () => $this->prerequisitesOneOf->map($this->mapPrereq())),
            'prerequisites_all' => $this->whenLoaded('prerequisitesAll', fn () => $this->prerequisitesAll->map($this->mapPrereq())),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }

    private function mapPrereq(): callable
    {
        return fn ($c) => [
            'id' => $c->id,
            'code' => $c->code,
            'title_en' => $c->title_en,
        ];
    }
}
