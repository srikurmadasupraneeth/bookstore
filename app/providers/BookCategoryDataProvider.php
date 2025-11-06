<?php
require_once __DIR__ . '/../util/BaseDataProvider.php';

class BookCategoryDataProvider extends BaseDataProvider {
    
    // --- CREATE (Create Book Category) ---
    public function createCategory(string $name) {
        $sql = "INSERT INTO categories (name) VALUES (:name)";
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':name', $name);
            $stmt->execute();
            return $this->db->lastInsertId();
        } catch (PDOException $e) {
            // Check for duplicate name error (23000)
            if ($e->getCode() == '23000') {
                return -1;
            }
            return false; 
        }
    }

    // --- READ (get Category) ---
    public function getCategory(int $id) {
        $sql = "SELECT id, name FROM categories WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch();
    }

    // --- READ (List of category with book count) ---
    public function listCategories() {
        $sql = "SELECT 
                    c.id, 
                    c.name, 
                    COUNT(b.id) AS book_count 
                FROM categories c
                LEFT JOIN books b ON c.id = b.category_id
                GROUP BY c.id, c.name
                ORDER BY c.name ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    // --- UPDATE (Helper for Delete) ---
    // Moves all books from one category to another.
    public function moveBooksToCategory(int $oldCatId, int $newCatId) {
        $sql = "UPDATE books SET category_id = :new_id WHERE category_id = :old_id";
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':new_id', $newCatId, PDO::PARAM_INT);
            $stmt->bindParam(':old_id', $oldCatId, PDO::PARAM_INT);
            $stmt->execute();
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }

    // --- UPDATE (Update category) ---
    public function updateCategory(int $id, string $name) {
        $sql = "UPDATE categories SET name = :name WHERE id = :id";
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            if ($stmt->rowCount() > 0) {
                return true;
            }
            return false;
        } catch (PDOException $e) {
            if ($e->getCode() == '23000') {
                return -1; // Duplicate name conflict
            }
            return false; 
        }
    }

    // --- DELETE (Delete category) ---
    public function deleteCategory(int $id) {
        $sql = "DELETE FROM categories WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }
}