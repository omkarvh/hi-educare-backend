<?php

namespace App\Http\Controllers\School\Library;

use App\Http\Controllers\Controller;
use App\Models\LibraryBook;
use App\Models\LibraryIssue;
use App\Models\BookCategory;
use App\Models\SchoolClass;
use App\Models\LibraryBookRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;

class LibraryBookController extends Controller
{
    // =========================================================================
    // LIBRARY DASHBOARD
    // =========================================================================

    public function dashboard()
    {
        $schoolId = Auth::user()->school_id;

        $totalBooks     = LibraryBook::where('school_id', $schoolId)->sum('quantity');
        $totalTitles    = LibraryBook::where('school_id', $schoolId)->count();
        $totalIssued    = LibraryIssue::where('school_id', $schoolId)->where('status', 'issued')->count();
        $totalOverdue   = LibraryIssue::where('school_id', $schoolId)->where('status', 'issued')->where('due_date', '<', today())->count();
        $totalAvailable = LibraryBook::where('school_id', $schoolId)->sum('available_quantity');
        $totalCategories = BookCategory::where('school_id', $schoolId)->count();

        // Popular books (most issued all-time)
        $popularBooks = LibraryBook::where('school_id', $schoolId)
            ->withCount('issues')
            ->orderByDesc('issues_count')
            ->limit(5)
            ->get();

        // Recent issues
        $recentIssues = LibraryIssue::with(['book', 'member.user'])
            ->where('school_id', $schoolId)
            ->latest()
            ->limit(8)
            ->get();

        // Overdue books
        $overdueIssues = LibraryIssue::with(['book', 'member.user'])
            ->where('school_id', $schoolId)
            ->where('status', 'issued')
            ->where('due_date', '<', today())
            ->orderBy('due_date')
            ->limit(10)
            ->get();

        // Category distribution for chart
        $categoryDistribution = BookCategory::where('school_id', $schoolId)
            ->withCount('books')
            ->orderByDesc('books_count')
            ->limit(8)
            ->get();

        // Pending Book Requests
        $pendingRequests = LibraryBookRequest::with(['book', 'member.user'])
            ->where('school_id', $schoolId)
            ->where('status', 'pending')
            ->latest()
            ->get();

        // New Acquisitions (this month)
        $newAcquisitions = LibraryBook::where('school_id', $schoolId)
            ->whereMonth('created_at', date('m'))
            ->whereYear('created_at', date('Y'))
            ->count();

        // Recent Books for Catalog
        $recentBooks = LibraryBook::with('category')
            ->where('school_id', $schoolId)
            ->latest()
            ->limit(10)
            ->get();

        // Recent Returns
        $recentReturns = LibraryIssue::with(['book', 'member.user'])
            ->where('school_id', $schoolId)
            ->where('status', 'returned')
            ->latest('return_date')
            ->limit(5)
            ->get();

        // Circulation Data (last 7 days of issues)
        $circulationDataRaw = LibraryIssue::where('school_id', $schoolId)
            ->where('issue_date', '>=', now()->subDays(6)->startOfDay())
            ->select(DB::raw('DATE(issue_date) as date'), DB::raw('count(*) as count'))
            ->groupBy('date')
            ->orderBy('date')
            ->get();
        
        $circulationData = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i)->format('Y-m-d');
            $dayName = now()->subDays($i)->format('D'); // Mon, Tue, etc.
            $count = $circulationDataRaw->firstWhere('date', $date)->count ?? 0;
            $circulationData[] = [
                'day' => strtoupper(substr($dayName, 0, 3)),
                'count' => $count
            ];
        }

        return view('school.library.dashboard', compact(
            'totalBooks', 'totalTitles', 'totalIssued', 'totalOverdue',
            'totalAvailable', 'totalCategories', 'popularBooks',
            'recentIssues', 'overdueIssues', 'categoryDistribution', 'pendingRequests',
            'newAcquisitions', 'recentBooks', 'recentReturns', 'circulationData'
        ));
    }

    // =========================================================================
    // BOOK INDEX (DataTables)
    // =========================================================================

    public function index()
    {
        return view('school.library.books.index');
    }

    public function getData()
    {
        $books = LibraryBook::with('category')
            ->where('school_id', Auth::user()->school_id);

        return DataTables::of($books)
            ->addIndexColumn() // DT_RowIndex — the "#" counter column.
            ->addColumn('cover', function ($book) {
                return '<img src="' . e($book->cover_url) . '" class="lib-cover" alt="">';
            })
            ->addColumn('category_name', function ($book) {
                return $book->category
                    ? '<span class="tpl-chip is-indigo">' . e($book->category->name) . '</span>'
                    : '<span class="text-muted">—</span>';
            })
            ->editColumn('available_quantity', function ($book) {
                // Colour the stock level: healthy / running low / all issued out.
                $pct = $book->availability_percent;
                $tone = $pct >= 50 ? 'is-green' : ($pct > 0 ? 'is-amber' : 'is-red');

                return '<span class="tpl-chip ' . $tone . '">' . $book->available_quantity . '</span>';
            })
            ->addColumn('availability', function ($book) {
                $pct = $book->availability_percent;
                $color = $pct >= 50 ? 'success' : ($pct > 0 ? 'warning' : 'danger');
                return '<span class="badge badge-' . $color . '">' . $book->available_quantity . '/' . $book->quantity . '</span>';
            })
            ->addColumn('actions', function ($book) {
                $showUrl = route('school.library.books.show', $book);
                $editUrl = route('school.library.books.edit', $book);
                $deleteUrl = route('school.library.books.destroy', $book);
                $csrf = csrf_field();
                $method = method_field('DELETE');

                return '
                    <a href="' . $showUrl . '" class="tpl-icon-btn" title="View book"><i class="fas fa-eye"></i></a>
                    <a href="' . $editUrl . '" class="tpl-icon-btn" title="Edit book"><i class="fas fa-pen"></i></a>
                    <form action="' . $deleteUrl . '" method="POST" class="d-inline m-0" onsubmit="return confirm(\'Are you sure you want to delete this book?\');">
                        ' . $csrf . '
                        ' . $method . '
                        <button type="submit" class="tpl-icon-btn is-danger" title="Delete book"><i class="fas fa-trash"></i></button>
                    </form>
                ';
            })
            ->rawColumns(['cover', 'category_name', 'available_quantity', 'availability', 'actions'])
            ->make(true);
    }

    // =========================================================================
    // BOOK SHOW (Detail Page)
    // =========================================================================

    public function show(LibraryBook $book)
    {
        $book->load(['category', 'issues' => function ($q) {
            $q->with('member.user')->latest()->limit(20);
        }]);

        $activeIssues = $book->issues->where('status', 'issued');
        $totalTimesIssued = $book->issues->count();

        return view('school.library.books.show', compact('book', 'activeIssues', 'totalTimesIssued'));
    }

    // =========================================================================
    // GOOGLE BOOKS API SEARCH
    // =========================================================================

    /**
     * Fetch book metadata from Google Books API, with Open Library fallback.
     * Endpoint: GET /school/library/books/fetch-isbn?q={isbn_or_title}
     */
    public function fetchFromGoogleBooks(Request $request)
    {
        $query = trim($request->input('q', ''));

        if (empty($query)) {
            return response()->json(['success' => false, 'message' => 'Search query is required.'], 422);
        }

        // Detect if query looks like an ISBN (10 or 13 digits)
        $cleanQuery = preg_replace('/[^0-9X]/', '', strtoupper($query));
        $isIsbn = strlen($cleanQuery) === 10 || strlen($cleanQuery) === 13;

        // Try Google Books first
        $googleResult = $this->fetchFromGoogle($query, $cleanQuery, $isIsbn);
        if ($googleResult !== null) {
            return $googleResult;
        }

        // Fallback: Open Library API (no rate limits, no key required)
        $openLibResult = $this->fetchFromOpenLibrary($query, $cleanQuery, $isIsbn);
        if ($openLibResult !== null) {
            return $openLibResult;
        }

        return response()->json(['success' => false, 'message' => 'No books found from any source for: ' . $query], 404);
    }

    /**
     * Try Google Books API. Returns JsonResponse on success, null on failure.
     */
    private function fetchFromGoogle(string $query, string $cleanQuery, bool $isIsbn): ?\Illuminate\Http\JsonResponse
    {
        try {
            $searchParam = $isIsbn ? 'isbn:' . $cleanQuery : $query;

            $params = [
                'q' => $searchParam,
                'maxResults' => $isIsbn ? 1 : 5,
                'printType' => 'books',
            ];

            // Use school's Google API key if configured
            $school = Auth::user()->school ?? null;
            $librarySettings = $school ? ($school->library_settings ?? []) : [];
            if (!empty($librarySettings['google_books_api_key'])) {
                $params['key'] = $librarySettings['google_books_api_key'];
            }

            $response = Http::withoutVerifying()
                ->timeout(10)
                ->get('https://www.googleapis.com/books/v1/volumes', $params);

            if ($response->status() === 429 || !$response->successful()) {
                Log::info('Google Books API unavailable (HTTP ' . $response->status() . '), falling back to Open Library.');
                return null; // Signal to try fallback
            }

            $data = $response->json();
            if (($data['totalItems'] ?? 0) === 0) {
                return null; // No results, try fallback
            }

            $results = [];
            foreach ($data['items'] ?? [] as $item) {
                $info = $item['volumeInfo'] ?? [];
                $identifiers = collect($info['industryIdentifiers'] ?? []);

                $isbn13 = $identifiers->firstWhere('type', 'ISBN_13')['identifier'] ?? null;
                $isbn10 = $identifiers->firstWhere('type', 'ISBN_10')['identifier'] ?? null;

                $results[] = [
                    'title'            => $info['title'] ?? '',
                    'subtitle'         => $info['subtitle'] ?? '',
                    'author'           => implode(', ', $info['authors'] ?? []),
                    'publisher'        => $info['publisher'] ?? '',
                    'isbn'             => $isbn13 ?? $isbn10 ?? '',
                    'description'      => $info['description'] ?? '',
                    'publication_year' => isset($info['publishedDate']) ? (int) substr($info['publishedDate'], 0, 4) : null,
                    'language'         => $info['language'] ?? '',
                    'page_count'       => $info['pageCount'] ?? null,
                    'subject'          => implode(', ', $info['categories'] ?? []),
                    'cover_image_url'  => $info['imageLinks']['thumbnail'] ?? $info['imageLinks']['smallThumbnail'] ?? '',
                    'preview_link'     => $info['previewLink'] ?? '',
                    'source'           => 'Google Books',
                ];
            }

            return response()->json(['success' => true, 'count' => count($results), 'results' => $results]);
        } catch (\Exception $e) {
            Log::warning('Google Books API exception: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Fallback: Open Library API (free, no key, no rate limits).
     */
    private function fetchFromOpenLibrary(string $query, string $cleanQuery, bool $isIsbn): ?\Illuminate\Http\JsonResponse
    {
        try {
            if ($isIsbn) {
                // Direct ISBN lookup
                $response = Http::withoutVerifying()
                    ->timeout(10)
                    ->get('https://openlibrary.org/api/books', [
                        'bibkeys' => 'ISBN:' . $cleanQuery,
                        'format'  => 'json',
                        'jscmd'   => 'data',
                    ]);

                if (!$response->successful()) {
                    return null;
                }

                $data = $response->json();
                $key = 'ISBN:' . $cleanQuery;

                if (empty($data[$key])) {
                    return null;
                }

                $book = $data[$key];
                $results = [[
                    'title'            => $book['title'] ?? '',
                    'subtitle'         => $book['subtitle'] ?? '',
                    'author'           => implode(', ', array_column($book['authors'] ?? [], 'name')),
                    'publisher'        => implode(', ', array_column($book['publishers'] ?? [], 'name')),
                    'isbn'             => $cleanQuery,
                    'description'      => '',
                    'publication_year' => isset($book['publish_date']) ? (int) preg_replace('/\D/', '', substr($book['publish_date'], -4)) : null,
                    'language'         => '',
                    'page_count'       => $book['number_of_pages'] ?? null,
                    'subject'          => implode(', ', array_slice(array_column($book['subjects'] ?? [], 'name'), 0, 3)),
                    'cover_image_url'  => $book['cover']['medium'] ?? $book['cover']['small'] ?? '',
                    'preview_link'     => $book['url'] ?? '',
                    'source'           => 'Open Library',
                ]];

                return response()->json(['success' => true, 'count' => 1, 'results' => $results]);
            } else {
                // Title search
                $response = Http::withoutVerifying()
                    ->timeout(10)
                    ->get('https://openlibrary.org/search.json', [
                        'q'     => $query,
                        'limit' => 5,
                    ]);

                if (!$response->successful()) {
                    return null;
                }

                $data = $response->json();
                if (($data['numFound'] ?? 0) === 0) {
                    return null;
                }

                $results = [];
                foreach (array_slice($data['docs'] ?? [], 0, 5) as $doc) {
                    $isbn = $doc['isbn'][0] ?? '';
                    $coverId = $doc['cover_i'] ?? null;
                    $coverUrl = $coverId ? "https://covers.openlibrary.org/b/id/{$coverId}-M.jpg" : '';

                    $results[] = [
                        'title'            => $doc['title'] ?? '',
                        'subtitle'         => $doc['subtitle'] ?? '',
                        'author'           => implode(', ', $doc['author_name'] ?? []),
                        'publisher'        => implode(', ', array_slice($doc['publisher'] ?? [], 0, 1)),
                        'isbn'             => $isbn,
                        'description'      => '',
                        'publication_year' => $doc['first_publish_year'] ?? null,
                        'language'         => implode(', ', array_slice($doc['language'] ?? [], 0, 1)),
                        'page_count'       => $doc['number_of_pages_median'] ?? null,
                        'subject'          => implode(', ', array_slice($doc['subject'] ?? [], 0, 3)),
                        'cover_image_url'  => $coverUrl,
                        'preview_link'     => isset($doc['key']) ? 'https://openlibrary.org' . $doc['key'] : '',
                        'source'           => 'Open Library',
                    ];
                }

                return response()->json(['success' => true, 'count' => count($results), 'results' => $results]);
            }
        } catch (\Exception $e) {
            Log::warning('Open Library API exception: ' . $e->getMessage());
            return null;
        }
    }

    // =========================================================================
    // BULK UPLOAD
    // =========================================================================

    public function bulkUpload()
    {
        return view('school.library.books.bulk');
    }

    public function downloadTemplate()
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="library_books_template.csv"',
        ];

        $columns = [
            'title*',
            'category_name*',
            'class_name',
            'author',
            'publisher',
            'isbn',
            'quantity*',
            'rack_number',
            'language',
            'publication_year',
            'edition',
            'description',
            'page_count',
            'cover_image_url',
            'ebook_url',
            'book_type',
            'subject',
        ];

        $sampleRow = [
            'The Great Gatsby',
            'Fiction',
            'Grade 10',
            'F. Scott Fitzgerald',
            'Scribner',
            '9780743273565',
            '10',
            'A-1',
            'English',
            '1925',
            'Classic',
            'A story of wealth and love',
            '180',
            'https://example.com/cover.jpg',
            '',
            'physical',
            'Literature',
        ];

        $callback = function () use ($columns, $sampleRow) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            fputcsv($file, $sampleRow);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Process the uploaded CSV/Excel file for bulk book creation.
     */
    public function storeBulkUpload(Request $request)
    {
        $school = Auth::user()->school;

        $request->validate([
            'file' => 'required|file|mimes:csv,txt,xlsx,xls',
        ]);

        $uploadedFile = $request->file('file');
        $filePath = $uploadedFile->getRealPath();
        $fileExtension = $uploadedFile->getClientOriginalExtension();

        $errors = [];
        $successCount = 0;
        $totalRows = 0;

        try {
            $reader = IOFactory::createReader(ucfirst($fileExtension));
            if (strtolower($fileExtension) === 'csv') {
                $reader->setDelimiter(',');
            }

            $spreadsheet = $reader->load($filePath);
            $worksheet = $spreadsheet->getActiveSheet();
            $data = $worksheet->toArray(null, true, true, false);

            if (empty($data) || count($data) <= 1) {
                throw new \Exception("The uploaded file is empty or contains only headers.");
            }

            $rawHeadersFromExcel = array_shift($data);

            $headerMapping = [
                'title*' => 'title',
                'category_name*' => 'category_name',
                'class_name' => 'class_name',
                'author' => 'author',
                'publisher' => 'publisher',
                'isbn' => 'isbn',
                'quantity*' => 'quantity',
                'rack_number' => 'rack_number',
                'language' => 'language',
                'publication_year' => 'publication_year',
                'edition' => 'edition',
                'description' => 'description',
                'page_count' => 'page_count',
                'cover_image_url' => 'cover_image_url',
                'ebook_url' => 'ebook_url',
                'book_type' => 'book_type',
                'subject' => 'subject',
            ];

            $cleanedHeaders = [];
            foreach ($rawHeadersFromExcel as $rawHeader) {
                $trimmedHeader = trim($rawHeader);
                $cleanedHeaders[] = $headerMapping[$trimmedHeader] ?? Str::slug(Str::replace('*', '', $trimmedHeader), '_');
            }

            $collection = collect($data)->map(function ($row) use ($cleanedHeaders) {
                $rowData = [];
                foreach ($cleanedHeaders as $index => $header) {
                    $rowData[$header] = trim($row[$index] ?? '') ?: null;
                }
                return $rowData;
            });

            $totalRows = $collection->count();
            $categories = BookCategory::where('school_id', $school->id)->pluck('id', 'name')->toArray();
            $classes = SchoolClass::where('school_id', $school->id)->pluck('id', 'name')->toArray();

            foreach ($collection as $rowIndex => $row) {
                $lineNumber = $rowIndex + 2;

                if (empty(array_filter($row, fn($value) => $value !== null && $value !== ''))) {
                    $totalRows--;
                    continue;
                }

                $validator = Validator::make($row, [
                    'title' => 'required|string|max:255',
                    'category_name' => 'required|string',
                    'class_name' => 'nullable|string',
                    'author' => 'nullable|string|max:255',
                    'publisher' => 'nullable|string|max:255',
                    'isbn' => 'nullable|string|max:255',
                    'quantity' => 'required|integer|min:1',
                    'rack_number' => 'nullable|string|max:255',
                    'language' => 'nullable|string|max:50',
                    'publication_year' => 'nullable|integer|min:1000|max:' . (date('Y') + 1),
                    'edition' => 'nullable|string|max:50',
                    'description' => 'nullable|string',
                    'page_count' => 'nullable|integer|min:1',
                    'cover_image_url' => 'nullable|url|max:500',
                    'ebook_url' => 'nullable|url|max:500',
                    'book_type' => 'nullable|in:physical,ebook,both',
                    'subject' => 'nullable|string|max:255',
                ]);

                if (!$validator->fails()) {
                    $categoryId = $categories[$row['category_name']] ?? null;
                    if (!$categoryId) {
                        $validator->errors()->add('category_name', "Category '{$row['category_name']}' not found. Please create it first.");
                    } else {
                        $row['book_category_id'] = $categoryId;
                    }

                    if (!empty($row['class_name'])) {
                        $classId = $classes[$row['class_name']] ?? null;
                        if (!$classId) {
                            $validator->errors()->add('class_name', "Class '{$row['class_name']}' not found.");
                        } else {
                            $row['class_id'] = $classId;
                        }
                    }
                }

                if ($validator->fails()) {
                    $errors[] = "Line {$lineNumber}: " . implode(', ', $validator->errors()->all());
                    continue;
                }

                try {
                    $row['school_id'] = $school->id;
                    $row['available_quantity'] = $row['quantity'];
                    
                    // Auto-generate barcode if not present
                    if (empty($row['barcode'])) {
                        $row['barcode'] = $row['isbn'] ?? 'LB-' . strtoupper(Str::random(8));
                    }

                    $categoryName = $row['category_name'];
                    $className = $row['class_name'] ?? null;
                    
                    unset($row['category_name']);
                    unset($row['class_name']);

                    // Prevent duplicates by checking ISBN or Title+Author
                    $matchCriteria = [];
                    if (!empty($row['isbn'])) {
                        $matchCriteria = ['school_id' => $school->id, 'isbn' => $row['isbn']];
                    } else {
                        $matchCriteria = ['school_id' => $school->id, 'title' => $row['title'], 'author' => $row['author']];
                    }

                    LibraryBook::updateOrCreate($matchCriteria, $row);
                    $successCount++;
                } catch (\Exception $e) {
                    $errors[] = "Line {$lineNumber}: Database error - " . $e->getMessage();
                }
            }

            if (count($errors) > 0) {
                $errorMessage = "Bulk upload completed with errors. Success: {$successCount}, Failed: " . count($errors) . ". Details: " . implode(' | ', $errors);
                return redirect()->route('school.library.books.index')->with('error', $errorMessage);
            }

            return redirect()->route('school.library.books.index')->with('success', "Bulk upload successful! {$successCount} books added.");
        } catch (\Exception $e) {
            Log::error('Bulk book upload failed: ' . $e->getMessage());
            return back()->with('error', 'Critical Error: ' . $e->getMessage());
        }
    }

    // =========================================================================
    // CREATE / STORE
    // =========================================================================

    public function create()
    {
        $categories = BookCategory::where('school_id', Auth::user()->school_id)->orderBy('name')->get();
        $classes = SchoolClass::where('school_id', Auth::user()->school_id)->orderedByLevel()->get();
        return view('school.library.books.create', compact('categories', 'classes'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'book_category_id' => 'nullable|exists:book_categories,id',
            'class_id' => 'nullable|exists:school_classes,id',
            'author' => 'nullable|string|max:255',
            'publisher' => 'nullable|string|max:255',
            'isbn' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'publication_year' => 'nullable|integer|min:1000|max:' . (date('Y') + 1),
            'edition' => 'nullable|string|max:50',
            'language' => 'nullable|string|max:50',
            'page_count' => 'nullable|integer|min:1',
            'cover_image_url' => 'nullable|url|max:500',
            'ebook_url' => 'nullable|url|max:500',
            'book_type' => 'nullable|in:physical,ebook,both',
            'subject' => 'nullable|string|max:255',
            'quantity' => 'required|integer|min:1',
            'rack_number' => 'nullable|string|max:255',
            'cover_image' => 'nullable|image|max:2048',
        ]);

        $validated['available_quantity'] = $validated['quantity'];

        if ($request->hasFile('cover_image')) {
            $imageName = time() . '_' . Str::slug($request->title) . '.' . $request->cover_image->extension();
            $request->cover_image->move(public_path('uploads/books'), $imageName);
            $validated['cover_image'] = $imageName;
        }

        // Generate barcode from ISBN or auto-generate
        $validated['barcode'] = $validated['isbn'] ?? 'LB-' . strtoupper(Str::random(8));

        try {
            LibraryBook::create($validated);
            return redirect()->route('school.library.books.index')->with('success', 'Book added successfully.');
        } catch (\Exception $e) {
            Log::error('Book create failed: ' . $e->getMessage());
            return back()->with('error', 'Failed to add book. Please try again.');
        }
    }

    // =========================================================================
    // EDIT / UPDATE
    // =========================================================================

    public function edit(LibraryBook $book)
    {
        $categories = BookCategory::where('school_id', Auth::user()->school_id)->orderBy('name')->get();
        $classes = SchoolClass::where('school_id', Auth::user()->school_id)->orderedByLevel()->get();
        return view('school.library.books.edit', compact('book', 'categories', 'classes'));
    }

    public function update(Request $request, LibraryBook $book)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'book_category_id' => 'nullable|exists:book_categories,id',
            'class_id' => 'nullable|exists:school_classes,id',
            'author' => 'nullable|string|max:255',
            'publisher' => 'nullable|string|max:255',
            'isbn' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'publication_year' => 'nullable|integer|min:1000|max:' . (date('Y') + 1),
            'edition' => 'nullable|string|max:50',
            'language' => 'nullable|string|max:50',
            'page_count' => 'nullable|integer|min:1',
            'cover_image_url' => 'nullable|url|max:500',
            'ebook_url' => 'nullable|url|max:500',
            'book_type' => 'nullable|in:physical,ebook,both',
            'subject' => 'nullable|string|max:255',
            'quantity' => 'required|integer|min:1',
            'rack_number' => 'nullable|string|max:255',
            'cover_image' => 'nullable|image|max:2048',
        ]);

        if ($request->hasFile('cover_image')) {
            if ($book->cover_image && File::exists(public_path('uploads/books/' . $book->cover_image))) {
                File::delete(public_path('uploads/books/' . $book->cover_image));
            }
            $imageName = time() . '_' . Str::slug($request->title) . '.' . $request->cover_image->extension();
            $request->cover_image->move(public_path('uploads/books'), $imageName);
            $validated['cover_image'] = $imageName;
        }

        // Count how many copies are currently issued
        $issuedCount = LibraryIssue::where('library_book_id', $book->id)
            ->where('status', 'issued')
            ->count();

        if ($validated['quantity'] < $issuedCount) {
            return back()->with('error', "Cannot reduce quantity to {$validated['quantity']}. There are {$issuedCount} copies currently issued.");
        }

        $validated['available_quantity'] = $validated['quantity'] - $issuedCount;

        try {
            $book->update($validated);
            return redirect()->route('school.library.books.index')->with('success', 'Book updated successfully.');
        } catch (\Exception $e) {
            Log::error('Book update failed: ' . $e->getMessage());
            return back()->with('error', 'Failed to update book. Please try again.');
        }
    }

    // =========================================================================
    // DELETE
    // =========================================================================

    public function destroy(LibraryBook $book)
    {
        $activeIssues = DB::table('library_issues')
            ->where('library_book_id', $book->id)
            ->where('status', 'issued')
            ->count();

        if ($activeIssues > 0) {
            return back()->with('error', "Cannot delete \"{$book->title}\" — {$activeIssues} copy(ies) are currently issued. Return them first.");
        }

        try {
            if ($book->cover_image && File::exists(public_path('uploads/books/' . $book->cover_image))) {
                File::delete(public_path('uploads/books/' . $book->cover_image));
            }

            $deleted = DB::table('library_books')->where('id', $book->id)->delete();

            if ($deleted) {
                return back()->with('success', 'Book deleted successfully.');
            } else {
                return back()->with('error', 'Could not delete the book. Please try again.');
            }
        } catch (\Exception $e) {
            Log::error('Book delete failed: ' . $e->getMessage());
            return back()->with('error', 'Failed to delete book. Please try again.');
        }
    }

    /**
     * List book requests submitted by students/parents so staff can approve,
     * reject or mark them fulfilled. Defaults to showing pending requests.
     */
    public function requests(Request $request)
    {
        $schoolId = Auth::user()->school_id;
        $status = $request->input('status', 'pending');

        $query = LibraryBookRequest::with(['book', 'member.user'])
            ->where('school_id', $schoolId);

        if (in_array($status, ['pending', 'approved', 'rejected', 'fulfilled'])) {
            $query->where('status', $status);
        }

        $requests = $query->latest()->paginate(20)->withQueryString();

        // Status counts for the filter pills
        $counts = LibraryBookRequest::where('school_id', $schoolId)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('school.library.requests.index', compact('requests', 'status', 'counts'));
    }

    public function updateRequest(Request $request, $id)
    {
        $bookReq = LibraryBookRequest::where('school_id', Auth::user()->school_id)->findOrFail($id);

        $request->validate([
            'status' => 'required|in:approved,rejected,fulfilled'
        ]);

        $bookReq->status = $request->status;
        $bookReq->save();

        if ($request->status === 'approved') {
            return redirect()->route('school.library.issue-return.index')
                ->with('success', 'Request approved. You can now issue the book to ' . ($bookReq->member->user->name ?? 'the student') . '.');
        }

        return back()->with('success', 'Request ' . $request->status . ' successfully.');
    }

    public function printBarcodes(Request $request)
    {
        $schoolId = Auth::user()->school_id;
        $books = LibraryBook::where('school_id', $schoolId)
            ->whereIn('book_type', ['physical', 'both'])
            ->orderBy('title')
            ->get();
            
        return view('school.library.books.barcodes', compact('books'));
    }

    /**
     * In-app "Module Guide" — explains the full library workflow for staff.
     */
    public function guide()
    {
        return view('school.library.guide');
    }
}
