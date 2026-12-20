<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VideoShortResource extends JsonResource
{
    /**
     * Transform the VideoShort model into frontend contract JSON.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'title' => $this->title,
            'customerName' => $this->customer_name ?? '',
            'videoUrl' => $this->optimized_video_url,
            'rawVideoUrl' => $this->video_url,
            'thumbnailUrl' => $this->resolved_thumbnail_url,
            'productId' => $this->product_id ? (string) $this->product_id : null,
            'productName' => $this->product?->name ?? null,
            'productSlug' => $this->product?->slug ?? null,
            'productImage' => $this->product?->media?->first()?->url ?? ($this->product?->images[0] ?? null),
            'viewsCount' => (int) $this->views_count,
            'durationSeconds' => $this->duration_seconds ? (int) $this->duration_seconds : null,
            'isActive' => (bool) $this->is_active,
            'sortOrder' => (int) $this->sort_order,
        ];
    }
}
