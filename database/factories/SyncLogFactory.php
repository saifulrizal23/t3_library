<?php

namespace Database\Factories;

use App\Models\SyncLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SyncLog> */
class SyncLogFactory extends Factory
{
    public function definition(): array
    {
        return ['keyword' => 'laravel'];
    }
}
