@extends('layouts.app', ['title' => 'New job'])

@section('content')
    <div class="page-head"><h1>New job</h1></div>

    <form method="POST" action="{{ route('jobs.store') }}" class="card form" data-upload-form>
        @csrf
        <label>Title<input type="text" name="title" value="{{ old('title') }}" required maxlength="200"></label>
        <label>Reference <small>(optional, e.g. your assignment or batch reference)</small><input type="text" name="client_reference" value="{{ old('client_reference') }}" maxlength="100"></label>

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

        @php $orderInputs = old('orders', [[]]); @endphp
        <div class="field orders-field" data-orders>
            <span class="field-label">Orders in this job</span>
            <p class="muted hint">Add one order for each order number. Files whose name contains an order number (e.g. ENG_00_U00955037.ppf) are linked to that order.</p>
            <div data-order-list>
                @foreach ($orderInputs as $index => $orderInput)
                    <fieldset class="order-block" data-order>
                        <legend>Order <span data-order-number>{{ $loop->iteration }}</span> <button type="button" class="link-button" data-remove-order @if ($loop->count === 1) hidden @endif>Remove</button></legend>
                        @include('partials.order-fields', ['prefix' => "orders[{$index}]", 'oldKey' => "orders.{$index}.", 'order' => null])
                    </fieldset>
                @endforeach
            </div>
            <template data-order-template>
                <fieldset class="order-block" data-order>
                    <legend>Order <span data-order-number></span> <button type="button" class="link-button" data-remove-order>Remove</button></legend>
                    @include('partials.order-fields', ['prefix' => 'orders[__INDEX__]', 'oldKey' => 'orders.__none__.', 'order' => null])
                </fieldset>
            </template>
            <button type="button" class="button button-quiet" data-add-order>Add another order</button>
        </div>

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

@push('scripts')
    <script src="{{ asset('js/orders.js') }}?v=1" defer></script>
@endpush
