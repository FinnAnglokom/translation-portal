<?php

namespace Tests\Feature;

use App\Enums\FileKind;
use App\Enums\JobStatus;
use App\Models\JobFile;
use App\Models\TranslationJob;
use App\Models\User;
use App\Notifications\JobUpdate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class JobWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('private');
        Notification::fake();
        config(['portal.chunk_size_mb' => 1]);
    }

    /**
     * Upload a local file through the chunked upload endpoints and return the upload id.
     */
    private function uploadFile(User $user, string $path, string $name): string
    {
        $size = filesize($path);

        $start = $this->actingAs($user)->postJson('/uploads', [
            'name' => $name,
            'size' => $size,
            'extension' => strtolower(pathinfo($name, PATHINFO_EXTENSION)),
        ])->assertCreated();

        $handle = fopen($path, 'rb');
        for ($index = 0; $index < $start->json('total_chunks'); $index++) {
            $piece = tempnam(sys_get_temp_dir(), 'chunk');
            file_put_contents($piece, fread($handle, $start->json('chunk_size')));

            $this->actingAs($user)->post("/uploads/{$start->json('id')}/chunks/{$index}", [
                'chunk' => new UploadedFile($piece, 'chunk', null, null, true),
            ], ['Accept' => 'application/json'])->assertOk();
        }
        fclose($handle);

        return $start->json('id');
    }

    public function test_full_review_cycle_with_a_transit_package(): void
    {
        $manager = User::factory()->projectManager()->create();
        $linguist = User::factory()->create();
        $fixture = base_path('tests/fixtures/sample.ppf');

        $uploadId = $this->uploadFile($manager, $fixture, 'ENG_00_U00955037.ppf');

        $this->actingAs($manager)->post('/jobs', [
            'title' => 'Owner manual update',
            'uploads' => [$uploadId],
            'linguist_id' => $linguist->id,
        ])->assertRedirect();

        $job = TranslationJob::sole();
        $this->assertSame('DE', $job->source_language);
        $this->assertSame('EN-GB', $job->target_language);
        $this->assertSame(JobStatus::Assigned, $job->status);
        Notification::assertSentTo($linguist, JobUpdate::class, fn (JobUpdate $n) => $n->event === 'assigned');

        $sourceFile = JobFile::sole();
        $this->assertSame(filesize($fixture), $sourceFile->size);
        $this->assertSame(['files' => 15, 'segments' => 100, 'words' => 335, 'characters' => 3095], $sourceFile->stats);
        Storage::disk('private')->assertExists($sourceFile->path);
        $this->assertSame(md5_file($fixture), md5(Storage::disk('private')->get($sourceFile->path)));

        // The linguist must accept before downloading.
        $this->actingAs($linguist)->get(route('files.download', $sourceFile))->assertForbidden();
        $this->actingAs($linguist)->post(route('jobs.accept', $job))->assertRedirect();
        $this->assertSame(JobStatus::InReview, $job->fresh()->status);
        Notification::assertSentTo($manager, JobUpdate::class, fn (JobUpdate $n) => $n->event === 'accepted');
        $this->actingAs($linguist)->get(route('files.download', $sourceFile))->assertOk();

        // First reviewed file, then sent back, then a second version.
        $reviewed = $this->uploadFile($linguist, $fixture, 'ENG_00_U00955037_reviewed.ppf');
        $this->actingAs($linguist)->post(route('jobs.review', $job), ['uploads' => [$reviewed], 'note' => 'Done'])->assertRedirect();
        $this->assertSame(JobStatus::Reviewed, $job->fresh()->status);
        Notification::assertSentTo($manager, JobUpdate::class, fn (JobUpdate $n) => $n->event === 'reviewed');

        $this->actingAs($manager)->post(route('jobs.send-back', $job), ['note' => 'Please check the terminology'])->assertRedirect();
        $this->assertSame(JobStatus::InReview, $job->fresh()->status);
        Notification::assertSentTo($linguist, JobUpdate::class, fn (JobUpdate $n) => $n->event === 'sent_back');

        $second = $this->uploadFile($linguist, $fixture, 'ENG_00_U00955037_reviewed.ppf');
        $this->actingAs($linguist)->post(route('jobs.review', $job), ['uploads' => [$second]])->assertRedirect();
        $this->assertSame(2, $job->files()->where('kind', FileKind::Reviewed)->max('version'));

        $this->actingAs($manager)->post(route('jobs.close', $job))->assertRedirect();
        $this->assertSame(JobStatus::Closed, $job->fresh()->status);

        $this->assertDatabaseHas('activity_logs', ['translation_job_id' => $job->id, 'action' => 'file_downloaded', 'user_id' => $linguist->id]);
    }

    public function test_linguist_sees_only_their_own_jobs(): void
    {
        $linguist = User::factory()->create();
        $other = User::factory()->create();
        $mine = TranslationJob::factory()->assignedTo($linguist)->create(['title' => 'Mine']);
        $theirs = TranslationJob::factory()->assignedTo($other)->create(['title' => 'Theirs']);

        $this->actingAs($linguist)->get('/jobs')->assertSee('Mine')->assertDontSee('Theirs');
        $this->actingAs($linguist)->get(route('jobs.show', $mine))->assertOk();
        $this->actingAs($linguist)->get(route('jobs.show', $theirs))->assertForbidden();
        $this->actingAs($linguist)->get('/jobs/create')->assertForbidden();
    }

    public function test_declining_returns_the_job_to_the_project_manager(): void
    {
        $linguist = User::factory()->create();
        $job = TranslationJob::factory()->assignedTo($linguist)->create();

        $this->actingAs($linguist)->post(route('jobs.decline', $job), ['reason' => 'On holiday'])->assertRedirect();

        $job->refresh();
        $this->assertSame(JobStatus::Unassigned, $job->status);
        $this->assertNull($job->linguist_id);
        Notification::assertSentTo($job->projectManager, JobUpdate::class, fn (JobUpdate $n) => $n->event === 'declined');
    }

    public function test_only_the_jobs_own_project_manager_is_alerted(): void
    {
        $linguist = User::factory()->create();
        $owner = User::factory()->projectManager()->create();
        $otherManager = User::factory()->projectManager()->create();
        $job = TranslationJob::factory()->assignedTo($linguist)->create(['project_manager_id' => $owner->id]);

        $this->actingAs($linguist)->post(route('jobs.accept', $job));

        Notification::assertSentTo($owner, JobUpdate::class);
        Notification::assertNotSentTo($otherManager, JobUpdate::class);
    }

    public function test_linguist_can_send_back_a_transit_tpf_package(): void
    {
        $linguist = User::factory()->create();
        $job = TranslationJob::factory()->assignedTo($linguist, JobStatus::InReview)->create();
        $upload = $this->uploadFile($linguist, base_path('tests/fixtures/sample.ppf'), 'ENG_00_U00955037.TPF');

        $this->actingAs($linguist)->post(route('jobs.review', $job), ['uploads' => [$upload]])->assertRedirect();

        $this->assertSame('ENG_00_U00955037.TPF', $job->files()->where('kind', FileKind::Reviewed)->sole()->original_name);
        $this->assertSame(JobStatus::Reviewed, $job->fresh()->status);
    }

    public function test_language_pair_is_read_from_a_tpf_package(): void
    {
        $manager = User::factory()->projectManager()->create();
        $upload = $this->uploadFile($manager, base_path('tests/fixtures/sample.ppf'), 'returned.tpf');

        $this->actingAs($manager)->post('/jobs', ['title' => 'From TPF', 'uploads' => [$upload]])->assertRedirect();

        $this->assertSame('EN-GB', TranslationJob::sole()->target_language);
    }

    public function test_disallowed_file_types_are_refused(): void
    {
        $manager = User::factory()->projectManager()->create();

        $this->actingAs($manager)->postJson('/uploads', ['name' => 'virus.exe', 'size' => 100, 'extension' => 'exe'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('extension');
    }

    public function test_upload_of_another_user_cannot_be_used(): void
    {
        $manager = User::factory()->projectManager()->create();
        $intruder = User::factory()->projectManager()->create();
        $uploadId = $this->uploadFile($manager, base_path('tests/fixtures/sample.ppf'), 'a.ppf');

        $this->actingAs($intruder)->post('/jobs', ['title' => 'x', 'source_language' => 'DE', 'target_language' => 'EN', 'uploads' => [$uploadId]])
            ->assertSessionHasErrors('uploads');
    }
}
