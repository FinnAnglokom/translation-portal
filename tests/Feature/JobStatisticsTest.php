<?php

namespace Tests\Feature;

use App\Enums\JobStatus;
use App\Models\TranslationJob;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class JobStatisticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_billed_lines_follow_the_category_rates_and_total_rounds_up(): void
    {
        $job = TranslationJob::factory()->make([
            'raw_lines' => ['not_translated' => 0.33, 'check_pretranslation' => 2, 'pretranslated' => 10, 'fuzzy_70_100' => 1.5, 'internal_repetitions' => 0],
        ]);

        $billed = array_column($job->billingRows(), 'billed', 'key');

        $this->assertSame(0.33, $billed['not_translated']);
        $this->assertSame(0.5, $billed['check_pretranslation']);
        $this->assertSame(1.2, $billed['pretranslated']);
        $this->assertSame(0.75, $billed['fuzzy_70_100']);
        $this->assertSame(3, $job->translationLinesToBill());
    }

    public function test_example_job_matches_the_current_email(): void
    {
        $job = TranslationJob::factory()->make(['raw_lines' => ['not_translated' => 0.33], 'rev1_lines' => 0]);

        $this->assertSame(1, $job->translationLinesToBill());
    }

    public function test_job_details_and_statistics_are_shown_to_the_linguist(): void
    {
        $manager = User::factory()->projectManager()->create();
        $linguist = User::factory()->create();
        $job = TranslationJob::factory()->assignedTo($linguist)->create([
            'project_manager_id' => $manager->id,
            'title' => 'PHR_MMAWCI_Ueb_033903',
            'client_reference' => 'U00956397',
            'order_type' => 'PHR',
            'activity' => 'Übersetzen_m100',
            'check_pretranslated' => true,
            'due_on' => '2026-12-29',
            'due_time' => '12:00',
            'due_timezone' => 'Europe/Berlin',
            'raw_lines' => ['not_translated' => 0.33],
            'rev1_lines' => 0,
        ]);

        $this->actingAs($linguist)->get(route('jobs.show', $job))
            ->assertOk()
            ->assertSee('U00956397')
            ->assertSee('PHR')
            ->assertSee('Übersetzen_m100')
            ->assertSee('29.12.2026 12:00 MEZ/CET')
            ->assertSee('Statistics and billing details')
            ->assertSee('Not translated (100% of line rate)')
            ->assertSee('0,33')
            ->assertSee('Total lines to be billed for translation')
            ->assertSee('Service only to be performed if')
            ->assertDontSee('Save statistics');
    }

    public function test_project_manager_creates_job_with_details_and_statistics(): void
    {
        $manager = User::factory()->projectManager()->create();
        $uploadId = $this->actingAs($manager)->postJson('/uploads', ['name' => 'a.pdf', 'size' => 4, 'extension' => 'pdf'])->json('id');
        $piece = tempnam(sys_get_temp_dir(), 'chunk');
        file_put_contents($piece, 'data');
        $this->actingAs($manager)->post("/uploads/{$uploadId}/chunks/0", ['chunk' => new UploadedFile($piece, 'chunk', null, null, true)], ['Accept' => 'application/json']);

        $this->actingAs($manager)->post('/jobs', [
            'title' => 'Job', 'source_language' => 'DE', 'target_language' => 'FR', 'uploads' => [$uploadId],
            'order_type' => 'PHR', 'activity' => 'Übersetzen_m100', 'check_pretranslated' => '1',
            'due_on' => today()->addDay()->toDateString(), 'due_time' => '12:00', 'due_timezone' => 'Europe/Berlin',
            'lines' => ['not_translated' => '0.33', 'pretranslated' => ''], 'rev1_lines' => '0',
        ])->assertRedirect();

        $job = TranslationJob::sole();
        $this->assertSame('PHR', $job->order_type);
        $this->assertTrue($job->check_pretranslated);
        $this->assertSame(0.33, (float) $job->raw_lines['not_translated']);
        $this->assertSame(1, $job->translationLinesToBill());
    }

    public function test_project_manager_can_update_statistics_but_linguist_cannot(): void
    {
        $linguist = User::factory()->create();
        $job = TranslationJob::factory()->assignedTo($linguist, JobStatus::InReview)->create();

        $this->actingAs($linguist)->post(route('jobs.statistics', $job), ['lines' => ['not_translated' => 5]])->assertForbidden();

        $this->actingAs($job->projectManager)->post(route('jobs.statistics', $job), ['lines' => ['not_translated' => 5, 'fuzzy_70_100' => 2], 'rev1_lines' => 3])
            ->assertRedirect();

        $job->refresh();
        $this->assertSame(6, $job->translationLinesToBill());
        $this->assertSame(3, $job->rev1_lines);
    }

    public function test_job_without_statistics_shows_no_table(): void
    {
        $linguist = User::factory()->create();
        $job = TranslationJob::factory()->assignedTo($linguist)->create();

        $this->actingAs($linguist)->get(route('jobs.show', $job))->assertDontSee('Statistics and billing details');
    }
}
