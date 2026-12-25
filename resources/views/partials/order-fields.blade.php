{{--
    The fields of one order: number, type, activity, check flag and statistics.
    $prefix: input name prefix, e.g. "orders[0]" (empty for a single order form); $oldKey: matching old() key, e.g. "orders.0."
--}}
@php
    $prefix ??= '';
    $oldKey ??= '';
    $order ??= null;
    $name = fn (string $field): string => $prefix === '' ? $field : $prefix.'['.$field.']';
@endphp
<div class="row">
    <label>Order number <small>(as on the order)</small><input type="text" name="{{ $name('order_number') }}" value="{{ old($oldKey.'order_number', $order?->order_number) }}" maxlength="100" placeholder="e.g. U00956397"></label>
    <label>Order type <small>(optional)</small><input type="text" name="{{ $name('order_type') }}" value="{{ old($oldKey.'order_type', $order?->order_type) }}" maxlength="50" placeholder="e.g. PHR"></label>
    <label>Activity <small>(optional)</small><input type="text" name="{{ $name('activity') }}" value="{{ old($oldKey.'activity', $order?->activity) }}" maxlength="100" placeholder="e.g. Übersetzen_m100"></label>
</div>
<label class="check"><input type="hidden" name="{{ $name('check_pretranslated') }}" value="0"><input type="checkbox" name="{{ $name('check_pretranslated') }}" value="1" @checked(old($oldKey.'check_pretranslated', $order?->check_pretranslated))> Check 100% pretranslated segments</label>
<details class="field" @if ($order?->hasBillingStatistics() || old($oldKey.'lines')) open @endif>
    <summary>Statistics and billing details <small>(optional)</small></summary>
    @include('partials.statistics-inputs', ['prefix' => $prefix, 'oldKey' => $oldKey, 'order' => $order])
</details>
