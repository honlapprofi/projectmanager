<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Az e-mail-cim csak az elo fiokok kozott egyedi: a lomtarban levo
 * felhasznaloe ujra hasznalhato. Az active_email torolt fioknal ures, az
 * egyedi index pedig az ures erteket nem hasonlitja ossze.
 */
return new class extends Migration
{
    public function up(): void
    {
        // A korabban torolt fiokok fuggo linkjei ne nyithassak a cimet megkapo uj fiokot.
        foreach (['password_reset_tokens', 'account_setup_tokens'] as $table) {
            DB::table($table)
                ->whereIn('email', DB::table('users')->whereNotNull('deleted_at')->select('email'))
                ->delete();
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->string('active_email')->nullable()->storedAs('IF(deleted_at IS NULL, email, NULL)')->after('email');
            $table->unique('active_email');
            $table->index('email');
            $table->dropUnique(['email']);
        });
    }

    /**
     * Csak akkor vonhato vissza, ha kozben nem jott letre ketto azonos cimu fiok.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->unique('email');
            $table->dropIndex(['email']);
            $table->dropUnique(['active_email']);
            $table->dropColumn('active_email');
        });
    }
};
