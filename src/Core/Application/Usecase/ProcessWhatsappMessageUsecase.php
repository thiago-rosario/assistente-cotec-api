<?php

declare(strict_types=1);

namespace App\Core\Application\Usecase;

use App\BuildPanel\Application\Interfaces\Adapter\BuildPanelWhatsappMessageAdapterInterface;
use App\BuildPanel\Application\Interfaces\Service\WhatsappMessageResponseFormatterInterface;
use App\Core\Application\DTO\ReceivedMessageInputDTO;
use App\Core\Application\Interfaces\Service\CoreWhatsappResponseFormatterInterface;
use App\Core\Application\Interfaces\Service\GreetingMessageMatcherServiceInterface;
use App\Core\Application\Interfaces\Usecase\ProcessWhatsappMessageUsecaseInterface;
use App\Core\Application\Trait\HandlesWhatsappProcessingErrorsTrait;
use App\Core\Enum\WhatsappTerminalIntentEnum;
use Google\Service\Exception as GoogleServiceException;
use GuzzleHttp\Exception\ConnectException;
use OpenAI\Exceptions\RateLimitException;
use Throwable;

class ProcessWhatsappMessageUsecase implements ProcessWhatsappMessageUsecaseInterface
{
    use HandlesWhatsappProcessingErrorsTrait;

    public function __construct(
        private readonly GreetingMessageMatcherServiceInterface $greetingMatcher,
        private readonly BuildPanelWhatsappMessageAdapterInterface $buildPanel,
        private readonly WhatsappMessageResponseFormatterInterface $responseFormatter,
        private readonly CoreWhatsappResponseFormatterInterface $coreResponseFormatter,
    ) {}

    /**
     * @return array{reply: string, intent: string, total: int, data: list<mixed>, filters: array<string, mixed>}
     */
    public function __invoke(ReceivedMessageInputDTO $input): array
    {
        try {
            if (trim($input->message) === '') {
                return $this->responseFormatter->unsupportedMessageContent();
            }

            if ($this->greetingMatcher->matches($input->message)) {
                return $this->coreResponseFormatter->greeting();
            }

            $result = $this->buildPanel->process($input->message);

            if (WhatsappTerminalIntentEnum::fromResponse($result) !== null) {
                $result['reply'] .= "\n\n".$this->coreResponseFormatter->queryCompleted()['reply'];
            }

            return $result;
        } catch (RateLimitException $exception) {
            $this->logProcessingException('whatsapp_message_rate_limited', $input, $exception, 'warning');

            return $this->responseFormatter->rateLimited();
        } catch (ConnectException $exception) {
            $this->logProcessingException('whatsapp_message_data_source_unavailable', $input, $exception, 'warning');

            return $this->responseFormatter->dataSourceUnavailable();
        } catch (GoogleServiceException $googleServiceException) {
            report($googleServiceException);
            $this->logProcessingException(
                'whatsapp_message_google_service_failed',
                $input,
                $googleServiceException,
                'error',
            );

            return $this->responseFormatter->dataSourceUnavailable();
        } catch (Throwable $throwable) {
            report($throwable);
            $this->logProcessingException('whatsapp_message_processing_failed', $input, $throwable, 'error');

            return $this->responseFormatter->error();
        }
    }
}
