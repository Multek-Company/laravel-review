<?php

namespace Multek\Review\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Multek\Review\Traits\HasReviews;

class Product extends Model
{
    use HasReviews;

    protected $guarded = [];
}
