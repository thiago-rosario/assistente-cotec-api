<?php

declare(strict_types=1);

namespace App\BuildPanel\Infra\Repository\Queries;

use App\BuildPanel\Application\Exception\ClaimStageColumnNotFoundException;
use App\BuildPanel\Application\Exception\TechnicalNotebookUnavailableException;
use App\BuildPanel\Application\Interfaces\Mapper\TechnicalNotebookSheetMapperInterface;
use App\BuildPanel\Infra\Trait\NormalizesGoogleSheetText;
use App\BuildPanel\Infra\Trait\ReadsTechnicalNotebookGoogleSheet;
use App\Core\Exception\GoogleSheetReadException;
use Google\Service\Exception as GoogleServiceException;
use GuzzleHttp\Exception\ConnectException;
use Throwable;

class FindTechnicalNotebookClaimStagesGoogleSheetRepository
{
    use NormalizesGoogleSheetText;
    use ReadsTechnicalNotebookGoogleSheet;

    private const string ClaimStageRange = 'Q2:Q';

    private const string ClaimStageHeader = 'etapa pleito';

    public function __construct(
        private readonly TechnicalNotebookSheetMapperInterface $mapper,
    ) {}

    /**
     * @return list<string|null>
     */
    public function claimStages(): array
    {
        $spreadsheetId = trim($this->spreadsheetId());
        $sheetName = $this->sheetName();

        if ($spreadsheetId === '' || trim($sheetName) === '') {
            throw new TechnicalNotebookUnavailableException;
        }

        $quotedSheetName = "'".str_replace("'", "''", $sheetName)."'";

        try {
            $rows = $this->readRows($spreadsheetId, $quotedSheetName, self::ClaimStageRange);
        } catch (Throwable $exception) {
            if (
                $exception instanceof ConnectException
                || ($exception instanceof GoogleServiceException && in_array($exception->getCode(), [404, 503, 504], true))
            ) {
                throw new TechnicalNotebookUnavailableException(previous: $exception);
            }

            throw new GoogleSheetReadException(previous: $exception, spreadsheetId: $spreadsheetId);
        }

        $header = $rows->first()[0] ?? '';

        if ($this->normalize((string) $header) !== self::ClaimStageHeader) {
            throw new ClaimStageColumnNotFoundException;
        }

        return $rows
            ->skip(1)
            ->map(fn (array $row): ?string => $this->mapper->fromClaimStageCell($row[0] ?? null))
            ->values()
            ->all();
    }
}
