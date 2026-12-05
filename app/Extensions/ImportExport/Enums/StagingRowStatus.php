<?php

declare(strict_types=1);

namespace App\Extensions\ImportExport\Enums;

enum StagingRowStatus: string
{
    case Pending = 'pending';
    case Valid = 'valid';
    case Warning = 'warning';
    case Error = 'error';
    case DuplicateFile = 'duplicate_file';
    case DuplicateDb = 'duplicate_db';
    case Conflict = 'conflict';
    case Imported = 'imported';
    case Failed = 'failed';
    case Skipped = 'skipped';
}
