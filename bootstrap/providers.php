<?php

use App\Providers\AppServiceProvider;
use App\Providers\FleetServiceProvider;
use App\Providers\FortifyServiceProvider;

return [
    AppServiceProvider::class,
    FortifyServiceProvider::class,
    FleetServiceProvider::class,
];
