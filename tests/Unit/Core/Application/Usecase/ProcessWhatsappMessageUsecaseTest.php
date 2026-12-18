<?php

declare(strict_types=1);

use App\BuildPanel\Application\Interfaces\Adapter\BuildPanelWhatsappMessageAdapterInterface;
use App\BuildPanel\Application\Interfaces\Service\WhatsappMessageResponseFormatterInterface;
use App\Core\Application\DTO\ReceivedMessageInputDTO;
use App\Core\Application\Interfaces\Service\CoreWhatsappResponseFormatterInterface;
use App\Core\Application\Interfaces\Service\GreetingMessageMatcherServiceInterface;
use App\Core\Application\Usecase\ProcessWhatsappMessageUsecase;
use Google\Service\Exception as GoogleServiceException;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use Illuminate\Contracts\Debug\ExceptionHandler;
use OpenAI\Exceptions\RateLimitException;
use Psr\Http\Message\ResponseInterface;
use Tests\TestCase;

uses(TestCase::class);

it('answers greeting messages without invoking the build panel', function () {
    $greetingMatcher = Mockery::mock(GreetingMessageMatcherServiceInterface::class);
    $greetingMatcher->shouldReceive('matches')->once()->with('Olá!')->andReturnTrue();
    $buildPanel = Mockery::mock(BuildPanelWhatsappMessageAdapterInterface::class);
    $buildPanel->shouldReceive('process')->never();
    $responseFormatter = Mockery::mock(WhatsappMessageResponseFormatterInterface::class);

    $usecase = new ProcessWhatsappMessageUsecase($greetingMatcher, $buildPanel, $responseFormatter, app(CoreWhatsappResponseFormatterInterface::class));

    $result = $usecase(new ReceivedMessageInputDTO(message: 'Olá!'));

    expect($result['intent'])->toBe('greeting');
});

it('returns the build panel response for a municipality message', function () {
    $message = 'Quero consultar Antas';
    $greetingMatcher = Mockery::mock(GreetingMessageMatcherServiceInterface::class);
    $greetingMatcher->shouldReceive('matches')->once()->with($message)->andReturnFalse();
    $buildPanel = Mockery::mock(BuildPanelWhatsappMessageAdapterInterface::class);
    $response = [
        'reply' => 'Encontrei 1 registro para o município ANTAS.',
        'intent' => 'search_technical_notebook',
        'total' => 1,
        'data' => [['municipality' => 'ANTAS']],
        'filters' => ['municipality' => 'Antas'],
    ];
    $buildPanel->shouldReceive('process')->once()->with($message)->andReturn($response);
    $responseFormatter = Mockery::mock(WhatsappMessageResponseFormatterInterface::class);
    $usecase = new ProcessWhatsappMessageUsecase($greetingMatcher, $buildPanel, $responseFormatter, app(CoreWhatsappResponseFormatterInterface::class));

    $result = $usecase(new ReceivedMessageInputDTO(message: $message));

    $response['reply'] .= "\n\n✅ Consulta concluída.";
    expect($result)->toBe($response);
});

it('returns the unknown response from the build panel for unsupported requests', function (string $message) {
    $greetingMatcher = Mockery::mock(GreetingMessageMatcherServiceInterface::class);
    $greetingMatcher->shouldReceive('matches')->once()->with($message)->andReturnFalse();
    $buildPanel = Mockery::mock(BuildPanelWhatsappMessageAdapterInterface::class);
    $response = whatsappMessageProcessingReply('unknown', 'Envie o nome do município.');
    $buildPanel->shouldReceive('process')->once()->with($message)->andReturn($response);
    $responseFormatter = Mockery::mock(WhatsappMessageResponseFormatterInterface::class);
    $usecase = new ProcessWhatsappMessageUsecase($greetingMatcher, $buildPanel, $responseFormatter, app(CoreWhatsappResponseFormatterInterface::class));

    $result = $usecase(new ReceivedMessageInputDTO(message: $message));

    expect($result)->toBe($response);
})->with(['Qual é a previsão do tempo?', 'Quero consultar por força PC']);

it('handles messages without text content without invoking the build panel', function () {
    $greetingMatcher = Mockery::mock(GreetingMessageMatcherServiceInterface::class);
    $greetingMatcher->shouldReceive('matches')->never();
    $buildPanel = Mockery::mock(BuildPanelWhatsappMessageAdapterInterface::class);
    $buildPanel->shouldReceive('process')->never();
    $responseFormatter = Mockery::mock(WhatsappMessageResponseFormatterInterface::class);
    $response = whatsappMessageProcessingReply('unsupported_message_content', 'Recebi sua mensagem, mas não consegui ler conteúdo em texto.');
    $responseFormatter->shouldReceive('unsupportedMessageContent')->once()->andReturn($response);
    $usecase = new ProcessWhatsappMessageUsecase($greetingMatcher, $buildPanel, $responseFormatter, app(CoreWhatsappResponseFormatterInterface::class));

    $result = $usecase(new ReceivedMessageInputDTO(message: ''));

    expect($result)->toBe($response);
});

