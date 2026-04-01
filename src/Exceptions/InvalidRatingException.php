<?php

namespace Multek\Review\Exceptions;

use InvalidArgumentException;

class InvalidRatingException extends InvalidArgumentException
{
    public static function outOfRange(float $rating, float $min, float $max): self
    {
        return new self("Rating {$rating} is out of range. Must be between {$min} and {$max}.");
    }

    public static function decimalsNotAllowed(float $rating): self
    {
        return new self("Decimal ratings are not allowed. Got {$rating}.");
    }
}
