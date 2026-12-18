<?php

declare(strict_types=1);

namespace App\BuildPanel\Infra\Repository\Queries;

use App\BuildPanel\Application\Exception\TechnicalNotebookUnavailableException;
use App\BuildPanel\Infra\Trait\NormalizesGoogleSheetText;
use App\BuildPanel\Infra\Trait\ReadsTechnicalNotebookGoogleSheet;
use App\Core\Exception\GoogleSheetReadException;
use Google\Service\Exception as GoogleServiceException;
use GuzzleHttp\Exception\ConnectException;
use Illuminate\Support\Collection;
use Throwable;

class FindTechnicalNotebookFiplanInstrumentsGoogleSheetRepository
{
    use NormalizesGoogleSheetText;
    use ReadsTechnicalNotebookGoogleSheet;

    private const string FiplanInstrumentRange = 'T2:T';

    private const string FiplanInstrumentHeader = 'instrumento fiplan';

    /**
     * @return list<string|null>
     */
    public function fiplanInstruments(): array
    {
        return $this->rows(self::FiplanInstrumentRange, [0 => self::FiplanInstrumentHeader])
            ->map(static fn (array $row): ?string => self::instrument($row[0] ?? null))->all();
    }

    /** @return list<array{contract:?string,instrument:?string}> */
    public function fiplanInstrumentsWithContracts(): array
    {
        return $this->rows('S2:T', ['contrato', self::FiplanInstrumentHeader])
            ->map(static fn (array $row): array => [
                'contract' => is_string($row[0] ?? null) ? trim($row[0]) : null,
                'instrument' => self::instrument($row[1] ?? null),
            ])->all();
    }

    /** @return list<array{instrument: string|null, force: mixed}> */
    public function fiplanInstrumentsWithForces(): array
    {
        return $this->rows('E2:T', [0 => 'forca', 15 => self::FiplanInstrumentHeader])
            ->map(static fn (array $row): array => [
                'force' => $row[0] ?? null,
                'instrument' => self::instrument($row[15] ?? null),
            ])->all();
    }

    private static function instrument(mixed $value): ?string
    {
        return is_string($value) || is_int($value) ? (string) $value : null;
    }

    /**
     * @param  array<int,string>  $headers
     * @return Collection<int,array>
     */
    private function rows(string $range, array $headers): Collection
    {
        $spreadsheetId = trim($this->spreadsheetId());
        $sheetName = $this->sheetName();

        if ($spreadsheetId === '' || trim($sheetName) === '') {
            throw new TechnicalNotebookUnavailableException;
        }

        $quotedSheetName = "'".str_replace("'", "''", $sheetName)."'";

        try {
            $rows = $this->readRows($spreadsheetId, $quotedSheetName, $range);
        } catch (Throwable $exception) {
            if (
                $exception instanceof ConnectException
                || ($exception instanceof GoogleServiceException && in_array($exception->getCode(), [404, 503, 504], true))
            ) {
                throw new TechnicalNotebookUnavailableException(previous: $exception);
            }

            throw new GoogleSheetReadException(previous: $exception, spreadsheetId: $spreadsheetId);
        }

        foreach ($headers as $column => $expected) {
            $header = $rows->first()[$column] ?? null;
            if (! is_string($header) || $this->normalize($header) !== $expected) {
                throw new GoogleSheetReadException(
                    message: match ($expected) {
                        'etapa' => 'A coluna ETAPA é obrigatória no Caderno Técnico.',
                        'etapa pleito' => 'A coluna ETAPA PLEITO é obrigatória no Caderno Técnico.',
                        'valor estimado' => 'A coluna VALOR ESTIMADO é obrigatória no Caderno Técnico.',
                        'contrato' => 'A coluna CONTRATO é obrigatória no Caderno Técnico.',
                        'forca' => 'A coluna FORÇA é obrigatória no Caderno Técnico.',
                        default => 'A coluna INSTRUMENTO FIPLAN é obrigatória no Caderno Técnico.',
                    },
                    spreadsheetId: $spreadsheetId,
                );
            }
        }

        return $rows->skip(1)->values();
    }

    /** @return list<array{instrument:?string, force:mixed, stage:mixed}> */
    public function fiplanInstrumentsWithStages(): array
    {
        return $this->rows('B2:T', [0 => 'etapa', 3 => 'forca', 18 => self::FiplanInstrumentHeader])
            ->map(static fn (array $row): array => ['stage' => $row[0] ?? null, 'force' => $row[3] ?? null, 'instrument' => self::instrument($row[18] ?? null)])->all();
    }
}
