<?php

declare(strict_types=1);

use App\Financial\Presentation\Presenter\MoneyPresenter;

it('formats decimal amounts as Brazilian Real', function (string $amount, string $expected): void {
    expect((new MoneyPresenter)->present($amount))->toBe($expected);
})->with([
    'zero' => ['0.00', 'R$ 0,00'],
    'hundreds' => ['123.45', 'R$ 123,45'],
    'thousands' => ['1244.57', 'R$ 1.244,57'],
    'millions' => ['1234567.89', 'R$ 1.234.567,89'],
    'negative' => ['-1234.50', '-R$ 1.234,50'],
]);

it('rejects invalid monetary amounts', function (string $amount): void {
    (new MoneyPresenter)->present($amount);
})->throws(InvalidArgumentException::class, 'Invalid monetary amount.')->with([
    'empty' => [''],
    'missing decimals' => ['1234'],
    'one decimal digit' => ['1234.5'],
    'comma separator' => ['1234,56'],
    'non numeric' => ['abc'],
]);
