<?php

declare(strict_types=1);
use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;
use App\Providers\JetstreamServiceProvider;
use App\Providers\PlatformCoreServiceProvider;
use App\Providers\PlatformExtensionsServiceProvider;

return [
    AppServiceProvider::class,
    PlatformCoreServiceProvider::class,
    PlatformExtensionsServiceProvider::class,
    FortifyServiceProvider::class,
    JetstreamServiceProvider::class,
];
