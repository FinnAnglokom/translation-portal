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
use Illuminate\Support\Collection;

#[Fillable(['title', 'client_reference', 'source_language', 'target_language', 'due_on', 'due_time', 'due_timezone', 'instructions', 'project_manager_id'])]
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
            'due_on' => 'date',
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
     * @return HasMany<JobOrder, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(JobOrder::class)->orderBy('position');
    }

    /**
     * The order a file belongs to, going by the order number in its name.
     */
    public function orderForFileName(string $fileName): ?JobOrder
    {
        return $this->orders->first(fn (JobOrder $order): bool => $order->matchesFileName($fileName));
    }

    /**
     * Link each file to its order again, after orders were added or changed.
     */
    public function relinkFilesToOrders(): void
    {
        $this->load('orders');

        foreach ($this->files()->get() as $file) {
            $orderId = $this->orderForFileName($file->original_name)?->id;

            if ($file->job_order_id !== $orderId) {
                $file->forceFill(['job_order_id' => $orderId])->save();
            }
        }
    }

    /**
     * @return HasMany<ActivityLog, $this>
     */
    public function activity(): HasMany
    {
        return $this->hasMany(ActivityLog::class)->latest('created_at');
    }

    /**
     * Totals from the Transit packages sent for review.
     *
     * @return array{files: int, segments: int, words: int, characters: int}|null
     */
    public function sourceStatistics(): ?array
    {
        return self::sumPackageStatistics($this->files);
    }

    /**
     * Add up the Transit figures of the source packages, counting only the newest version of each file name.
     *
     * @param  Collection<int, JobFile>  $files
     * @return array{files: int, segments: int, words: int, characters: int}|null
     */
    public static function sumPackageStatistics(Collection $files): ?array
    {
        $packages = $files
            ->where('kind', FileKind::Source)
            ->whereNotNull('stats')
            ->sortByDesc('version')
            ->unique('original_name');

        if ($packages->isEmpty()) {
            return null;
        }

        return collect(['files', 'segments', 'words', 'characters'])
            ->mapWithKeys(fn (string $key): array => [$key => (int) $packages->sum(fn (JobFile $file): int => $file->stats[$key] ?? 0)])
            ->all();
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
        return $this->orders->contains(fn (JobOrder $order): bool => $order->hasBillingStatistics());
    }

    /**
     * Lines to be billed for translation across all orders (each order rounded up on its own).
     */
    public function translationLinesToBill(): int
    {
        return (int) $this->orders->sum(fn (JobOrder $order): int => $order->translationLinesToBill());
    }

    public function rev1LinesToBill(): int
    {
        return (int) $this->orders->sum(fn (JobOrder $order): int => (int) $order->rev1_lines);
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
