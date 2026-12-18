<?php

declare(strict_types=1);

namespace App\Core\Infra\Service;

use App\Core\Application\Interfaces\Service\CoreWhatsappResponseFormatterInterface;
use App\Core\Infra\Message\WhatsappCoreDefaultReplies;
use App\Core\Infra\Message\WhatsappCoreResponsePayloadFactory;

class WhatsappCoreResponseFormatter implements CoreWhatsappResponseFormatterInterface
{
    public function __construct(
        private readonly WhatsappCoreDefaultReplies $defaultReplies,
        private readonly WhatsappCoreResponsePayloadFactory $payloadFactory,
    ) {}

    /**
     * @return array{reply: string, intent: string, total: int, data: list<mixed>, filters: array<string, mixed>}
     */
    public function greeting(): array
    {
        return $this->payloadFactory->empty('greeting', $this->defaultReplies->greeting());
    }

    /**
     * @return array{reply: string, intent: string, total: int, data: list<mixed>, filters: array<string, mixed>}
     */
    public function queryCompleted(): array
    {
        return $this->payloadFactory->empty('query_completed', $this->defaultReplies->queryCompleted());
    }
}
