<?php

namespace App\Http\Resources;

use App\Models\Screening;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Screening
 */
class ScreeningResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'synopsis' => $this->synopsis,
            'ticket_price' => $this->ticket_price,
            'max_seats' => $this->max_seats,
            'screening_date' => $this->screening_date?->toISOString(),
            'is_open' => $this->is_open,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'user' => $this->whenLoaded('user', fn (): array => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
            ]),
            'genre' => new GenreResource($this->whenLoaded('genre')),
            'tags' => TagResource::collection($this->whenLoaded('tags')),
        ];
    }
}
