{{-- Due date with a colour-coded urgency label. --}}
@if ($job->due_on)
    @if ($job->deadlineState())
        <span class="deadline deadline-{{ $job->deadlineState() }}">{{ $job->deadlineLabel() }}</span>
        <div class="muted">{{ $job->due_on->format('D j M Y') }}</div>
    @else
        {{ $job->due_on->format('j M Y') }}
    @endif
@else
    <span class="muted">No deadline</span>
@endif
