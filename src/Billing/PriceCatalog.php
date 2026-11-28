<?php

namespace App\Billing;

use Psr\Log\LoggerInterface;

final class PriceCatalog
{
    private const PRICES = ['SF-81' => 49.0, 'SF-80' => 39.0];

    public function __construct(private LoggerInterface $logger)
    {
    }

    public function priceOf(string $sku): float
    {
        $this->logger->info('Recherche du tarif de {sku}', ['sku' => $sku]);

        return self::PRICES[$sku] ?? throw new \OutOfBoundsException(\sprintf('Aucun tarif pour le produit "%s".', $sku));
    }
}
