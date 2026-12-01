<?php

namespace App\Filament\Resources\Reviews\Actions;

use App\Actions\Reviews\ModerateReview;
use App\Enums\ReviewStatus;
use App\Models\AdminUser;
use App\Models\Review;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Livewire\Component;

/**
 * Publish and turn down reviews, one at a time or in bulk. Each goes through
 * {@see ModerateReview}, so the product's rating and the author's notification follow.
 */
class ReviewActions
{
    public static function approve(): Action
    {
        return self::single('approve', 'Publish', 'heroicon-o-check-circle', 'success', ReviewStatus::Approved, 'Review published');
    }

    public static function reject(): Action
    {
        return self::single('reject', 'Reject', 'heroicon-o-x-circle', 'danger', ReviewStatus::Rejected, 'Review rejected')
            ->requiresConfirmation()
            ->modalDescription('The review stays hidden from the storefront and its author is told it was not published.');
    }

    public static function bulkApprove(): BulkAction
    {
        return self::bulk('approveSelected', 'Publish selected', 'heroicon-o-check-circle', 'success', ReviewStatus::Approved);
    }

    public static function bulkReject(): BulkAction
    {
        return self::bulk('rejectSelected', 'Reject selected', 'heroicon-o-x-circle', 'danger', ReviewStatus::Rejected);
    }

    private static function single(string $name, string $label, string $icon, string $color, ReviewStatus $status, string $successTitle): Action
    {
        return Action::make($name)
            ->label($label)
            ->icon($icon)
            ->color($color)
            ->authorize('update')
            ->visible(fn (Review $record): bool => $record->status !== $status)
            ->action(function (Review $record, ModerateReview $moderateReview, Component $livewire) use ($status, $successTitle): void {
                $moderateReview->execute($record, $status, self::admin());

                Notification::make()->title($successTitle)->success()->send();
                $livewire->dispatch('refresh-sidebar');
            });
    }

    private static function bulk(string $name, string $label, string $icon, string $color, ReviewStatus $status): BulkAction
    {
        return BulkAction::make($name)
            ->label($label)
            ->icon($icon)
            ->color($color)
            ->requiresConfirmation()
            ->authorizeIndividualRecords('update')
            ->deselectRecordsAfterCompletion()
            ->action(function (Collection $records, ModerateReview $moderateReview, Component $livewire) use ($status): void {
                $records->each(fn (Review $review): Review => $moderateReview->execute($review, $status, self::admin()));

                Notification::make()
                    ->title(trans_choice('{1} :count review updated|[2,*] :count reviews updated', $records->count(), ['count' => $records->count()]))
                    ->success()
                    ->send();
                $livewire->dispatch('refresh-sidebar');
            });
    }

    private static function admin(): ?AdminUser
    {
        $user = Filament::auth()->user();

        return $user instanceof AdminUser ? $user : null;
    }
}
