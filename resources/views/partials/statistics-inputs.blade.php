{{-- Raw lines per Transit match category, entered by the project manager. --}}
<table class="table stats-input">
    <thead><tr><th>Transit statistics</th><th class="num">Raw lines</th></tr></thead>
    <tbody>
        @foreach (config('portal.billing_categories') as $key => $category)
            <tr>
                <td>{{ $category['label'] }} ({{ $category['rate'] }}% of line rate){{ $category['service_only_if_billed'] ? '*' : '' }}</td>
                <td class="num"><input type="number" name="lines[{{ $key }}]" step="0.01" min="0" inputmode="decimal" value="{{ old('lines.'.$key, isset($job) && $job->raw_lines !== null ? number_format((float) ($job->raw_lines[$key] ?? 0), 2, '.', '') : '') }}" aria-label="{{ $category['label'] }} raw lines"></td>
            </tr>
        @endforeach
        <tr>
            <td>Total lines to be billed for Rev1** (only if ordered)</td>
            <td class="num"><input type="number" name="rev1_lines" step="1" min="0" value="{{ old('rev1_lines', $job->rev1_lines ?? '') }}" aria-label="Rev1 lines"></td>
        </tr>
    </tbody>
</table>
<p class="muted hint">Lines to be billed and the translation total are worked out from the raw lines. Leave everything empty if there are no statistics for this job.</p>
