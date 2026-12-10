<?php

namespace App\Domain\Shared;

use RuntimeException;

/** Règle métier violée : rendue en HTTP 422 avec un message explicite. */
class BusinessRuleException extends RuntimeException
{
    public int $status = 422;
}
