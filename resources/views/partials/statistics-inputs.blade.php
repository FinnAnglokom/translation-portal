{{--
    Raw lines per Transit match category for one order.
    $prefix: input name prefix, e.g. "orders[0]" (empty for a single order form); $oldKey: matching old() key, e.g. "orders.0."
--}}
@php
    $prefix ??= '';
    $oldKey ??= '';
    $order ??= null;
    $name = fn (string $field): string => $prefix === '' ? $field : $prefix.'['.$field.']';
@endphp
<table class="table stats-input">
    <thead><tr><th>Transit statistics</th><th class="num">Raw lines</th></tr></thead>
    <tbody>
        @foreach (config('portal.billing_categories') as $key => $category)
            <tr>
                <td>{{ $category['label'] }} ({{ $category['rate'] }}% of line rate){{ $category['service_only_if_billed'] ? '*' : '' }}</td>
                <td class="num"><input type="number" name="{{ $name('lines') }}[{{ $key }}]" step="0.01" min="0" inputmode="decimal" value="{{ old($oldKey.'lines.'.$key, $order?->raw_lines !== null ? number_format((float) ($order->raw_lines[$key] ?? 0), 2, '.', '') : '') }}" aria-label="{{ $category['label'] }} raw lines"></td>
            </tr>
        @endforeach
        <tr>
            <td>Total lines to be billed for Rev1** (only if ordered)</td>
            <td class="num"><input type="number" name="{{ $name('rev1_lines') }}" step="1" min="0" value="{{ old($oldKey.'rev1_lines', $order?->rev1_lines) }}" aria-label="Rev1 lines"></td>
        </tr>
    </tbody>
</table>
