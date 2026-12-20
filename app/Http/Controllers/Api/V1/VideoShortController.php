<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\VideoShortResource;
use App\Http\Traits\ApiResponse;
use App\Models\AuditLog;
use App\Models\VideoShort;
use App\Services\CatalogCacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VideoShortController extends Controller
{
    use ApiResponse;

    public const MAX_SHORTS = 12;

    /**
     * Public: Get up to 12 active Maysha Shorts for storefront carousel.
     */
    public function index(): JsonResponse
    {
        $shorts = CatalogCacheService::remember('shorts:active', ['shorts', 'home'], 3600, function () {
            return VideoShort::with(['product.media'])
                ->where('is_active', true)
                ->orderBy('sort_order', 'asc')
                ->orderBy('id', 'desc')
                ->take(self::MAX_SHORTS)
                ->get();
        });

        return $this->success(
            VideoShortResource::collection($shorts),
            'Maysha Shorts retrieved successfully.',
            [
                'count' => $shorts->count(),
                'maxAllowed' => self::MAX_SHORTS,
            ]
        );
    }

    /**
     * Public: Increment view counter when a short video is opened/played.
     */
    public function trackView(int $id): JsonResponse
    {
        $short = VideoShort::find($id);
        if (! $short) {
            return $this->error('Video short not found.', 404);
        }

        $short->increment('views_count');
        CatalogCacheService::invalidateShorts();

        return $this->success([
            'id' => (string) $short->id,
            'viewsCount' => (int) $short->views_count,
        ], 'View recorded.');
    }

    /**
     * Admin: List all uploaded shorts (active & inactive).
     */
    public function adminIndex(): JsonResponse
    {
        $shorts = VideoShort::with(['product.media'])
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'desc')
            ->get();

        return $this->success(
            VideoShortResource::collection($shorts),
            'Admin shorts retrieved successfully.',
            [
                'count' => $shorts->count(),
                'maxAllowed' => self::MAX_SHORTS,
            ]
        );
    }

    /**
     * Admin: Add a new Maysha Short video (strictly capped at 12 videos).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'customer_name' => 'nullable|string|max:120',
            'video_url' => 'required|string|max:600',
            'thumbnail_url' => 'nullable|string|max:600',
            'product_id' => 'nullable|exists:products,id',
            'views_count' => 'nullable|integer|min:0',
            'duration_seconds' => 'nullable|integer|min:1|max:300',
            'is_active' => 'nullable|boolean',
            'sort_order' => 'nullable|integer',
        ]);

        $short = DB::transaction(function () use ($validated, $request) {
            $totalCount = VideoShort::lockForUpdate()->count();
            if ($totalCount >= self::MAX_SHORTS) {
                abort(response()->json([
                    'success' => false,
                    'message' => 'Maximum limit of 12 Maysha Shorts videos reached. Please remove an existing video before adding a new one.',
                ], 422));
            }

            $short = VideoShort::create([
                'title' => strip_tags($validated['title']),
                'customer_name' => isset($validated['customer_name']) ? strip_tags($validated['customer_name']) : null,
                'video_url' => $validated['video_url'],
                'thumbnail_url' => $validated['thumbnail_url'] ?? null,
                'product_id' => $validated['product_id'] ?? null,
                'views_count' => $validated['views_count'] ?? 0,
                'duration_seconds' => $validated['duration_seconds'] ?? null,
                'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
                'sort_order' => $validated['sort_order'] ?? ($totalCount + 1),
            ]);

            AuditLog::record('short.created', $short, $request->user());

            return $short;
        });

        CatalogCacheService::invalidateShorts();

        return $this->success(
            new VideoShortResource($short->load('product.media')),
            'Maysha Short created successfully.',
            [],
            201
        );
    }

    /**
     * Admin: Update a Maysha Short.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $short = VideoShort::findOrFail($id);

        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'customer_name' => 'nullable|string|max:120',
            'video_url' => 'sometimes|required|string|max:600',
            'thumbnail_url' => 'nullable|string|max:600',
            'product_id' => 'nullable|exists:products,id',
            'views_count' => 'nullable|integer|min:0',
            'duration_seconds' => 'nullable|integer|min:1|max:300',
            'is_active' => 'nullable|boolean',
            'sort_order' => 'nullable|integer',
        ]);

        if (isset($validated['title'])) {
            $validated['title'] = strip_tags($validated['title']);
        }
        if (array_key_exists('customer_name', $validated) && $validated['customer_name'] !== null) {
            $validated['customer_name'] = strip_tags($validated['customer_name']);
        }
        if ($request->has('is_active')) {
            $validated['is_active'] = $request->boolean('is_active');
        }

        $short->update($validated);
        AuditLog::record('short.updated', $short, $request->user());
        CatalogCacheService::invalidateShorts();

        return $this->success(
            new VideoShortResource($short->fresh(['product.media'])),
            'Maysha Short updated successfully.'
        );
    }

    /**
     * Admin: Delete a Maysha Short.
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $short = VideoShort::findOrFail($id);
        $short->delete();

        AuditLog::record('short.deleted', null, $request->user(), ['short_id' => $id]);
        CatalogCacheService::invalidateShorts();

        return $this->success(null, 'Maysha Short removed successfully.');
    }

    /**
     * Admin: Reorder shorts.
     */
    public function reorder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order' => 'required|array',
            'order.*.id' => 'required|exists:video_shorts,id',
            'order.*.sort_order' => 'required|integer',
        ]);

        DB::transaction(function () use ($validated) {
            foreach ($validated['order'] as $item) {
                VideoShort::where('id', $item['id'])->update(['sort_order' => $item['sort_order']]);
            }
        });

        CatalogCacheService::invalidateShorts();

        return $this->success(null, 'Shorts order updated successfully.');
    }
}
