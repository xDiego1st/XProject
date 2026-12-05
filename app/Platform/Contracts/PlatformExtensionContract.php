<?php

declare(strict_types=1);

namespace App\Platform\Contracts;

interface PlatformExtensionContract
{
    public function key(): string;

    public function isEnabled(): bool;

    /**
     * @return array<int, string|array<string, mixed>>
     */
    public function permissions(): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function sidebarItems(): array;

    public function registerFileManifests(RegisteredFileManifestRegistry $registry): void;

    public function boot(): void;
}
