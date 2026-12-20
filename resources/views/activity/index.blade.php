@extends('layouts.app', ['title' => 'Activity'])

@section('content')
    <div class="page-head"><h1>Activity</h1></div>
    <form class="filters" method="GET">
        <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search by person or description">
        <button class="button button-quiet">Search</button>
    </form>
    <table class="table">
        <thead><tr><th>When</th><th>Who</th><th>What</th><th>Job</th><th>IP address</th></tr></thead>
        <tbody>
            @foreach ($entries as $entry)
                <tr>
                    <td class="nowrap">{{ $entry->created_at->format('j M Y H:i') }}</td>
                    <td>{{ $entry->user?->name ?? 'System' }}</td>
                    <td>{{ $entry->description }}</td>
                    <td>@if ($entry->job)<a href="{{ route('jobs.show', $entry->job) }}">{{ $entry->job->title }}</a>@endif</td>
                    <td class="muted">{{ $entry->ip_address }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    {{ $entries->links('partials.pagination') }}
@endsection
