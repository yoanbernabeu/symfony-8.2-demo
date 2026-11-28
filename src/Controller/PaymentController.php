<?php

namespace App\Controller;

use App\Billing\PaymentGateway;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\Lock;
use Symfony\Component\Lock\Exception\LockConflictedException;
use Symfony\Component\Routing\Attribute\Route;

final class PaymentController extends AbstractController
{
    #[Route('/demo/lock', name: 'demo_lock', methods: 'GET')]
    public function show(PaymentGateway $gateway): Response
    {
        return $this->render('payment/show.html.twig', ['order' => 42, 'payments' => $gateway->payments()]);
    }

    #[Route('/demo/lock/orders/{order}/pay', name: 'demo_lock_pay', methods: 'POST')]
    #[Lock('payment-{order}')] // une seule requête à la fois par commande, sinon 409
    public function pay(int $order, PaymentGateway $gateway, ?LockConflictedException $conflict = null): JsonResponse
    {
        // Au lieu d'un 409 brut, on reprend la main et on répond proprement
        if (null !== $conflict) {
            return $this->json(['error' => 'Paiement déjà en cours, pas de doublon'], Response::HTTP_CONFLICT);
        }

        $gateway->charge($order, 49.0);

        return $this->json(['status' => 'Paiement accepté']);
    }

    #[Route('/demo/lock/reset', name: 'demo_lock_reset', methods: 'POST')]
    public function reset(PaymentGateway $gateway): Response
    {
        $gateway->reset();

        return $this->redirectToRoute('demo_lock');
    }
}
