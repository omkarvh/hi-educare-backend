<?php

declare(strict_types=1);

use App\Models\Certificate;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ID Card module, step 1 — split "what kind of document is this?" out of `type`.
 *
 * `type` answers WHO the template is for (student / staff / marksheet / receipt);
 * it has never answered WHAT it is, so a student ID card and a student transfer
 * certificate are both `student` and no page can list only one of them. The new
 * `category` column carries that second axis (id_card | staff_id_card |
 * certificate | marksheet | fee_receipt).
 *
 * Backfill leans on the strongest available signal first: the gallery template
 * it was created from, then the physical card size, then the name.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->string('category', 20)->nullable()->after('type')->index();
        });

        DB::table('certificates')->orderBy('id')->chunkById(200, function ($rows) {
            foreach ($rows as $row) {
                $readyCategory = $row->ready_template_id
                    ? DB::table('ready_templates')->where('id', $row->ready_template_id)->value('category')
                    : null;

                DB::table('certificates')->where('id', $row->id)->update([
                    'category' => Certificate::deriveCategory(
                        $row->type,
                        $row->name,
                        $row->card_width_mm,
                        $row->card_height_mm,
                        is_string($readyCategory) ? $readyCategory : null
                    ),
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->dropIndex(['category']);
            $table->dropColumn('category');
        });
    }
};
