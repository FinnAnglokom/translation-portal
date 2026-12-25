<?php

namespace Tests\Feature;

use App\Enums\JobStatus;
use App\Models\JobOrder;
use App\Models\TranslationJob;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class JobStatisticsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('private');
        Notification::fake();
    }

    /**
     * Upload a small file through the chunked upload endpoints and return the upload id.
     */
    private function uploadFile(User $user, string $name): string
    {
        $uploadId = $this->actingAs($user)->postJson('/uploads', ['name' => $name, 'size' => 4, 'extension' => pathinfo($name, PATHINFO_EXTENSION)])->json('id');
        $piece = tempnam(sys_get_temp_dir(), 'chunk');
        file_put_contents($piece, 'data');
        $this->actingAs($user)->post("/uploads/{$uploadId}/chunks/0", ['chunk' => new UploadedFile($piece, 'chunk', null, null, true)], ['Accept' => 'application/json'])->assertOk();

        return $uploadId;
    }

    public function test_billed_lines_follow_the_category_rates_and_total_rounds_up(): void
    {
        $order = JobOrder::factory()->make([
            'raw_lines' => ['not_translated' => 0.33, 'check_pretranslation' => 2, 'pretranslated' => 10, 'fuzzy_70_100' => 1.5, 'internal_repetitions' => 0],
        ]);

        $billed = array_column($order->billingRows(), 'billed', 'key');

        $this->assertSame(0.33, $billed['not_translated']);
        $this->assertSame(0.5, $billed['check_pretranslation']);
        $this->assertSame(1.2, $billed['pretranslated']);
        $this->assertSame(0.75, $billed['fuzzy_70_100']);
        $this->assertSame(3, $order->translationLinesToBill());
    }

    public function test_example_order_matches_the_current_email(): void
    {
        $order = JobOrder::factory()->withLines(['not_translated' => 0.33])->make();

        $this->assertSame(1, $order->translationLinesToBill());
    }

    public function test_job_details_and_statistics_are_shown_to_the_linguist(): void
    {
        $linguist = User::factory()->create();
        $job = TranslationJob::factory()->assignedTo($linguist)->create([
            'title' => 'PHR_MMAWCI_Ueb_033903',
            'due_on' => '2026-12-29',
            'due_time' => '12:00',
            'due_timezone' => 'Europe/Berlin',
        ]);
        JobOrder::factory()->for($job, 'job')->withLines(['not_translated' => 0.33])->create([
            'order_number' => 'U00956397', 'order_type' => 'PHR', 'activity' => 'Übersetzen_m100', 'check_pretranslated' => true,
        ]);

        $this->actingAs($linguist)->get(route('jobs.show', $job))
            ->assertOk()
            ->assertSee('U00956397')
            ->assertSee('Übersetzen_m100')
            ->assertSee('29.12.2026 12:00 MEZ/CET')
            ->assertSee('Statistics and billing details')
            ->assertSee('Not translated (100% of line rate)')
            ->assertSee('0,33')
            ->assertSee('Total lines to be billed for translation')
            ->assertSee('Service only to be performed if')
            ->assertDontSee('Orders in this job')
            ->assertDontSee('Save order');
    }

    public function test_project_manager_creates_job_with_several_orders_and_files_are_linked_by_order_number(): void
    {
        $manager = User::factory()->projectManager()->create();
        $uploads = [
            $this->uploadFile($manager, 'ENG_00_U00000001.pdf'),
            $this->uploadFile($manager, 'ENG_00_U00000002.pdf'),
            $this->uploadFile($manager, 'notes.pdf'),
        ];

        $this->actingAs($manager)->post('/jobs', [
            'title' => 'Batch', 'source_language' => 'DE', 'target_language' => 'FR', 'uploads' => $uploads,
            'due_on' => today()->addDay()->toDateString(), 'due_time' => '12:00', 'due_timezone' => 'Europe/Berlin',
            'orders' => [
                ['order_number' => 'U00000001', 'order_type' => 'PHR', 'activity' => 'Übersetzen_m100', 'check_pretranslated' => '1', 'lines' => ['not_translated' => '0.33'], 'rev1_lines' => '0'],
                ['order_number' => 'U00000002', 'check_pretranslated' => '0', 'lines' => ['not_translated' => '5', 'fuzzy_70_100' => '2'], 'rev1_lines' => '3'],
                ['order_number' => '', 'check_pretranslated' => '0', 'lines' => ['not_translated' => '']],
            ],
        ])->assertRedirect();

        $job = TranslationJob::sole();
        $this->assertCount(2, $job->orders);
        [$first, $second] = $job->orders->all();
        $this->assertTrue($first->check_pretranslated);
        $this->assertFalse($second->check_pretranslated);
        $this->assertSame(1, $first->translationLinesToBill());
        $this->assertSame(6, $second->translationLinesToBill());
        $this->assertSame(7, $job->translationLinesToBill());
        $this->assertSame(3, $job->rev1LinesToBill());

        $this->assertSame($first->id, $job->files()->where('original_name', 'ENG_00_U00000001.pdf')->value('job_order_id'));
        $this->assertSame($second->id, $job->files()->where('original_name', 'ENG_00_U00000002.pdf')->value('job_order_id'));
        $this->assertNull($job->files()->where('original_name', 'notes.pdf')->value('job_order_id'));

        $this->actingAs($manager)->get(route('jobs.show', $job))
            ->assertOk()
            ->assertSee('Orders in this job')
            ->assertSee('Total for all 2 orders')
            ->assertSee('Order U00000002');

        $this->actingAs($manager)->get(route('jobs.index', ['q' => 'U00000002']))->assertSee('Batch')->assertSee('2 orders');
    }

    public function test_reviewed_package_is_linked_to_its_order(): void
    {
        $linguist = User::factory()->create();
        $job = TranslationJob::factory()->assignedTo($linguist, JobStatus::InReview)->create();
        $order = JobOrder::factory()->for($job, 'job')->create(['order_number' => 'U00955037']);

        $this->actingAs($linguist)->post(route('jobs.review', $job), [
            'uploads' => [$this->uploadFile($linguist, 'ENG_00_U00955037.pdf')],
        ])->assertRedirect();

        $this->assertSame($order->id, $job->files()->sole()->job_order_id);
    }

    public function test_project_manager_can_add_edit_and_remove_orders_but_linguist_cannot(): void
    {
        $linguist = User::factory()->create();
        $job = TranslationJob::factory()->assignedTo($linguist, JobStatus::InReview)->create();
        $order = JobOrder::factory()->for($job, 'job')->create();

        $this->actingAs($linguist)->post(route('jobs.orders.store', $job), ['order_number' => 'U1'])->assertForbidden();
        $this->actingAs($linguist)->put(route('jobs.orders.update', [$job, $order]), ['lines' => ['not_translated' => 5]])->assertForbidden();
        $this->actingAs($linguist)->delete(route('jobs.orders.destroy', [$job, $order]))->assertForbidden();

        $manager = $job->projectManager;
        $this->actingAs($manager)->put(route('jobs.orders.update', [$job, $order]), ['order_number' => 'U9', 'lines' => ['not_translated' => 5, 'fuzzy_70_100' => 2], 'rev1_lines' => 3])->assertRedirect();
        $this->assertSame(6, $order->refresh()->translationLinesToBill());
        $this->assertSame(3, $order->rev1_lines);

        $this->actingAs($manager)->post(route('jobs.orders.store', $job), ['order_number' => 'U10', 'lines' => ['not_translated' => 1]])->assertRedirect();
        $this->assertSame([1, 2], $job->orders()->pluck('position')->all());

        $this->actingAs($manager)->delete(route('jobs.orders.destroy', [$job, $order]))->assertRedirect();
        $this->assertSame(['U10'], $job->orders()->pluck('order_number')->all());
    }

    public function test_an_order_from_another_job_cannot_be_changed(): void
    {
        $job = TranslationJob::factory()->create();
        $otherOrder = JobOrder::factory()->create();

        $this->actingAs($job->projectManager)->put(route('jobs.orders.update', [$job, $otherOrder]), ['order_number' => 'X'])->assertNotFound();
    }

    public function test_job_without_orders_shows_no_statistics(): void
    {
        $linguist = User::factory()->create();
        $job = TranslationJob::factory()->assignedTo($linguist)->create();

        $this->actingAs($linguist)->get(route('jobs.show', $job))->assertOk()->assertDontSee('Statistics and billing details');
    }
}
