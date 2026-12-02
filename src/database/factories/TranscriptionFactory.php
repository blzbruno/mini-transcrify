<?php

namespace Database\Factories;

use App\Enums\TranscriptionStatus;
use App\Models\Transcription;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transcription>
 */
class TranscriptionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'original_filename' => fake()->word().'.mp3',
            'path' => 'audios/'.fake()->uuid().'.mp3',
            'status' => TranscriptionStatus::Pending,
            'duration_seconds' => fake()->numberBetween(10, 3600),
        ];
    }
}
