<?php

declare(strict_types=1);

namespace App\Modules\Users\Services;

use App\Modules\Users\Models\User;
use Illuminate\Http\Request;

/**
 * A foadmin mas felhasznalo szemevel nezi a rendszert. A munkamenet vegig a
 * foadmine marad, csak a megtekintett felhasznalo azonositojat jegyezzuk meg.
 */
final class ViewAs
{
    private const string SESSION_KEY = 'view_as_user_id';

    private const string ATTRIBUTE = 'view_as_user';

    public static function start(Request $request, User $target): void
    {
        $request->session()->put(self::SESSION_KEY, $target->id);
    }

    public static function stop(Request $request): void
    {
        $request->session()->forget(self::SESSION_KEY);
    }

    public static function requestedId(Request $request): ?int
    {
        $id = $request->hasSession() ? $request->session()->get(self::SESSION_KEY) : null;

        return is_int($id) ? $id : null;
    }

    /**
     * Az aktualis keres a megtekintett felhasznalo neveben fut.
     */
    public static function activate(Request $request, User $target): void
    {
        $request->attributes->set(self::ATTRIBUTE, $target);
    }

    public static function target(Request $request): ?User
    {
        $target = $request->attributes->get(self::ATTRIBUTE);

        return $target instanceof User ? $target : null;
    }
}
