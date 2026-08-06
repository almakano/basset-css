<?php

namespace Almakano\BassetCss;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Event;
use Backpack\Basset\Events\BassetCachedEvent;
use Almakano\BassetCss\Listeners\BassetCssListener;

class BassetCssServiceProvider extends ServiceProvider {
    public function boot(): void {
        Event::listen(BassetCachedEvent::class, BassetCssListener::class);
    }
}
