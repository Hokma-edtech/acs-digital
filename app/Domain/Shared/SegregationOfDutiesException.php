<?php

namespace App\Domain\Shared;

/** Cumul incompatible initiation / approbation (F03, T09) : HTTP 403. */
class SegregationOfDutiesException extends BusinessRuleException
{
    public int $status = 403;
}
