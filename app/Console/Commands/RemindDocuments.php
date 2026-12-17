<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Organization\RemindExpiringDocuments;
use Illuminate\Console\Command;

/**
 * Rappels avant échéance des documents institutionnels (CDC v2.5 §6.1). Planifiée quotidiennement.
 */
class RemindDocuments extends Command
{
    protected $signature = 'documents:remind';

    protected $description = 'Prévient les administrateurs des documents institutionnels qui arrivent à expiration.';

    public function handle(): int
    {
        $count = (new RemindExpiringDocuments)->handle();
        $this->info("{$count} rappel(s) de document envoyé(s).");

        return self::SUCCESS;
    }
}
