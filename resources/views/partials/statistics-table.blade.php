{{-- Statistics and billing details, laid out like the job emails. --}}
<section class="card stats-card">
    <h2>Statistics and billing details</h2>
    <table class="table stats-table">
        <thead><tr><th>Transit statistics</th><th class="num">Raw lines</th><th class="num">Lines to be billed</th></tr></thead>
        <tbody>
            @foreach ($job->billingRows() as $row)
                <tr>
                    <td>{{ $row['label'] }} ({{ $row['rate'] }}% of line rate){{ $row['footnote'] ? '*' : '' }}</td>
                    <td class="num">{{ number_format($row['raw'], 2, ',', '.') }}</td>
                    <td class="num">{{ number_format($row['billed'], 2, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr><td colspan="2">Total lines to be billed for translation</td><td class="num">{{ $job->translationLinesToBill() }}</td></tr>
            <tr><td colspan="2">Total lines to be billed for Rev1** (only if ordered)</td><td class="num">{{ $job->rev1_lines ?? 0 }}</td></tr>
        </tfoot>
    </table>
    <p class="muted">*Service only to be performed if "Lines to be billed" is greater than zero.</p>
    <p class="muted">**For Rev1 always check translation of all segments irrespective of "Lines to be billed".</p>
</section>
