<?php

namespace Database\Factories;

use App\Models\JobOrder;
use App\Models\TranslationJob;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JobOrder>
 */
class JobOrderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'translation_job_id' => TranslationJob::factory(),
            'position' => 1,
            'order_number' => fake()->bothify('U########'),
            'order_type' => 'PHR',
            'activity' => 'Übersetzen_m100',
            'check_pretranslated' => false,
        ];
    }

    /**
     * @param  array<string, float>  $rawLines
     */
    public function withLines(array $rawLines, int $rev1Lines = 0): static
    {
        return $this->state(fn () => ['raw_lines' => $rawLines, 'rev1_lines' => $rev1Lines]);
    }
}
