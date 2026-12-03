<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Favourite\SyncFavouritesRequest;
use App\Http\Resources\SimpleProductResource;
use App\Services\FavouriteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FavouriteController extends Controller
{
    public function __construct(
        protected FavouriteService $favouriteService
    ) {}

    public function index(Request $request): Response
    {
        $products = $this->favouriteService->getFavouriteProducts($request);

        return Inertia::render('Favourites/Index', [
            'products' => SimpleProductResource::collection($products)->resolve(),
        ]);
    }

    public function sync(SyncFavouritesRequest $request): JsonResponse
    {
        $result = $this->favouriteService->syncFavourites(
            $request,
            $request->productIds()
        );

        return response()->json($result);
    }
}
