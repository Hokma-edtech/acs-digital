<?php

namespace App\Domain\Shared;

/** Version obsolète (verrou optimiste) : HTTP 409. */
class ConcurrencyException extends BusinessRuleException
{
    public int $status = 409;
}
