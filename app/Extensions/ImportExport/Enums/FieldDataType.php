<?php

declare(strict_types=1);

namespace App\Extensions\ImportExport\Enums;

enum FieldDataType: string
{
    case String = 'string';
    case Text = 'text';
    case Identifier = 'identifier';
    case Phone = 'phone';
    case Email = 'email';
    case Integer = 'integer';
    case Decimal = 'decimal';
    case Boolean = 'boolean';
    case Date = 'date';
    case Enum = 'enum';
    case Relation = 'relation';
    case Secret = 'secret';
}
