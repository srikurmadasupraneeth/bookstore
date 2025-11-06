<?php
require_once __DIR__ . '/../providers/BookCategoryDataProvider.php';
require_once __DIR__ . '/../util/DatabaseUtil.php';

class CategoryController {
    private $categoryProvider;

    public function __construct() {
        $this->categoryProvider = new BookCategoryDataProvider();
    }

    // --- CREATE (Create Book Category) ---
    public function create(array $data) {
        if (empty($data['name'])) {
            sendJsonResponse(['error' => 'Validation Error', 'message' => 'Category name is required.'], 400);
        }

        $name = trim($data['name']);
        
        $result = $this->categoryProvider->createCategory($name);

        if ($result === -1) {
            sendJsonResponse(['error' => 'Conflict', 'message' => 'A category with this name already exists.'], 409);
        } elseif ($result) {
            sendJsonResponse(['message' => 'Category created successfully.', 'id' => $result], 201);
        } else {
            sendJsonResponse(['error' => 'Server Error', 'message' => 'Failed to create category.'], 500);
        }
    }

    // --- READ (List of category with book count) ---
    public function listAll() {
        $categories = $this->categoryProvider->listCategories();
        sendJsonResponse($categories, 200);
    }

    // --- READ (get Category) ---
    public function get(int $id) {
        if ($id <= 0) {
            sendJsonResponse(['error' => 'Validation Error', 'message' => 'Invalid category ID.'], 400);
        }
        $category = $this->categoryProvider->getCategory($id);
        
        if ($category) {
            sendJsonResponse($category, 200);
        } else {
            sendJsonResponse(['error' => 'Not Found', 'message' => 'Category not found.'], 404);
        }
    }

    // --- UPDATE (Update category) ---
    public function update(int $id, array $data) {
        if ($id <= 0) {
            sendJsonResponse(['error' => 'Validation Error', 'message' => 'Invalid category ID.'], 400);
        }
        if (empty($data['name'])) {
            sendJsonResponse(['error' => 'Validation Error', 'message' => 'Category name is required.'], 400);
        }

        $name = trim($data['name']);

        $result = $this->categoryProvider->updateCategory($id, $name);
        
        if ($result === -1) {
            sendJsonResponse(['error' => 'Conflict', 'message' => 'A category with this name already exists.'], 409);
        } elseif ($result === true) {
            sendJsonResponse(['message' => 'Category updated successfully.'], 200);
        } else {
            sendJsonResponse(['error' => 'Not Found', 'message' => 'Category not found or no changes made.'], 404);
        }
    }

    // --- DELETE (Delete category) ---
    // This handles moving books first, then deleting the category.
    public function delete(int $id, array $data) {
        if ($id <= 0) {
            sendJsonResponse(['error' => 'Validation Error', 'message' => 'Invalid category ID.'], 400);
        }

        // 1. Check if category exists
        if (!$this->categoryProvider->getCategory($id)) {
            sendJsonResponse(['error' => 'Not Found', 'message' => 'Category not found.'], 404);
        }

        // 2. Check for books and require movement
        $allCategories = $this->categoryProvider->listCategories();
        $currentCategoryWithCount = array_filter($allCategories, fn($cat) => (int)$cat['id'] === $id);
        $bookCount = 0;
        if (!empty($currentCategoryWithCount)) {
            $bookCount = (int)current($currentCategoryWithCount)['book_count'];
        }
        
        $newCategoryId = (int)($data['new_category_id'] ?? 0);

        if ($bookCount > 0) {
            // Books exist, require a new category ID
            if ($newCategoryId <= 0 || $newCategoryId === $id) {
                sendJsonResponse([
                    'error' => 'Validation Error', 
                    'message' => 'Category has ' . $bookCount . ' books. A valid, different "new_category_id" is required to move them before deletion.'
                ], 400);
            }
            // Check if the new category exists
            if (!$this->categoryProvider->getCategory($newCategoryId)) {
                sendJsonResponse(['error' => 'Validation Error', 'message' => 'The new_category_id does not exist.'], 400);
            }

            // Move the books
            if (!$this->categoryProvider->moveBooksToCategory($id, $newCategoryId)) {
                 sendJsonResponse(['error' => 'Server Error', 'message' => 'Failed to move books before deletion.'], 500);
            }
        }

        // 3. Delete the category
        if ($this->categoryProvider->deleteCategory($id)) {
            sendJsonResponse(['message' => 'Category deleted successfully.'], 200);
        } else {
            sendJsonResponse(['error' => 'Server Error', 'message' => 'Failed to delete category.'], 500);
        }
    }
}