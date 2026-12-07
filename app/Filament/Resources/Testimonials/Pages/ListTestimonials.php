<?php

namespace App\Filament\Resources\Testimonials\Pages;

use App\Enums\ReviewStatus;
use App\Filament\Resources\Testimonials\TestimonialResource;
use App\Models\Testimonial;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListTestimonials extends ListRecords
{
    protected static string $resource = TestimonialResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Add a review from another site'),
        ];
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $pending = Testimonial::query()->pending()->count();

        return [
            'all' => Tab::make('All'),
            'pending' => Tab::make(ReviewStatus::Pending->getLabel())
                ->badge($pending > 0 ? (string) $pending : null)
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', ReviewStatus::Pending)),
            'published' => Tab::make(ReviewStatus::Published->getLabel())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', ReviewStatus::Published)),
            'rejected' => Tab::make(ReviewStatus::Rejected->getLabel())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', ReviewStatus::Rejected)),
        ];
    }
}
