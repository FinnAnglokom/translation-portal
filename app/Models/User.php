<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'language_pairs', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'privacy_accepted_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function isLinguist(): bool
    {
        return $this->role === Role::Linguist;
    }

    /**
     * Admins and project managers both run jobs.
     */
    public function managesJobs(): bool
    {
        return in_array($this->role, [Role::Admin, Role::ProjectManager], true);
    }

    /**
     * @return HasMany<TranslationJob, $this>
     */
    public function assignedJobs(): HasMany
    {
        return $this->hasMany(TranslationJob::class, 'linguist_id');
    }

    /**
     * @return HasMany<TranslationJob, $this>
     */
    public function managedJobs(): HasMany
    {
        return $this->hasMany(TranslationJob::class, 'project_manager_id');
    }

    /**
     * Language pairs as a list, e.g. ["DE>EN", "FR>EN"].
     *
     * @return list<string>
     */
    public function languagePairList(): array
    {
        return array_values(array_filter(array_map(
            fn (string $pair): string => strtoupper(trim($pair)),
            preg_split('/[,;]/', (string) $this->language_pairs) ?: [],
        )));
    }

    /**
     * @param  Builder<User>  $query
     */
    public function scopeActiveLinguists(Builder $query): void
    {
        $query->where('role', Role::Linguist)->where('is_active', true)->orderBy('name');
    }
}
