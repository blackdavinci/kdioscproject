<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fiche institutionnelle (CDC v2.5 §6.1) : nom officiel, statut juridique, agrément,
 * date de création, siège, zones d'intervention, domaines, mission et vision.
 * `name` reste le nom d'usage affiché partout.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table): void {
            $table->string('legal_name')->nullable()->after('name');
            $table->string('legal_status')->nullable()->after('sigle');
            $table->string('approval_number')->nullable()->after('legal_status');
            $table->date('approval_date')->nullable()->after('approval_number');
            $table->date('founded_on')->nullable()->after('approval_date');
            $table->string('headquarters')->nullable()->after('founded_on');
            // ULID d'unités géographiques nationales (régions, préfectures).
            $table->jsonb('intervention_area_ids')->nullable()->after('headquarters');
            // ULID de secteurs (nationaux ou propres à l'organisation).
            $table->jsonb('sector_ids')->nullable()->after('intervention_area_ids');
            $table->text('mission')->nullable()->after('sector_ids');
            $table->text('vision')->nullable()->after('mission');
        });
    }

    public function down(): void
    {
        Schema::table('organizations', function (Blueprint $table): void {
            $table->dropColumn([
                'legal_name', 'legal_status', 'approval_number', 'approval_date', 'founded_on',
                'headquarters', 'intervention_area_ids', 'sector_ids', 'mission', 'vision',
            ]);
        });
    }
};
