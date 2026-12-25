<?php

namespace App\Models;

use App\Enums\FileKind;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Number;

#[Fillable(['translation_job_id', 'kind', 'version', 'original_name', 'disk', 'path', 'size', 'stats', 'note', 'uploaded_by'])]
class JobFile extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => FileKind::class,
            'purged_at' => 'datetime',
            'stats' => 'array',
        ];
    }

    /**
     * @return BelongsTo<TranslationJob, $this>
     */
    public function job(): BelongsTo
    {
        return $this->belongsTo(TranslationJob::class, 'translation_job_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function humanSize(): string
    {
        return Number::fileSize($this->size, precision: 1);
    }
}
