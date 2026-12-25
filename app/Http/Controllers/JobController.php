<?php

namespace App\Http\Controllers;

use App\Enums\FileKind;
use App\Enums\JobStatus;
use App\Models\TranslationJob;
use App\Models\User;
use App\Notifications\JobUpdate;
use App\Support\ActivityLogger;
use App\Support\JobFileStore;
use App\Support\TransitPackageReader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class JobController extends Controller
{
    public function __construct(private JobFileStore $fileStore) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(JobStatus::class)],
            'linguist' => ['nullable', 'integer'],
            'language' => ['nullable', 'string', 'max:20'],
            'q' => ['nullable', 'string', 'max:100'],
            'show' => ['nullable', Rule::in(['open', 'all'])],
            'due' => ['nullable', Rule::in(['overdue', 'today', 'week'])],
        ]);

        $jobs = TranslationJob::query()
            ->visibleTo($user)
            ->with(['linguist', 'projectManager'])
            ->when($filters['due'] ?? null, fn ($query, $window) => $query->due($window))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when(! isset($filters['status']) && ($filters['show'] ?? 'open') === 'open', fn ($query) => $query->whereIn('status', JobStatus::open()))
            ->when($user->managesJobs() && ($filters['linguist'] ?? null), fn ($query, $id) => $query->where('linguist_id', $id))
            ->when($filters['language'] ?? null, fn ($query, $language) => $query->where(fn ($inner) => $inner
                ->where('source_language', $language)->orWhere('target_language', $language)))
            ->when($filters['q'] ?? null, fn ($query, $search) => $query->where(fn ($inner) => $inner
                ->where('title', 'like', "%{$search}%")->orWhere('client_reference', 'like', "%{$search}%")))
            ->orderByRaw('due_on is null')
            ->orderBy('due_on')
            ->latest()
            ->paginate(25)
            ->withQueryString();

        $deadlines = collect(['overdue', 'today', 'week'])
            ->mapWithKeys(fn (string $window): array => [$window => TranslationJob::query()->visibleTo($user)->due($window)->count()]);

        return view('jobs.index', [
            'jobs' => $jobs,
            'deadlines' => $deadlines,
            'filters' => $filters,
            'linguists' => $user->managesJobs() ? User::activeLinguists()->get() : collect(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', TranslationJob::class);

        return view('jobs.create', ['linguists' => User::activeLinguists()->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', TranslationJob::class);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'client_reference' => ['nullable', 'string', 'max:100'],
            'order_type' => ['nullable', 'string', 'max:50'],
            'activity' => ['nullable', 'string', 'max:100'],
            'check_pretranslated' => ['nullable', 'boolean'],
            'due_time' => ['nullable', 'date_format:H:i'],
            'due_timezone' => ['nullable', Rule::in(array_keys(config('portal.deadline_timezones')))],
            'source_language' => ['nullable', 'string', 'max:20'],
            'target_language' => ['nullable', 'string', 'max:20'],
            'due_on' => ['nullable', 'date', 'after_or_equal:today'],
            'instructions' => ['nullable', 'string', 'max:5000'],
            'linguist_id' => ['nullable', Rule::exists('users', 'id')->where('role', 'linguist')->where('is_active', true)],
            'uploads' => ['required', 'array', 'min:1', 'max:20'],
            'uploads.*' => ['required', 'uuid'],
            ...$this->statisticsRules(),
        ], ['uploads.required' => 'Add at least one file for review.']);

        $user = $request->user();
        $uploads = $this->fileStore->uploadsFor($user, $validated['uploads']);

        if (empty($validated['source_language']) || empty($validated['target_language'])) {
            foreach ($uploads as $upload) {
                if (! in_array(strtolower(pathinfo($upload->original_name, PATHINFO_EXTENSION)), ['ppf', 'tpf'], true)) {
                    continue;
                }

                $pair = TransitPackageReader::languagePair($this->fileStore->assemble($upload));

                if ($pair !== null) {
                    $validated['source_language'] = ($validated['source_language'] ?? null) ?: $pair['source'];
                    $validated['target_language'] = ($validated['target_language'] ?? null) ?: $pair['target'];
                    break;
                }
            }
        }

        if (empty($validated['source_language']) || empty($validated['target_language'])) {
            throw ValidationException::withMessages([
                'source_language' => 'Enter the source and target language. They could not be read from the files.',
            ]);
        }

        $job = DB::transaction(function () use ($validated, $user, $uploads, $request): TranslationJob {
            $job = TranslationJob::create([
                ...collect($validated)->only(['title', 'client_reference', 'order_type', 'activity', 'due_on', 'due_time', 'instructions'])->all(),
                'check_pretranslated' => $request->boolean('check_pretranslated'),
                'due_timezone' => ! empty($validated['due_time']) ? ($validated['due_timezone'] ?? array_key_first(config('portal.deadline_timezones'))) : null,
                'source_language' => strtoupper($validated['source_language']),
                'target_language' => strtoupper($validated['target_language']),
                'project_manager_id' => $user->id,
            ]);
            $job->forceFill($this->statisticsFrom($validated));
            $job->status = JobStatus::Unassigned;
            $job->save();

            ActivityLogger::log('job_created', "Created job {$job->title}", $job, $user);

            foreach ($uploads as $upload) {
                $this->fileStore->store($upload, $job, FileKind::Source, $user);
            }

            return $job;
        });

        if (! empty($validated['linguist_id'])) {
            $this->assignTo($job, User::findOrFail($validated['linguist_id']), $user);
        }

        return redirect()->route('jobs.show', $job)->with('status', 'Job created.');
    }

    public function show(Request $request, TranslationJob $job): View
    {
        Gate::authorize('view', $job);

        $job->load(['files.uploader', 'linguist', 'projectManager']);

        return view('jobs.show', [
            'job' => $job,
            'activity' => $job->activity()->with('user')->limit(50)->get(),
            'linguists' => $request->user()->managesJobs() ? User::activeLinguists()->get() : collect(),
        ]);
    }

    public function updateStatistics(Request $request, TranslationJob $job): RedirectResponse
    {
        Gate::authorize('manage', $job);

        $validated = $request->validate($this->statisticsRules());
        $job->forceFill($this->statisticsFrom($validated))->save();
        ActivityLogger::log('statistics_updated', 'Updated the statistics and billing details', $job);

        return back()->with('status', 'Statistics saved.');
    }

    public function assign(Request $request, TranslationJob $job): RedirectResponse
    {
        Gate::authorize('manage', $job);

        $validated = $request->validate([
            'linguist_id' => ['required', Rule::exists('users', 'id')->where('role', 'linguist')->where('is_active', true)],
        ]);

        abort_if(in_array($job->status, [JobStatus::Reviewed, JobStatus::Closed], true), 422, 'This job can no longer be reassigned.');

        $this->assignTo($job, User::findOrFail($validated['linguist_id']), $request->user());

        return back()->with('status', 'Linguist assigned and emailed.');
    }

    public function addFiles(Request $request, TranslationJob $job): RedirectResponse
    {
        Gate::authorize('manage', $job);

        $validated = $request->validate([
            'uploads' => ['required', 'array', 'min:1', 'max:20'],
            'uploads.*' => ['required', 'uuid'],
        ]);

        foreach ($this->fileStore->uploadsFor($request->user(), $validated['uploads']) as $upload) {
            $this->fileStore->store($upload, $job, FileKind::Source, $request->user());
        }

        if ($job->linguist && in_array($job->status, [JobStatus::Assigned, JobStatus::InReview], true)) {
            $job->linguist->notify(new JobUpdate($job, 'files_added', 'New files added', [
                'New files for review have been added to this job.',
            ]));
        }

        return back()->with('status', 'Files added.');
    }

    public function accept(Request $request, TranslationJob $job): RedirectResponse
    {
        Gate::authorize('respond', $job);

        $job->forceFill(['status' => JobStatus::InReview, 'accepted_at' => now()])->save();
        ActivityLogger::log('job_accepted', 'Accepted the job', $job);

        $job->projectManager->notify(new JobUpdate($job, 'accepted', 'Job accepted', [
            $request->user()->name.' has accepted the job and can download the files.',
        ]));

        return back()->with('status', 'Thanks. You can download the files now.');
    }

    public function decline(Request $request, TranslationJob $job): RedirectResponse
    {
        Gate::authorize('respond', $job);

        $validated = $request->validate(['reason' => ['nullable', 'string', 'max:1000']]);
        $linguist = $request->user();

        $job->forceFill(['status' => JobStatus::Unassigned, 'linguist_id' => null, 'assigned_at' => null])->save();
        ActivityLogger::log('job_declined', 'Declined the job'.(! empty($validated['reason']) ? ': '.$validated['reason'] : ''), $job, $linguist);

        $job->projectManager->notify(new JobUpdate($job, 'declined', 'Job declined', array_values(array_filter([
            $linguist->name.' has declined the job. Please assign another linguist.',
            ! empty($validated['reason']) ? 'Reason: '.$validated['reason'] : null,
        ]))));

        return redirect()->route('jobs.index')->with('status', 'Job declined. The project manager has been told.');
    }

    public function submitReview(Request $request, TranslationJob $job): RedirectResponse
    {
        Gate::authorize('submitReview', $job);

        $validated = $request->validate([
            'uploads' => ['required', 'array', 'min:1', 'max:20'],
            'uploads.*' => ['required', 'uuid'],
            'note' => ['nullable', 'string', 'max:5000'],
        ], ['uploads.required' => 'Add the reviewed file before sending.']);

        $user = $request->user();

        foreach ($this->fileStore->uploadsFor($user, $validated['uploads']) as $upload) {
            $this->fileStore->store($upload, $job, FileKind::Reviewed, $user, $validated['note'] ?? null);
        }

        $job->forceFill(['status' => JobStatus::Reviewed, 'reviewed_at' => now()])->save();
        ActivityLogger::log('review_submitted', 'Sent the reviewed file', $job, $user);

        $job->projectManager->notify(new JobUpdate($job, 'reviewed', 'Reviewed file received', array_values(array_filter([
            $user->name.' has uploaded the reviewed file.',
            ! empty($validated['note']) ? 'Note from the linguist: '.$validated['note'] : null,
        ]))));

        return back()->with('status', 'Reviewed file sent. Thank you.');
    }

    public function sendBack(Request $request, TranslationJob $job): RedirectResponse
    {
        Gate::authorize('manage', $job);
        abort_unless($job->status === JobStatus::Reviewed && $job->linguist, 422, 'Only a reviewed job can be sent back.');

        $validated = $request->validate(['note' => ['required', 'string', 'max:5000']], [
            'note.required' => 'Tell the linguist what needs changing.',
        ]);

        $job->forceFill(['status' => JobStatus::InReview, 'reviewed_at' => null])->save();
        ActivityLogger::log('sent_back', 'Sent back to the linguist: '.$validated['note'], $job);

        $job->linguist->notify(new JobUpdate($job, 'sent_back', 'Changes requested', [
            'The project manager has sent this job back for more work.',
            'What needs changing: '.$validated['note'],
        ]));

        return back()->with('status', 'Sent back to '.$job->linguist->name.'.');
    }

    public function close(Request $request, TranslationJob $job): RedirectResponse
    {
        Gate::authorize('manage', $job);

        $job->forceFill(['status' => JobStatus::Closed, 'closed_at' => now()])->save();
        ActivityLogger::log('job_closed', 'Closed the job', $job);

        return back()->with('status', 'Job closed. Its files will be deleted after '.config('portal.retention_days').' days.');
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function statisticsRules(): array
    {
        return [
            'lines' => ['nullable', 'array'],
            'lines.*' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'rev1_lines' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ];
    }

    /**
     * Turn the submitted raw lines into the job's stored statistics.
     *
     * @param  array<string, mixed>  $validated
     * @return array{raw_lines: array<string, float>|null, rev1_lines: int|null}
     */
    private function statisticsFrom(array $validated): array
    {
        $lines = collect(config('portal.billing_categories'))
            ->keys()
            ->mapWithKeys(fn (string $key): array => [$key => round((float) ($validated['lines'][$key] ?? 0), 2)]);
        $hasAny = collect($validated['lines'] ?? [])->filter(fn ($value) => $value !== null && $value !== '')->isNotEmpty()
            || isset($validated['rev1_lines']);

        return [
            'raw_lines' => $hasAny ? $lines->all() : null,
            'rev1_lines' => $hasAny ? (int) ($validated['rev1_lines'] ?? 0) : null,
        ];
    }

    private function assignTo(TranslationJob $job, User $linguist, User $assignedBy): void
    {
        $job->forceFill([
            'linguist_id' => $linguist->id,
            'status' => JobStatus::Assigned,
            'assigned_at' => now(),
            'accepted_at' => null,
            'due_reminder_sent_at' => null,
            'overdue_notice_sent_at' => null,
        ])->save();

        ActivityLogger::log('job_assigned', "Assigned to {$linguist->name}", $job, $assignedBy);

        $linguist->notify(new JobUpdate($job, 'assigned', 'New job for review', array_values(array_filter([
            'You have been asked to review a job. Please accept or decline it in the portal.',
            $job->due_on ? 'Delivery deadline: '.$job->deliveryDeadline() : null,
            $job->activity ? 'Activity: '.$job->activity : null,
            $job->hasBillingStatistics() ? 'Lines to be billed for translation: '.$job->translationLinesToBill().'. The full statistics are on the job page.' : null,
        ]))));
    }
}
