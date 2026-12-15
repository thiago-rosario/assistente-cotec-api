<?php

declare(strict_types=1);

namespace App\BuildPanel\Presentation\Whatsapp;

use Illuminate\Support\Str;

class TechnicalNotebookReplyBuilder
{
    private const string RecordTitle = 'PAINEL DE OBRAS';

    private const string RecordSeparator = '────────────';

    /**
     * @var array<string, string>
     */
    private const array Fields = [
        'item' => 'Item',
        'stage' => 'Etapa',
        'municipality' => 'Município',
        'process' => 'Processo',
        'force' => 'Força',
        'claim' => 'Pleito',
        'typology' => 'Tipologia',
        'typologyObservation' => 'Obs. tipologia',
        'estimatedValue' => 'Valor estimado',
        'inspection' => 'Vistoria',
        'seiReport' => 'Relatório SEI',
        'landStatus' => 'Status do terreno',
        'landRegularization' => 'Regularização fundiária',
        'soilStudy' => 'Estudo de solo',
        'environmental' => 'Ambiental',
        'inspectionComment' => 'Comentário da fiscalização',
        'claimStage' => 'Etapa pleito',
        'biddingSei' => 'SEI licitação',
        'contract' => 'Contrato',
        'fiplanInstrument' => 'Instrumento FIPLAN',
        'buildStatus' => 'Status de obra',
        'inaugurationDate' => 'Data de inauguração',
    ];

    public function __construct(
        private readonly WhatsappRecordValueFormatter $valueFormatter,
    ) {}

    /**
     * @param  array{total: int, data: list<array<string, mixed>>}  $result
     */
    public function build(string $municipality, array $result): string
    {
        $lines = [sprintf(
            'Encontrei %d %s para o município %s.',
            $result['total'],
            $result['total'] === 1 ? 'registro' : 'registros',
            Str::upper($municipality),
        )];

        foreach ($result['data'] as $index => $record) {
            if ($index > 0) {
                $lines[] = '';
                $lines[] = self::RecordSeparator;
            }

            $lines[] = '';
            $lines[] = sprintf('📌 Registro %d de %d — %s', $index + 1, $result['total'], self::RecordTitle);
            $lines[] = '';

            foreach (self::Fields as $key => $label) {
                $lines[] = sprintf('• %s: %s', $label, $this->valueFormatter->technicalNotebookValue($record, $key));
            }
        }

        return implode(PHP_EOL, $lines);
    }
}
