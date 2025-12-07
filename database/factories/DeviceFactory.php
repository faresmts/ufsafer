<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class DeviceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => Str::random(12),
            'camera_ip_address' => fake()->ipv4(),
        ];
    }
}
