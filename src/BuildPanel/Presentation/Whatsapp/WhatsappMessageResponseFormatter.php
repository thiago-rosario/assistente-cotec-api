<?php

declare(strict_types=1);

namespace App\BuildPanel\Presentation\Whatsapp;

use App\BuildPanel\Application\Interfaces\Service\WhatsappMessageResponseFormatterInterface;

class WhatsappMessageResponseFormatter implements WhatsappMessageResponseFormatterInterface
{
    public function __construct(
        private readonly WhatsappDefaultReplies $defaultReplies,
        private readonly WhatsappResponsePayloadFactory $payloadFactory,
        private readonly TechnicalNotebookReplyBuilder $technicalNotebookReplyBuilder,
    ) {}

    /**
     * @param  array{municipality: string}  $filters
     * @param  array{total: int, data: list<array<string, mixed>>}  $result
     * @return array{reply: string, intent: string, total: int, data: list<array<string, mixed>>, filters: array<string, mixed>}
     */
    public function format(string $intent, array $filters, array $result): array
    {
        $reply = $result['total'] === 0
            ? $this->defaultReplies->noRecords()
            : $this->technicalNotebookReplyBuilder->build($filters['municipality'], $result);

        return $this->payloadFactory->withRecords($intent, $filters, $result, $reply);
    }

    /**
     * @return array{reply: string, intent: string, total: int, data: list<array<string, mixed>>, filters: array<string, mixed>}
     */
    public function greeting(): array
    {
        return $this->emptyResponse(
            intent: 'greeting',
            reply: $this->defaultReplies->greeting(),
        );
    }

    /**
     * @return array{reply: string, intent: string, total: int, data: list<array<string, mixed>>, filters: array<string, mixed>}
     */
    public function unknownIntent(): array
    {
        return $this->emptyResponse(
            intent: 'unknown',
            reply: $this->defaultReplies->unknownIntent(),
        );
    }

    /**
     * @return array{reply: string, intent: string, total: int, data: list<array<string, mixed>>, filters: array<string, mixed>}
     */
    public function unsupportedMessageContent(): array
    {
        return $this->emptyResponse(
            intent: 'unsupported_message_content',
            reply: $this->defaultReplies->unsupportedMessageContent(),
        );
    }

    /**
     * @return array{reply: string, intent: string, total: int, data: list<array<string, mixed>>, filters: array<string, mixed>}
     */
    public function rateLimited(): array
    {
        return $this->emptyResponse(
            intent: 'rate_limited',
            reply: $this->defaultReplies->rateLimited(),
        );
    }

    /**
     * @return array{reply: string, intent: string, total: int, data: list<array<string, mixed>>, filters: array<string, mixed>}
     */
    public function dataSourceUnavailable(): array
    {
        return $this->emptyResponse(
            intent: 'data_source_unavailable',
            reply: $this->defaultReplies->dataSourceUnavailable(),
        );
    }

    /**
     * @return array{reply: string, intent: string, total: int, data: list<array<string, mixed>>, filters: array<string, mixed>}
     */
    public function error(): array
    {
        return $this->emptyResponse(
            intent: 'error',
            reply: $this->defaultReplies->error(),
        );
    }

    /**
     * @return array{reply: string, intent: string, total: int, data: list<array<string, mixed>>, filters: array<string, mixed>}
     */
    public function conversationClosed(): array
    {
        return $this->emptyResponse(
            intent: 'conversation_closed',
            reply: $this->defaultReplies->conversationClosed(),
        );
    }

    /**
     * @return array{reply: string, intent: string, total: int, data: list<array<string, mixed>>, filters: array<string, mixed>}
     */
    private function emptyResponse(string $intent, string $reply): array
    {
        return $this->payloadFactory->empty($intent, $reply);
    }
}
