<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\Enum;

enum CodeExceptionEnum: int
{
    case CLAIM_STAGE_COLUMN_NOT_FOUND = 2001;
    case TECHNICAL_NOTEBOOK_UNAVAILABLE = 2002;
    case BUILD_INAUGURATION_COLUMNS_NOT_FOUND = 2003;
}
