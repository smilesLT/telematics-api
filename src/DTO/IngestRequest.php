<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

class IngestRequest
{
    #[Assert\NotNull]
    #[Assert\Count(min: 1)]
    #[Assert\Valid]
    public ?array $records = null;
}
