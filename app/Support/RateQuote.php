<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\RateSource;
use Illuminate\Support\Carbon;

/**
 * Taux trouvé pour une conversion : unités de la devise cible pour 1 unité
 * de la devise d'origine, avec sa date et sa provenance (RM-09).
 */
final readonly class RateQuote
{
    public function __construct(
        public float $rate,
        public Carbon $date,
        public RateSource $source,
        public string $detail,
    ) {}
}
