<?php

namespace App\Filament\Resources\Testimonials\Pages;

use App\Filament\Resources\Testimonials\Actions\ModerationActions;
use App\Filament\Resources\Testimonials\TestimonialResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTestimonial extends EditRecord
{
    protected static string $resource = TestimonialResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ModerationActions::approve()->after(fn () => $this->refreshFormData(['status'])),
            ModerationActions::reject()->after(fn () => $this->refreshFormData(['status', 'is_featured'])),
            DeleteAction::make()
                ->modalDescription('Delete only to erase personal data on request. To keep a review off the website, use “Do not publish” instead, which records the reason.'),
        ];
    }
}
