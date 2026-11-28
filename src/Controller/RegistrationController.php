<?php

namespace App\Controller;

use App\Dto\EventRegistration;
use App\Form\EventRegistrationType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class RegistrationController extends AbstractController
{
    #[Route('/demo/form', name: 'demo_form')]
    public function register(Request $request): Response
    {
        $registration = new EventRegistration();
        $form = $this->createForm(EventRegistrationType::class, $registration);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            return $this->render('registration/done.html.twig', ['registration' => $registration]);
        }

        return $this->render('registration/form.html.twig', ['form' => $form]);
    }
}
