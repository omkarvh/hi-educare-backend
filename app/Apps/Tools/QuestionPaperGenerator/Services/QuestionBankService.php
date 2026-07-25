<?php

declare(strict_types=1);

namespace App\Apps\Tools\QuestionPaperGenerator\Services;

use App\Apps\Tools\QuestionPaperGenerator\Models\QpQuestion;
use App\Apps\Tools\QuestionPaperGenerator\Models\QpOption;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class QuestionBankService
{
    /**
     * Get paginated, filtered question list for DataTables.
     *
     * @param array<string, mixed> $filters
     */
    public function getFilteredQuestions(array $filters): LengthAwarePaginator
    {
        $query = QpQuestion::with(['subject', 'schoolClass', 'options'])
            ->active();

        if (!empty($filters['class_id'])) {
            $query->forClass((int) $filters['class_id']);
        }
        if (!empty($filters['subject_id'])) {
            $query->forSubject((int) $filters['subject_id']);
        }
        if (!empty($filters['question_type'])) {
            $query->ofType($filters['question_type']);
        }
        if (!empty($filters['difficulty'])) {
            $query->ofDifficulty($filters['difficulty']);
        }
        if (!empty($filters['chapter'])) {
            $query->forChapter($filters['chapter']);
        }
        if (!empty($filters['bloom_level'])) {
            $query->where('bloom_level', $filters['bloom_level']);
        }
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('question_text_en', 'LIKE', "%{$search}%")
                  ->orWhere('chapter', 'LIKE', "%{$search}%");
            });
        }

        return $query->orderBy('created_at', 'desc')
            ->paginate((int) ($filters['per_page'] ?? 25));
    }

    /**
     * Create a question with its options.
     *
     * @param array<string, mixed>       $data
     * @param array<int, array<string, mixed>> $options
     */
    public function createQuestion(array $data, array $options = []): QpQuestion
    {
        return DB::transaction(function () use ($data, $options) {
            $question = QpQuestion::create($data);

            if (!empty($options)) {
                $this->syncOptions($question, $options);
            }

            return $question->load('options');
        });
    }

    /**
     * Update a question and its options.
     *
     * @param QpQuestion                 $question
     * @param array<string, mixed>       $data
     * @param array<int, array<string, mixed>> $options
     */
    public function updateQuestion(QpQuestion $question, array $data, array $options = []): QpQuestion
    {
        return DB::transaction(function () use ($question, $data, $options) {
            $question->update($data);

            if ($question->hasOptions()) {
                $question->options()->delete();
                $this->syncOptions($question, $options);
            }

            return $question->fresh(['options']);
        });
    }

    /**
     * Soft-deactivate a question (set is_active = false).
     */
    public function deactivateQuestion(QpQuestion $question): bool
    {
        return $question->update(['is_active' => false]);
    }

    /**
     * Hard-delete a question and its options (cascade).
     */
    public function deleteQuestion(QpQuestion $question): bool
    {
        return (bool) $question->delete();
    }

    /**
     * Get distinct chapters for a class+subject combo.
     *
     * @return Collection<int, string>
     */
    public function getChapters(int $classId, int $subjectId): Collection
    {
        return QpQuestion::where('class_id', $classId)
            ->where('subject_id', $subjectId)
            ->whereNotNull('chapter')
            ->distinct()
            ->pluck('chapter')
            ->sort()
            ->values();
    }

    /**
     * Get question counts grouped by type for a given class+subject.
     *
     * @return Collection<string, int>
     */
    public function getQuestionCountsByType(int $classId, int $subjectId): Collection
    {
        return QpQuestion::active()
            ->where('class_id', $classId)
            ->where('subject_id', $subjectId)
            ->selectRaw('question_type, COUNT(*) as count')
            ->groupBy('question_type')
            ->pluck('count', 'question_type');
    }

    /**
     * Sync options for a question.
     *
     * @param QpQuestion                       $question
     * @param array<int, array<string, mixed>> $options
     */
    private function syncOptions(QpQuestion $question, array $options): void
    {
        foreach ($options as $index => $opt) {
            QpOption::create([
                'question_id'    => $question->id,
                'option_key'     => $opt['option_key'] ?? chr(65 + $index), // A, B, C, D...
                'option_text_en' => $opt['option_text_en'] ?? null,
                'option_text_hi' => $opt['option_text_hi'] ?? null,
                'is_correct'     => (bool) ($opt['is_correct'] ?? false),
                'sort_order'     => $index,
            ]);
        }
    }
}
