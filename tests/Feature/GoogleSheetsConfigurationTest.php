<?php

declare(strict_types=1);

it('registers the FIPLAN tab for the finance spreadsheet', function (): void {
    expect(config('google_sheets.finance_spreadsheet.spreadsheet_id'))->toBeString()->not->toBeEmpty()
        ->and(config('google_sheets.finance_spreadsheet.sheets.1483209858'))->toBe([
            'key' => 'fiplan',
            'name' => 'FIPLAN',
        ]);
});
