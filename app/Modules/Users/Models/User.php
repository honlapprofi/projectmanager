<?php

declare(strict_types=1);

namespace App\Modules\Users\Models;

use App\Modules\Notifications\Enums\NotificationCategory;
use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Models\Task;
use App\Modules\Users\Enums\RoleSlug;
use App\Modules\Users\Policies\UserPolicy;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property int $role_id
 * @property string $name
 * @property string $email
 * @property bool $is_active
 * @property bool $is_owner
 * @property array<array-key, mixed>|null $muted_mails
 * @property CarbonImmutable|null $deadline_reminded_on
 * @property CarbonImmutable|null $last_login_at
 * @property string|null $last_login_ip
 * @property CarbonImmutable|null $two_factor_confirmed_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 * @property-read Role $role
 */
#[Fillable(['name', 'email', 'password', 'role_id', 'is_active'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token', 'active_email'])]
#[UseFactory(UserFactory::class)]
#[UsePolicy(UserPolicy::class)]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use Notifiable;
    use SoftDeletes;
    use TwoFactorAuthenticatable;

    /**
     * A szerepkör minden kérésnél kell a jogosultság-ellenőrzéshez.
     *
     * @var list<string>
     */
    protected $with = ['role'];

    /**
     * Az adatbazis alaperteke, hogy a frissen letrehozott modellen is olvashato legyen.
     *
     * @var array<string, mixed>
     */
    protected $attributes = ['is_owner' => false];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_owner' => 'boolean',
            'muted_mails' => 'array',
            'deadline_reminded_on' => 'immutable_date',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Role, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * @return BelongsToMany<Project, $this>
     */
    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class)->withTimestamps();
    }

    /**
     * @return BelongsToMany<Task, $this>
     */
    public function assignedTasks(): BelongsToMany
    {
        return $this->belongsToMany(Task::class)->withTimestamps();
    }

    public function roleSlug(): RoleSlug
    {
        return $this->role->slug;
    }

    public function hasRole(RoleSlug $slug): bool
    {
        return $this->roleSlug() === $slug;
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(RoleSlug::Admin);
    }

    /**
     * Főadmin: a rendszer tulajdonosa, védett fiók.
     */
    public function isOwner(): bool
    {
        return $this->is_owner && $this->isAdmin();
    }

    public function isStaff(): bool
    {
        return $this->hasRole(RoleSlug::Staff);
    }

    public function isClient(): bool
    {
        return $this->hasRole(RoleSlug::Client);
    }

    /**
     * Ker-e e-mailt az adott fajta ertesitesrol (a feluleten mindig megjelenik).
     */
    public function wantsMail(NotificationCategory $category): bool
    {
        return ! in_array($category->value, $this->muted_mails ?? [], true);
    }

    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_secret !== null && $this->two_factor_confirmed_at !== null;
    }

    /**
     * @param  Builder<User>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/u', trim($this->name)) ?: [];
        $initials = '';

        foreach (array_slice($parts, 0, 2) as $part) {
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        return $initials;
    }
}
