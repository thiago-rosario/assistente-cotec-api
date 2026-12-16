<?php

declare(strict_types=1);

namespace App\BuildPanel\Infra\Mapper;

use App\BuildPanel\Application\Exception\BuildInaugurationColumnsNotFoundException;
use App\BuildPanel\Application\Interfaces\Mapper\TechnicalNotebookSheetMapperInterface;
use App\BuildPanel\Domain\Entity\TechnicalNotebookEntity;
use App\BuildPanel\Domain\ValueObject\TechnicalNotebookInaugurationValueObject;
use App\BuildPanel\Infra\Trait\CastsSpreadsheetValues;
use App\BuildPanel\Infra\Trait\NormalizesGoogleSheetText;
use Illuminate\Support\Str;

class TechnicalNotebookSheetMapper implements TechnicalNotebookSheetMapperInterface
{
    use CastsSpreadsheetValues;
    use NormalizesGoogleSheetText;

    public function fromRow(array $row): TechnicalNotebookEntity
    {
        return new TechnicalNotebookEntity(
            item: $this->toInt($row['ITEM'] ?? null),
            stage: $this->toString($row['ETAPA'] ?? null),
            municipality: $this->toString($this->rowValue($row, 'MUNICIPIO', 'MUNICÍPIO')) ?? '',
            process: $this->toString($this->rowValue($row, 'PROCESSO', 'PROCESSO SEI')),
            force: $this->toString($row['FORÇA'] ?? null),
            claim: $this->toString($row['PLEITO'] ?? null),
            typology: $this->toString($row['TIPOLOGIA'] ?? null),
            typologyObservation: $this->toString($row['OBS. TIPOLOGIA'] ?? null),
            estimatedValue: $this->toFloat($row['VALOR ESTIMADO'] ?? null),
            inspection: $this->toString($row['VISTORIA'] ?? null),
            seiReport: $this->toString($row['RELATÓRIO SEI'] ?? null),
            landStatus: $this->toString($row['STATUS DO TERRENO'] ?? null),
            landRegularization: $this->toString($row['REGULARIZAÇÃO FUNDIÁRIA'] ?? null),
            soilStudy: $this->toString($row['ESTUDO DE SOLO'] ?? null),
            environmental: $this->toString($row['AMBIENTAL'] ?? null),
            inspectionComment: $this->toString($row['COMENTARIO DA FISCALIZAÇÃO'] ?? null),
            claimStage: $this->toString($row['ETAPA PLEITO'] ?? null),
            biddingSei: $this->toString($row['SEI LICITAÇÃO'] ?? null),
            contract: $this->toString($row['CONTRATO'] ?? null),
            fiplanInstrument: $this->toString($row['INSTRUMENTO FIPLAN'] ?? null),
            buildStatus: $this->toString($row['STATUS DE OBRA'] ?? null),
            inaugurationDate: $this->toDateTimeImmutable($this->rowValue($row, 'DATA DE INAUGURAÇÃO', 'DATA INAUGURAÇÃO')),
        );
    }

    public function fromClaimStageCell(mixed $cell): ?string
    {
        if (! is_scalar($cell)) {
            return null;
        }

        $stage = Str::upper(Str::trim((string) $cell));

        return $stage === '' ? null : $stage;
    }

    public function fromBuildInaugurationRows(array $rows, bool $includeInaugurationDate = true): array
    {
        $hasHeader = false;
        $records = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            if ($this->isHeaderRow($row, $includeInaugurationDate)) {
                $hasHeader = true;

                continue;
            }

            if (! $hasHeader) {
                continue;
            }

            $record = $this->fromBuildInaugurationCells(
                $row[0] ?? null,
                $includeInaugurationDate ? ($row[1] ?? null) : null,
            );

            if ($record->buildStatus !== null || $record->inaugurationDate !== null) {
                $records[] = $record;
            }
        }

        if (! $hasHeader) {
            throw $includeInaugurationDate
                ? new BuildInaugurationColumnsNotFoundException
                : new BuildInaugurationColumnsNotFoundException('A coluna STATUS DE OBRA é obrigatória no Caderno Técnico.');
        }

        return $records;
    }

    public function fromBuildInaugurationCells(mixed $buildStatus, mixed $inaugurationDate): TechnicalNotebookInaugurationValueObject
    {
        $status = is_string($buildStatus) ? Str::upper(Str::squish($buildStatus) ?? $buildStatus) : '';
        $date = is_string($inaugurationDate)
            ? trim(preg_replace('/\s+/u', ' ', $inaugurationDate) ?? $inaugurationDate, ' ')
            : $inaugurationDate;

        return new TechnicalNotebookInaugurationValueObject(
            buildStatus: $status === '' ? null : $status,
            inaugurationDate: $date === '' ? null : $date,
        );
    }

    /**
     * @param  array<int, mixed>  $row
     */
    private function isHeaderRow(array $row, bool $includeInaugurationDate): bool
    {
        $status = $row[0] ?? null;

        if (! is_string($status) || $this->normalize($status) !== 'status de obra') {
            return false;
        }

        if (! $includeInaugurationDate) {
            return true;
        }

        $date = $row[1] ?? null;

        return is_string($date)
            && in_array($this->normalize($date), ['data de inauguracao', 'data inauguracao'], true);
    }
}
