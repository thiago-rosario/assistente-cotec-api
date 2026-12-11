<?php

declare(strict_types=1);

namespace App\Core\Enum;

enum WhatsappTerminalIntentEnum: string
{
    case SearchTechnicalNotebook = 'search_technical_notebook';

    /**
     * @param  array<string, mixed>  $response
     */
    public static function fromResponse(array $response): ?self
    {
        $intent = $response['intent'] ?? null;

        return is_string($intent) ? self::tryFrom($intent) : null;
    }
}
