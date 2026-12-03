<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A product is the catalogue entry (copy, imagery, attributes). What a shopper actually buys,
     * with its own SKU, price and stock, is a product variant; every product has at least one.
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $table->string('series')->nullable()->index();
            $table->string('slug')->unique();

            // Cheapest active variant, kept in sync by ProductVariantObserver so the catalogue
            // can sort and filter by price without joining variants.
            $table->unsignedInteger('min_price_cents')->nullable();

            // Average of approved reviews, kept in sync by Product::refreshRating() so the
            // catalogue can sort by rating and filter "4 stars & up" without joining reviews.
            $table->decimal('rating_avg', 3, 2)->nullable();
            $table->unsignedInteger('rating_count')->default(0);

            // Volume & unit pricing (EU Directive 98/6/EC)
            $table->decimal('volume', 8, 2)->nullable();
            $table->string('unit', 16)->default('ml');
            $table->unsignedSmallInteger('unit_price_base_amount')->default(100);

            // Classification & targeting (indexed for faceted filtering)
            $table->string('classification', 32)->nullable()->index();
            $table->string('gender', 16)->default('unisex')->index();
            $table->string('age_range', 32)->nullable()->index();
            $table->string('formula_type', 32)->nullable()->index();
            $table->string('spf', 16)->nullable()->index();
            $table->char('manufactured_in', 2)->nullable()->index();
            $table->unsignedSmallInteger('pao_months')->nullable()->index();
            $table->json('custom_characteristics')->nullable();

            $table->boolean('is_active')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->string('main_image')->nullable();
            $table->string('name');
            $table->text('short_description')->nullable();
            $table->text('description')->nullable();

            // Regulatory & scientific information
            $table->longText('inci_list')->nullable();
            $table->text('how_to_use')->nullable();
            $table->text('warnings')->nullable();
            $table->string('responsible_person')->nullable();

            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('manufactured_in')->references('code')->on('countries')->nullOnDelete();
            $table->index(['is_active', 'is_featured', 'sort_order', 'id'], 'products_active_featured_sort_idx');
            $table->index(['is_active', 'min_price_cents'], 'products_active_price_idx');
            $table->index(['is_active', 'rating_avg', 'rating_count'], 'products_active_rating_idx');
            $table->index(['category_id', 'is_active', 'sort_order'], 'products_cat_active_sort_idx');

            // Catalogue search; SQLite (the test database) has no FULLTEXT and searches with LIKE.
            if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
                $table->fullText(['name', 'short_description', 'description'], 'products_search_fulltext');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
