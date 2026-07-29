<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FeedbackResource extends JsonResource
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
            'project_id' => $this->project_id,
            'source' => $this->source,
            'content' => $this->content,
            'rating' => $this->rating,
            'external_id' => $this->external_id,
            'submitted_at' => $this->submitted_at,
            'status' => $this->status,
            'sentiment' => $this->sentiment,
            'urgency' => $this->urgency,
            'summary' => $this->summary,
            'themes' => ThemeResource::collection($this->whenLoaded('themes')),
            'classified_at' => $this->classified_at,
            'created_at' => $this->created_at,
        ];
    }
}
