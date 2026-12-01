<?php

namespace Database\Factories;

use App\Models\PageVisit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PageVisit>
 */
class PageVisitFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'path' => '/',
            'route_name' => 'home',
            'referrer_host' => null,
            'device' => fake()->randomElement(['desktop', 'mobile', 'tablet']),
            'visitor_hash' => hash('sha256', fake()->uuid()),
            'created_at' => now(),
        ];
    }
}
