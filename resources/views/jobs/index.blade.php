@extends('layouts.app', ['title' => 'Jobs'])

@section('content')
    <div class="page-head">
        <h1>{{ auth()->user()->isLinguist() ? 'My jobs' : 'Jobs' }}</h1>
        @can('create', App\Models\TranslationJob::class)
            <a class="button" href="{{ route('jobs.create') }}">New job</a>
        @endcan
    </div>

    <nav class="deadline-bar" aria-label="Deadlines">
        <a href="{{ route('jobs.index', ['due' => 'overdue']) }}" @class(['deadline-tile', 'tile-overdue', 'tile-zero' => $deadlines['overdue'] === 0, 'selected' => ($filters['due'] ?? '') === 'overdue'])>
            <strong>{{ $deadlines['overdue'] }}</strong><span>Overdue</span>
        </a>
        <a href="{{ route('jobs.index', ['due' => 'today']) }}" @class(['deadline-tile', 'tile-today', 'tile-zero' => $deadlines['today'] === 0, 'selected' => ($filters['due'] ?? '') === 'today'])>
            <strong>{{ $deadlines['today'] }}</strong><span>Due today</span>
        </a>
        <a href="{{ route('jobs.index', ['due' => 'week']) }}" @class(['deadline-tile', 'tile-week', 'tile-zero' => $deadlines['week'] === 0, 'selected' => ($filters['due'] ?? '') === 'week'])>
            <strong>{{ $deadlines['week'] }}</strong><span>Due in the next 7 days</span>
        </a>
        @if ($filters['due'] ?? null)
            <a href="{{ route('jobs.index') }}" class="deadline-clear">Show all jobs</a>
        @endif
    </nav>

    <form class="filters" method="GET" data-auto-filter>
        <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search title or order number">
        <select name="status">
            <option value="">All open jobs</option>
            @foreach (App\Enums\JobStatus::cases() as $status)
                <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        <input type="text" name="language" value="{{ $filters['language'] ?? '' }}" placeholder="Language, e.g. DE" size="8">
        @if ($linguists->isNotEmpty())
            <select name="linguist">
                <option value="">Any linguist</option>
                @foreach ($linguists as $linguist)
                    <option value="{{ $linguist->id }}" @selected((int) ($filters['linguist'] ?? 0) === $linguist->id)>{{ $linguist->name }}</option>
                @endforeach
            </select>
        @endif
        <button class="button button-quiet">Filter</button>
    </form>

    @if ($jobs->isEmpty())
        <div class="card empty">
            @if ($filters['status'] ?? null)
                No {{ strtolower(App\Enums\JobStatus::from($filters['status'])->label()) }} jobs match.
            @elseif (($filters['show'] ?? 'open') === 'open' && ! array_filter(\Illuminate\Support\Arr::except($filters, ['show'])))
                No open jobs right now.
            @else
                No jobs match.
            @endif
            @if ($closedCount > 0 && ($filters['status'] ?? null) !== 'closed')
                <a href="{{ route('jobs.index', ['status' => 'closed', 'q' => $filters['q'] ?? null]) }}">Show {{ $closedCount }} closed {{ Str::plural('job', $closedCount) }}</a>
            @endif
        </div>
    @else
        <table class="table">
            <thead>
                <tr><th>Job</th><th>Languages</th><th>Status</th>@unless (auth()->user()->isLinguist())<th>Linguist</th>@endunless<th>Due</th></tr>
            </thead>
            <tbody>
                @foreach ($jobs as $job)
                    <tr @class(['row-overdue' => $job->isOverdue()])>
                        <td><a href="{{ route('jobs.show', $job) }}"><strong>{{ $job->title }}</strong></a>@if ($job->client_reference || $job->orders_count > 1)<div class="muted">{{ collect([$job->client_reference, $job->orders_count > 1 ? $job->orders_count.' orders' : null])->filter()->implode(' · ') }}</div>@endif</td>
                        <td>{{ $job->languagePair() }}</td>
                        <td><span class="badge badge-{{ $job->status->value }}">{{ $job->status->label() }}</span></td>
                        @unless (auth()->user()->isLinguist())<td>{{ $job->linguist?->name ?? '—' }}</td>@endunless
                        <td class="nowrap">@include('partials.deadline')</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{ $jobs->links('partials.pagination') }}
    @endif
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-auto-filter] select').forEach((select) => {
            select.addEventListener('change', () => select.form.submit());
        });
    </script>
@endpush
