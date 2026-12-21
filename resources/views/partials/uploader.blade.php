{{-- Chunked uploader: adds a hidden uploads[] field per finished file. --}}
<div class="uploader" data-uploader
     data-start-url="{{ route('uploads.start') }}"
     data-chunk-url="{{ url('uploads/__ID__/chunks/__INDEX__') }}"
     data-status-url="{{ url('uploads/__ID__') }}"
     data-accept="{{ implode(',', config('portal.allowed_extensions')) }}"
     data-max-mb="{{ config('portal.max_upload_mb') }}">
    <label class="dropzone">
        <input type="file" multiple accept="{{ collect(config('portal.allowed_extensions'))->map(fn ($e) => '.'.$e)->implode(',') }}">
        <strong>{{ $label ?? 'Choose files' }}</strong>
        <span class="muted">or drag them here. Transit .PPF and .TPF packages, Office, PDF, XLIFF and ZIP files up to {{ number_format(config('portal.max_upload_mb') / 1024, 0) }} GB each.</span>
    </label>
    <ul class="upload-list"></ul>
</div>
@once
    @push('scripts')
        <script src="{{ asset('js/uploader.js') }}?v=1" defer></script>
    @endpush
@endonce
