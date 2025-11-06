<?php
require_once __DIR__ . '/../util/BaseDataProvider.php';

class CartDataProvider extends BaseDataProvider {

    const USER_ID = 1;

    // --- READ (Cart) ---
    public function getActiveCartId() {
        $sql = "SELECT id FROM carts WHERE user_id = :user_id AND status = 'active' LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':user_id', self::USER_ID, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetchColumn();
        return $result ? (int)$result : false;
    }

    // --- CREATE (Cart) ---
    public function createCart() {
        $sql = "INSERT INTO carts (user_id, status) VALUES (:user_id, 'active')";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':user_id', self::USER_ID, PDO::PARAM_INT);
        $stmt->execute();
        return (int)$this->db->lastInsertId();
    }

    // --- READ (Items with Book Details) ---
    // Gets all items for a cart, joined with book details needed for pricing.
    public function getCartItemsWithDetails(int $cartId) {
        $sql = "SELECT 
                    ci.cart_id, ci.book_id, ci.quantity AS cart_quantity,
                    b.title, b.price AS normal_price, 
                    b.season_price, b.season_start_date, b.season_end_date, b.quantity AS inventory
                FROM cart_items ci
                JOIN books b ON ci.book_id = b.id
                WHERE ci.cart_id = :cart_id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':cart_id', $cartId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // --- CREATE/UPDATE (Add books to cart) ---
    // Uses REPLACE INTO to insert or update in one statement.
    public function addOrUpdateItem(int $cartId, int $bookId, int $quantity) {
        $sql = "REPLACE INTO cart_items (cart_id, book_id, quantity) VALUES (:cart_id, :book_id, :quantity)";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':cart_id', $cartId, PDO::PARAM_INT);
        $stmt->bindParam(':book_id', $bookId, PDO::PARAM_INT);
        $stmt->bindParam(':quantity', $quantity, PDO::PARAM_INT);
        return $stmt->execute();
    }

    // --- DELETE (delete item from cart) ---
    public function deleteItem(int $cartId, int $bookId) {
        $sql = "DELETE FROM cart_items WHERE cart_id = :cart_id AND book_id = :book_id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':cart_id', $cartId, PDO::PARAM_INT);
        $stmt->bindParam(':book_id', $bookId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    // --- READ (Check Book Inventory) ---
    public function getBookInventory(int $bookId) {
        $sql = "SELECT quantity FROM books WHERE id = :book_id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':book_id', $bookId, PDO::PARAM_INT);
        $stmt->execute();
        return (int)$stmt->fetchColumn() ?? 0;
    }
    
    // --- Order Logic (Complete order and Maintain cart status) ---
    public function completeOrder(int $cartId, float $finalTotal, array $items) {
        $this->db->beginTransaction(); // Start transaction (all or nothing)
        try {
            // 1. Create Order record
            $orderSql = "INSERT INTO orders (user_id, total_amount, cart_id) VALUES (:user_id, :total, :cart_id)";
            $orderStmt = $this->db->prepare($orderSql);
            $orderStmt->bindParam(':user_id', self::USER_ID, PDO::PARAM_INT);
            $orderStmt->bindParam(':total', $finalTotal);
            $orderStmt->bindParam(':cart_id', $cartId, PDO::PARAM_INT);
            $orderStmt->execute();
            $orderId = $this->db->lastInsertId();

            // 2. Insert Order Items
            $itemSql = "INSERT INTO order_items (order_id, book_id, quantity, unit_price) VALUES (:order_id, :book_id, :quantity, :unit_price)";
            $itemStmt = $this->db->prepare($itemSql);
            foreach ($items as $item) {
                $itemStmt->bindParam(':order_id', $orderId, PDO::PARAM_INT);
                $itemStmt->bindParam(':book_id', $item['book_id'], PDO::PARAM_INT);
                $itemStmt->bindParam(':quantity', $item['quantity'], PDO::PARAM_INT);
                $itemStmt->bindParam(':unit_price', $item['unit_price']);
                $itemStmt->execute();
            }

            // 3. Update Cart Status (Mark cart as complete)
            $cartSql = "UPDATE carts SET status = 'complete' WHERE id = :cart_id";
            $cartStmt = $this->db->prepare($cartSql);
            $cartStmt->bindParam(':cart_id', $cartId, PDO::PARAM_INT);
            $cartStmt->execute();

            $this->db->commit();
            return (int)$orderId;
        } catch (PDOException $e) {
            $this->db->rollBack(); 
            return false; 
        }
    }
    
    // --- VIEW ORDER LIST ---
    public function listOrders() {
        $sql = "SELECT id, total_amount, created_at FROM orders WHERE user_id = :user_id ORDER BY created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':user_id', self::USER_ID, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    // --- VIEW ORDER DETAILS ---
    public function getOrderDetails(int $orderId) {
        // 1. Get Order Header
        $sql = "SELECT id, total_amount, created_at FROM orders WHERE id = :id AND user_id = :user_id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':id', $orderId, PDO::PARAM_INT);
        $stmt->bindParam(':user_id', self::USER_ID, PDO::PARAM_INT);
        $stmt->execute();
        $order = $stmt->fetch();

        if (!$order) {
            return false;
        }

        // 2. Get Order Items
        $itemSql = "SELECT oi.book_id, oi.quantity, oi.unit_price, b.title 
                    FROM order_items oi
                    JOIN books b ON oi.book_id = b.id
                    WHERE oi.order_id = :order_id";
        $itemStmt = $this->db->prepare($itemSql);
        $itemStmt->bindParam(':order_id', $orderId, PDO::PARAM_INT);
        $itemStmt->execute();
        $order['items'] = $itemStmt->fetchAll();

        return $order;
    }
}