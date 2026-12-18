<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Avances aux agents, version simple du MVP 1 (CDC v2.5 §6.6) :
 * demande → validation → versement constaté → justification par des dépenses
 * → remboursement éventuel du reliquat → clôture.
 *
 * RM-11 : une avance versée n'est pas une dépense. Chaque justification
 * acceptée devient une dépense réalisée, réglée par imputation sur l'avance
 * (advance_settlements), sans nouveau décaissement.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('advances', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignUlid('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignUlid('beneficiary_id')->constrained('users')->restrictOnDelete();
            $table->string('purpose');
            $table->unsignedBigInteger('amount_requested_gnf');
            // demandee | validee | versee | cloturee | rejetee
            $table->string('status')->default('demandee');

            $table->foreignUlid('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUlid('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('rejection_reason')->nullable();

            // Versement constaté (exécuté hors système).
            $table->unsignedBigInteger('disbursed_gnf')->default(0);
            $table->date('disbursed_on')->nullable();
            $table->string('disbursement_method')->nullable();
            $table->string('disbursement_reference')->nullable();
            $table->foreignUlid('disbursed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('justify_by')->nullable();

            // Reliquat remboursé par l'agent.
            $table->unsignedBigInteger('refunded_gnf')->default(0);
            $table->date('refunded_on')->nullable();
            $table->string('refund_reference')->nullable();

            $table->timestamp('closed_at')->nullable();
            $table->foreignUlid('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('overdue_notified_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'status']);
            $table->index('beneficiary_id');
        });

        Schema::create('advance_settlements', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignUlid('advance_id')->constrained('advances')->cascadeOnDelete();
            $table->foreignUlid('expense_id')->constrained('expenses')->cascadeOnDelete();
            $table->unsignedBigInteger('amount_gnf');
            $table->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // MVP 1 : une dépense est réglée par une seule avance.
            $table->unique('expense_id');
            $table->index('advance_id');
        });

        Schema::table('expenses', function (Blueprint $table): void {
            // Dépense présentée en justification d'une avance.
            $table->foreignUlid('advance_id')->nullable()->after('activity_id')->constrained('advances')->nullOnDelete();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE advances ADD CONSTRAINT advances_requester_cannot_decide CHECK (decided_by IS NULL OR requested_by IS NULL OR decided_by <> requested_by)');
            DB::statement('ALTER TABLE advances ADD CONSTRAINT advances_beneficiary_cannot_decide CHECK (decided_by IS NULL OR decided_by <> beneficiary_id)');
            DB::statement('ALTER TABLE advances ADD CONSTRAINT advances_refund_within_disbursed CHECK (refunded_gnf <= disbursed_gnf)');
            DB::statement('ALTER TABLE advance_settlements ADD CONSTRAINT advance_settlements_positive CHECK (amount_gnf > 0)');
        }
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('advance_id');
        });
        Schema::dropIfExists('advance_settlements');
        Schema::dropIfExists('advances');
    }
};
