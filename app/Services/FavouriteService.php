<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Favourite;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

class FavouriteService
{
    /**
     * Get list of favourited product IDs for the current user or guest session.
     *
     * @return array<int>
     */
    public function getFavouriteProductIds(Request $request): array
    {
        if ($user = $request->user()) {
            return Favourite::query()
                ->where('user_id', $user->id)
                ->pluck('product_id')
                ->map(fn (mixed $id) => (int) $id)
                ->all();
        }

        $sessionFavourites = $request->session()->get('favourites', []);

        if (! is_array($sessionFavourites)) {
            return [];
        }

        return array_values(array_map('intval', $sessionFavourites));
    }

    /**
     * Get active Product models favourited by the user or guest session.
     *
     * @return Collection<int, Product>
     */
    public function getFavouriteProducts(Request $request): Collection
    {
        $ids = $this->getFavouriteProductIds($request);

        if (empty($ids)) {
            return new Collection;
        }

        return Product::query()
            ->whereIn('id', $ids)
            ->where('is_active', true)
            ->with(['category:id,slug,name', 'brand:id,slug,name', 'activeVariants'])
            ->get();
    }

    /**
     * Merge guest favourites into the user's account upon login/registration.
     *
     * @param  array<int, mixed>  $guestFavourites
     */
    public function mergeGuestFavourites(array $guestFavourites, User $user): void
    {
        $this->addFavourites($user, $this->activeProductIds($guestFavourites));
    }

    /**
     * Reconcile favourites from frontend local storage with database/session state.
     * Prunes inactive or non-existent products.
     *
     * @param  array<int, int>  $productIds
     * @return array{favourites: array<int, int>, count: int}
     */
    public function syncFavourites(Request $request, array $productIds): array
    {
        $reconciledIds = $this->activeProductIds($productIds);

        $user = $request->user();
        if (! ($user instanceof User)) {
            $request->session()->put('favourites', $reconciledIds);

            return [
                'favourites' => $reconciledIds,
                'count' => count($reconciledIds),
            ];
        }

        // Delete favourites not in the reconciled set
        Favourite::query()
            ->where('user_id', $user->id)
            ->whereNotIn('product_id', $reconciledIds)
            ->delete();

        $this->addFavourites($user, $reconciledIds);

        return [
            'favourites' => $reconciledIds,
            'count' => count($reconciledIds),
        ];
    }

    /**
     * The given IDs that name an active product, deduplicated, in the order given.
     *
     * @param  array<int, mixed>  $productIds
     * @return list<int>
     */
    private function activeProductIds(array $productIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $productIds), fn (int $id): bool => $id > 0)));

        if ($ids === []) {
            return [];
        }

        $activeIds = array_flip(Product::query()->whereIn('id', $ids)->where('is_active', true)->pluck('id')->all());

        return array_values(array_filter($ids, fn (int $id): bool => isset($activeIds[$id])));
    }

    /**
     * Save the products to the user's favourites in one query, skipping ones already saved.
     *
     * @param  list<int>  $productIds
     */
    private function addFavourites(User $user, array $productIds): void
    {
        if ($productIds === []) {
            return;
        }

        Favourite::query()->upsert(
            array_map(fn (int $id): array => ['user_id' => $user->id, 'product_id' => $id], $productIds),
            ['user_id', 'product_id'],
            ['updated_at'],
        );
    }
}
