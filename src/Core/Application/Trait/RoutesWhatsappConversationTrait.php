<?php

declare(strict_types=1);

namespace App\Core\Application\Trait;

use App\Core\Application\DTO\ReceivedMessageInputDTO;
use App\Core\Application\DTO\WhatsappConversationStateDTO;
use Illuminate\Support\Str;

/**
 * Routes messages through the stateful WhatsApp conversation flow.
 *
 * The composing use case provides the conversation services and response
 * builders referenced by these handlers. They remain properties of the use
 * case and are intentionally not duplicated in this trait.
 */
trait RoutesWhatsappConversationTrait
{
    /**
     * @return array{reply: string, intent: string, total: int, data: list<mixed>, filters: array<string, mixed>}
     */
    private function processState(ReceivedMessageInputDTO $input, WhatsappConversationStateDTO $state): array
    {
        return match ($state->route) {
            self::MunicipalityDisambiguationRoute => $this->processMunicipalityDisambiguation($input, $state),
            self::BuildPanelRoute => $this->processBuildPanel($input),
            default => $this->mainMenu($input->phone),
        };
    }

    /**
     * @return array{reply: string, intent: string, total: int, data: list<mixed>, filters: array<string, mixed>}
     */
    private function processMunicipalityDisambiguation(
        ReceivedMessageInputDTO $input,
        WhatsappConversationStateDTO $state,
    ): array {
        if ($this->isOption($input->message, '0')) {
            return $this->mainMenu($input->phone);
        }

        if ($this->isOption($input->message, '1') && $state->municipality !== null) {
            $result = $this->buildPanel->process($state->municipality);

            return $this->finalizeQuery($input, $result);
        }

        return $this->coreResponseFormatter->municipalityDisambiguation((string) $state->municipality);
    }

    /**
     * @return array{reply: string, intent: string, total: int, data: list<mixed>, filters: array<string, mixed>}
     */
    private function processBuildPanel(ReceivedMessageInputDTO $input): array
    {
        if ($this->isOption($input->message, '0')) {
            return $this->mainMenu($input->phone);
        }

        $result = $this->buildPanel->process($input->message);

        return $this->finalizeQuery($input, $result);
    }

    private function isOption(string $message, string $option): bool
    {
        return trim($message) === $option;
    }

    private function isCloseCommand(string $message): bool
    {
        $normalized = Str::of($message)
            ->ascii()
            ->lower()
            ->replaceMatches('/\s+/', ' ')
            ->trim()
            ->toString();

        return in_array($normalized, [
            'sair',
            'encerrar',
            'encerrar conversa',
            'finalizar',
            'finalizar conversa',
            'tchau',
            'ate mais',
        ], true);
    }
}
