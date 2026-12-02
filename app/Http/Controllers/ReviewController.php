<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Reviews\SubmitReview;
use App\Http\Requests\Review\StoreReviewRequest;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

class ReviewController extends Controller
{
    public function store(StoreReviewRequest $request, Product $product, SubmitReview $submitReview): RedirectResponse
    {
        abort_unless($product->is_active, 404);

        /** @var User $user */
        $user = $request->user();

        $submitReview->execute($user, $product, $request->reviewData());

        return back()->with('success', 'Thank you! Your review will appear once our team has checked it.');
    }
}
