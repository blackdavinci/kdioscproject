<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Advances\RemindOverdueAdvances;
use Illuminate\Console\Command;

class RemindAdvances extends Command
{
    protected $signature = 'advances:remind';

    protected $description = 'Prévient les agents et le service financier des avances non justifiées dans le délai.';

    public function handle(): int
    {
        $count = (new RemindOverdueAdvances)->handle();
        $this->info("{$count} relance(s) d'avance envoyée(s).");

        return self::SUCCESS;
    }
}
