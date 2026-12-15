<?php

declare(strict_types=1);

namespace App\BuildPanel\Infra\Adapter;

use App\BuildPanel\Application\DTO\SearchTechnicalNotebookInputDTO;
use App\BuildPanel\Application\Interfaces\Adapter\BuildPanelWhatsappMessageAdapterInterface;
use App\BuildPanel\Application\Interfaces\Service\WhatsappMessageResponseFormatterInterface;
use App\BuildPanel\Application\Interfaces\Usecase\SearchTechnicalNotebookUsecaseInterface;

class BuildPanelWhatsappMessageAdapter implements BuildPanelWhatsappMessageAdapterInterface
{
    public function __construct(
        private readonly SearchTechnicalNotebookUsecaseInterface $searchTechnicalNotebook,
        private readonly WhatsappMessageResponseFormatterInterface $responseFormatter,
    ) {}

    /**
     * @return array{reply: string, intent: string, total: int, data: list<array<string, mixed>>, filters: array<string, mixed>}
     */
    public function process(string $message): array
    {
        $result = ($this->searchTechnicalNotebook)(new SearchTechnicalNotebookInputDTO($message));

        if ($result === null) {
            return $this->responseFormatter->unknownIntent();
        }

        return $this->responseFormatter->format(
            'search_technical_notebook',
            ['municipality' => $result->municipality],
            ['total' => $result->total, 'data' => $result->data],
        );
    }
}
