<?php

namespace Database\Factories;

use App\Enums\JobStatus;
use App\Models\TranslationJob;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TranslationJob>
 */
class TranslationJobFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(3),
            'client_reference' => fake()->bothify('U########'),
            'source_language' => 'DE',
            'target_language' => 'EN-GB',
            'due_on' => now()->addWeek()->toDateString(),
            'project_manager_id' => User::factory()->projectManager(),
            'status' => JobStatus::Unassigned,
        ];
    }

    public function assignedTo(User $linguist, JobStatus $status = JobStatus::Assigned): static
    {
        return $this->state(fn () => [
            'linguist_id' => $linguist->id,
            'status' => $status,
            'assigned_at' => now(),
        ]);
    }
}
