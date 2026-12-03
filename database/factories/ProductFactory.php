<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Promotion;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    /**
     * Overrides for the default variant every created product gets, so tests can keep writing
     * `Product::factory()->price(30)->inStock(5)` even though price and stock live on variants.
     *
     * @var array<string, mixed>
     */
    protected array $defaultVariant = [];

    protected bool $createsDefaultVariant = true;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        /** @var string $name */
        $name = fake()->unique()->words(3, true);

        return [
            'category_id' => Category::factory(),
            'brand_id' => null,
            'series' => fake()->boolean(60) ? fake()->words(2, true) : null,
            'name' => ucfirst($name),
            'slug' => Str::slug($name),
            'volume' => fake()->randomElement([7.2, 10.0, 30.0, 50.0, 100.0, 200.0, 250.0]),
            'unit' => 'ml',
            'unit_price_base_amount' => 100,
            'classification' => fake()->randomElement(['drugstore', 'dermocosmetic', 'natural_organic', 'luxury', 'professional']),
            'gender' => fake()->randomElement(['unisex', 'women', 'men']),
            'age_range' => fake()->randomElement(['all', '20+', '30+', '40+']),
            'formula_type' => fake()->randomElement(['cream', 'serum', 'gel', 'liquid', 'oil', 'balm']),
            'spf' => fake()->randomElement(['none', 'SPF 15', 'SPF 30', 'SPF 50']),
            'custom_characteristics' => [
                'Texture' => 'Lightweight',
                'Finish' => 'Natural Glow',
            ],
            'inci_list' => 'Aqua/Water, Glycerin, Dimethicone, Niacinamide, Cetearyl Alcohol, Sodium Hyaluronate, Tocopherol, Phenoxyethanol.',
            'how_to_use' => 'Apply gently onto cleansed face and neck morning and evening. Avoid direct eye contact.',
            'warnings' => 'For external use only. Discontinue use if irritation occurs. Store in a cool, dry place below 25°C.',
            'manufactured_in' => fake()->randomElement(['PL', 'FR', 'IT', 'DE', 'US', 'KR']),
            'pao_months' => fake()->randomElement([6, 12, 24]),
            'responsible_person' => 'Green Veil Cosmetics Sp. z o.o., Warsaw, Poland',
            'is_active' => true,
            'is_featured' => false,
            'sort_order' => 0,
            'main_image' => 'products/'.fake()->uuid().'.jpg',
            'short_description' => fake()->sentence(),
            'description' => fake()->paragraph(),
        ];
    }

    public function withBrand(?Brand $brand = null): static
    {
        return $this->state(fn () => [
            'brand_id' => $brand ? $brand->id : Brand::factory(),
        ]);
    }

    public function featured(): static
    {
        return $this->state(fn () => [
            'is_featured' => true,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => [
            'is_active' => false,
        ]);
    }

    public function outOfStock(): static
    {
        return $this->withDefaultVariant(['stock_quantity' => 0, 'track_inventory' => true]);
    }

    public function inStock(int $quantity = 10): static
    {
        return $this->withDefaultVariant(['stock_quantity' => $quantity, 'track_inventory' => true]);
    }

    public function untrackedInventory(): static
    {
        return $this->withDefaultVariant(['track_inventory' => false]);
    }

    /** Price of the default variant, in major units (euros). */
    public function price(float $amount): static
    {
        return $this->withDefaultVariant(['price_cents' => (int) round($amount * 100)]);
    }

    /** Original price of the default variant, in major units (euros). */
    public function compareAtPrice(?float $amount): static
    {
        return $this->withDefaultVariant(['compare_at_price_cents' => $amount === null ? null : (int) round($amount * 100)]);
    }

    public function sku(string $sku): static
    {
        return $this->withDefaultVariant(['sku' => $sku]);
    }

    /**
     * Set attributes of the default variant created with the product.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function withDefaultVariant(array $attributes): static
    {
        $factory = $this->newInstance();
        $factory->defaultVariant = [...$this->defaultVariant, ...$attributes];

        return $factory;
    }

    /** A product without any variant, e.g. to test a half-configured catalogue entry. */
    public function withoutVariants(): static
    {
        $factory = $this->newInstance();
        $factory->createsDefaultVariant = false;

        return $factory;
    }

    public function withoutCategory(): static
    {
        return $this->state(fn () => [
            'category_id' => null,
        ]);
    }

    public function withCategory(Category $category): static
    {
        return $this->state(fn () => [
            'category_id' => $category->id,
        ]);
    }

    public function withImages(int $count = 3): static
    {
        return $this->afterCreating(function (Product $product) use ($count) {
            for ($i = 0; $i < $count; $i++) {
                ProductImage::factory()->create([
                    'product_id' => $product->id,
                    'sort_order' => $i,
                    'is_primary' => $i === 0,
                ]);
            }
        });
    }

    /**
     * Give the product `$count` variants in total: the default one plus shades after it.
     */
    public function withVariants(int $count = 3): static
    {
        return $this->afterCreating(function (Product $product) use ($count) {
            for ($i = 1; $i < $count; $i++) {
                ProductVariant::factory()->for($product)->create(['sort_order' => $i]);
            }
        });
    }

    /**
     * @param  array<int, Promotion>|Collection<int, Promotion>  $promotions
     */
    public function withPromotions(array|Collection $promotions): static
    {
        return $this->afterCreating(function (Product $product) use ($promotions) {
            $ids = $promotions instanceof Collection ? $promotions->pluck('id')->all() : collect($promotions)->pluck('id')->all();
            $product->promotions()->syncWithoutDetaching($ids);
        });
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    protected function newInstance(array $arguments = []): static
    {
        $factory = parent::newInstance($arguments);
        $factory->defaultVariant = $this->defaultVariant;
        $factory->createsDefaultVariant = $this->createsDefaultVariant;

        return $factory;
    }

    /**
     * Create the default variant before any other after-creating callback runs, so states such
     * as `withVariants()` find it in place.
     *
     * @param  \Illuminate\Support\Collection<int, Model>  $instances
     */
    protected function callAfterCreating(\Illuminate\Support\Collection $instances, ?Model $parent = null): void
    {
        if ($this->createsDefaultVariant) {
            foreach ($instances as $product) {
                if ($product instanceof Product) {
                    ProductVariant::factory()->for($product)->create([
                        'name' => $product->volume ? rtrim(rtrim(number_format((float) $product->volume, 2, '.', ''), '0'), '.').' '.$product->unit : 'Standard',
                        'variant_type' => 'size',
                        'color_hex' => null,
                        'image' => null,
                        'is_default' => true,
                        'sort_order' => 0,
                        ...$this->defaultVariant,
                    ]);
                }
            }
        }

        parent::callAfterCreating($instances, $parent);

        // The variant observer updated the row; bring the returned instance up to date too.
        foreach ($instances as $product) {
            if ($product instanceof Product) {
                $product->refreshMinPrice();
            }
        }
    }
}
