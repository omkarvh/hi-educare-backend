<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Private media — the "storage/app/private" side of the split
    |--------------------------------------------------------------------------
    |
    | Historically every uploaded file was written to the PUBLIC disk
    | (storage/app/public, symlinked to /public/storage) and served by a
    | permanent, unauthenticated URL. That is fine for logos, gallery images
    | and school-website assets — but it silently exposes student/staff PII
    | (documents, marksheets, admission papers, homework submissions) to
    | anyone who can guess or is handed the link.
    |
    | This map is the single source of truth for which content is PRIVATE.
    | Any stored path whose FIRST folder segment is listed below is:
    |   - written to the switchable `media_private` disk
    |     (storage/app/private locally, the bucket's `private/` prefix on cloud),
    |     which is NOT web-reachable, and
    |   - served only through a short-lived signed URL
    |     (App\Support\Media::url() returns a temporary link automatically —
    |      a presigned S3 URL on cloud, a signed `media.private` route locally).
    |
    | Everything not listed here stays PUBLIC and behaves exactly as before, so
    | this file is the only place to tune the public/private boundary.
    |
    | NOTE: photos (student/parent/staff) are intentionally left PUBLIC for now —
    | they render through existence-checked accessors and 100+ view sites, so
    | flipping them needs those accessors routed through the Media seam first.
    | Add their prefixes here once that is done.
    */

    // Minutes a signed/presigned private URL stays valid.
    'private_ttl' => (int) env('MEDIA_PRIVATE_TTL', 30),

    // First-segment folder prefixes whose contents are private.
    'private_prefixes' => [
        'student_documents',
        'staff_documents',
        'staff_employment_events',
        'homework_submissions',
        // Question attachments are exam content: a permanent public URL to a
        // listening clip or a diagram is a leaked paper, and the link would
        // survive being shared long after the exam window closed.
        'question_attachments',
        'uploaded_marksheets',
        'admission_documents',
        'chat_attachments',
    ],

];
