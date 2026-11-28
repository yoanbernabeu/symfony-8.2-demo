<?php

namespace App\Billing;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Faux prestataire de paiement : lent (2 s) et sans protection contre les doublons.
 */
final class PaymentGateway
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/var/payments.log')] private string $logFile,
    ) {
    }

    public function charge(int $order, float $amount): void
    {
        sleep(2);

        file_put_contents($this->logFile, \sprintf("%s · commande #%d · %.2f €\n", date('H:i:s'), $order, $amount), \FILE_APPEND | \LOCK_EX);
    }

    /** @return list<string> */
    public function payments(): array
    {
        return is_file($this->logFile) ? file($this->logFile, \FILE_IGNORE_NEW_LINES | \FILE_SKIP_EMPTY_LINES) : [];
    }

    public function reset(): void
    {
        @unlink($this->logFile);
    }
}
