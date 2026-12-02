<?php

declare(strict_types=1);

namespace App\Services;

use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Reviews\ReviewResource;
use App\Models\AdminUser;
use App\Models\Order;
use App\Models\Review;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Collection;

/**
 * Notifications for the admin panel's bell, sent to every active admin who works in the area
 * concerned: orders and problems to order staff, reviews to catalogue staff.
 *
 * The shop has no mail server, so this is how staff learn about paid orders, reviews and problems.
 */
class AdminAlerts
{
    public function orderNeedsAttention(Order $order, string $title, string $body, string $status = 'warning'): void
    {
        $this->send(
            Notification::make()
                ->title($title)
                ->body($body)
                ->status($status)
                ->actions([
                    Action::make('view')
                        ->label('Open order')
                        ->url(OrderResource::getUrl('edit', ['record' => $order], panel: 'admin'))
                        ->markAsRead(),
                ]),
        );
    }

    public function reviewAwaitingModeration(Review $review): void
    {
        $this->send(
            Notification::make()
                ->title("New {$review->rating}★ review to moderate")
                ->body("{$review->product->name}: “".str($review->title ?? $review->body)->limit(80).'”')
                ->status('info')
                ->actions([
                    Action::make('moderate')
                        ->label('Open reviews')
                        ->url(ReviewResource::getUrl('index', panel: 'admin'))
                        ->markAsRead(),
                ]),
            category: 'shop',
        );
    }

    public function problem(string $title, string $body): void
    {
        $this->send(Notification::make()->title($title)->body($body)->danger());
    }

    private function send(Notification $notification, string $category = 'orders'): void
    {
        $recipients = $this->recipients($category);

        if ($recipients->isNotEmpty()) {
            $notification->sendToDatabase($recipients);
        }
    }

    /** @return Collection<int, AdminUser> */
    private function recipients(string $category): Collection
    {
        return AdminUser::query()
            ->where('is_active', true)
            ->with('adminRole')
            ->get()
            ->filter(fn (AdminUser $admin): bool => $admin->hasCategoryAccess($category))
            ->values();
    }
}
