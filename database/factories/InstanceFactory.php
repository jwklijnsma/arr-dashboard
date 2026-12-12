<?php

namespace Database\Factories;

use App\Models\Instance;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Instance> */
class InstanceFactory extends Factory
{
    protected $model = Instance::class;

    public function definition(): array
    {
        return [
            'name' => 'Sonarr '.$this->faker->unique()->numberBetween(1, 9999),
            'type' => 'sonarr',
            'url' => 'http://sonarr.test:8989',
            'api_key' => 'secret-key',
            'enabled' => true,
        ];
    }

    public function type(string $type, string $url): static
    {
        return $this->state(fn () => ['type' => $type, 'name' => ucfirst($type), 'url' => $url]);
    }
}
