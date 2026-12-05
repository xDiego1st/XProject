<?php

declare(strict_types=1);

namespace App\Extensions\ImportExport\Services;

use App\Extensions\ImportExport\Adapters\AbstractImportAdapter;
use App\Extensions\ImportExport\Adapters\UserImportAdapter;
use App\Platform\Contracts\ImportAdapterContract;
use InvalidArgumentException;

class ImportAdapterRegistry
{
    /**
     * @var array<string, ImportAdapterContract|class-string<ImportAdapterContract>>
     */
    private array $adapters = [];

    /**
     * @param  array<string, ImportAdapterContract|class-string<ImportAdapterContract>>  $adapters
     */
    public function __construct(array $adapters = [])
    {
        $configured = $adapters !== [] ? $adapters : [
            'users' => UserImportAdapter::class,
        ];

        foreach ($configured as $key => $adapter) {
            if (is_string($key) && $key !== '') {
                $this->register($key, $adapter);
            }
        }
    }

    /**
     * @param  ImportAdapterContract|class-string<ImportAdapterContract>  $adapter
     */
    public function register(string $key, ImportAdapterContract|string $adapter): void
    {
        $this->adapters[$key] = $adapter;
    }

    public function has(string $key): bool
    {
        $entry = $this->adapters[$key] ?? null;
        if ($entry === null) {
            return false;
        }

        return is_object($entry) || (is_string($entry) && class_exists($entry));
    }

    public function resolve(string $key): AbstractImportAdapter
    {
        if (! $this->has($key)) {
            throw new InvalidArgumentException("Import adapter '{$key}' tidak terdaftar.");
        }

        $entry = $this->adapters[$key];
        $instance = is_object($entry) ? $entry : app($entry);

        if (! $instance instanceof AbstractImportAdapter) {
            throw new InvalidArgumentException("Import adapter '{$key}' harus mewarisi AbstractImportAdapter.");
        }

        return $instance;
    }

    /**
     * @return array<int, string>
     */
    public function registeredKeys(): array
    {
        return array_keys($this->adapters);
    }
}
