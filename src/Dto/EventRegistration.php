<?php

namespace App\Dto;

use Symfony\Component\Form\Attribute\AsFormType;
use Symfony\Component\Form\Attribute\FormField;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Validator\Constraints as Assert;

#[AsFormType]
final class EventRegistration
{
    #[FormField(options: ['label' => 'Nom'])]
    #[Assert\NotBlank]
    public ?string $name = null;

    #[FormField(EmailType::class, ['label' => 'Email'])]
    #[Assert\NotBlank, Assert\Email]
    public ?string $email = null;

    // int → IntegerType, deviné depuis le type PHP
    #[FormField(options: ['label' => 'Nombre de places'])]
    #[Assert\Range(min: 1, max: 5)]
    public int $seats = 1;

    // ?\DateTimeImmutable → DateTimeType (input: datetime_immutable), non requis
    #[FormField(options: ['label' => 'Arrivée prévue'])]
    public ?\DateTimeImmutable $arrivalAt = null;

    // bool → CheckboxType, non requis
    #[FormField(options: ['label' => 'Repas végétarien'])]
    public bool $vegetarian = false;

    #[FormField(TextareaType::class, ['label' => 'Commentaire', 'required' => false])]
    public ?string $comment = null;
}
