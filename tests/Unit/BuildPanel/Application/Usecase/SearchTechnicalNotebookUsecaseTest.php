<?php

declare(strict_types=1);

use App\BuildPanel\Application\DTO\SearchTechnicalNotebookInputDTO;
use App\BuildPanel\Application\Interfaces\Service\MunicipalityExtractorServiceInterface;
use App\BuildPanel\Application\Usecase\SearchTechnicalNotebookUsecase;
use App\BuildPanel\Domain\Entity\TechnicalNotebookEntity;
use App\BuildPanel\Domain\Repository\TechnicalNotebookRepositoryInterface;

afterEach(function (): void {
    Mockery::close();
});

it('returns all records for the municipality recognized in the message', function (): void {
    $extractor = Mockery::mock(MunicipalityExtractorServiceInterface::class);
    $extractor->shouldReceive('extract')->once()->with('Quero consultar acajutiba')->andReturn('Acajutiba');

    $firstRecord = technicalNotebookEntity(process: '020.4487.2021.0009714-69');
    $secondRecord = technicalNotebookEntity(process: '020.4487.2021.0009715-40');
    $repository = Mockery::mock(TechnicalNotebookRepositoryInterface::class);
    $repository->shouldReceive('findByMunicipality')->once()->with('Acajutiba')->andReturn([$firstRecord, $secondRecord]);

    $result = (new SearchTechnicalNotebookUsecase($extractor, $repository))(
        new SearchTechnicalNotebookInputDTO('Quero consultar acajutiba'),
    );

    expect($result->municipality)->toBe('Acajutiba')
        ->and($result->total)->toBe(2)
        ->and($result->data[0])->toHaveCount(22)
        ->toMatchArray([
            'municipality' => 'Acajutiba',
            'process' => '020.4487.2021.0009714-69',
            'force' => 'PC',
            'estimatedValue' => 1539740.33,
            'inaugurationDate' => null,
        ])
        ->and($result->data[1]['process'])->toBe('020.4487.2021.0009715-40');
});

it('does not query records when no municipality is recognized', function (): void {
    $message = 'Consultar processo 020.4487.2021.0009714-69';
    $extractor = Mockery::mock(MunicipalityExtractorServiceInterface::class);
    $extractor->shouldReceive('extract')->once()->with($message)->andReturnNull();

    $repository = Mockery::mock(TechnicalNotebookRepositoryInterface::class);
    $repository->shouldReceive('findByMunicipality')->never();

    $result = (new SearchTechnicalNotebookUsecase($extractor, $repository))(
        new SearchTechnicalNotebookInputDTO($message),
    );

    expect($result)->toBeNull();
});

it('distinguishes a recognized municipality without records from unsupported input', function (): void {
    $extractor = Mockery::mock(MunicipalityExtractorServiceInterface::class);
    $extractor->shouldReceive('extract')->once()->with('Acajutiba')->andReturn('Acajutiba');

    $repository = Mockery::mock(TechnicalNotebookRepositoryInterface::class);
    $repository->shouldReceive('findByMunicipality')->once()->with('Acajutiba')->andReturn([]);

    $result = (new SearchTechnicalNotebookUsecase($extractor, $repository))(
        new SearchTechnicalNotebookInputDTO('Acajutiba'),
    );

    expect($result->municipality)->toBe('Acajutiba')
        ->and($result->total)->toBe(0)
        ->and($result->data)->toBe([]);
});

function technicalNotebookEntity(
    string $municipality = 'Acajutiba',
    ?string $process = null,
): TechnicalNotebookEntity {
    return new TechnicalNotebookEntity(
        item: 1,
        stage: 'Planejamento',
        municipality: $municipality,
        process: $process,
        force: 'PC',
        claim: 'Delegacia',
        typology: '1B',
        typologyObservation: null,
        estimatedValue: 1539740.33,
        inspection: null,
        seiReport: null,
        landStatus: 'Terreno doado',
        landRegularization: null,
        soilStudy: null,
        environmental: null,
        inspectionComment: null,
        claimStage: null,
        biddingSei: null,
        contract: null,
        fiplanInstrument: null,
        buildStatus: 'Em andamento',
        inaugurationDate: null,
    );
}
