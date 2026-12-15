<?php

declare(strict_types=1);

it('returns not found for the retired technical notebook search route', function (): void {
    $response = $this->getJson('/api/technical-notebooks/search?municipality=Salvador');

    $response->assertNotFound();
});
