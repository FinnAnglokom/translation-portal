@php
    use App\Enums\FileKind;
    use App\Enums\JobStatus;
    $user = auth()->user();
    $canDownload = $user->managesJobs() || in_array($job->status, [JobStatus::InReview, JobStatus::Reviewed], true);
    $orders = $job->orders;
    $singleOrder = $orders->count() === 1 ? $orders->first() : null;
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
                @if ($job->client_reference && $job->client_reference !== $singleOrder?->order_number)<dt>Reference</dt><dd>{{ $job->client_reference }}</dd>@endif
                @if ($singleOrder)
                    @if ($singleOrder->order_number)<dt>Order number</dt><dd>{{ $singleOrder->order_number }}</dd>@endif
                    @if ($singleOrder->order_type)<dt>Order type</dt><dd>{{ $singleOrder->order_type }}</dd>@endif
                @elseif ($orders->count() > 1)
                    <dt>Orders</dt><dd><a href="#orders">{{ $orders->count() }} orders</a></dd>
                @endif
                <dt>Source language</dt><dd>{{ $job->source_language }}</dd>
                <dt>Target language</dt><dd>{{ $job->target_language }}</dd>
                @if ($job->hasBillingStatistics())<dt>Billing</dt><dd><a href="#orders">See statistics</a></dd>@endif
                @if ($singleOrder)
                    @if ($singleOrder->activity)<dt>Activity</dt><dd class="highlight">{{ $singleOrder->activity }}</dd>@endif
                    <dt>Check 100% pretranslated segments?</dt><dd class="highlight">{{ $singleOrder->check_pretranslated ? 'Yes' : 'No' }}</dd>
                @endif
                @if ($orders->count() > 1 && $job->hasBillingStatistics())
                    <dt>Lines to be billed</dt><dd>{{ $job->translationLinesToBill() }} for translation · {{ $job->rev1LinesToBill() }} for Rev1</dd>
                @endif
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

    <div id="orders">
        @if ($orders->count() > 1)
            <section class="card">
                <h2>Orders in this job</h2>
                <table class="table orders-summary">
                    <thead><tr><th>Order number</th><th>Order type</th><th>Activity</th><th>Check 100%</th><th class="num">Lines for translation</th><th class="num">Lines for Rev1</th><th class="num">Files</th></tr></thead>
                    <tbody>
                        @foreach ($orders as $order)
                            <tr>
                                <td><a href="#order-{{ $order->id }}" onclick="document.getElementById('order-{{ $order->id }}').open = true"><strong>{{ $order->displayName() }}</strong></a></td>
                                <td>{{ $order->order_type }}</td>
                                <td>{{ $order->activity }}</td>
                                <td>{{ $order->check_pretranslated ? 'Yes' : 'No' }}</td>
                                <td class="num">{{ $order->hasBillingStatistics() ? $order->translationLinesToBill() : '–' }}</td>
                                <td class="num">{{ $order->hasBillingStatistics() ? (int) $order->rev1_lines : '–' }}</td>
                                <td class="num">{{ $job->files->where('job_order_id', $order->id)->count() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr><td colspan="4">Total for all {{ $orders->count() }} orders</td><td class="num">{{ $job->translationLinesToBill() }}</td><td class="num">{{ $job->rev1LinesToBill() }}</td><td class="num">{{ $job->files->whereNotNull('job_order_id')->count() }}</td></tr>
                    </tfoot>
                </table>
            </section>
        @endif

        @foreach ($orders as $order)
            @php $orderFiles = $job->files->where('job_order_id', $order->id); @endphp
            <details class="card order-card" id="order-{{ $order->id }}" @if ($orders->count() <= 3) open @endif>
                <summary><h2>{{ $singleOrder ? 'Statistics and billing details' : 'Order '.$order->displayName() }}</h2></summary>
                @unless ($singleOrder)
                    <dl class="details">
                        @if ($order->order_type)<dt>Order type</dt><dd>{{ $order->order_type }}</dd>@endif
                        @if ($order->activity)<dt>Activity</dt><dd class="highlight">{{ $order->activity }}</dd>@endif
                        <dt>Check 100% pretranslated segments?</dt><dd class="highlight">{{ $order->check_pretranslated ? 'Yes' : 'No' }}</dd>
                    </dl>
                @endunless
                @if ($order->hasBillingStatistics())
                    @include('partials.statistics-table', ['order' => $order])
                @else
                    <p class="muted">No statistics for this order yet.</p>
                @endif
                @if ($orders->count() > 1 && $orderFiles->isNotEmpty())
                    <p class="muted">Files for this order:</p>
                    <ul class="order-files">
                        @foreach ($orderFiles as $file)<li>{{ $file->original_name }} <span class="muted">({{ $file->kind->label() }}, version {{ $file->version }})</span></li>@endforeach
                    </ul>
                @endif
                @if ($packageStats = $order->packageStatistics())
                    <p class="muted">Transit package contents: {{ $packageStats['files'] }} files, {{ number_format($packageStats['segments']) }} segments, {{ number_format($packageStats['words']) }} source words.</p>
                @endif
                @can('manage', $job)
                    <details>
                        <summary>Edit this order</summary>
                        <form method="POST" action="{{ route('jobs.orders.update', [$job, $order]) }}" class="form">
                            @csrf
                            @method('PUT')
                            @include('partials.order-fields', ['order' => $order])
                            <div class="actions"><button class="button button-quiet">Save order</button></div>
                        </form>
                        <form method="POST" action="{{ route('jobs.orders.destroy', [$job, $order]) }}" onsubmit="return confirm('Remove this order and its statistics?')">
                            @csrf
                            @method('DELETE')
                            <button class="link-button">Remove this order</button>
                        </form>
                    </details>
                @endcan
            </details>
        @endforeach

        @if ($orders->isNotEmpty())
            <p class="muted footnotes">*Service only to be performed if "Lines to be billed" is greater than zero.<br>**For Rev1 always check translation of all segments irrespective of "Lines to be billed".</p>
        @endif

        @can('manage', $job)
            <details class="card">
                <summary>Add an order</summary>
                <form method="POST" action="{{ route('jobs.orders.store', $job) }}" class="form">
                    @csrf
                    @include('partials.order-fields', ['order' => null])
                    <div class="actions"><button class="button button-quiet">Add order</button></div>
                </form>
            </details>
        @endcan
    </div>

    <section class="card">
        <h2>Files</h2>
        @if (! $canDownload)
            <p class="muted">Accept the job to download its files.</p>
        @endif
        @if ($orders->count() > 1 && ($packageStats = $job->sourceStatistics()))
            <p class="muted">Transit package contents for the whole job: {{ $packageStats['files'] }} files, {{ number_format($packageStats['segments']) }} segments, {{ number_format($packageStats['words']) }} source words.</p>
        @elseif ($orders->isEmpty() && ($packageStats = $job->sourceStatistics()))
            <p class="muted">Transit package contents: {{ $packageStats['files'] }} files, {{ number_format($packageStats['segments']) }} segments, {{ number_format($packageStats['words']) }} source words.</p>
        @endif
        <table class="table">
            <thead><tr><th>File</th>@if ($orders->count() > 1)<th>Order</th>@endif<th>Type</th><th>Version</th><th>Size</th><th>Uploaded</th><th></th></tr></thead>
            <tbody>
                @forelse ($job->files as $file)
                    <tr>
                        <td><strong>{{ $file->original_name }}</strong>@if ($file->note)<div class="muted prewrap">{{ $file->note }}</div>@endif</td>
                        @if ($orders->count() > 1)<td>{{ $orders->firstWhere('id', $file->job_order_id)?->displayName() ?? '–' }}</td>@endif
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
                    <tr><td colspan="7" class="muted">No files yet.</td></tr>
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
