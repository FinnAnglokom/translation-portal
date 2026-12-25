@php
    use App\Enums\FileKind;
    use App\Enums\JobStatus;
    $user = auth()->user();
    $canDownload = $user->managesJobs() || in_array($job->status, [JobStatus::InReview, JobStatus::Reviewed], true);
@endphp
@extends('layouts.app', ['title' => $job->title])

@section('content')
    <div class="page-head">
        <div>
            <p class="muted"><a href="{{ route('jobs.index') }}">Jobs</a></p>
            <h1>{{ $job->title }}</h1>
        </div>
        <span class="badge badge-{{ $job->status->value }} badge-large">{{ $job->status->label() }}</span>
    </div>

    @if ($job->deadlineState())
        <div class="deadline-banner deadline-banner-{{ $job->deadlineState() }}" role="status">
            <strong>{{ $job->deadlineLabel() }}</strong>
            <span>Delivery deadline {{ $job->deliveryDeadline() }} ({{ $job->due_on->format('l') }})</span>
        </div>
    @endif

    <div class="grid">
        <section class="card">
            <dl class="details">
                <dt>Order title</dt><dd>{{ $job->title }}</dd>
                @if ($job->client_reference)<dt>Order number</dt><dd>{{ $job->client_reference }}</dd>@endif
                @if ($job->order_type)<dt>Order type</dt><dd>{{ $job->order_type }}</dd>@endif
                <dt>Source language</dt><dd>{{ $job->source_language }}</dd>
                <dt>Target language</dt><dd>{{ $job->target_language }}</dd>
                @if ($job->hasBillingStatistics())<dt>Billing</dt><dd><a href="#statistics">See statistics</a></dd>@endif
                @if ($job->activity)<dt>Activity</dt><dd class="highlight">{{ $job->activity }}</dd>@endif
                @if ($job->check_pretranslated !== null)<dt>Check 100% pretranslated segments?</dt><dd class="highlight">{{ $job->check_pretranslated ? 'Yes' : 'No' }}</dd>@endif
                <dt>Delivery deadline</dt><dd @class(['overdue' => $job->isOverdue()])>{{ $job->deliveryDeadline() ?? 'No deadline' }}</dd>
                <dt>Project manager</dt><dd>{{ $job->projectManager->name }}</dd>
                <dt>Linguist</dt><dd>{{ $job->linguist?->name ?? 'Not assigned' }}</dd>
            </dl>
            @if ($job->instructions)
                <h2>Instructions</h2>
                <p class="prewrap">{{ $job->instructions }}</p>
            @endif
        </section>

        <section class="card actions-card">
            <h2>Next step</h2>

            {{-- Linguist actions --}}
            @can('respond', $job)
                <p>You've been asked to review this job. Accept it to download the files.</p>
                <form method="POST" action="{{ route('jobs.accept', $job) }}">@csrf<button class="button">Accept job</button></form>
                <details class="decline">
                    <summary>Decline</summary>
                    <form method="POST" action="{{ route('jobs.decline', $job) }}" class="form">
                        @csrf
                        <label>Reason <small>(optional)</small><textarea name="reason" rows="2" maxlength="1000"></textarea></label>
                        <button class="button button-quiet">Decline job</button>
                    </form>
                </details>
            @endcan

            @can('submitReview', $job)
                <p>Download the files below, review them, then upload the reviewed file here.</p>
                <form method="POST" action="{{ route('jobs.review', $job) }}" class="form" data-upload-form>
                    @csrf
                    @include('partials.uploader', ['label' => 'Choose the reviewed file'])
                    <label>Note for the project manager <small>(optional)</small><textarea name="note" rows="3" maxlength="5000"></textarea></label>
                    <button class="button" data-submit>Send reviewed file</button>
                </form>
            @endcan

            @if ($user->isLinguist() && $job->status === JobStatus::Reviewed)
                <p>Thanks, your reviewed file has been sent. The project manager will close the job or send it back if anything needs changing.</p>
            @endif

            {{-- Project manager actions --}}
            @can('manage', $job)
                @if ($job->status === JobStatus::Reviewed)
                    <p>The reviewed file is in. Download it below, then close the job or send it back.</p>
                    <form method="POST" action="{{ route('jobs.close', $job) }}">@csrf<button class="button">Close job</button></form>
                    <details>
                        <summary>Send back to {{ $job->linguist?->name }}</summary>
                        <form method="POST" action="{{ route('jobs.send-back', $job) }}" class="form">
                            @csrf
                            <label>What needs changing<textarea name="note" rows="3" required maxlength="5000"></textarea></label>
                            <button class="button button-quiet">Send back</button>
                        </form>
                    </details>
                @else
                    @if ($job->status === JobStatus::Unassigned)
                        <p>Choose a linguist for this job.</p>
                    @elseif ($job->status === JobStatus::Assigned)
                        <p>Waiting for {{ $job->linguist?->name }} to accept.</p>
                    @else
                        <p>{{ $job->linguist?->name }} is reviewing the files.</p>
                    @endif
                    <form method="POST" action="{{ route('jobs.assign', $job) }}" class="form inline-form">
                        @csrf
                        <select name="linguist_id" required>
                            <option value="">Choose a linguist</option>
                            @foreach ($linguists as $linguist)
                                @php $matches = in_array(strtoupper($job->source_language).'>'.strtoupper($job->target_language), str_replace(' ', '', $linguist->languagePairList()), true); @endphp
                                <option value="{{ $linguist->id }}" @selected($job->linguist_id === $linguist->id)>{{ $matches ? '★ ' : '' }}{{ $linguist->name }}@if ($linguist->language_pairs) · {{ $linguist->language_pairs }}@endif</option>
                            @endforeach
                        </select>
                        <button class="button button-quiet">{{ $job->linguist ? 'Reassign' : 'Assign' }}</button>
                    </form>
                    <p class="muted hint">★ marks linguists with this language pair.</p>
                @endif

                <details>
                    <summary>Add more files</summary>
                    <form method="POST" action="{{ route('jobs.files.store', $job) }}" class="form" data-upload-form>
                        @csrf
                        @include('partials.uploader', ['label' => 'Choose more files'])
                        <button class="button button-quiet" data-submit>Add files</button>
                    </form>
                </details>

                @if ($job->status !== JobStatus::Reviewed)
                    <form method="POST" action="{{ route('jobs.close', $job) }}" onsubmit="return confirm('Close this job without a reviewed file?')">@csrf<button class="link-button">Close job</button></form>
                @endif
            @endcan

            @if ($job->status === JobStatus::Closed)
                <p>This job is closed{{ $job->closed_at ? ' since '.$job->closed_at->format('j M Y') : '' }}.
                    @if ($job->files_purged_at) Its files were deleted on {{ $job->files_purged_at->format('j M Y') }}.
                    @else Its files will be deleted after {{ config('portal.retention_days') }} days. @endif</p>
            @endif
        </section>
    </div>

    <div id="statistics">
        @if ($job->hasBillingStatistics())
            @include('partials.statistics-table')
        @endif
        @can('manage', $job)
            <details class="card">
                <summary>{{ $job->hasBillingStatistics() ? 'Edit statistics' : 'Add statistics and billing details' }}</summary>
                <form method="POST" action="{{ route('jobs.statistics', $job) }}" class="form">
                    @csrf
                    @include('partials.statistics-inputs', ['job' => $job])
                    <button class="button button-quiet">Save statistics</button>
                </form>
            </details>
        @endcan
    </div>

    <section class="card">
        <h2>Files</h2>
        @if (! $canDownload)
            <p class="muted">Accept the job to download its files.</p>
        @endif
        @if ($packageStats = $job->sourceStatistics())
            <p class="muted">Transit package contents: {{ $packageStats['files'] }} files, {{ number_format($packageStats['segments']) }} segments, {{ number_format($packageStats['words']) }} source words.</p>
        @endif
        <table class="table">
            <thead><tr><th>File</th><th>Type</th><th>Version</th><th>Size</th><th>Uploaded</th><th></th></tr></thead>
            <tbody>
                @forelse ($job->files as $file)
                    <tr>
                        <td><strong>{{ $file->original_name }}</strong>@if ($file->note)<div class="muted prewrap">{{ $file->note }}</div>@endif</td>
                        <td>{{ $file->kind->label() }}</td>
                        <td>{{ $file->version }}</td>
                        <td>{{ $file->humanSize() }}</td>
                        <td>{{ $file->uploader->name }}<div class="muted">{{ $file->created_at->format('j M Y H:i') }}</div></td>
                        <td>
                            @if ($file->purged_at)
                                <span class="muted">Deleted</span>
                            @elseif ($canDownload || $file->kind === FileKind::Reviewed)
                                <a class="button button-quiet" href="{{ route('files.download', $file) }}">Download</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">No files yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>

    @if ($user->managesJobs())
        <section class="card">
            <h2>Activity</h2>
            <ul class="activity">
                @foreach ($activity as $entry)
                    <li><span class="muted">{{ $entry->created_at->format('j M Y H:i') }}</span> {{ $entry->user?->name ?? 'System' }}: {{ $entry->description }}</li>
                @endforeach
            </ul>
        </section>
    @endif
@endsection
