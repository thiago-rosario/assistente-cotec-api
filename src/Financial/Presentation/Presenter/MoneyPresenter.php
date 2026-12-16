<?php

declare(strict_types=1);

namespace App\Financial\Presentation\Presenter;

use InvalidArgumentException;

class MoneyPresenter
{
    /**
     * Formats a decimal amount (e.g. "1234.56") as Brazilian Real (e.g. "R$ 1.234,56").
     *
     * @throws InvalidArgumentException
     */
    public function present(string $amount): string
    {
        if (preg_match('/\A(-?)(\d+)\.(\d{2})\z/', $amount, $matches) !== 1) {
            throw new InvalidArgumentException('Invalid monetary amount.');
        }

        [, $sign, $integer, $decimal] = $matches;

        $formattedInteger = preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $integer) ?? $integer;

        return sprintf('%sR$ %s,%s', $sign, $formattedInteger, $decimal);
    }
}
