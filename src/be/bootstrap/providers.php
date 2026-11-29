<?php

declare(strict_types=1);
use App\Modules\CallEvent\Providers\CallEventServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\SwaggerServiceProvider;

return [
    AppServiceProvider::class,
    SwaggerServiceProvider::class,

    // DDD Modules
    CallEventServiceProvider::class,
];
