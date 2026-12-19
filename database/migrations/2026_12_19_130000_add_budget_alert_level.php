<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Alertes de consommation à deux paliers (CDC v2.5 §6.6) : seuil de la ligne
 * (80 % par défaut), puis 100 %. alert_level retient le dernier palier
 * notifié : 0 aucun, 1 seuil, 2 budget épuisé.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('budget_lines', function (Blueprint $table): void {
            $table->unsignedTinyInteger('alert_level')->default(0)->after('alert_notified_at');
        });

        // Les lignes déjà notifiées l'ont été au moins au seuil.
        DB::table('budget_lines')->whereNotNull('alert_notified_at')->update(['alert_level' => 1]);
    }

    public function down(): void
    {
        Schema::table('budget_lines', fn (Blueprint $t) => $t->dropColumn('alert_level'));
    }
};
