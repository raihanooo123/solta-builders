<?php

namespace App\Console\Commands;

use App\Support\ReviewImages\RateLimited;
use App\Support\ReviewImages\ReviewImages;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('solta:review-images {--seed : Download stock photos (Unsplash or Pexels) into empty image slots} {--remove : Delete every review-only image}')]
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

        $this->components->info("Adding review-only images from {$images->sourceName()}…");

        try {
            $counts = $images->seed(fn (string $line) => $this->line($line));
        } catch (RateLimited $limit) {
            $this->components->warn($limit->getMessage().' Images added so far are kept: run the command again later to fill the rest.');

            return self::FAILURE;
        }

        $this->components->info("Added {$counts['added']}, already filled {$counts['skipped']}, no suitable photo {$counts['missing']}.");
        $this->components->warn('These images must never go live: the launch check blocks while any exist. Remove them with --remove.');

        return self::SUCCESS;
    }
}
