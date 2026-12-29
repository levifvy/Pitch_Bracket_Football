<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Category;
/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Team>
 */
class TeamFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // Totals such as the score aren't set here: they always come from the results
        return [
            'name' => $this->faker->unique()->city() . ' ' . $this->faker->randomElement(['FC', 'United', 'Athletic', 'City']),
            'category_id' => fn () => Category::inRandomOrder()->value('id') ?? Category::factory(),
            'description' => $this->faker->paragraph(),
        ];
    }
}
