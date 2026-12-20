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

#[Fillable(['title', 'client_reference', 'source_language', 'target_language', 'due_on', 'instructions', 'project_manager_id'])]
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
     * @return HasMany<ActivityLog, $this>
     */
    public function activity(): HasMany
    {
        return $this->hasMany(ActivityLog::class)->latest('created_at');
    }

    public function languagePair(): string
    {
        return strtoupper($this->source_language).' > '.strtoupper($this->target_language);
    }

    public function nextVersion(FileKind $kind): int
    {
        return (int) $this->files()->where('kind', $kind)->max('version') + 1;
    }

    public function isOverdue(): bool
    {
        return $this->due_on !== null
            && $this->due_on->endOfDay()->isPast()
            && in_array($this->status, [JobStatus::Assigned, JobStatus::InReview], true);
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
