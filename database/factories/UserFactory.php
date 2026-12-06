<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Users\Enums\RoleSlug;
use App\Modules\Users\Models\Role;
use App\Modules\Users\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
final class UserFactory extends Factory
{
    protected $model = User::class;

    protected static ?string $password = null;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'role_id' => fn (): int => self::roleId(RoleSlug::Staff),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => self::$password ??= Hash::make('password'),
            'is_active' => true,
            'remember_token' => Str::random(10),
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ];
    }

    public function admin(): static
    {
        return $this->state(fn (): array => ['role_id' => self::roleId(RoleSlug::Admin)]);
    }

    public function staff(): static
    {
        return $this->state(fn (): array => ['role_id' => self::roleId(RoleSlug::Staff)]);
    }

    public function client(): static
    {
        return $this->state(fn (): array => ['role_id' => self::roleId(RoleSlug::Client)]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }

    public function withTwoFactor(): static
    {
        return $this->state(fn (): array => [
            'two_factor_secret' => encrypt('secret'),
            'two_factor_recovery_codes' => encrypt((string) json_encode(['recovery-code-1'])),
            'two_factor_confirmed_at' => now(),
        ]);
    }

    private static function roleId(RoleSlug $slug): int
    {
        return Role::query()->firstOrCreate(
            ['slug' => $slug->value],
            ['name' => $slug->label()],
        )->id;
    }
}
