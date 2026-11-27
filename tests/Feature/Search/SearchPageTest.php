<?php

declare(strict_types=1);

it('serves the demo page', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertSee('Product search')
        ->assertSee('/api/search', escape: false)
        ->assertSee('/api/autocomplete', escape: false);
});
