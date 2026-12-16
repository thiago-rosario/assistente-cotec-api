<?php

use App\BuildPanel\Application\Interfaces\Adapter\BuildPanelWhatsappMessageAdapterInterface;
use App\BuildPanel\Application\Interfaces\Adapter\GetTotalBuildsReadyForInaugurationAdapterInterface;
use App\BuildPanel\Application\Interfaces\Mapper\TechnicalNotebookSheetMapperInterface;
use App\BuildPanel\Application\Interfaces\Service\MunicipalityExtractorServiceInterface;
use App\BuildPanel\Application\Interfaces\Service\WhatsappMessageResponseFormatterInterface;
use App\BuildPanel\Application\Interfaces\Usecase\GetTotalBuildsReadyForInaugurationUsecaseInterface;
use App\BuildPanel\Application\Interfaces\Usecase\SearchTechnicalNotebookUsecaseInterface;
use App\BuildPanel\Application\Service\MunicipalityExtractorService;
use App\BuildPanel\Application\Usecase\GetTotalBuildsReadyForInaugurationUsecase;
use App\BuildPanel\Application\Usecase\SearchTechnicalNotebookUsecase;
use App\BuildPanel\Domain\Repository\TechnicalNotebookRepositoryInterface;
use App\BuildPanel\Infra\Adapter\BuildPanelWhatsappMessageAdapter;
use App\BuildPanel\Infra\Adapter\GetTotalBuildsReadyForInaugurationAdapter;
use App\BuildPanel\Infra\Mapper\TechnicalNotebookSheetMapper;
use App\BuildPanel\Infra\Repository\TechnicalNotebookGoogleSheetRepository;
use App\BuildPanel\Presentation\Whatsapp\WhatsappMessageResponseFormatter;
use App\Core\Application\Interfaces\Adapter\ReadGoogleSpreadsheetAdapterInterface;
use App\Core\Application\Interfaces\Adapter\SearchGoogleSheetAdapterInterface;
use App\Core\Application\Interfaces\Adapter\WhatsappWebhookPayloadAdapterInterface;
use App\Core\Application\Interfaces\Mapper\GoogleSheetRowMapperInterface;
use App\Core\Application\Interfaces\Mapper\WhatsappWebhookPayloadMapperInterface;
use App\Core\Application\Interfaces\Service\GreetingMessageMatcherServiceInterface;
use App\Core\Application\Interfaces\Service\WhatsappMessageSenderInterface;
use App\Core\Application\Interfaces\Usecase\AcceptIncomingWhatsappWebhookUsecaseInterface;
use App\Core\Application\Interfaces\Usecase\ProcessIncomingWhatsappWebhookUsecaseInterface;
use App\Core\Application\Interfaces\Usecase\ProcessWhatsappMessageUsecaseInterface;
use App\Core\Application\Interfaces\Usecase\ReadGoogleSpreadsheetUsecaseInterface;
use App\Core\Application\Interfaces\Usecase\SearchGoogleSheetUsecaseInterface;
use App\Core\Application\Service\GreetingMessageMatcherService;
use App\Core\Application\Usecase\AcceptIncomingWhatsappWebhookUsecase;
use App\Core\Application\Usecase\ProcessIncomingWhatsappWebhookUsecase;
use App\Core\Application\Usecase\ProcessWhatsappMessageUsecase;
use App\Core\Application\Usecase\ReadGoogleSpreadsheetUsecase;
use App\Core\Application\Usecase\SearchGoogleSheetUsecase;
use App\Core\Domain\Repository\GoogleSheetRepositoryInterface;
use App\Core\Infra\Adapter\ReadGoogleSpreadsheetAdapter;
use App\Core\Infra\Adapter\SearchGoogleSheetAdapter;
use App\Core\Infra\Adapter\WhatsappWebhookPayloadAdapter;
use App\Core\Infra\External\EditaCodigoWhatsappMessageSender;
use App\Core\Infra\External\LogWhatsappMessageSender;
use App\Core\Infra\Mapper\GoogleSheetRowMapper;
use App\Core\Infra\Mapper\WhatsappWebhookPayloadMapper;
use App\Core\Infra\Repository\Gateway\GoogleSheetGateway;

beforeEach(function () {
    config(['whatsapp.message_sender' => 'editacodigo']);
});

it('resolves core and build panel bindings from their module providers', function (
    string $abstract,
    string $concrete,
) {
    expect(app($abstract))->toBeInstanceOf($concrete);
})->with([
    [ReadGoogleSpreadsheetAdapterInterface::class, ReadGoogleSpreadsheetAdapter::class],
    [ReadGoogleSpreadsheetUsecaseInterface::class, ReadGoogleSpreadsheetUsecase::class],
    [SearchGoogleSheetAdapterInterface::class, SearchGoogleSheetAdapter::class],
    [SearchGoogleSheetUsecaseInterface::class, SearchGoogleSheetUsecase::class],
    [WhatsappWebhookPayloadAdapterInterface::class, WhatsappWebhookPayloadAdapter::class],
    [GoogleSheetRowMapperInterface::class, GoogleSheetRowMapper::class],
    [WhatsappWebhookPayloadMapperInterface::class, WhatsappWebhookPayloadMapper::class],
    [GoogleSheetRepositoryInterface::class, GoogleSheetGateway::class],
    [ProcessWhatsappMessageUsecaseInterface::class, ProcessWhatsappMessageUsecase::class],
    [AcceptIncomingWhatsappWebhookUsecaseInterface::class, AcceptIncomingWhatsappWebhookUsecase::class],
    [ProcessIncomingWhatsappWebhookUsecaseInterface::class, ProcessIncomingWhatsappWebhookUsecase::class],
    [GreetingMessageMatcherServiceInterface::class, GreetingMessageMatcherService::class],
    [WhatsappMessageSenderInterface::class, EditaCodigoWhatsappMessageSender::class],
    [BuildPanelWhatsappMessageAdapterInterface::class, BuildPanelWhatsappMessageAdapter::class],
    [GetTotalBuildsReadyForInaugurationAdapterInterface::class, GetTotalBuildsReadyForInaugurationAdapter::class],
    [GetTotalBuildsReadyForInaugurationUsecaseInterface::class, GetTotalBuildsReadyForInaugurationUsecase::class],
    [TechnicalNotebookSheetMapperInterface::class, TechnicalNotebookSheetMapper::class],
    [SearchTechnicalNotebookUsecaseInterface::class, SearchTechnicalNotebookUsecase::class],
    [MunicipalityExtractorServiceInterface::class, MunicipalityExtractorService::class],
    [TechnicalNotebookRepositoryInterface::class, TechnicalNotebookGoogleSheetRepository::class],
]);

it('connects the build panel response formatter from the application bootstrap', function (): void {
    expect(app(WhatsappMessageResponseFormatterInterface::class))
        ->toBeInstanceOf(WhatsappMessageResponseFormatter::class);
});

it('resolves the log whatsapp sender when configured', function () {
    config(['whatsapp.message_sender' => 'log']);

    expect(app(WhatsappMessageSenderInterface::class))
        ->toBeInstanceOf(LogWhatsappMessageSender::class);
});
