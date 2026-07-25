<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use Illuminate\Database\Migrations\Migration;

/**
 * Shortens the school-side PTM sidebar group label so it no longer truncates
 * ("Parent Meetings (PTM)" → "PTM Meetings"). Renames the existing palette row;
 * child items attach by ID so the menu structure is unaffected. Idempotent.
 */
return new class extends Migration
{
    private string $old = 'Parent Meetings (PTM)';
    private string $new = 'PTM Meetings';

    public function up(): void
    {
        MasterMenuItem::where('name', $this->old)->whereNull('route')->update(['name' => $this->new]);
    }

    public function down(): void
    {
        MasterMenuItem::where('name', $this->new)->whereNull('route')->update(['name' => $this->old]);
    }
};
