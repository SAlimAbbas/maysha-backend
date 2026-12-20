<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReviewResource;
use App\Http\Traits\ApiResponse;
use App\Models\AuditLog;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminReviewController extends Controller
{
    use ApiResponse;

    /**
     * List all reviews for moderation.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Review::with('product');

        if ($request->has('approved')) {
            $query->where('is_approved', $request->boolean('approved'));
        }

        $reviews = $query->orderBy('id', 'desc')->paginate(20);

        return $this->success(
            ReviewResource::collection($reviews->items()),
            'Reviews retrieved for moderation.',
            [
                'total' => $reviews->total(),
                'currentPage' => $reviews->currentPage(),
                'lastPage' => $reviews->lastPage(),
            ]
        );
    }

    /**
     * Admin: Create a new curated / verified / paid review directly.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'author_name' => 'required|string|max:120',
            'rating' => 'required|integer|min:1|max:5',
            'title' => 'nullable|string|max:255',
            'comment' => 'required|string|max:3000',
            'images' => 'nullable|array',
            'images.*' => 'string|max:600',
            'age' => 'nullable|string|max:50',
            'skin_type' => 'nullable|string|max:80',
            'skin_concerns' => 'nullable|string|max:120',
            'is_verified' => 'nullable|boolean',
            'is_approved' => 'nullable|boolean',
            'is_featured' => 'nullable|boolean',
            'helpful_count' => 'nullable|integer|min:0',
        ]);

        $review = DB::transaction(function () use ($validated, $request) {
            $review = Review::create([
                'product_id' => $validated['product_id'],
                'user_id' => null,
                'author_name' => strip_tags($validated['author_name']),
                'rating' => $validated['rating'],
                'title' => isset($validated['title']) ? strip_tags($validated['title']) : null,
                'comment' => strip_tags($validated['comment']),
                'images' => $validated['images'] ?? [],
                'age' => isset($validated['age']) ? strip_tags($validated['age']) : null,
                'skin_type' => isset($validated['skin_type']) ? strip_tags($validated['skin_type']) : null,
                'skin_concerns' => isset($validated['skin_concerns']) ? strip_tags($validated['skin_concerns']) : null,
                'is_verified' => $request->has('is_verified') ? $request->boolean('is_verified') : true,
                'is_approved' => $request->has('is_approved') ? $request->boolean('is_approved') : true,
                'is_featured' => $request->has('is_featured') ? $request->boolean('is_featured') : true,
                'helpful_count' => $validated['helpful_count'] ?? 0,
            ]);

            AuditLog::record('review.created_by_admin', $review, $request->user());

            return $review;
        });

        return $this->success(
            new ReviewResource($review->load('product')),
            'Review added and published successfully.',
            [],
            201
        );
    }

    /**
     * Admin: Update review fields or toggle featured/verified/approved flags.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $review = Review::findOrFail($id);

        $validated = $request->validate([
            'product_id' => 'sometimes|exists:products,id',
            'author_name' => 'sometimes|required|string|max:120',
            'rating' => 'sometimes|required|integer|min:1|max:5',
            'title' => 'nullable|string|max:255',
            'comment' => 'sometimes|required|string|max:3000',
            'images' => 'nullable|array',
            'images.*' => 'string|max:600',
            'age' => 'nullable|string|max:50',
            'skin_type' => 'nullable|string|max:80',
            'skin_concerns' => 'nullable|string|max:120',
            'is_verified' => 'nullable|boolean',
            'is_approved' => 'nullable|boolean',
            'is_featured' => 'nullable|boolean',
            'helpful_count' => 'nullable|integer|min:0',
        ]);

        if (isset($validated['author_name'])) {
            $validated['author_name'] = strip_tags($validated['author_name']);
        }
        if (array_key_exists('title', $validated) && $validated['title'] !== null) {
            $validated['title'] = strip_tags($validated['title']);
        }
        if (isset($validated['comment'])) {
            $validated['comment'] = strip_tags($validated['comment']);
        }
        foreach (['is_verified', 'is_approved', 'is_featured'] as $boolField) {
            if ($request->has($boolField)) {
                $validated[$boolField] = $request->boolean($boolField);
            }
        }

        DB::transaction(function () use ($review, $validated, $request) {
            $review->update($validated);
            AuditLog::record('review.updated_by_admin', $review, $request->user());
        });

        return $this->success(
            new ReviewResource($review->fresh('product')),
            'Review updated successfully.'
        );
    }

    /**
     * Approve a review and recalculate product rating & count.
     */
    public function approve(Request $request, string $id): JsonResponse
    {
        $review = Review::findOrFail($id);

        DB::transaction(function () use ($review, $request) {
            $review->update(['is_approved' => true]);

            // Recalculate product rating statistics
            $product = $review->product;
            if ($product) {
                $approvedReviews = $product->reviews()->where('is_approved', true);
                $avg = $approvedReviews->avg('rating') ?: 5.0;
                $count = $approvedReviews->count();

                $product->update([
                    'rating_avg' => round($avg, 2),
                    'review_count' => $count,
                ]);
            }

            AuditLog::record('review.approved', $review, $request->user());
        });

        return $this->success(
            new ReviewResource($review->fresh('product')),
            'Review approved and product ratings updated.'
        );
    }

    /**
     * Delete an inappropriate review.
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $review = Review::findOrFail($id);

        DB::transaction(function () use ($review, $request) {
            $product = $review->product;
            $review->delete();

            if ($product) {
                $approvedReviews = $product->reviews()->where('is_approved', true);
                $avg = $approvedReviews->avg('rating') ?: 5.0;
                $count = $approvedReviews->count();

                $product->update([
                    'rating_avg' => round($avg, 2),
                    'review_count' => $count,
                ]);
            }

            AuditLog::record('review.deleted', null, $request->user(), ['review_id' => $id]);
        });

        return $this->success(null, 'Review deleted successfully.');
    }
}
