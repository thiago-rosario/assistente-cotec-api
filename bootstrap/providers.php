<?php

use App\BuildPanel\Infra\Providers\BuildPanelServiceProvider;
use App\Core\Infra\Provider\CoreServiceProvider;
use App\Financial\Infra\Providers\FinancialServiceProvider;

return [
    CoreServiceProvider::class,
    BuildPanelServiceProvider::class,
    FinancialServiceProvider::class,
];
