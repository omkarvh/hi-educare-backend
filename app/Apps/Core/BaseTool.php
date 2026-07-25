<?php

declare(strict_types=1);

namespace App\Apps\Core;

/**
 * BaseTool — Abstract contract for every Apps Center tool.
 *
 * Every tool class extends this to register itself in the Apps Center.
 * Tools only READ core system tables — they never write to them.
 * Tool-specific data lives in apps_* prefixed tables only.
 */
abstract class BaseTool
{
    /**
     * Unique machine key for this tool (e.g., 'question_paper_generator').
     */
    abstract public function key(): string;

    /**
     * Human-readable tool name.
     */
    abstract public function name(): string;

    /**
     * One-line description shown on the gallery card.
     */
    abstract public function description(): string;

    /**
     * Font Awesome icon class (e.g., 'fas fa-file-alt').
     */
    abstract public function icon(): string;

    /**
     * Named route to the tool's landing page.
     */
    abstract public function route(): string;

    /**
     * Roles that can access this tool.
     *
     * @return array<int, string>
     */
    abstract public function roles(): array;

    /**
     * Category key from config('apps.categories').
     */
    abstract public function category(): string;

    /**
     * Tool version string.
     */
    public function version(): string
    {
        return '1.0.0';
    }

    /**
     * Convert tool metadata to an array for seeding or API response.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'key'         => $this->key(),
            'name'        => $this->name(),
            'description' => $this->description(),
            'icon'        => $this->icon(),
            'route'       => $this->route(),
            'roles_json'  => $this->roles(),
            'category'    => $this->category(),
        ];
    }
}
