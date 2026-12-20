<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VideoShort extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'customer_name',
        'video_url',
        'thumbnail_url',
        'product_id',
        'views_count',
        'duration_seconds',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'views_count' => 'integer',
        'duration_seconds' => 'integer',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Derive optimized Cloudinary streaming URL (f_auto, q_auto:good, vc_auto, w_720).
     */
    public function getOptimizedVideoUrlAttribute(): string
    {
        $url = trim((string) $this->video_url);
        if (! str_contains($url, 'res.cloudinary.com') || ! str_contains($url, '/video/upload/')) {
            return $url;
        }

        // Avoid duplicating transformation if already injected
        if (str_contains($url, 'q_auto') && str_contains($url, 'w_')) {
            return $url;
        }

        return str_replace('/video/upload/', '/video/upload/f_auto,q_auto:good,vc_auto,w_720,c_limit/', $url);
    }

    /**
     * Derive lightweight JPEG poster URL from Cloudinary video when no custom thumbnail is provided.
     */
    public function getResolvedThumbnailUrlAttribute(): string
    {
        if (! empty($this->thumbnail_url)) {
            return trim((string) $this->thumbnail_url);
        }

        $url = trim((string) $this->video_url);
        if (str_contains($url, 'res.cloudinary.com') && str_contains($url, '/video/upload/')) {
            $poster = str_replace('/video/upload/', '/video/upload/so_0,f_jpg,q_auto:good,w_540,c_limit/', $url);

            return preg_replace('/\.(mp4|mov|webm|m4v|avi|mkv)(\?.*)?$/i', '.jpg$2', $poster) ?: $poster;
        }

        return '';
    }
}
