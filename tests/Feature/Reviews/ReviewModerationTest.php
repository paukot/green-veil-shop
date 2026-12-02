<?php

declare(strict_types=1);

use App\Actions\Reviews\ModerateReview;
use App\Enums\ReviewStatus;
use App\Filament\Resources\Reviews\Pages\ListReviews;
use App\Filament\Resources\Reviews\ReviewResource;
use App\Models\AdminRole;
use App\Models\AdminUser;
use App\Models\Product;
use App\Models\Review;
use App\Notifications\ReviewUpdate;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    $this->product = Product::factory()->create();
});

describe('rating', function () {
    it('counts a review once it is published', function () {
        Review::factory()->for($this->product)->approved()->rating(5)->create();
        $review = Review::factory()->for($this->product)->rating(2)->create();

        expect($this->product->fresh())->rating_avg->toBe(5.0)->rating_count->toBe(1);

        app(ModerateReview::class)->execute($review, ReviewStatus::Approved);

        expect($this->product->fresh())->rating_avg->toBe(3.5)->rating_count->toBe(2);
    });

    it('stops counting a published review that is rejected or deleted', function () {
        $first = Review::factory()->for($this->product)->approved()->rating(5)->create();
        $second = Review::factory()->for($this->product)->approved()->rating(4)->create();

        app(ModerateReview::class)->execute($first, ReviewStatus::Rejected);
        expect($this->product->fresh())->rating_avg->toBe(4.0)->rating_count->toBe(1);

        $second->delete();
        expect($this->product->fresh())->rating_avg->toBeNull()->rating_count->toBe(0);
    });

    it('records who moderated the review and tells its author', function (ReviewStatus $decision, string $kind) {
        Notification::fake();
        $admin = AdminUser::factory()->superAdmin()->create();
        $review = Review::factory()->for($this->product)->create();

        app(ModerateReview::class)->execute($review, $decision, $admin);

        expect($review->fresh())
            ->status->toBe($decision)
            ->moderated_by->toBe($admin->id)
            ->moderated_at->not->toBeNull();
        Notification::assertSentTo($review->user, ReviewUpdate::class, fn (ReviewUpdate $notification): bool => $notification->kind === $kind
            && $notification->productSlug === $this->product->slug);
    })->with([
        'published' => [ReviewStatus::Approved, 'review_published'],
        'rejected' => [ReviewStatus::Rejected, 'review_rejected'],
    ]);

    it('opens the product when the customer reads a review notification', function () {
        $review = Review::factory()->for($this->product)->create();
        app(ModerateReview::class)->execute($review, ReviewStatus::Approved);

        $this->actingAs($review->user)
            ->post(route('account.notifications.read', $review->user->notifications()->sole()->id))
            ->assertRedirect(route('products.show', $this->product->slug));
    });
});

describe('catalogue', function () {
    it('sorts by rating with unrated products last', function () {
        $good = Product::factory()->create();
        $best = Product::factory()->create();
        Review::factory()->for($good)->approved()->rating(4)->create();
        Review::factory()->for($best)->approved()->rating(5)->create();

        $this->get(route('products.index', ['sort' => 'top_rated']))
            ->assertInertia(fn ($page) => $page
                ->where('products.data.0.id', $best->id)
                ->where('products.data.0.rating_avg', 5)
                ->where('products.data.0.rating_count', 1)
                ->where('products.data.1.id', $good->id)
                ->where('products.data.2.id', $this->product->id)
                ->where('products.data.2.rating_avg', null)
            );
    });

    it('filters to products rated four stars and up', function () {
        $loved = Product::factory()->create();
        $mixed = Product::factory()->create();
        Review::factory()->for($loved)->approved()->rating(4)->create();
        Review::factory()->for($mixed)->approved()->rating(3)->create();

        $this->get(route('products.index', ['min_rating' => 4]))
            ->assertInertia(fn ($page) => $page
                ->has('products.data', 1)
                ->where('products.data.0.id', $loved->id)
                ->where('filters.min_rating', 4)
            );
    });
});

describe('admin panel', function () {
    beforeEach(function () {
        $this->admin = AdminUser::factory()->superAdmin()->create();
        $this->actingAs($this->admin, 'admin');
    });

    it('opens on the moderation queue and counts it in the navigation', function () {
        $pending = Review::factory()->for($this->product)->count(2)->create();
        $published = Review::factory()->approved()->create();

        Livewire::test(ListReviews::class)
            ->assertCanSeeTableRecords($pending)
            ->assertCanNotSeeTableRecords([$published]);

        expect(ReviewResource::getNavigationBadge())->toBe('2');
    });

    it('publishes a review from the table', function () {
        $review = Review::factory()->for($this->product)->rating(4)->create();

        Livewire::test(ListReviews::class)
            ->callAction(TestAction::make('approve')->table($review))
            ->assertNotified('Review published');

        expect($review->fresh()->status)->toBe(ReviewStatus::Approved)
            ->and($review->fresh()->moderated_by)->toBe($this->admin->id)
            ->and($this->product->fresh()->rating_count)->toBe(1);
    });

    it('rejects several reviews at once', function () {
        $reviews = Review::factory()->for($this->product)->count(3)->create();

        Livewire::test(ListReviews::class)
            ->selectTableRecords($reviews->modelKeys())
            ->callAction(TestAction::make('rejectSelected')->table()->bulk());

        expect(Review::query()->where('status', ReviewStatus::Rejected)->count())->toBe(3);
    });

    it('is hidden from staff without catalogue access', function () {
        $orderStaff = AdminUser::factory()->withRole(AdminRole::factory()->withCategories(['orders'])->create())->create();

        $this->actingAs($orderStaff, 'admin')
            ->get(ReviewResource::getUrl('index'))
            ->assertForbidden();
    });
});
