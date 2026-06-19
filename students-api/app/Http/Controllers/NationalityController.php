<?php

namespace App\Http\Controllers;

use App\Http\Resources\NationalityResource;
use App\Models\Nationality;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Cache;

class NationalityController extends Controller
{
    /**
     * GET /api/nationalities
     * Cached — nationalities rarely change.
     */
    public function index(): AnonymousResourceCollection
    {
        $nationalities = Cache::remember(
            'nationalities.all',
            now()->addDay(),
            fn () => Nationality::orderBy('name')->get()
        );

        return NationalityResource::collection($nationalities);
    }
}
