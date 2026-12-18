<?php

declare(strict_types=1);
use Tests\Feature\Financial\FinancialSheetFixture;

const BUILD_STATUS_URI = '/api/web/build-panel/indicators/builds-by-status';
it('counts awarded rows independently and rounds after filtering', function (string $query, int $total, array $counts): void {
    FinancialSheetFixture::configure();
    FinancialSheetFixture::expectRead('notebook-test-spreadsheet', "'CADERNO TÉCNICO'", 'A2:U', [
        ['ITEM', 4 => 'FORÇA', 16 => 'ETAPA PLEITO', 20 => 'STATUS DE OBRA'],
        [1, 4 => 'PM', 16 => ' licitado ', 20 => ' em   execução '],
        [1, 4 => 'PM', 16 => 'LICITADO', 20 => 'nova'],
        [2, 4 => 'PC', 16 => 'LICITADO'],
        [3, 4 => 'PC-PM', 16 => 'LICITADO', 20 => 'INAUGURADA'],
        [4, 4 => 'PM', 16 => 'EM LICITAÇÃO', 20 => 'ENTREGUE'], [], [5, 16 => 'PLEITO'], [6, 16 => 'PLEITO-PROINFRA'],
    ]);
    $data = $this->getJson(BUILD_STATUS_URI.$query)->assertOk()->assertJsonPath('status', 'success')->json('data');
    expect(array_keys($data))->toBe(['total_builds', 'statuses'])->and($data['total_builds'])->toBe($total)
        ->and(array_column($data['statuses'], 'status'))->toBe(['INAUGURADA', 'EM EXECUÇÃO', 'CONCLUÍDA', 'ENTREGUE', 'PENDÊNCIA', 'SUPRIMIDA', 'CT. RESCINDIDO', 'SEM INFORMAÇÃO'])
        ->and(array_column($data['statuses'], 'total'))->toBe($counts)
        ->and(array_column($data['statuses'], 'percentage'))->toEqual(array_map(fn (int $n): float => $total ? round($n * 100 / $total, 2) : 0, $counts));
})->with([['', 4, [1, 1, 0, 0, 0, 0, 0, 2]], ['?force[]=PM&force[]=PC', 3, [0, 1, 0, 0, 0, 0, 0, 2]], ['?force=DPT', 0, [0, 0, 0, 0, 0, 0, 0, 0]]]);
it('rejects invalid status forces', function (): void {
    $this->getJson(BUILD_STATUS_URI.'?force=bad')->assertUnprocessable();
});
it('reports unavailable notebook', function (): void {
    FinancialSheetFixture::configure();
    config(['google_sheets.cotec_spreadsheet.spreadsheet_id' => '']);
    $this->getJson(BUILD_STATUS_URI)->assertStatus(503);
});
