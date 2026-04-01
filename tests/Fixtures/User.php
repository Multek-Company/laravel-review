<?php

namespace Multek\Review\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Multek\Review\Traits\CanReview;

class User extends Model
{
    use CanReview;

    protected $guarded = [];
}
