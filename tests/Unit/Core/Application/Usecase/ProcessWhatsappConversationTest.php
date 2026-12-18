<?php

declare(strict_types=1);

use App\Core\Application\DTO\ReceivedMessageInputDTO;
use App\Core\Application\Interfaces\Usecase\ProcessWhatsappMessageUsecaseInterface;
use Tests\TestCase;

uses(TestCase::class);

it('presents COTEC directly through the configured message processor', function (string $message): void {
    $process = app(ProcessWhatsappMessageUsecaseInterface::class);

    $result = $process(new ReceivedMessageInputDTO(message: $message));

    expect($result['intent'])->toBe('greeting')
        ->and($result['reply'])->toContain('Assistente COTEC', 'Secretaria da Segurança Pública da Bahia', 'extrato consolidado de obras', 'envie o nome do município', 'Salvador', 'Feira de Santana', 'Vitória da Conquista')
        ->not->toContain('opção', 'menu');
})->with(['Oi', 'Olá!', ' BOM   DIA ', 'Boa tarde', 'Boa noite']);
