<?php

namespace App\Imports;

use App\Classes\ImportDefinition;

class ImportRegistry
{
    public static function resolve(string $type): ImportDefinition
    {
        return match ($type) {
            'petugas' => new PetugasImport,
            'legacy_customer' => new LegacyCustomerImport,
            default => abort(404),
        };
    }
}
