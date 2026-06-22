<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

class RecordData
{
    #[Assert\NotNull]
    #[Assert\Count(min: 1)]
    public ?array $io = null;
}
