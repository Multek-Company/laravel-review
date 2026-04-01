<?php

namespace Multek\Review;

use Illuminate\Support\ServiceProvider;
use Multek\Review\Models\Review;
use Multek\Review\Observers\ReviewObserver;

class ReviewServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/review.php', 'review');
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/review.php' => config_path('review.php'),
        ], 'review-config');

        $this->publishes([
            __DIR__ . '/../database/migrations/' => database_path('migrations'),
        ], 'review-migrations');

        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');

        $reviewModel = config('review.review_model', Review::class);
        $reviewModel::observe(ReviewObserver::class);
    }
}
