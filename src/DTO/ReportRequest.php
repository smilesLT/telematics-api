<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[Assert\Callback([self::class, 'validateDateRange'])]
class ReportRequest
{
    #[Assert\NotBlank]
    public ?string $vehicle = null;

    #[Assert\NotBlank]
    #[Assert\DateTime(format: \DateTimeInterface::ATOM)]
    public ?string $from = null;

    #[Assert\NotBlank]
    #[Assert\DateTime(format: \DateTimeInterface::ATOM)]
    public ?string $to = null;

    public static function validateDateRange(self $dto, ExecutionContextInterface $context): void
    {
        if ($dto->from === null || $dto->to === null) {
            return;
        }

        $from = \DateTimeImmutable::createFromFormat(\DateTimeInterface::ATOM, $dto->from);
        $to = \DateTimeImmutable::createFromFormat(\DateTimeInterface::ATOM, $dto->to);

        if ($from && $to && $to <= $from) {
            $context->buildViolation("'to' must be after 'from'.")
                ->atPath('to')
                ->addViolation();
        }
    }
}
