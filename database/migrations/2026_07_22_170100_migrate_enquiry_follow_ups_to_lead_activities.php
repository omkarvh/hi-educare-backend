<?php

use App\Models\AdmissionEnquiry;
use App\Models\Lead\LeadActivity;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lead Management (Phase 1) — fold existing `enquiry_follow_ups` rows into the
 * unified `lead_activities` timeline as `type=follow_up`. Non-destructive: the
 * source table is left intact (the legacy front-office modal still writes to it,
 * and now also mirror-writes a LeadActivity — see AdmissionEnquiryController).
 *
 * Idempotent via a marker in `meta->migrated_from_follow_up_id`.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('enquiry_follow_ups')) {
            return;
        }

        // Enquiries that still exist (avoid orphaned FKs).
        $validEnquiryIds = AdmissionEnquiry::withoutGlobalScopes()->pluck('id')->flip();

        DB::table('enquiry_follow_ups')->orderBy('id')->chunk(500, function ($rows) use ($validEnquiryIds) {
            foreach ($rows as $row) {
                if (!isset($validEnquiryIds[$row->admission_enquiry_id])) {
                    continue;
                }

                $alreadyMigrated = LeadActivity::withoutGlobalScopes()
                    ->where('admission_enquiry_id', $row->admission_enquiry_id)
                    ->where('type', 'follow_up')
                    ->where('meta->migrated_from_follow_up_id', $row->id)
                    ->exists();

                if ($alreadyMigrated) {
                    continue;
                }

                LeadActivity::withoutGlobalScopes()->create([
                    'school_id'            => $row->school_id,
                    'admission_enquiry_id' => $row->admission_enquiry_id,
                    'user_id'              => $row->created_by,
                    'type'                 => 'follow_up',
                    'body'                 => $row->notes,
                    'outcome'              => $row->response,
                    'due_at'               => $row->next_follow_up_date,
                    'completed_at'         => $row->follow_up_date,
                    'meta'                 => ['migrated_from_follow_up_id' => $row->id],
                    'created_at'           => $row->created_at,
                    'updated_at'           => $row->updated_at,
                ]);
            }
        });
    }

    public function down(): void
    {
        // Remove only the rows this migration created.
        LeadActivity::withoutGlobalScopes()
            ->where('type', 'follow_up')
            ->whereNotNull('meta->migrated_from_follow_up_id')
            ->delete();
    }
};
