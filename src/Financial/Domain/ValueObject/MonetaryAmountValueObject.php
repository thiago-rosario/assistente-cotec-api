<?php

declare(strict_types=1);

namespace App\Financial\Domain\ValueObject;

use Brick\Math\BigDecimal;
use Brick\Math\Exception\MathException;

final readonly class MonetaryAmountValueObject
{
    private function __construct(private BigDecimal $value) {}

    public static function zero(): self
    {
        return new self(BigDecimal::zero()->toScale(2));
    }

    public static function from(mixed $value): ?self
    {
        $decimal = match (true) {
            is_int($value) => (string) $value,
            is_float($value) && is_finite($value) => json_encode($value, JSON_THROW_ON_ERROR),
            is_string($value) => self::normalizeDecimal($value),
            default => null,
        };

        if ($decimal === null) {
            return null;
        }

        try {
            return new self(BigDecimal::of($decimal)->toScale(2));
        } catch (MathException) {
            return null;
        }
    }

    public function plus(self $other): self
    {
        return new self($this->value->plus($other->value));
    }

    public function minus(self $other): self
    {
        return new self($this->value->minus($other->value));
    }

    public function sign(): int
    {
        return $this->value->getSign();
    }

    public function equals(self $other): bool
    {
        return $this->value->isEqualTo($other->value);
    }

    public function toDecimal(): string
    {
        return $this->value->toString();
    }

    private static function normalizeDecimal(string $value): ?string
    {
        $value = preg_replace('/^\s+|\s+$/u', '', $value) ?? '';
        $decimal = preg_replace('/\A([+-]?)\s*R\$\s*/u', '$1', $value, count: $currencyPrefix) ?? '';

        if (preg_match('/\A[+-]?[0-9]+(?:\.[0-9]{1,2})?\z/', $decimal) === 1) {
            return $decimal;
        }

        if (
            preg_match('/\A[+-]?(?:[0-9]+|[1-9][0-9]{0,2}(?:\.[0-9]{3})+),[0-9]{1,2}\z/', $decimal) === 1
            || preg_match('/\A[+-]?[1-9][0-9]{0,2}(?:\.[0-9]{3}){2,}\z/', $decimal) === 1
            || ($currencyPrefix === 1 && preg_match('/\A[+-]?[1-9][0-9]{0,2}\.[0-9]{3}\z/', $decimal) === 1)
        ) {
            return str_replace(',', '.', str_replace('.', '', $decimal));
        }

        if (preg_match('/\A[+-]?[1-9][0-9]{0,2}(?:,[0-9]{3})+\.[0-9]{1,2}\z/', $decimal) === 1) {
            return str_replace(',', '', $decimal);
        }

        return null;
    }
}
