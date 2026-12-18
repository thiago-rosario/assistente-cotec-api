<?php

declare(strict_types=1);

use Google\Service\Exception as GoogleServiceException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Revolution\Google\Sheets\Facades\Sheets;

beforeEach(function (): void {
    config([
        'cache.default' => 'array',
        'queue.default' => 'sync',
        'queue.connections.sync.after_commit' => false,
        'whatsapp.message_sender' => 'editacodigo',
        'services.editacodigo_bot.webhook_url' => 'https://whatsapp.example.test/send',
        'services.editacodigo_bot.user' => 'test-user',
        'services.editacodigo_bot.token' => 'test-token',
        'google_sheets.cotec_spreadsheet.spreadsheet_id' => 'test-spreadsheet',
        'google_sheets.cotec_spreadsheet.sheets' => [
            ['key' => 'caderno-tecnico', 'name' => 'CADERNO TÉCNICO', 'gid' => 123],
        ],
    ]);

    Http::preventStrayRequests();
    Http::fake(['https://whatsapp.example.test/send' => Http::response()]);

    Sleep::fake();
});

afterEach(function (): void {
    Sleep::fake(false);
});

it('sends one consolidated municipality extract through the WhatsApp webhook', function (bool $transientFailure): void {
    Sheets::shouldReceive('spreadsheet')->with('test-spreadsheet')->andReturnSelf();
    Sheets::shouldReceive('sheet')->with('CADERNO TÉCNICO')->andReturnSelf();
    Sheets::shouldReceive('range')->with('A:ZZ')->andReturnSelf();

    if ($transientFailure) {
        Sheets::shouldReceive('get')->once()->andThrow(new GoogleServiceException('Temporary test failure', 503));
    }

    Sheets::shouldReceive('get')->atLeast()->once()->andReturn(collect([
        ['ITEM', 'MUNICIPIO', 'PLEITO', 'STATUS DE OBRA'],
        ['1', 'Andaraí', 'Unidade de teste A', 'Em andamento'],
        ['2', 'Lençóis', 'Registro de outro município', 'Em andamento'],
        ['3', 'Andaraí', 'Unidade de teste B', 'Inaugurada'],
    ]));

    $this->postJson('/api/whatsapp/messages', [
        'customer_contact' => '5500000000000',
        'content' => '  aNdArAi  ',
        'external_id' => 'municipality-query',
    ])->assertAccepted()->assertExactJson([
        'status' => 'success',
        'data' => [
            'accepted' => true,
            'external_id' => 'municipality-query',
            'duplicate' => false,
        ],
    ]);

    Http::assertSentCount(1);
    Http::assertSent(function (Request $request): bool {
        $message = $request['message'];

        return $request['action'] === 'EnviarMsg'
            && $message['id_msg'] === 'municipality-query'
            && $message['telefone'] === '5500000000000'
            && str_contains($message['msg'], 'Encontrei 2 registros para o município ANDARAÍ.')
            && str_contains($message['msg'], 'Pleito: Unidade de teste A')
            && str_contains($message['msg'], 'Pleito: Unidade de teste B')
            && str_ends_with($message['msg'], '✅ Consulta concluída.')
            && ! str_contains($message['msg'], 'Registro de outro município');
    });
})->with([
    'available spreadsheet' => [false],
    'spreadsheet responding after a transient 503' => [true],
]);

it('rejects queries by SEI process in the works panel without reading the spreadsheet', function (): void {
    Sheets::shouldReceive('spreadsheet')->never();

    $this->postJson('/api/whatsapp/messages', [
        'customer_contact' => '5500000000000',
        'content' => 'Consultar processo 999.9999.2099.9999999-99',
        'external_id' => 'sei-query',
    ])->assertAccepted()->assertJsonPath('data.accepted', true);

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => $request['message']['id_msg'] === 'sei-query'
        && str_contains($request['message']['msg'], 'Envie o nome do município.'));
});

it('answers each message independently for the same phone', function (): void {
    Sheets::shouldReceive('spreadsheet')->with('test-spreadsheet')->andReturnSelf();
    Sheets::shouldReceive('sheet')->with('CADERNO TÉCNICO')->andReturnSelf();
    Sheets::shouldReceive('range')->with('A:ZZ')->andReturnSelf();
    Sheets::shouldReceive('get')->andReturn(collect([
        ['ITEM', 'MUNICIPIO', 'PLEITO', 'STATUS DE OBRA'],
        ['1', 'Camaçari', 'Unidade A', 'Em andamento'],
        ['2', 'Feira de Santana', 'Unidade B', 'Inaugurada'],
    ]));
    $messages = [
        ['Olá', 'Assistente COTEC'],
        ['CAMACARI', 'CAMAÇARI'],
        ['  Feira   de Santana ', 'FEIRA DE SANTANA'],
        ['Boa noite', 'Assistente COTEC'],
        ['1', 'Envie o nome do município'],
        ['0', 'Envie o nome do município'],
        ['???', 'Envie o nome do município'],
        ['Município Inexistente', 'Envie o nome do município'],
        ['Camaçari', 'CAMAÇARI'],
    ];

    foreach ($messages as $index => [$content]) {
        $this->postJson('/api/whatsapp/messages', [
            'customer_contact' => '5500000000000',
            'content' => $content,
            'external_id' => "sequence-$index",
        ])->assertAccepted();
    }

    Http::assertSentCount(count($messages));
    foreach ($messages as $index => [, $expected]) {
        Http::assertSent(fn (Request $request): bool => $request['message']['id_msg'] === "sequence-$index"
            && str_contains($request['message']['msg'], $expected));
    }
});