it('returns a rate limited response without reporting when a rate limit exception occurs', function () {
    $exceptionHandler = Mockery::mock(ExceptionHandler::class);
    $exceptionHandler->shouldReceive('report')->never();
    app()->instance(ExceptionHandler::class, $exceptionHandler);

    $message = 'Quero consultar Antas';
    $greetingMatcher = Mockery::mock(GreetingMessageMatcherServiceInterface::class);
    $greetingMatcher->shouldReceive('matches')->once()->with($message)->andReturnFalse();
    $buildPanel = Mockery::mock(BuildPanelWhatsappMessageAdapterInterface::class);
    $buildPanel->shouldReceive('process')->once()->with($message)
        ->andThrow(new RateLimitException(Mockery::mock(ResponseInterface::class)));
    $responseFormatter = Mockery::mock(WhatsappMessageResponseFormatterInterface::class);
    $response = whatsappMessageProcessingReply('rate_limited', 'Tente novamente em alguns instantes.');
    $responseFormatter->shouldReceive('rateLimited')->once()->andReturn($response);
    $usecase = new ProcessWhatsappMessageUsecase($greetingMatcher, $buildPanel, $responseFormatter, app(CoreWhatsappResponseFormatterInterface::class));

    $result = $usecase(new ReceivedMessageInputDTO(message: $message));

    expect($result)->toBe($response);
});

it('returns a data source unavailable response when the search cannot connect', function () {
    $exceptionHandler = Mockery::mock(ExceptionHandler::class);
    $exceptionHandler->shouldReceive('report')->never();
    app()->instance(ExceptionHandler::class, $exceptionHandler);

    $message = 'Quero consultar Antas';
    $greetingMatcher = Mockery::mock(GreetingMessageMatcherServiceInterface::class);
    $greetingMatcher->shouldReceive('matches')->once()->with($message)->andReturnFalse();
    $buildPanel = Mockery::mock(BuildPanelWhatsappMessageAdapterInterface::class);
    $buildPanel->shouldReceive('process')->once()->with($message)
        ->andThrow(new ConnectException('Could not resolve host.', new Request('GET', 'https://sheets.googleapis.com')));
    $responseFormatter = Mockery::mock(WhatsappMessageResponseFormatterInterface::class);
    $response = whatsappMessageProcessingReply('data_source_unavailable', 'Entendi sua consulta, mas não consegui acessar a fonte de dados agora.');
    $responseFormatter->shouldReceive('dataSourceUnavailable')->once()->andReturn($response);
    $usecase = new ProcessWhatsappMessageUsecase($greetingMatcher, $buildPanel, $responseFormatter, app(CoreWhatsappResponseFormatterInterface::class));

    $result = $usecase(new ReceivedMessageInputDTO(message: $message));

    expect($result)->toBe($response);
});

it('returns a data source unavailable response and reports when Google Sheets rejects credentials', function () {
    $exception = new GoogleServiceException('Invalid credentials.', 400);
    $exceptionHandler = Mockery::mock(ExceptionHandler::class);
    $exceptionHandler->shouldReceive('report')->once()->with($exception);
    app()->instance(ExceptionHandler::class, $exceptionHandler);

    $message = 'ANDARAÍ';
    $greetingMatcher = Mockery::mock(GreetingMessageMatcherServiceInterface::class);
    $greetingMatcher->shouldReceive('matches')->once()->with($message)->andReturnFalse();
    $buildPanel = Mockery::mock(BuildPanelWhatsappMessageAdapterInterface::class);
    $buildPanel->shouldReceive('process')->once()->with($message)->andThrow($exception);
    $responseFormatter = Mockery::mock(WhatsappMessageResponseFormatterInterface::class);
    $response = whatsappMessageProcessingReply('data_source_unavailable', 'Entendi sua consulta, mas não consegui acessar a fonte de dados agora.');
    $responseFormatter->shouldReceive('dataSourceUnavailable')->once()->andReturn($response);
    $usecase = new ProcessWhatsappMessageUsecase($greetingMatcher, $buildPanel, $responseFormatter, app(CoreWhatsappResponseFormatterInterface::class));

    $result = $usecase(new ReceivedMessageInputDTO(message: $message));

    expect($result)->toBe($response);
});

it('returns a generic error response and reports when processing fails', function () {
    $exception = new RuntimeException('Unexpected failure.');
    $exceptionHandler = Mockery::mock(ExceptionHandler::class);
    $exceptionHandler->shouldReceive('report')->once()->with($exception);
    app()->instance(ExceptionHandler::class, $exceptionHandler);

    $greetingMatcher = Mockery::mock(GreetingMessageMatcherServiceInterface::class);
    $greetingMatcher->shouldReceive('matches')->once()->andThrow($exception);
    $buildPanel = Mockery::mock(BuildPanelWhatsappMessageAdapterInterface::class);
    $buildPanel->shouldReceive('process')->never();
    $responseFormatter = Mockery::mock(WhatsappMessageResponseFormatterInterface::class);
    $response = whatsappMessageProcessingReply('error', 'Não consegui processar sua solicitação agora.');
    $responseFormatter->shouldReceive('error')->once()->andReturn($response);
    $usecase = new ProcessWhatsappMessageUsecase($greetingMatcher, $buildPanel, $responseFormatter, app(CoreWhatsappResponseFormatterInterface::class));

    $result = $usecase(new ReceivedMessageInputDTO(message: 'Olá!'));

    expect($result)->toBe($response);
});

/**
 * @return array{reply: string, intent: string, total: int, data: list<mixed>, filters: array<string, mixed>}
 */
function whatsappMessageProcessingReply(string $intent, string $reply): array
{
    return [
        'reply' => $reply,
        'intent' => $intent,
        'total' => 0,
        'data' => [],
        'filters' => [],
    ];
}
