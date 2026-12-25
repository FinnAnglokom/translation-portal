{{-- Statistics and billing details for one order, laid out like the job emails. --}}
<table class="table stats-table">
    <thead><tr><th>Transit statistics</th><th class="num">Raw lines</th><th class="num">Lines to be billed</th></tr></thead>
    <tbody>
        @foreach ($order->billingRows() as $row)
            <tr>
                <td>{{ $row['label'] }} ({{ $row['rate'] }}% of line rate){{ $row['footnote'] ? '*' : '' }}</td>
                <td class="num">{{ number_format($row['raw'], 2, ',', '.') }}</td>
                <td class="num">{{ number_format($row['billed'], 2, ',', '.') }}</td>
            </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr><td colspan="2">Total lines to be billed for translation</td><td class="num">{{ $order->translationLinesToBill() }}</td></tr>
        <tr><td colspan="2">Total lines to be billed for Rev1** (only if ordered)</td><td class="num">{{ $order->rev1_lines ?? 0 }}</td></tr>
    </tfoot>
</table>
