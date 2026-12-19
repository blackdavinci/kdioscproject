<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * RM-19 : en MVP 1, chaque ligne budgétaire est rattachée à un seul
 * financement (un bailleur du projet, ou aucun = fonds propres). La
 * répartition d'une ligne entre bailleurs (budget_line_allocations) disparaît ;
 * la ventilation d'une dépense entre financements viendra en MVP 2.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('budget_lines', function (Blueprint $table): void {
            $table->foreignUlid('donor_id')->nullable()->after('budget_category_id')->constrained('donors')->nullOnDelete();
        });

        // Reprise : une ligne répartie sur un seul bailleur garde ce bailleur ;
        // répartie sur plusieurs, elle prend celui qui porte le plus gros montant.
        DB::statement('
            UPDATE budget_lines bl SET donor_id = (
                SELECT a.donor_id FROM budget_line_allocations a
                WHERE a.budget_line_id = bl.id
                ORDER BY a.amount DESC, a.created_at
                LIMIT 1
            )
        ');

        Schema::dropIfExists('budget_line_allocations');
    }

    public function down(): void
    {
        Schema::create('budget_line_allocations', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignUlid('budget_line_id')->constrained('budget_lines')->cascadeOnDelete();
            $table->foreignUlid('donor_id')->constrained('donors')->cascadeOnDelete();
            $table->unsignedBigInteger('amount')->default(0);
            $table->timestamps();
            $table->unique(['budget_line_id', 'donor_id']);
        });

        DB::statement('
            INSERT INTO budget_line_allocations (id, organization_id, budget_line_id, donor_id, amount, created_at, updated_at)
            SELECT bl.id, bl.organization_id, bl.id, bl.donor_id, bl.amount, now(), now()
            FROM budget_lines bl WHERE bl.donor_id IS NOT NULL
        ');

        Schema::table('budget_lines', fn (Blueprint $t) => $t->dropConstrainedForeignId('donor_id'));
    }
};
