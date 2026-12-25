<?php

namespace App\Models;

use Database\Factories\JobOrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One customer order inside a job, with its own Transit statistics.
 */
#[Fillable(['position', 'order_number', 'order_type', 'activity', 'check_pretranslated', 'raw_lines', 'rev1_lines'])]
class JobOrder extends Model
{
    /** @use HasFactory<JobOrderFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'check_pretranslated' => 'boolean',
            'raw_lines' => 'array',
            'rev1_lines' => 'integer',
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
     * @return HasMany<JobFile, $this>
     */
    public function files(): HasMany
    {
        return $this->hasMany(JobFile::class);
    }

    /**
     * Validation rules for one order's fields, under the given input prefix (e.g. "orders.*.").
     *
     * @return array<string, list<mixed>>
     */
    public static function rules(string $prefix = ''): array
    {
        return [
            $prefix.'order_number' => ['nullable', 'string', 'max:100'],
            $prefix.'order_type' => ['nullable', 'string', 'max:50'],
            $prefix.'activity' => ['nullable', 'string', 'max:100'],
            $prefix.'check_pretranslated' => ['nullable', 'boolean'],
            $prefix.'lines' => ['nullable', 'array'],
            $prefix.'lines.*' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            $prefix.'rev1_lines' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ];
    }

    /**
     * Whether submitted order fields were left completely empty.
     *
     * @param  array<string, mixed>  $input
     */
    public static function inputIsEmpty(array $input): bool
    {
        $lines = collect($input['lines'] ?? [])->filter(fn ($value): bool => $value !== null && $value !== '');

        return blank($input['order_number'] ?? null) && blank($input['order_type'] ?? null) && blank($input['activity'] ?? null)
            && empty($input['check_pretranslated']) && $lines->isEmpty() && blank($input['rev1_lines'] ?? null);
    }

    /**
     * Turn submitted order fields into model attributes; the statistics stay empty when no lines were given.
     *
     * @param  array<string, mixed>  $input
     * @return array{order_number: ?string, order_type: ?string, activity: ?string, check_pretranslated: bool, raw_lines: array<string, float>|null, rev1_lines: int|null}
     */
    public static function attributesFromInput(array $input): array
    {
        $hasLines = collect($input['lines'] ?? [])->filter(fn ($value): bool => $value !== null && $value !== '')->isNotEmpty()
            || filled($input['rev1_lines'] ?? null);
        $lines = collect(config('portal.billing_categories'))
            ->keys()
            ->mapWithKeys(fn (string $key): array => [$key => round((float) ($input['lines'][$key] ?? 0), 2)]);

        return [
            'order_number' => filled($input['order_number'] ?? null) ? trim($input['order_number']) : null,
            'order_type' => $input['order_type'] ?? null,
            'activity' => $input['activity'] ?? null,
            'check_pretranslated' => (bool) ($input['check_pretranslated'] ?? false),
            'raw_lines' => $hasLines ? $lines->all() : null,
            'rev1_lines' => $hasLines ? (int) ($input['rev1_lines'] ?? 0) : null,
        ];
    }

    public function displayName(): string
    {
        return $this->order_number ?: 'Order '.$this->position;
    }

    /**
     * Whether a file name belongs to this order, by its order number (e.g. ENG_00_U00955037.ppf).
     */
    public function matchesFileName(string $fileName): bool
    {
        return filled($this->order_number) && str_contains(strtolower($fileName), strtolower(trim($this->order_number)));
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
        if (! $this->hasBillingStatistics()) {
            return 0;
        }

        $total = array_sum(array_column($this->billingRows(), 'billed'));

        return (int) ceil(round($total, 2));
    }

    /**
     * Totals from this order's Transit packages sent for review.
     *
     * @return array{files: int, segments: int, words: int, characters: int}|null
     */
    public function packageStatistics(): ?array
    {
        return TranslationJob::sumPackageStatistics($this->job->files->where('job_order_id', $this->id));
    }
}
