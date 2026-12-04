<?php

namespace App\Filament\Pages;

use App\Models\Brand;
use App\Models\User;
use App\Support\Admin\ActivityLog;
use App\Support\OwnershipWording;
use App\Support\PublicCache;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;

/**
 * Logos (light and dark versions are generated automatically) and the
 * social sharing image. Owners only.
 *
 * @property-read Schema $form
 */
class ManageBrand extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    protected static ?string $navigationLabel = 'Brand';

    protected static ?string $title = 'Logos and sharing image';

    protected static ?int $navigationSort = 3;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    private const array LOGOS = [
        Brand::LOGO_STACKED => 'Stacked logo',
        Brand::LOGO_HORIZONTAL => 'Horizontal logo (header)',
        Brand::LOGO_MARK => 'Logo mark (icon)',
    ];

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isOwner();
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.settings');
    }

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        $upload = fn (string $name, string $label): FileUpload => FileUpload::make($name)->label($label)
            ->image()->acceptedFileTypes(['image/png', 'image/webp', 'image/jpeg'])->maxSize(10 * 1024)
            ->disk('local')->directory('admin-uploads')->visibility('private');

        return $schema->statePath('data')->components([
            Section::make('Logos')
                ->description('PNG on a transparent or plain white background. Versions for light and dark sections are made automatically.')
                ->columns(3)
                ->components(array_map(
                    fn (string $collection, string $label): FileUpload => $upload($collection, $label)
                        ->helperText(new HtmlString(self::current($collection))),
                    array_keys(self::LOGOS),
                    self::LOGOS,
                )),
            Section::make('Sharing image')
                ->description('Shown when a page is shared on social media or messaging apps (cropped to 1200×630). Without one, an emerald card with the logo is used.')
                ->columns(2)
                ->components([
                    $upload('share_image', 'Image')->helperText(new HtmlString(self::current(Brand::SHARE_IMAGE))),
                    TextInput::make('share_alt')->label('Alt text')->maxLength(200)
                        ->requiredWith('share_image')
                        ->rules([fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                            if (OwnershipWording::claimsOwnership(is_string($value) ? $value : null)) {
                                $fail(__('admin.images.ownership_error'));
                            }
                        }]),
                ]),
            Text::make('Logo changes can take a minute to appear while the versions are generated.')->color('gray'),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([Actions::make([Action::make('save')->label('Save')->submit('save')])]),
        ]);
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);
        $data = $this->form->getState();
        $brand = Brand::current();
        $brand->exists || $brand->save();
        $changed = [];

        foreach (array_keys(self::LOGOS) as $collection) {
            if (filled($data[$collection] ?? null)) {
                $brand->attachLogo(Storage::disk('local')->path($data[$collection]), $collection, preserveOriginal: false);
                $changed[] = $collection;
            }
        }

        if (filled($data['share_image'] ?? null)) {
            $brand->addMedia(Storage::disk('local')->path($data['share_image']))
                ->withCustomProperties(['alt' => trim((string) $data['share_alt'])])
                ->toMediaCollection(Brand::SHARE_IMAGE);
            $changed[] = Brand::SHARE_IMAGE;
        }

        PublicCache::flush();
        ActivityLog::record('brand updated', $brand, ['fields' => $changed]);
        $this->form->fill();

        Notification::make()->title($changed === [] ? 'Nothing to upload.' : 'Saved.')->success()->send();
    }

    private static function current(string $collection): string
    {
        $media = Brand::current()->getFirstMedia($collection);

        if ($media === null) {
            return 'None yet.';
        }

        $url = $media->hasGeneratedConversion('w320') ? $media->getUrl('w320') : ($media->hasGeneratedConversion('og') ? $media->getUrl('og') : $media->getUrl());

        return '<img src="'.e($url).'" alt="" style="max-height:64px;margin-top:4px">Current: '.e($media->file_name);
    }
}
