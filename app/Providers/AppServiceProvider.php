<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Database\Eloquent\Relations\Relation;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Relation::enforceMorphMap([
            'post' => \App\Models\Post::class,
            'comment' => \App\Models\Comment::class,
            'learning_post' => \App\Models\LearningPost::class,
            'message' => \App\Models\Message::class,
            'user' => \App\Models\User::class,
        ]);
        \App\Services\NotificationObservers::register();
        \App\Services\ChatObservers::register();
        \App\Services\NotificationObservers::register();
    }
}
