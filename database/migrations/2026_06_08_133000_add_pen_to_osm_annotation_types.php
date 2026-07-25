<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Adds a 'pen' (freehand drawing) type to the osm_annotations enum so evaluators
 * can actually write/draw on a script, not just place typed shapes. Freehand
 * strokes are stored in `data.path` as percentage-coordinate path commands.
 */
return new class extends Migration
{
    private const WITH_PEN = "'tick','cross','underline','circle','text','highlight','stamp','pen'";
    private const WITHOUT_PEN = "'tick','cross','underline','circle','text','highlight','stamp'";

    public function up(): void
    {
        DB::statement("ALTER TABLE osm_annotations MODIFY COLUMN `type` ENUM(" . self::WITH_PEN . ")");
    }

    public function down(): void
    {
        // Drop any freehand strokes first so the narrowed enum stays valid.
        DB::table('osm_annotations')->where('type', 'pen')->delete();
        DB::statement("ALTER TABLE osm_annotations MODIFY COLUMN `type` ENUM(" . self::WITHOUT_PEN . ")");
    }
};
