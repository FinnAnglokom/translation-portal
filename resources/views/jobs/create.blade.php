@extends('layouts.app', ['title' => 'New job'])

@section('content')
    <div class="page-head"><h1>New job</h1></div>

    <form method="POST" action="{{ route('jobs.store') }}" class="card form" data-upload-form>
        @csrf
        <label>Title<input type="text" name="title" value="{{ old('title') }}" required maxlength="200"></label>
        <div class="row">
            <label>Order number <small>(optional)</small><input type="text" name="client_reference" value="{{ old('client_reference') }}" maxlength="100" placeholder="e.g. U00956397"></label>
            <label>Order type <small>(optional)</small><input type="text" name="order_type" value="{{ old('order_type') }}" maxlength="50" placeholder="e.g. PHR"></label>
            <label>Activity <small>(optional)</small><input type="text" name="activity" value="{{ old('activity') }}" maxlength="100" placeholder="e.g. Übersetzen_m100"></label>
        </div>
        <label class="check"><input type="checkbox" name="check_pretranslated" value="1" @checked(old('check_pretranslated'))> Check 100% pretranslated segments</label>

        <div class="row">
            <label>Source language<input type="text" name="source_language" value="{{ old('source_language') }}" placeholder="e.g. DE" maxlength="20"></label>
            <label>Target language<input type="text" name="target_language" value="{{ old('target_language') }}" placeholder="e.g. EN-GB" maxlength="20"></label>
        </div>
        <div class="row">
            <label>Delivery date<input type="date" name="due_on" value="{{ old('due_on') }}" min="{{ now()->toDateString() }}"></label>
            <label>Delivery time <small>(optional)</small><input type="time" name="due_time" value="{{ old('due_time') }}"></label>
            <label>Time zone
                <select name="due_timezone">
                    @foreach (config('portal.deadline_timezones') as $zone => $zoneLabel)
                        <option value="{{ $zone }}" @selected(old('due_timezone') === $zone)>{{ $zoneLabel }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        <p class="muted hint">Leave the languages empty for a Transit .PPF or .TPF package: they are read from the package.</p>

        <label>Instructions for the linguist <small>(optional)</small><textarea name="instructions" rows="4" maxlength="5000">{{ old('instructions') }}</textarea></label>

        <details class="field" @if (old('lines')) open @endif>
            <summary>Statistics and billing details <small>(optional)</small></summary>
            @include('partials.statistics-inputs')
        </details>

        <div class="field">
            <span class="field-label">Files for review</span>
            @include('partials.uploader', ['label' => 'Choose files for review'])
        </div>

        <label>Assign to <small>(optional, you can also do this later)</small>
            <select name="linguist_id">
                <option value="">Assign later</option>
                @foreach ($linguists as $linguist)
                    <option value="{{ $linguist->id }}" @selected((int) old('linguist_id') === $linguist->id)>{{ $linguist->name }}@if ($linguist->language_pairs) · {{ $linguist->language_pairs }}@endif</option>
                @endforeach
            </select>
        </label>

        <div class="actions"><button class="button" data-submit>Create job</button><a href="{{ route('jobs.index') }}">Cancel</a></div>
    </form>
@endsection
