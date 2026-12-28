<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Mivel egyutt kerult a lomtarba: "project", "parent", vagy null (onalloan toroltek).
        Schema::table('tasks', function (Blueprint $table): void {
            $table->string('trashed_via', 16)->nullable()->after('deleted_at');
        });

        // A korabban torolt sorok besorolasa: ugyanabban a muveletben, par masodpercen belul torlodtek.
        foreach (['project' => ['projects', 'project_id'], 'parent' => ['tasks', 'parent_id']] as $via => [$table, $key]) {
            DB::table('tasks')->whereNotNull('deleted_at')->whereNull('trashed_via')->whereNotNull($key)
                ->orderBy('id')
                ->each(static function (object $task) use ($via, $table, $key): void {
                    $row = (array) $task;
                    $ownerDeletedAt = DB::table($table)->where('id', $row[$key])->value('deleted_at');

                    if (is_string($ownerDeletedAt) && is_string($row['deleted_at'])
                        && abs(strtotime($ownerDeletedAt) - strtotime($row['deleted_at'])) <= 5) {
                        DB::table('tasks')->where('id', $row['id'])->update(['trashed_via' => $via]);
                    }
                });
        }
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table): void {
            $table->dropColumn('trashed_via');
        });
    }
};
