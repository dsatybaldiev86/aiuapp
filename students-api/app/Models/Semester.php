<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Semester extends Model
{
    protected $fillable = ['term', 'year', 'is_current'];

    protected $appends = ['name'];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'is_current' => 'boolean',
        ];
    }

    /** Display name, e.g. "Fall 2026". */
    protected function name(): Attribute
    {
        return Attribute::get(fn () => ucfirst($this->term) . ' ' . $this->year);
    }

    /** Sort weight so terms order Spring → Summer → Fall within a year. */
    public static function termOrder(string $term): int
    {
        return ['spring' => 1, 'summer' => 2, 'fall' => 3][$term] ?? 9;
    }
}
