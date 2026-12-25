<?php

namespace App\Actions\Site;

use App\Data\Home\ImageData;
use App\Data\Home\ProjectCardData;
use App\Data\Home\ServiceCardData;
use App\Data\Home\TestimonialCardData;
use App\Data\Portfolio\GalleryImageData;
use App\Data\Team\TeamMemberCardData;
use App\Enums\TestimonialSource;
use App\Models\Project;
use App\Models\Service;
use App\Models\TeamMember;
use App\Models\Testimonial;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Card data shared by every page that lists services, projects or reviews,
 * so labels and image rules are applied the same way everywhere.
 */
final class Cards
{
    /**
     * Service cards use the hero image decoratively (the name is the card title).
     */
    public static function service(Service $service): ServiceCardData
    {
        $media = $service->heroImage();

        return new ServiceCardData(
            name: $service->name,
            summary: $service->summary,
            href: route('services.show', $service->slug, absolute: false),
            image: $media ? ImageData::card($media, alt: '') : null,
        );
    }

    /**
     * Projects that aren't our own completed work carry their badge and disclosure.
     */
    public static function project(Project $project): ProjectCardData
    {
        $media = $project->getFirstMedia('cover');

        return new ProjectCardData(
            title: $project->title,
            href: route('projects.show', $project->slug, absolute: false),
            summary: $project->summary,
            locationLabel: $project->location_label ?: null,
            serviceName: $project->service?->name,
            badge: $project->type->publicBadge(),
            disclosure: $project->type->publicDisclosure(),
            image: $media ? self::projectImage($media, (string) ($media->getCustomProperty('alt') ?: $project->title)) : null,
            photosLabel: self::photosLabel($project, $media !== null),
            videoLabel: $project->hasVideo() ? (string) __('site.portfolio.has_video') : null,
        );
    }

    /**
     * "13 photos": the cover and gallery, as on the project page.
     */
    private static function photosLabel(Project $project, bool $hasCover): ?string
    {
        $count = $project->getMedia('gallery')->count() + ($hasCover ? 1 : 0);

        return $count > 1 ? trans_choice('site.portfolio.photo_count', $count, ['count' => $count]) : null;
    }

    public static function testimonial(Testimonial $testimonial, bool $withPhotos = false): TestimonialCardData
    {
        return new TestimonialCardData(
            body: $testimonial->body,
            authorName: $testimonial->author_name,
            authorLocation: $testimonial->author_location ?: null,
            rating: $testimonial->rating,
            sourceLabel: $testimonial->source === TestimonialSource::Direct ? null : $testimonial->source->getLabel(),
            sourceUrl: $testimonial->source_url ?: null,
            reviewedOn: $testimonial->reviewed_on?->translatedFormat('F Y'),
            verified: $testimonial->isCustomerSubmitted(),
            serviceName: $testimonial->service?->name,
            ownerResponse: filled($testimonial->owner_response) ? $testimonial->owner_response : null,
            photos: $withPhotos ? self::reviewPhotos($testimonial) : [],
        );
    }

    /**
     * Approved customer photos (once their renditions exist), for the lightbox.
     *
     * @return array<int, GalleryImageData>
     */
    public static function reviewPhotos(Testimonial $testimonial): array
    {
        return $testimonial->getMedia(Testimonial::PHOTOS)
            ->map(function (Media $media) use ($testimonial): ?GalleryImageData {
                $alt = (string) ($media->getCustomProperty('alt') ?: __('site.reviews.photo_alt', ['name' => $testimonial->author_name]));
                $image = ImageData::fromWidths($media, Testimonial::PHOTO_WIDTHS, $alt) ?? ImageData::card($media, $alt);

                return $image === null ? null : new GalleryImageData(
                    thumb: $image,
                    full: $image->src,
                    width: $image->width,
                    height: $image->height,
                    alt: $alt,
                    caption: filled($media->getCustomProperty('caption')) ? (string) $media->getCustomProperty('caption') : null,
                );
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Project images: the width renditions (bento tiles, gallery, slider)
     * once generated, else the 4:3 card. Sizes are set where they are shown.
     */
    public static function projectImage(Media $media, string $alt): ?ImageData
    {
        return ImageData::fromWidths($media, Project::PORTFOLIO_WIDTHS, $alt) ?? ImageData::card($media, $alt);
    }

    /** Square portrait card; the alt text names the person. */
    public static function teamMember(TeamMember $member): TeamMemberCardData
    {
        $photo = $member->getFirstMedia(TeamMember::PHOTO);

        return new TeamMemberCardData(
            name: $member->name,
            role: $member->role,
            bio: $member->bio ?: null,
            experience: $member->years_experience ? trans_choice('site.team.experience', $member->years_experience, ['count' => $member->years_experience]) : null,
            qualifications: array_values(array_filter(array_map('strval', $member->qualifications ?? []), 'filled')),
            initials: $member->initials(),
            photo: $photo === null ? null : ImageData::fromWidths($photo, TeamMember::PHOTO_WIDTHS, __('site.team.photo_alt', ['name' => $member->name, 'role' => $member->role])),
        );
    }
}
