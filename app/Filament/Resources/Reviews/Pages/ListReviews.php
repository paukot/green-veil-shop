<?php

declare(strict_types=1);

namespace App\Filament\Resources\Reviews\Pages;

use App\Enums\ReviewStatus;
use App\Filament\Resources\Reviews\ReviewResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListReviews extends ListRecords
{
    protected static string $resource = ReviewResource::class;

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $tabs = [];

        foreach (ReviewStatus::cases() as $status) {
            $tabs[$status->value] = Tab::make($status === ReviewStatus::Pending ? 'To moderate' : $status->getLabel())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', $status))
                ->badge($status === ReviewStatus::Pending ? (ReviewResource::pendingCount() ?: null) : null)
                ->badgeColor($status->getColor());
        }

        return [...$tabs, 'all' => Tab::make('All')];
    }

    public function getDefaultActiveTab(): string
    {
        return ReviewStatus::Pending->value;
    }
}
