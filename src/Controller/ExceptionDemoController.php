<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ExceptionDemoController extends AbstractController
{
    #[Route('/demo/exception', name: 'demo_exception')]
    public function invoice(): Response
    {
        // "SF-82" n'existe pas dans le catalogue : l'erreur survient pendant le rendu du template
        return $this->render('invoice/show.html.twig', [
            'number' => '2026-042',
            'lines' => ['SF-81' => 2, 'SF-82' => 1],
        ]);
    }
}
