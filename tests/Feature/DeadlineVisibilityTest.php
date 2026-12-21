<?php

namespace Tests\Feature;

use App\Enums\JobStatus;
use App\Models\TranslationJob;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeadlineVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_jobs_list_shows_deadline_counts_and_labels(): void
    {
        $manager = User::factory()->projectManager()->create();
        $linguist = User::factory()->create();
        TranslationJob::factory()->assignedTo($linguist)->create(['title' => 'Late job', 'due_on' => today()->subDays(3)]);
        TranslationJob::factory()->assignedTo($linguist, JobStatus::InReview)->create(['title' => 'Today job', 'due_on' => today()]);
        TranslationJob::factory()->create(['title' => 'Soon job', 'due_on' => today()->addDays(2)]);
        TranslationJob::factory()->create(['title' => 'Done job', 'due_on' => today()->subDay(), 'status' => JobStatus::Reviewed]);

        $this->actingAs($manager)->get('/jobs')
            ->assertOk()
            ->assertSeeInOrder(['1', 'Overdue', '1', 'Due today', '1', 'Due in the next 7 days'])
            ->assertSee('3 days overdue')
            ->assertSee('Due today')
            ->assertSee('Due in 2 days');
    }

    public function test_deadline_filter_shows_only_matching_jobs(): void
    {
        $manager = User::factory()->projectManager()->create();
        TranslationJob::factory()->create(['title' => 'Late job', 'due_on' => today()->subDay()]);
        TranslationJob::factory()->create(['title' => 'Later job', 'due_on' => today()->addDays(20)]);

        $this->actingAs($manager)->get('/jobs?due=overdue')
            ->assertSee('Late job')
            ->assertDontSee('Later job');
    }

    public function test_linguist_counts_only_their_own_jobs(): void
    {
        $linguist = User::factory()->create();
        TranslationJob::factory()->assignedTo($linguist)->create(['due_on' => today()->subDay()]);
        TranslationJob::factory()->assignedTo(User::factory()->create())->create(['due_on' => today()->subDay()]);

        $response = $this->actingAs($linguist)->get('/jobs?due=overdue');

        $this->assertSame(1, $response->viewData('deadlines')['overdue']);
    }

    public function test_job_page_shows_deadline_banner(): void
    {
        $linguist = User::factory()->create();
        $job = TranslationJob::factory()->assignedTo($linguist)->create(['due_on' => today()->addDay()]);

        $this->actingAs($linguist)->get(route('jobs.show', $job))
            ->assertSee('deadline-banner-soon', false)
            ->assertSee('Due tomorrow');
    }
}
