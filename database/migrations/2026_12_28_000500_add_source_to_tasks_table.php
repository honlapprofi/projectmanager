<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Honnan jott a feladat: "client_report" = ugyfel hibabejelentese, null = a csapat vette fel.
        Schema::table('tasks', function (Blueprint $table): void {
            $table->string('source', 32)->nullable()->after('priority');
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table): void {
            $table->dropColumn('source');
        });
    }
};
