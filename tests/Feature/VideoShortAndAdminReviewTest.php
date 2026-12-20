<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Models\VideoShort;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VideoShortAndAdminReviewTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'email' => 'admin@maysha.com',
            'email_verified_at' => now(),
        ]);

        $category = Category::create([
            'name' => 'Hair Care',
            'slug' => 'hair-care',
            'sort_order' => 1,
        ]);

        $this->product = Product::create([
            'name' => 'Shine Hair Serum',
            'slug' => 'shine-hair-serum',
            'category_id' => $category->id,
            'subtitle' => 'Argan & Walnut Oil',
            'description' => 'Smooths frizz and boosts shine.',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_crud_video_shorts_and_enforces_max_12_limit(): void
    {
        for ($i = 1; $i <= 12; $i++) {
            $res = $this->actingAs($this->admin, 'sanctum')->postJson('/api/v1/admin/shorts', [
                'title' => "Customer Feedback #{$i}",
                'customer_name' => "Client {$i}",
                'video_url' => "https://res.cloudinary.com/fopric4g/video/upload/v179700000{$i}/maysha/shorts/clip{$i}.mp4",
                'product_id' => $this->product->id,
            ]);

            $res->assertCreated()
                ->assertJsonPath('success', true);
        }

        // 13th video must be rejected
        $overflow = $this->actingAs($this->admin, 'sanctum')->postJson('/api/v1/admin/shorts', [
            'title' => 'Customer Feedback #13',
            'video_url' => 'https://res.cloudinary.com/fopric4g/video/upload/v1797000013/maysha/shorts/clip13.mp4',
        ]);

        $overflow->assertStatus(422)
            ->assertJsonPath('success', false);

        // Public list returns optimized Cloudinary URL and derived JPG poster
        $public = $this->getJson('/api/v1/shorts');
        $public->assertOk()
            ->assertJsonCount(12, 'data');

        $first = $public->json('data.0');
        $this->assertStringContainsString('f_auto,q_auto:good,vc_auto,w_720,c_limit', $first['videoUrl']);
        $this->assertStringEndsWith('.jpg', $first['thumbnailUrl']);

        // View tracking increments views_count
        $viewRes = $this->postJson("/api/v1/shorts/{$first['id']}/view");
        $viewRes->assertOk()
            ->assertJsonPath('data.viewsCount', 1);

        // Delete one short frees a slot
        $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/v1/admin/shorts/{$first['id']}")
            ->assertOk();

        $this->assertEquals(11, VideoShort::count());
    }

    public function test_admin_can_add_and_feature_paid_review_shown_on_home_and_product(): void
    {
        $createRes = $this->actingAs($this->admin, 'sanctum')->postJson('/api/v1/admin/reviews', [
            'product_id' => $this->product->id,
            'author_name' => 'Priya Sharma',
            'rating' => 5,
            'title' => 'Silk-smooth hair in two drops',
            'comment' => 'Zero stickiness and smells natural all day.',
            'age' => '25 to 34',
            'skin_type' => 'Dry & Frizzy',
            'skin_concerns' => 'Frizz Control',
            'is_verified' => true,
            'is_approved' => true,
            'is_featured' => true,
        ]);

        $createRes->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.author', 'Priya Sharma')
            ->assertJsonPath('data.isFeatured', true);

        $this->product->refresh();
        $this->assertEquals(1, $this->product->review_count);
        $this->assertEquals(5.0, (float) $this->product->rating_avg);

        // Product page endpoint returns it
        $this->getJson('/api/v1/reviews?product_slug=shine-hair-serum')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.author', 'Priya Sharma');

        // Homepage featured reviews endpoint returns it
        $this->getJson('/api/v1/reviews?featured=1&per_page=9')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.isFeatured', true);
    }
}
