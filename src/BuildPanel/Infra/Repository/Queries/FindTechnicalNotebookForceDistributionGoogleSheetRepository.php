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

class FindTechnicalNotebookForceDistributionGoogleSheetRepository
{
    use NormalizesGoogleSheetText;
    use ReadsTechnicalNotebookGoogleSheet;

    private const string FiplanInstrumentHeader = 'instrumento fiplan';

    /** @return list<array{force:?string,stage:?string,estimatedAmount:mixed,instrument:?string}> */
    public function forceDistributionRecords(): array
    {
        return $this->rows('E2:T', [
            0 => 'forca', 4 => 'valor estimado', 12 => 'etapa pleito', 15 => self::FiplanInstrumentHeader,
        ])->map(static fn (array $row): array => [
            'force' => is_string($row[0] ?? null) ? $row[0] : null,
            'estimatedAmount' => $row[4] ?? null,
            'stage' => is_string($row[12] ?? null) ? $row[12] : null,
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
                        'etapa pleito' => 'A coluna ETAPA PLEITO é obrigatória no Caderno Técnico.',
                        'valor estimado' => 'A coluna VALOR ESTIMADO é obrigatória no Caderno Técnico.',
                        'forca' => 'A coluna FORÇA é obrigatória no Caderno Técnico.',
                        default => 'A coluna INSTRUMENTO FIPLAN é obrigatória no Caderno Técnico.',
                    },
                    spreadsheetId: $spreadsheetId,
                );
            }
        }

        return $rows->skip(1)->values();
    }
}
