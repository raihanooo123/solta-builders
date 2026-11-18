<?php

namespace Database\Factories;

use App\Enums\NavigationLinkType;
use App\Enums\NavigationLocation;
use App\Models\NavigationItem;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;

/**
 * @extends Factory<NavigationItem>
 */
class NavigationItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'location' => NavigationLocation::Header,
            'label' => fake()->words(2, true),
            'link_type' => NavigationLinkType::Route,
            'route_name' => 'contact',
            'sort_order' => 0,
            'is_active' => true,
        ];
    }

    public function footer(): static
    {
        return $this->state(['location' => NavigationLocation::Footer]);
    }

    /**
     * A heading or menu-only parent with no link of its own.
     */
    public function heading(): static
    {
        return $this->state(['link_type' => null, 'route_name' => null]);
    }

    public function linkedTo(Model $model, NavigationLinkType $type): static
    {
        return $this->state([
            'label' => null,
            'link_type' => $type,
            'linkable_type' => $model->getMorphClass(),
            'linkable_id' => $model->getKey(),
            'route_name' => null,
        ]);
    }

    public function toUrl(string $url): static
    {
        return $this->state(['link_type' => NavigationLinkType::Url, 'url' => $url, 'route_name' => null]);
    }
}
