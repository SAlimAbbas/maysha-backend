<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('video_shorts', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('customer_name', 120)->nullable();
            $table->string('video_url', 600);
            $table->string('thumbnail_url', 600)->nullable();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->unsignedInteger('views_count')->default(0);
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });

        Schema::table('reviews', function (Blueprint $table) {
            if (! Schema::hasColumn('reviews', 'is_featured')) {
                $table->boolean('is_featured')->default(false)->after('is_approved');
            }
            if (! Schema::hasColumn('reviews', 'age')) {
                $table->string('age', 50)->nullable()->after('images');
            }
            if (! Schema::hasColumn('reviews', 'skin_type')) {
                $table->string('skin_type', 80)->nullable()->after('age');
            }
            if (! Schema::hasColumn('reviews', 'skin_concerns')) {
                $table->string('skin_concerns', 120)->nullable()->after('skin_type');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('video_shorts');

        Schema::table('reviews', function (Blueprint $table) {
            $cols = array_filter(
                ['is_featured', 'age', 'skin_type', 'skin_concerns'],
                fn ($c) => Schema::hasColumn('reviews', $c)
            );
            if (! empty($cols)) {
                $table->dropColumn(array_values($cols));
            }
        });
    }
};
