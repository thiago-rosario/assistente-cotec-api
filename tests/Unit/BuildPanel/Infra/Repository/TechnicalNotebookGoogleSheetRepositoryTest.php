<?php

declare(strict_types=1);

use App\BuildPanel\Domain\Entity\TechnicalNotebookEntity;
use App\BuildPanel\Infra\Mapper\TechnicalNotebookSheetMapper;
use App\BuildPanel\Infra\Repository\Queries\FindAllTechnicalNotebookGoogleSheetRepository;
use App\BuildPanel\Infra\Repository\Queries\FindTechnicalNotebookBuildInaugurationRecordsGoogleSheetRepository;
use App\BuildPanel\Infra\Repository\Queries\FindTechnicalNotebookByMunicipalityGoogleSheetRepository;
use App\BuildPanel\Infra\Repository\Queries\FindTechnicalNotebookClaimStagesGoogleSheetRepository;
use App\BuildPanel\Infra\Repository\Queries\FindTechnicalNotebookFiplanInstrumentsGoogleSheetRepository;
use App\BuildPanel\Infra\Repository\TechnicalNotebookGoogleSheetRepository;

it('returns the rows from the source in the order needed to identify municipalities', function () {
    $mapper = new TechnicalNotebookSheetMapper;
    $records = [
        $mapper->fromRow(['MUNICIPIO' => 'São Francisco do Conde']),
        $mapper->fromRow(['MUNICIPIO' => 'Catu']),
    ];
    $repository = technicalNotebookRepositoryFromRows($records);

    $result = $repository->all();

    expect($result)->toBe($records);
});

it('returns all works from a matching municipality in source order with their original fields', function (string $municipality) {
    $mapper = new TechnicalNotebookSheetMapper;
    $first = $mapper->fromRow([
        'ITEM' => '1',
        'MUNICIPIO' => 'São Francisco do Conde',
        'PROCESSO' => '000.0000.0000.0000001-00',
        'FORÇA' => 'PC',
        'PLEITO' => 'Delegacia',
        'STATUS DE OBRA' => 'Em andamento',
        'VALOR ESTIMADO' => 'R$ 1.539.740,33',
    ]);
    $unmatched = $mapper->fromRow(['ITEM' => '2', 'MUNICIPIO' => 'Catu']);
    $last = $mapper->fromRow(['ITEM' => '3', 'MUNICIPIO' => 'São Francisco do Conde']);
    $repository = technicalNotebookRepositoryFromRows([$first, $unmatched, $last]);

    $result = $repository->findByMunicipality($municipality);
    $details = $result[0]->details();

    expect($result)->toBe([$first, $last])
        ->and($result[0]->municipality())->toBe('São Francisco do Conde')
        ->and($details['process'])->toBe('000.0000.0000.0000001-00')
        ->and($details['force'])->toBe('PC')
        ->and($details['claim'])->toBe('Delegacia')
        ->and($details['buildStatus'])->toBe('Em andamento')
        ->and($details['estimatedValue'])->toBe(1539740.33);
})->with([
    'uppercase without accents' => 'SAO FRANCISCO DO CONDE',
    'uppercase with accents' => 'SÃO FRANCISCO DO CONDE',
    'title case with accents' => 'São Francisco do Conde',
    'lowercase without accents' => 'sao francisco do conde',
    'minor typo with accents' => 'São Franciso do Conde',
    'omitted preposition' => 'São Francisco Conde',
    'two small typos in a longer name' => 'São Franciso do Cunde',
]);

it('does not return other municipalities when the query is blank or exceeds the typo tolerance', function (string $municipality) {
    $mapper = new TechnicalNotebookSheetMapper;
    $repository = technicalNotebookRepositoryFromRows([
        $mapper->fromRow(['MUNICIPIO' => 'Catu']),
        $mapper->fromRow(['MUNICIPIO' => '']),
    ]);

    $result = $repository->findByMunicipality($municipality);

    expect($result)->toBe([]);
})->with([
    'blank' => ' ',
    'short municipality with one substitution' => 'Caju',
    'unrelated municipality' => 'Ibotirama',
]);

/**
 * @param  list<TechnicalNotebookEntity>  $records
 */
function technicalNotebookRepositoryFromRows(array $records): TechnicalNotebookGoogleSheetRepository
{
    $reader = Mockery::mock(FindAllTechnicalNotebookGoogleSheetRepository::class);
    $reader->shouldReceive('findAllSheet')->once()->andReturn($records);

    return new TechnicalNotebookGoogleSheetRepository(
        $reader,
        new FindTechnicalNotebookByMunicipalityGoogleSheetRepository($reader),
        new FindTechnicalNotebookClaimStagesGoogleSheetRepository(new TechnicalNotebookSheetMapper),
        new FindTechnicalNotebookBuildInaugurationRecordsGoogleSheetRepository,
        new FindTechnicalNotebookFiplanInstrumentsGoogleSheetRepository,
    );
}
