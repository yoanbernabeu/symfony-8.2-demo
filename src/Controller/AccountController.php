<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/account')]
final class AccountController extends AbstractController
{
    #[Route('', name: 'account')]
    #[IsGranted('ROLE_USER')]
    public function show(): Response
    {
        return $this->render('account/show.html.twig');
    }

    #[Route('/email', name: 'account_email')]
    #[IsGranted('ROLE_USER')] // connecté il y a 5 minutes ou il y a 3 semaines : même accès
    public function changeEmail(Request $request): Response
    {
        $form = $this->createFormBuilder()
            ->add('email', EmailType::class, ['label' => 'Nouvel email'])
            ->getForm()
            ->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->addFlash('success', \sprintf('Email modifié : %s', $form->get('email')->getData()));

            return $this->redirectToRoute('account');
        }

        return $this->render('account/email.html.twig', ['form' => $form]);
    }
}
