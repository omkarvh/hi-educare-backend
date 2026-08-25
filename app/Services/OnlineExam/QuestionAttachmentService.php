<?php

declare(strict_types=1);

namespace App\Services\OnlineExam;

use App\Models\QuestionAttachment;
use App\Models\QuestionBank;
use App\Support\Media;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;

/**
 * Storing and removing question media.
 *
 * Every write goes through App\Support\Media so the public/private split and
 * the cloud-bucket switch stay a config concern. `question_attachments` is
 * registered as a private prefix, so what comes back is a signed, expiring URL.
 */
class QuestionAttachmentService
{
    /** Deliberately conservative — these are files a whole class will stream. */
    private const MAX_BYTES = [
        QuestionAttachment::KIND_IMAGE => 5 * 1024 * 1024,
        QuestionAttachment::KIND_AUDIO => 20 * 1024 * 1024,
        QuestionAttachment::KIND_VIDEO => 100 * 1024 * 1024,
        QuestionAttachment::KIND_PDF   => 20 * 1024 * 1024,
    ];

    public function store(QuestionBank $question, UploadedFile $file, ?string $caption = null): QuestionAttachment
    {
        $kind = QuestionAttachment::kindForMime($file->getMimeType());
        $max = self::MAX_BYTES[$kind] ?? self::MAX_BYTES[QuestionAttachment::KIND_PDF];

        if ($file->getSize() > $max) {
            throw new InvalidArgumentException(sprintf(
                'This %s is %s; the limit is %s.',
                $kind,
                $this->humanBytes((int) $file->getSize()),
                $this->humanBytes($max)
            ));
        }

        $path = Media::store($file, 'question_attachments');

        return $question->attachments()->create([
            'school_id'     => $question->school_id,
            'kind'          => $kind,
            'path'          => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime'          => $file->getMimeType(),
            'size_bytes'    => (int) $file->getSize(),
            'caption'       => $caption,
            'position'      => (int) $question->attachments()->max('position') + 1,
        ]);
    }

    /**
     * Delete one attachment. The model's deleting hook removes the file, so
     * this never leaves an orphan behind.
     */
    public function delete(QuestionAttachment $attachment): void
    {
        $attachment->delete();
    }

    /**
     * Remove every attachment on a question — called when the question itself
     * is deleted, since a soft-deleted question would otherwise keep its files
     * alive indefinitely.
     */
    public function purgeFor(QuestionBank $question): void
    {
        $question->attachments()->get()->each->delete();
    }

    /**
     * Copy a question's media onto a clone. Files are duplicated rather than
     * shared: two questions pointing at one path means deleting either takes
     * the file out from under the other.
     */
    public function copyTo(QuestionBank $source, QuestionBank $target): void
    {
        foreach ($source->attachments as $attachment) {
            $copiedPath = Media::copy($attachment->path, 'question_attachments');

            if ($copiedPath === null) {
                continue;
            }

            $target->attachments()->create([
                'school_id'     => $target->school_id,
                'kind'          => $attachment->kind,
                'path'          => $copiedPath,
                'original_name' => $attachment->original_name,
                'mime'          => $attachment->mime,
                'size_bytes'    => $attachment->size_bytes,
                'caption'       => $attachment->caption,
                'position'      => $attachment->position,
            ]);
        }
    }

    private function humanBytes(int $bytes): string
    {
        return $bytes >= 1048576
            ? round($bytes / 1048576, 1) . ' MB'
            : round($bytes / 1024) . ' KB';
    }
}
