<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ScreeningResource;
use App\Models\Screening;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ScreeningController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Screening::query()->with(['user', 'genre', 'tags']);

        if ($request->filled('genre')) {
            $query->whereHas(
                'genre',
                fn (Builder $q): Builder => $q->where('slug', $request->query('genre')),
            );
        }

        return ScreeningResource::collection($query->latest()->paginate(10));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(Screening $screening): ScreeningResource
    {
        $screening->load(['user', 'genre', 'tags']);

        return new ScreeningResource($screening);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Screening $screening)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Screening $screening)
    {
        //
    }
}
