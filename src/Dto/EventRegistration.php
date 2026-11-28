<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class EventRegistration
{
    #[Assert\NotBlank]
    public ?string $name = null;

    #[Assert\NotBlank, Assert\Email]
    public ?string $email = null;

    #[Assert\Range(min: 1, max: 5)]
    public int $seats = 1;

    public ?\DateTimeImmutable $arrivalAt = null;

    public bool $vegetarian = false;

    public ?string $comment = null;
}
