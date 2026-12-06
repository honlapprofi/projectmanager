<?php

declare(strict_types=1);

namespace App\Modules\Settings\Services;

use App\Modules\Settings\Models\Setting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Titkosított kulcs–érték beállítások olvasása és írása.
 * Kérésenként egyszer tölt be (memóriában tart), lemezre nem cache-el,
 * így titkos érték (pl. SMTP jelszó) soha nem kerül olvasható formában fájlba.
 */
final class SettingsRepository
{
    /** @var array<string, mixed>|null */
    private ?array $loaded = null;

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->all()[$key] ?? $default;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => $value, 'updated_by' => Auth::id()],
            );
        }

        $this->loaded = null;
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        if ($this->loaded !== null) {
            return $this->loaded;
        }

        try {
            if (! Schema::hasTable('settings')) {
                return $this->loaded = [];
            }

            $values = [];

            foreach (Setting::query()->get(['key', 'value']) as $setting) {
                $values[$setting->key] = $setting->value;
            }

            return $this->loaded = $values;
        } catch (Throwable) {
            return $this->loaded = [];
        }
    }
}
