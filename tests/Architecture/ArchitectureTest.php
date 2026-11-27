<?php

declare(strict_types=1);

arch('php')->preset()->php();

arch('security')->preset()->security();

arch('strict')->preset()->strict();

arch('dependencies are injected, not pulled from facades or global helpers')
    ->expect('App')
    ->not->toUse(['Illuminate\Support\Facades'])
    ->not->toUse(['app', 'resolve', 'config', 'env', 'request', 'response', 'cache', 'event', 'dispatch', 'logger', 'trans', '__']);
