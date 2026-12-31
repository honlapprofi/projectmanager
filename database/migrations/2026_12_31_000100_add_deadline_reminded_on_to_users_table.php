<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Melyik (helyi) napon futott le utoljara a reggeli hatarido-emlekezteto: naponta egy level mehet.
        Schema::table('users', function (Blueprint $table): void {
            $table->date('deadline_reminded_on')->nullable()->after('muted_mails');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('deadline_reminded_on');
        });
    }
};
