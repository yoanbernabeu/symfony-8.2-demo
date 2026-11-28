<?php

namespace App\Twig;

use App\Billing\InvoiceGenerator;
use Twig\Attribute\AsTwigFunction;

final class InvoiceExtension
{
    public function __construct(private InvoiceGenerator $generator)
    {
    }

    /**
     * @param array<string, int> $lines sku => quantité
     */
    #[AsTwigFunction('invoice_total')]
    public function total(string $number, array $lines): float
    {
        return $this->generator->generate($number, $lines);
    }
}
