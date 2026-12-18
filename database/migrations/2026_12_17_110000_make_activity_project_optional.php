<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * CDC v2.5 RM-03 : une activité appartient à zéro ou un projet. Une activité de
 * l'organisation (AG, campagne interne…) n'a ni projet ni ligne de cadre logique ;
 * une activité de projet garde sa ligne de cadre logique.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activities', function (Blueprint $table): void {
            $table->foreignUlid('project_id')->nullable()->change();
            $table->foreignUlid('logframe_node_id')->nullable()->change();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE activities ADD CONSTRAINT activities_logframe_requires_project CHECK (project_id IS NOT NULL OR logframe_node_id IS NULL)');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE activities DROP CONSTRAINT IF EXISTS activities_logframe_requires_project');
        }

        Schema::table('activities', function (Blueprint $table): void {
            $table->foreignUlid('project_id')->nullable(false)->change();
            $table->foreignUlid('logframe_node_id')->nullable(false)->change();
        });
    }
};
