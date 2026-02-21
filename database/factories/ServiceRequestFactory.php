<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ServiceRequest>
 */
class ServiceRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'clientName'  => fake()->name(),
            'phone'       => fake()->phoneNumber(),
            'address'     => fake()->address(),
            'problemText' => fake()->sentence(10),
            'status'      => 'new',
            'assignedTo'  => null,
        ];
    }

    public function assigned($masterId): static
    {
        return $this->state([
            'status'     => 'assigned',
            'assignedTo' => $masterId,
        ]);
    }

    public function inProgress($masterId): static
    {
        return $this->state([
            'status'     => 'in_progress',
            'assignedTo' => $masterId,
        ]);
    }
}
