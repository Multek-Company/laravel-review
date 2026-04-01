<?php

namespace Multek\Review\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @see \Multek\Review\Models\Review
 */
class Review extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Multek\Review\Models\Review::class;
    }
}
