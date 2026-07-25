<?php

namespace Database\Seeders;

use App\Models\BookCategory;
use App\Models\LibraryBook;
use Illuminate\Database\Seeder;

class LibraryBooksSeeder extends Seeder
{
    public function run(): void
    {
        $schoolId = 71;

        // Create categories
        $categories = [
            'Textbook' => BookCategory::firstOrCreate(['school_id' => $schoolId, 'name' => 'Textbook'])->id,
            'Reference' => BookCategory::firstOrCreate(['school_id' => $schoolId, 'name' => 'Reference Book'])->id,
            'Literature' => BookCategory::firstOrCreate(['school_id' => $schoolId, 'name' => 'Literature'])->id,
            'Lab Manual' => BookCategory::firstOrCreate(['school_id' => $schoolId, 'name' => 'Lab Manual'])->id,
        ];

        $books = [
            // NCERT Class 8 Core Subjects
            ['title' => 'Mathematics (Class 8)', 'author' => 'NCERT', 'publisher' => 'NCERT', 'isbn' => '978-81-7450-816-4', 'quantity' => 15, 'rack_number' => 'A1', 'book_category_id' => $categories['Textbook']],
            ['title' => 'Science (Class 8)', 'author' => 'NCERT', 'publisher' => 'NCERT', 'isbn' => '978-81-7450-883-6', 'quantity' => 15, 'rack_number' => 'A1', 'book_category_id' => $categories['Textbook']],
            ['title' => 'Honeydew – English Textbook (Class 8)', 'author' => 'NCERT', 'publisher' => 'NCERT', 'isbn' => '978-81-7450-871-3', 'quantity' => 12, 'rack_number' => 'A2', 'book_category_id' => $categories['Textbook']],
            ['title' => 'It So Happened – English Supplementary (Class 8)', 'author' => 'NCERT', 'publisher' => 'NCERT', 'isbn' => '978-81-7450-872-0', 'quantity' => 12, 'rack_number' => 'A2', 'book_category_id' => $categories['Textbook']],
            ['title' => 'Our Pasts III – History (Class 8)', 'author' => 'NCERT', 'publisher' => 'NCERT', 'isbn' => '978-81-7450-876-8', 'quantity' => 10, 'rack_number' => 'A3', 'book_category_id' => $categories['Textbook']],
            ['title' => 'Resources and Development – Geography (Class 8)', 'author' => 'NCERT', 'publisher' => 'NCERT', 'isbn' => '978-81-7450-877-5', 'quantity' => 10, 'rack_number' => 'A3', 'book_category_id' => $categories['Textbook']],
            ['title' => 'Social and Political Life III – Civics (Class 8)', 'author' => 'NCERT', 'publisher' => 'NCERT', 'isbn' => '978-81-7450-878-2', 'quantity' => 10, 'rack_number' => 'A3', 'book_category_id' => $categories['Textbook']],
            ['title' => 'Vasant – Hindi (Class 8)', 'author' => 'NCERT', 'publisher' => 'NCERT', 'isbn' => '978-81-7450-874-4', 'quantity' => 12, 'rack_number' => 'A4', 'book_category_id' => $categories['Textbook']],
            ['title' => 'Durva – Hindi (Class 8)', 'author' => 'NCERT', 'publisher' => 'NCERT', 'isbn' => '978-81-7450-879-9', 'quantity' => 10, 'rack_number' => 'A4', 'book_category_id' => $categories['Textbook']],
            ['title' => 'Sanskrit – Ruchira III (Class 8)', 'author' => 'NCERT', 'publisher' => 'NCERT', 'isbn' => '978-81-7450-880-5', 'quantity' => 8, 'rack_number' => 'A4', 'book_category_id' => $categories['Textbook']],

            // Reference & Lab
            ['title' => 'RD Sharma Mathematics (Class 8)', 'author' => 'R.D. Sharma', 'publisher' => 'Dhanpat Rai Publications', 'isbn' => '978-93-8337-112-6', 'quantity' => 5, 'rack_number' => 'B1', 'book_category_id' => $categories['Reference']],
            ['title' => 'S. Chand Science (Class 8)', 'author' => 'Lakhmir Singh & Manjit Kaur', 'publisher' => 'S. Chand', 'isbn' => '978-93-5253-014-7', 'quantity' => 5, 'rack_number' => 'B1', 'book_category_id' => $categories['Reference']],
            ['title' => 'Science Lab Manual (Class 8)', 'author' => 'Arya Publications', 'publisher' => 'Arya Publications', 'isbn' => '978-81-7855-341-2', 'quantity' => 10, 'rack_number' => 'C1', 'book_category_id' => $categories['Lab Manual']],

            // Literature
            ['title' => 'The Diary of a Young Girl', 'author' => 'Anne Frank', 'publisher' => 'Penguin Books', 'isbn' => '978-01-4041-515-2', 'quantity' => 5, 'rack_number' => 'D1', 'book_category_id' => $categories['Literature']],
            ['title' => 'Totto-Chan: The Little Girl at the Window', 'author' => 'Tetsuko Kuroyanagi', 'publisher' => 'Kodansha', 'isbn' => '978-41-7700-738-7', 'quantity' => 4, 'rack_number' => 'D1', 'book_category_id' => $categories['Literature']],
        ];

        foreach ($books as $book) {
            LibraryBook::firstOrCreate(
                ['school_id' => $schoolId, 'isbn' => $book['isbn']],
                array_merge($book, [
                    'school_id' => $schoolId,
                    'available_quantity' => $book['quantity'],
                ])
            );
        }

        $this->command->info('✅ Seeded 15 Class 8 books with 4 categories for school #' . $schoolId);
    }
}
