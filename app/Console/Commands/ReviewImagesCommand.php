<?php

namespace App\Console\Commands;

use App\Support\ReviewImages\RateLimited;
use App\Support\ReviewImages\ReviewImages;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('solta:review-images {--seed : Download stock photos (Unsplash or Pexels) into empty image slots} {--remove : Delete every review-only image} {--limit=45 : Most API requests this run may make (Unsplash demo keys: 50 an hour); 0 = no limit} {--redo=* : With --seed: replace the review images in slots whose label contains this text (e.g. --redo="House Renovations")}')]
#[Description('Local review only: fill image slots with credited Unsplash/Pexels photos, or remove them')]
class ReviewImagesCommand extends Command
{
    public function handle(): int
    {
        if ($this->option('seed') === $this->option('remove')) {
            $this->components->error('Use exactly one of --seed or --remove.');

            return self::INVALID;
        }

        if ($this->option('remove')) {
            $this->components->info(ReviewImages::remove().' review-only images removed.');

            return self::SUCCESS;
        }

        if (app()->isProduction()) {
            $this->components->error('Review images are for local review only and cannot be added in production.');

            return self::FAILURE;
        }

        $images = ReviewImages::fromConfig();

        if ($images === null) {
            $this->components->error('Set UNSPLASH_ACCESS_KEY or PEXELS_API_KEY in .env first.');

            return self::FAILURE;
        }

        /** @var list<string> $redo */
        $redo = array_values(array_filter((array) $this->option('redo'), 'is_string'));

        if ($redo !== []) {
            $cleared = $images->clearSlots($redo);
            $this->components->info(count($cleared).' review images cleared for replacement.');
            $this->components->bulletList($cleared);
        }

        $limit = (int) $this->option('limit');
        $this->components->info("Adding review-only images from {$images->sourceName()}".($limit > 0 ? " (at most {$limit} API requests)" : '').'…');

        try {
            $counts = $images->seed(fn (string $line) => $this->line($line), $limit > 0 ? $limit : null);
        } catch (RateLimited $limit) {
            $this->components->warn($limit->getMessage().' Images added so far are kept: run the command again later to fill the rest.');

            return self::FAILURE;
        }

        $this->components->info("Added {$counts['added']}, already filled {$counts['skipped']}, no suitable photo {$counts['missing']}; {$counts['requests']} API requests.");

        if ($counts['left'] !== []) {
            $this->components->warn(count($counts['left']).' slots left for a later run (request limit reached). Run the same command again in an hour:');
            $this->components->bulletList($counts['left']);
        }
        $this->components->warn('These images must never go live: the launch check blocks while any exist. Remove them with --remove.');

        return self::SUCCESS;
    }
}
