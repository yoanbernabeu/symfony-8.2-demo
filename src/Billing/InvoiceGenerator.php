<?php

namespace App\Billing;

use Psr\Log\LoggerInterface;

final class InvoiceGenerator
{
    public function __construct(
        private PriceCatalog $catalog,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @param array<string, int> $lines sku => quantité
     */
    public function generate(string $number, array $lines): float
    {
        $this->logger->info('Génération de la facture {number}', ['number' => $number]);

        try {
            $total = 0.0;
            foreach ($lines as $sku => $quantity) {
                $total += $this->catalog->priceOf($sku) * $quantity;
            }
        } catch (\OutOfBoundsException $e) {
            throw new InvoiceException(\sprintf('Impossible de générer la facture %s.', $number), previous: $e);
        }

        return $total;
    }
}
