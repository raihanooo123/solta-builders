<?php

namespace App\Filament\Schemas;

use App\Models\Project;
use App\Support\OwnershipWording;
use App\Support\Video\VideoEmbed;
use Closure;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;

/**
 * The tap-to-play video of a project or service (HasVideo): an MP4 upload or
 * a YouTube/Vimeo link, with a poster, title, caption, captions file and
 * transcript. Services may show a credited video of someone else's work.
 * Collection names are HasVideo's, the same on every model that uses it.
 */
final class VideoFields
{
    public const int MAX_UPLOAD_KB = 50 * 1024;

    public static function section(bool $mayBeOthersWork = false): Section
    {
        $hasVideo = fn (Get $get): bool => filled($get('video_url')) || filled($get('video_file'));
        $othersWork = fn (Get $get): bool => $mayBeOthersWork && ! $get('video_is_own_work');

        return Section::make('Video')
            ->description('Optional. Only the poster loads with the page; the video loads when the visitor presses play.')
            ->collapsed()
            ->columns(2)
            ->columnSpanFull()
            ->components([
                SpatieMediaLibraryFileUpload::make('video_file')->label('Video file (MP4)')->collection(Project::VIDEO)
                    ->acceptedFileTypes(['video/mp4'])->maxSize(self::MAX_UPLOAD_KB)->live()
                    ->helperText('Up to 50 MB. For longer videos, use a YouTube or Vimeo link instead.'),
                TextInput::make('video_url')->label('Or a YouTube or Vimeo link')->url()->maxLength(500)->live(onBlur: true)
                    ->rules([fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                        if (filled($value) && VideoEmbed::parse(is_string($value) ? $value : null) === null) {
                            $fail('Paste the address of a YouTube or Vimeo video.');
                        }
                    }])
                    ->helperText('Used only when no file is uploaded. Plays in YouTube’s privacy-enhanced mode; mention YouTube or Vimeo in the privacy notice.'),
                SpatieMediaLibraryFileUpload::make('video_poster')->label('Poster image')->collection(Project::VIDEO_POSTER)->image()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(10 * 1024)
                    ->required($hasVideo)
                    ->helperText('Shown until play is pressed. Use a 16:9 frame from the video.'),
                SpatieMediaLibraryFileUpload::make('video_captions')->label('Captions (WebVTT, .vtt)')->collection(Project::VIDEO_CAPTIONS)
                    ->acceptedFileTypes(['text/vtt', 'text/plain'])->maxSize(512)
                    ->helperText('For uploaded videos: needed by deaf and hard-of-hearing visitors (the launch check warns without them).'),
                TextInput::make('video_title')->label('Title')->maxLength(160)->required($hasVideo)
                    ->rules([self::ownershipRule($othersWork)]),
                Textarea::make('video_caption')->label('Caption')->rows(2)->maxLength(500)
                    ->rules([self::ownershipRule($othersWork)]),
                Textarea::make('video_transcript')->label('Transcript')->rows(5)->columnSpanFull()
                    ->helperText('What is said and shown, for visitors who cannot watch or hear it. Blank lines separate paragraphs.'),
                ...($mayBeOthersWork ? [
                    Toggle::make('video_is_own_work')->label('This video shows our own work')->default(true)->live(),
                    TextInput::make('video_credit')->label('Credit (who made it)')->maxLength(160)
                        ->required(fn (Get $get): bool => $hasVideo($get) && $othersWork($get))
                        ->visible($othersWork)
                        ->helperText('Shown as "Video: …", with a notice that it is not our work.'),
                ] : []),
            ]);
    }

    /**
     * Wording about someone else's work must not present it as ours.
     */
    private static function ownershipRule(Closure $othersWork): Closure
    {
        return fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $othersWork): void {
            if ($othersWork($get) && OwnershipWording::claimsOwnership(is_string($value) ? $value : null)) {
                $fail('This presents the video as our work. Switch on "our own work" only if it is; otherwise describe it neutrally.');
            }
        };
    }
}
