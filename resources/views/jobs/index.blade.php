@extends('layouts.app', ['title' => 'Jobs'])

@section('content')
    <div class="page-head">
        <h1>{{ auth()->user()->isLinguist() ? 'My jobs' : 'Jobs' }}</h1>
        @can('create', App\Models\TranslationJob::class)
            <a class="button" href="{{ route('jobs.create') }}">New job</a>
        @endcan
    </div>

    <form class="filters" method="GET">
        <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search title or client reference">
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
        <div class="card empty">No jobs here yet.</div>
    @else
        <table class="table">
            <thead>
                <tr><th>Job</th><th>Languages</th><th>Status</th>@unless (auth()->user()->isLinguist())<th>Linguist</th>@endunless<th>Due</th></tr>
            </thead>
            <tbody>
                @foreach ($jobs as $job)
                    <tr>
                        <td><a href="{{ route('jobs.show', $job) }}"><strong>{{ $job->title }}</strong></a>@if ($job->client_reference)<div class="muted">{{ $job->client_reference }}</div>@endif</td>
                        <td>{{ $job->languagePair() }}</td>
                        <td><span class="badge badge-{{ $job->status->value }}">{{ $job->status->label() }}</span></td>
                        @unless (auth()->user()->isLinguist())<td>{{ $job->linguist?->name ?? '—' }}</td>@endunless
                        <td @class(['overdue' => $job->isOverdue()])>{{ $job->due_on?->format('j M Y') ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{ $jobs->links('partials.pagination') }}
    @endif
@endsection
