<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreScreeningRequest;
use App\Http\Requests\UpdateScreeningRequest;
use App\Http\Resources\ScreeningResource;
use App\Models\Screening;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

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

        if ($request->filled('tag')) {
            $query->whereHas(
                'tags',
                fn (Builder $q): Builder => $q->where('slug', $request->query('tag')),
            );
        }

        return ScreeningResource::collection($query->latest()->paginate(10));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreScreeningRequest $request): JsonResponse
    {
        $screening = $request->user()->screenings()->create([
            ...$request->safe()->except(['tags']),
            'slug' => Str::slug($request->validated('title')).'-'.Str::random(5),
        ]);

        $screening->tags()->sync($request->validated('tags', []));
        $screening->load(['user', 'genre', 'tags']);

        return (new ScreeningResource($screening))
            ->response()
            ->setStatusCode(201);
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
    public function update(UpdateScreeningRequest $request, Screening $screening): ScreeningResource
    {
        $data = $request->safe()->except(['tags', 'slug']);

        if (array_key_exists('title', $data)) {
            $data['slug'] = Str::slug($data['title']).'-'.Str::random(5);
        }

        $screening->update($data);

        if ($request->has('tags')) {
            $screening->tags()->sync($request->validated('tags', []));
        }

        $screening->load(['user', 'genre', 'tags']);

        return new ScreeningResource($screening);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Screening $screening): Response
    {
        Gate::authorize('delete', $screening);

        $screening->delete();

        return response()->noContent();
    }
}
