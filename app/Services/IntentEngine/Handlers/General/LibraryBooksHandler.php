<?php

declare(strict_types=1);

namespace App\Services\IntentEngine\Handlers\General;

use App\Models\LibraryBook;
use App\Models\User;
use App\Services\IntentEngine\Contracts\AbstractIntentHandler;
use App\Services\IntentEngine\ExtractedParams;

class LibraryBooksHandler extends AbstractIntentHandler
{
    public function name(): string
    {
        return 'general.library_books';
    }

    public function description(): string
    {
        return 'Search for library books and check availability';
    }

    public function domain(): string
    {
        return 'library';
    }

    public function keywords(): array
    {
        return ['book', 'books', 'library', 'author', 'publisher'];
    }

    public function priority(): int
    {
        return 40;
    }

    public function execute(ExtractedParams $params, User $user, int $schoolId, string $portal): array
    {
        // Try to find a search term from the message if possible
        // This is a naive extraction since books aren't extracted by ParameterExtractor yet.
        $query = LibraryBook::where('school_id', $schoolId);
        
        $searchTerm = null;
        $message = strtolower($params->rawMessage);
        
        // Strip common prefixes
        $prefixes = ['search for book', 'find book', 'book', 'library book', 'author'];
        foreach ($prefixes as $prefix) {
            if (str_starts_with($message, $prefix)) {
                $searchTerm = trim(substr($message, strlen($prefix)));
                break;
            }
        }
        
        if (empty($searchTerm)) {
            // If they just said "books", show recent additions
            $query->orderBy('created_at', 'desc');
            $title = 'Recently Added Books';
        } else {
            // Search by title or author
            $query->where(function ($q) use ($searchTerm) {
                $q->where('title', 'like', "%{$searchTerm}%")
                  ->orWhere('author', 'like', "%{$searchTerm}%")
                  ->orWhere('subject', 'like', "%{$searchTerm}%");
            });
            $title = "Search Results for \"{$searchTerm}\"";
        }

        $books = $query->with('category')->limit(5)->get();

        if ($books->isEmpty()) {
            return ['error' => empty($searchTerm) 
                ? 'No books found in the library.' 
                : "Could not find any books matching \"{$searchTerm}\"."];
        }

        return [
            'title' => $title,
            'data'  => $books->map(function ($b) {
                return [
                    'title'     => $b->title,
                    'author'    => $b->author ?? 'Unknown Author',
                    'category'  => $b->category->name ?? 'General',
                    'available' => $b->available_quantity,
                    'total'     => $b->quantity,
                    'rack'      => $b->rack_number ?? 'N/A',
                ];
            })->toArray(),
        ];
    }

    public function formatResponse(array $data, ExtractedParams $params): string
    {
        if (isset($data['error'])) {
            return "📚 {$data['error']}";
        }

        $lines = ["📚 **{$data['title']}**\n"];
        
        $headers = ['Book Title', 'Author', 'Category', 'Available', 'Rack'];
        $rows = array_map(function ($b) {
            $statusEmoji = $b['available'] > 0 ? '🟢' : '🔴';
            
            return [
                "**{$b['title']}**",
                $b['author'],
                $b['category'],
                "{$statusEmoji} {$b['available']}/{$b['total']}",
                $b['rack'],
            ];
        }, $data['data']);

        $lines[] = $this->buildMarkdownTable($headers, $rows);

        return implode("\n", $lines);
    }
}
