<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * RM-12 : budget initial et révisions versionnés. Une version fige les
 * montants de chaque ligne ; approuvée, elle devient « en vigueur » et ses
 * montants sont reportés sur les lignes (budget_lines.amount = approuvé).
 * La version initiale approuvée reste consultable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budget_versions', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignUlid('project_id')->constrained('projects')->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->string('status')->default('brouillon');
            $table->text('reason')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUlid('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignUlid('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['project_id', 'number']);
        });

        // Une seule version ouverte et une seule en vigueur par projet.
        DB::statement("CREATE UNIQUE INDEX budget_versions_one_open ON budget_versions (project_id) WHERE status IN ('brouillon', 'soumise') AND deleted_at IS NULL");
        DB::statement("CREATE UNIQUE INDEX budget_versions_one_in_force ON budget_versions (project_id) WHERE status = 'en_vigueur' AND deleted_at IS NULL");

        Schema::create('budget_version_lines', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignUlid('budget_version_id')->constrained('budget_versions')->cascadeOnDelete();
            // Nulle tant qu'une ligne nouvelle n'a pas été créée par l'approbation.
            $table->foreignUlid('budget_line_id')->nullable()->constrained('budget_lines')->nullOnDelete();
            $table->foreignUlid('budget_category_id')->nullable()->constrained('budget_categories')->nullOnDelete();
            $table->foreignUlid('donor_id')->nullable()->constrained('donors')->nullOnDelete();
            $table->string('label');
            $table->unsignedBigInteger('amount')->default(0);
            // Montant en vigueur quand la version a été préparée (écart affiché).
            $table->unsignedBigInteger('previous_amount')->nullable();
            $table->timestamps();
        });

        // Reprise : les projets qui ont déjà des lignes reçoivent une version 1
        // en vigueur, pour que l'« approuvé » reste ce qu'il était.
        $projects = DB::table('budget_lines')->whereNull('deleted_at')->distinct()->pluck('project_id');

        foreach ($projects as $projectId) {
            $orgId = DB::table('projects')->where('id', $projectId)->value('organization_id');
            $versionId = (string) Str::ulid();
            DB::table('budget_versions')->insert([
                'id' => $versionId,
                'organization_id' => $orgId,
                'project_id' => $projectId,
                'number' => 1,
                'status' => 'en_vigueur',
                'reason' => 'Reprise du budget saisi avant le versionnement.',
                'approved_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach (DB::table('budget_lines')->where('project_id', $projectId)->whereNull('deleted_at')->get() as $line) {
                DB::table('budget_version_lines')->insert([
                    'id' => (string) Str::ulid(),
                    'organization_id' => $orgId,
                    'budget_version_id' => $versionId,
                    'budget_line_id' => $line->id,
                    'budget_category_id' => $line->budget_category_id,
                    'donor_id' => $line->donor_id,
                    'label' => $line->label,
                    'amount' => $line->amount,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_version_lines');
        Schema::dropIfExists('budget_versions');
    }
};
