<?php
require_once __DIR__ . '/../util/BaseDataProvider.php';

class BookDataProvider extends BaseDataProvider {

    private function getBookSelectSql() {
        return "SELECT 
                    b.id, b.category_id, b.title, b.author, 
                    b.publish_date, b.price, b.quantity, 
                    b.season_start_date, b.season_end_date, b.season_price,
                    c.name AS category_name
                FROM books b 
                LEFT JOIN categories c ON b.category_id = c.id ";
    }

    // --- CREATE (Add book) ---
    public function createBook(array $data) {
        $sql = "INSERT INTO books (
            category_id, title, author, publish_date, price, quantity, 
            season_start_date, season_end_date, season_price
        ) VALUES (
            :category_id, :title, :author, :publish_date, :price, :quantity, 
            :season_start_date, :season_end_date, :season_price
        )";
        try {
            $stmt = $this->db->prepare($sql);
            foreach ($data as $key => &$value) {
                $stmt->bindParam(":$key", $value);
            }
            $stmt->execute();
            return $this->db->lastInsertId();
        } catch (PDOException $e) {
            if ($e->getCode() == '23000') {
                return -1;
            }
            return false;
        }
    }

    //  READ (Single) / (Book details / get book with category name) 
    public function getBook(int $id) {
        $sql = $this->getBookSelectSql() . " WHERE b.id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch();
    }

    //  READ (List books)
    public function listBooks() {
        $sql = $this->getBookSelectSql() . " ORDER BY b.title ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function searchBooks(string $pattern) {
        $sql = $this->getBookSelectSql() . " WHERE b.title REGEXP :pattern OR b.author REGEXP :pattern ORDER BY b.title ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':pattern', $pattern);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // --- UPDATE (Update book) ---
    public function updateBook(int $id, array $data) {
        $setClauses = [];
        foreach (array_keys($data) as $key) {
            $setClauses[] = "$key = :$key";
        }
        $setClause = implode(', ', $setClauses);

        $sql = "UPDATE books SET $setClause WHERE id = :id";
        
        try {
            $stmt = $this->db->prepare($sql);
            foreach ($data as $key => &$value) {
                $stmt->bindParam(":$key", $value);
            }
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();

            if ($stmt->rowCount() > 0) {
                return true;
            }
            return false;
        } catch (PDOException $e) {
            if ($e->getCode() == '23000') {
                return -1;
            }
            return false;
        }
    }

    // --- DELETE (Delete book) ---
    public function deleteBook(int $id) {
        $sql = "DELETE FROM books WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }
}