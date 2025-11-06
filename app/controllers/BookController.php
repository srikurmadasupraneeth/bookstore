<?php
require_once __DIR__ . '/../providers/BookDataProvider.php';
require_once __DIR__ . '/../providers/BookCategoryDataProvider.php';
require_once __DIR__ . '/../util/DatabaseUtil.php';

class BookController {
    private $bookProvider;
    private $categoryProvider;

    public function __construct() {
        $this->bookProvider = new BookDataProvider();        
        $this->categoryProvider = new BookCategoryDataProvider(); 
    }

    private function validateBookData(array &$data, bool $isUpdate = false) {
        $errors = [];
        $requiredFields = ['category_id', 'title', 'author', 'publish_date', 'price', 'quantity'];

        foreach ($requiredFields as $field) {
            if (!$isUpdate || array_key_exists($field, $data)) {
                if (empty(trim($data[$field]))) {
                    $errors[] = "$field is required.";
                }
            }
        }

        // Check if the category ID is a real, existing category
        if (array_key_exists('category_id', $data)) {
            $data['category_id'] = (int)$data['category_id'];
            if ($data['category_id'] <= 0 || !$this->categoryProvider->getCategory($data['category_id'])) {
                $errors[] = "Invalid category_id. Category must exist.";
            }
        }
        
        // Check if prices and quantity are actual numbers and not negative
        foreach (['price', 'quantity', 'season_price'] as $field) {
            if (array_key_exists($field, $data)) {
                if (!is_numeric($data[$field]) || $data[$field] < 0) {
                    $errors[] = "$field must be a non-negative number.";
                }
            }
        }

        // Check if dates are in the right format (YYYY-MM-DD)
        foreach (['publish_date', 'season_start_date', 'season_end_date'] as $field) {
            if (array_key_exists($field, $data) && !empty($data[$field])) {
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data[$field])) {
                    $errors[] = "$field must be in YYYY-MM-DD format.";
                }
            }
        }
        
        return $errors;
    }

    // --- CREATE (Add book) ---
    public function create(array $data) {
        // Ensure all possible fields are present for validation
        $fullData = array_merge([
            'category_id' => null, 'title' => '', 'author' => '', 'publish_date' => '', 
            'price' => null, 'quantity' => null, 'season_start_date' => null, 
            'season_end_date' => null, 'season_price' => null
        ], $data);

        $errors = $this->validateBookData($fullData);
        if (!empty($errors)) {
            sendJsonResponse(['error' => 'Validation Error', 'messages' => $errors], 400);
        }

        $result = $this->bookProvider->createBook($fullData);

        if ($result === -1) {
            sendJsonResponse(['error' => 'Conflict', 'message' => 'A book with this title and author already exists.'], 409);
        } elseif ($result) {
            sendJsonResponse(['message' => 'Book added successfully.', 'id' => $result], 201);
        } else {
            sendJsonResponse(['error' => 'Server Error', 'message' => 'Failed to add book.'], 500);
        }
    }

    // --- READ (List books) ---
    public function listAll() {
        $books = $this->bookProvider->listBooks();
        sendJsonResponse($books, 200);
    }

    // --- READ (Book details / get book with category name) ---
    public function get(int $id) {
        if ($id <= 0) {
            sendJsonResponse(['error' => 'Validation Error', 'message' => 'Invalid book ID.'], 400);
        }
        $book = $this->bookProvider->getBook($id);
        
        if ($book) {
            sendJsonResponse($book, 200);
        } else {
            sendJsonResponse(['error' => 'Not Found', 'message' => 'Book not found.'], 404);
        }
    }

    // --- READ (Search book using regex) ---
    public function search(string $pattern) {
        if (strlen($pattern) < 2) {
            sendJsonResponse(['error' => 'Validation Error', 'message' => 'Search pattern must be at least 2 characters.'], 400);
        }
        
        $sanitizedPattern = trim($pattern);

        $books = $this->bookProvider->searchBooks($sanitizedPattern);
        
        sendJsonResponse($books, 200);
    }

    // --- UPDATE (Update book) ---
    public function update(int $id, array $data) {
        if ($id <= 0) {
            sendJsonResponse(['error' => 'Validation Error', 'message' => 'Invalid book ID.'], 400);
        }

        // Validate only the fields that were sent ('true' means it's an update)
        $errors = $this->validateBookData($data, true);
        if (!empty($errors)) {
            sendJsonResponse(['error' => 'Validation Error', 'messages' => $errors], 400);
        }
        
        if (empty($data)) {
            sendJsonResponse(['error' => 'Validation Error', 'message' => 'No data provided for update.'], 400);
        }

        $result = $this->bookProvider->updateBook($id, $data);
        
        if ($result === -1) {
            sendJsonResponse(['error' => 'Conflict', 'message' => 'The title/author combination already exists for another book.'], 409);
        } elseif ($result === true) {
            sendJsonResponse(['message' => 'Book updated successfully.'], 200);
        } else {
            sendJsonResponse(['error' => 'Not Found', 'message' => 'Book not found or no changes made.'], 404);
        }
    }

    // --- DELETE (Delete book) ---
    public function delete(int $id) {
        if ($id <= 0) {
            sendJsonResponse(['error' => 'Validation Error', 'message' => 'Invalid book ID.'], 400);
        }

        if ($this->bookProvider->deleteBook($id)) {
            sendJsonResponse(['message' => 'Book deleted successfully.'], 200);
        } else {
            sendJsonResponse(['error' => 'Not Found', 'message' => 'Book not found.'], 404);
        }
    }
}