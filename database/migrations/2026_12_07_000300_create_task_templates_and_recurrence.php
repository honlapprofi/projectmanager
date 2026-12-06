<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('priority', 16)->default('normal');
            // Határidő a létrehozástól számítva (nap).
            $table->unsignedSmallInteger('due_in_days')->nullable();
            // Alfeladatok címei.
            $table->json('subtasks')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('name');
        });

        Schema::table('tasks', function (Blueprint $table): void {
            // Ismétlődés: daily | weekly | monthly | yearly.
            $table->string('recurrence', 16)->nullable()->after('priority');
            // A befejezéskor létrehozott következő előfordulás (kettőzés ellen).
            $table->foreignId('recurred_task_id')->nullable()->after('recurrence')
                ->constrained('tasks')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('recurred_task_id');
            $table->dropColumn('recurrence');
        });

        Schema::dropIfExists('task_templates');
    }
};
