<?php

declare(strict_types=1);

use App\BuildPanel\Infra\Mapper\TechnicalNotebookSheetMapper;

it('maps a technical notebook spreadsheet row and casts numeric values', function () {
    $entity = (new TechnicalNotebookSheetMapper)->fromRow([
        'ITEM' => '7',
        'ETAPA' => 'Planejamento',
        'MUNICIPIO' => 'Acajutiba',
        'PROCESSO' => '001.7313.2023.0006626-49',
        'FORÇA' => 'PC',
        'PLEITO' => 'Delegacia',
        'TIPOLOGIA' => '1B',
        'VALOR ESTIMADO' => 'R$ 1.539.740,33',
        'STATUS DE OBRA' => 'Em andamento',
        'DATA DE INAUGURAÇÃO' => '4/30/2023',
    ]);

    $details = $entity->details();

    expect($details['item'])->toBe(7)
        ->and($details['estimatedValue'])->toBe(1539740.33)
        ->and($entity->municipality())->toBe('Acajutiba')
        ->and($details['inaugurationDate']?->format('Y-m-d'))->toBe('2023-04-30');
});

it('maps technical notebook inauguration dates from the updated sheet', function (string $value, string $expectedDate) {
    $entity = (new TechnicalNotebookSheetMapper)->fromRow([
        'MUNICIPIO' => 'Andaraí',
        'DATA DE INAUGURAÇÃO' => $value,
    ]);

    expect($entity->details()['inaugurationDate']?->format('Y-m-d'))->toBe($expectedDate);
})->with([
    'brazilian date' => ['21/06/2024', '2024-06-21'],
    'google us date' => ['10/27/2022', '2022-10-27'],
]);

it('accepts existing column aliases and preserves zero values', function () {
    $mapper = new TechnicalNotebookSheetMapper;
    $row = [
        'ITEM' => '0',
        ' Município ' => 'Andaraí',
        'Processo SEI' => '000.0000.0000.0000001-00',
        'VALOR ESTIMADO' => 'R$ 0,00',
        'DATA INAUGURAÇÃO' => '21/06/2024',
    ];

    $entity = $mapper->fromRow($row);
    $details = $entity->details();

    expect($entity->municipality())->toBe('Andaraí')
        ->and($details['process'])->toBe('000.0000.0000.0000001-00')
        ->and($details['item'])->toBe(0)
        ->and($details['estimatedValue'])->toBe(0.0)
        ->and($details['inaugurationDate']?->format('Y-m-d'))->toBe('2024-06-21');
});

it('normalizes inauguration cells without discarding present date values', function (
    mixed $date,
    mixed $expectedDate,
): void {
    $mapper = new TechnicalNotebookSheetMapper;

    $record = $mapper->fromBuildInaugurationCells(" \t concluída \u{00A0}", $date);

    expect($record->buildStatus)->toBe('CONCLUÍDA')
        ->and($record->inaugurationDate)->toBe($expectedDate);
})->with([
    'whitespace-only value' => [" \t\u{00A0}", null],
    'written date' => [' 21/06/2024 ', '21/06/2024'],
    'whole number serial' => [45464, 45464],
    'fractional serial' => [45464.5, 45464.5],
    'not applicable' => [' Não   se  aplica ', 'Não se aplica'],
    'invalid date' => [' 31/02/2026 ', '31/02/2026'],
    'unknown boolean value' => [false, false],
    'unknown control character' => [" \0 ", "\0"],
]);
