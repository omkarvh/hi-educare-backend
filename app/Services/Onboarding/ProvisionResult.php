<?php

namespace App\Services\Onboarding;

/**
 * Per-scope outcome of applying an onboarding template to a school.
 * Tracks created vs skipped (already-existing) counts so callers — the wizard
 * and the SuperAdmin create flow — can show "X created, Y already existed".
 */
class ProvisionResult
{
    /** @var array<string,array{created:int,skipped:int}> */
    private array $scopes = [];

    /** @var array<int,string> human-readable notes (e.g. deferred scopes) */
    private array $notes = [];

    public function add(string $scope, int $created, int $skipped = 0): void
    {
        $this->scopes[$scope] ??= ['created' => 0, 'skipped' => 0];
        $this->scopes[$scope]['created'] += $created;
        $this->scopes[$scope]['skipped'] += $skipped;
    }

    public function note(string $message): void
    {
        $this->notes[] = $message;
    }

    public function created(string $scope): int
    {
        return $this->scopes[$scope]['created'] ?? 0;
    }

    public function totalCreated(): int
    {
        return array_sum(array_column($this->scopes, 'created'));
    }

    /** @return array{scopes:array<string,array{created:int,skipped:int}>,notes:array<int,string>} */
    public function toArray(): array
    {
        return ['scopes' => $this->scopes, 'notes' => $this->notes];
    }
}
