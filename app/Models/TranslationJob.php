<?php

namespace App\Models;

use App\Enums\FileKind;
use App\Enums\JobStatus;
use Database\Factories\TranslationJobFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['title', 'client_reference', 'order_type', 'activity', 'check_pretranslated', 'source_language', 'target_language', 'due_on', 'due_time', 'due_timezone', 'instructions', 'project_manager_id'])]
class TranslationJob extends Model
{
    /** @use HasFactory<TranslationJobFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => JobStatus::class,
            'raw_lines' => 'array',
            'rev1_lines' => 'integer',
            'due_on' => 'date',
            'check_pretranslated' => 'boolean',
            'assigned_at' => 'datetime',
            'accepted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'closed_at' => 'datetime',
            'files_purged_at' => 'datetime',
            'due_reminder_sent_at' => 'datetime',
            'overdue_notice_sent_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function projectManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'project_manager_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function linguist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'linguist_id');
    }

    /**
     * @return HasMany<JobFile, $this>
     */
    public function files(): HasMany
    {
        return $this->hasMany(JobFile::class)->orderBy('kind')->orderByDesc('version');
    }

    /**
     * @return HasMany<ActivityLog, $this>
     */
    public function activity(): HasMany
    {
        return $this->hasMany(ActivityLog::class)->latest('created_at');
    }

    /**
     * Totals from the Transit packages sent for review (the newest version of each file name).
     *
     * @return array{files: int, segments: int, words: int, characters: int}|null
     */
    public function sourceStatistics(): ?array
    {
        $packages = $this->files
            ->where('kind', FileKind::Source)
            ->whereNotNull('stats')
            ->sortByDesc('version')
            ->unique('original_name');

        if ($packages->isEmpty()) {
            return null;
        }

        return [
            'files' => (int) $packages->sum(fn (JobFile $file): int => $file->stats['files'] ?? 0),
            'segments' => (int) $packages->sum(fn (JobFile $file): int => $file->stats['segments'] ?? 0),
            'words' => (int) $packages->sum(fn (JobFile $file): int => $file->stats['words'] ?? 0),
            'characters' => (int) $packages->sum(fn (JobFile $file): int => $file->stats['characters'] ?? 0),
        ];
    }

    /**
     * The delivery deadline as shown to people, e.g. "29.12.2026 12:00 MEZ/CET".
     */
    public function deliveryDeadline(): ?string
    {
        if ($this->due_on === null) {
            return null;
        }

        $text = $this->due_on->format('d.m.Y');

        if ($this->due_time) {
            $zones = config('portal.deadline_timezones');
            $text .= ' '.substr((string) $this->due_time, 0, 5).' '.($zones[$this->due_timezone] ?? $this->due_timezone ?? '');
        }

        return trim($text);
    }

    public function hasBillingStatistics(): bool
    {
        return $this->raw_lines !== null;
    }

    /**
     * One row per Transit match category: label, rate, raw lines and lines to be billed.
     *
     * @return list<array{key: string, label: string, rate: int, footnote: bool, raw: float, billed: float}>
     */
    public function billingRows(): array
    {
        $rows = [];

        foreach (config('portal.billing_categories') as $key => $category) {
            $raw = (float) ($this->raw_lines[$key] ?? 0);
            $rows[] = [
                'key' => $key,
                'label' => $category['label'],
                'rate' => (int) $category['rate'],
                'footnote' => (bool) $category['service_only_if_billed'],
                'raw' => $raw,
                'billed' => round($raw * $category['rate'] / 100, 2),
            ];
        }

        return $rows;
    }

    /**
     * Total lines to be billed for translation, rounded up to a whole line.
     */
    public function translationLinesToBill(): int
    {
        $total = array_sum(array_column($this->billingRows(), 'billed'));

        return (int) ceil(round($total, 2));
    }

    public function languagePair(): string
    {
        return strtoupper($this->source_language).' > '.strtoupper($this->target_language);
    }

    public function nextVersion(FileKind $kind): int
    {
        return (int) $this->files()->where('kind', $kind)->max('version') + 1;
    }

    /**
     * Statuses in which the deadline still matters.
     *
     * @return list<JobStatus>
     */
    public static function deadlineStatuses(): array
    {
        return [JobStatus::Unassigned, JobStatus::Assigned, JobStatus::InReview];
    }

    /**
     * Whole days until the due date: negative when overdue, null when no deadline applies.
     */
    public function daysUntilDue(): ?int
    {
        if ($this->due_on === null || ! in_array($this->status, self::deadlineStatuses(), true)) {
            return null;
        }

        return (int) today()->diffInDays($this->due_on->copy()->startOfDay(), false);
    }

    public function isOverdue(): bool
    {
        $days = $this->daysUntilDue();

        return $days !== null && $days < 0;
    }

    /**
     * How urgent the deadline is: overdue, today, soon (within 2 days), later, or null.
     */
    public function deadlineState(): ?string
    {
        $days = $this->daysUntilDue();

        return match (true) {
            $days === null => null,
            $days < 0 => 'overdue',
            $days === 0 => 'today',
            $days <= 2 => 'soon',
            default => 'later',
        };
    }

    public function deadlineLabel(): ?string
    {
        $days = $this->daysUntilDue();

        return match (true) {
            $days === null => null,
            $days === -1 => '1 day overdue',
            $days < 0 => abs($days).' days overdue',
            $days === 0 => 'Due today',
            $days === 1 => 'Due tomorrow',
            default => "Due in {$days} days",
        };
    }

    /**
     * Limit the query to jobs whose deadline falls in the given window.
     *
     * @param  Builder<TranslationJob>  $query
     */
    public function scopeDue(Builder $query, string $window): void
    {
        $query->whereIn('status', self::deadlineStatuses())->whereNotNull('due_on');

        match ($window) {
            'overdue' => $query->whereDate('due_on', '<', today()),
            'today' => $query->whereDate('due_on', today()),
            'week' => $query->whereDate('due_on', '>', today())->whereDate('due_on', '<=', today()->addDays(7)),
            default => null,
        };
    }

    /**
     * Limit the query to the jobs the user may see.
     *
     * @param  Builder<TranslationJob>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->isLinguist()) {
            $query->where('linguist_id', $user->id);
        }
    }
}
