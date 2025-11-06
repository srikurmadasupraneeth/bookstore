<?php
require_once __DIR__ . '/../providers/CartDataProvider.php';
require_once __DIR__ . '/../util/DatabaseUtil.php';

class CartController {
    private $cartProvider;

    public function __construct() {
        $this->cartProvider = new CartDataProvider();
    }


    public function getOrCreateActiveCart() {
        $cartId = $this->cartProvider->getActiveCartId();
        
        if ($cartId) {
            sendJsonResponse(['message' => 'Active cart retrieved.', 'cart_id' => $cartId], 200);
        } else {
            $newCartId = $this->cartProvider->createCart();
            sendJsonResponse(['message' => 'New cart created.', 'cart_id' => $newCartId], 201);
        }
    }

    // --- ADD/UPDATE ITEM (Add books to cart) ---
    public function addOrUpdateItem(int $cartId, array $data) {
        $bookId = (int)($data['book_id'] ?? 0);
        $quantity = (int)($data['quantity'] ?? 0);

        if ($cartId <= 0 || $bookId <= 0 || $quantity <= 0) {
            sendJsonResponse(['error' => 'Validation Error', 'message' => 'Invalid Cart ID, Book ID, or Quantity.'], 400);
        }

        $inventory = $this->cartProvider->getBookInventory($bookId);
        if ($inventory === 0) {
            sendJsonResponse(['error' => 'Not Found', 'message' => "Book ID $bookId not found or out of stock."], 404);
        }
        if ($quantity > $inventory) {
            sendJsonResponse(['error' => 'Inventory Error', 'message' => "Requested quantity ($quantity) exceeds stock ($inventory)."], 409);
        }

        // Add/Update Item
        if ($this->cartProvider->addOrUpdateItem($cartId, $bookId, $quantity)) {
            sendJsonResponse(['message' => 'Item quantity updated successfully.', 'cart_id' => $cartId], 200);
        } else {
            sendJsonResponse(['error' => 'Server Error', 'message' => 'Failed to update cart item.'], 500);
        }
    }

    //  DELETE ITEM (delete item from cart) 
    public function deleteItem(int $cartId, int $bookId) {
        if ($cartId <= 0 || $bookId <= 0) {
            sendJsonResponse(['error' => 'Validation Error', 'message' => 'Invalid Cart ID or Book ID.'], 400);
        }

        if ($this->cartProvider->deleteItem($cartId, $bookId)) {
            sendJsonResponse(['message' => 'Item removed from cart.'], 200);
        } else {
            sendJsonResponse(['error' => 'Not Found', 'message' => 'Item not found in cart.'], 404);
        }
    }

    //  CALCULATE PRICE (Calculate cart price) 
    // Calculates the total price, applying seasonal discounts.
    public function calculatePrice(int $cartId) {
        if ($cartId <= 0) {
            sendJsonResponse(['error' => 'Validation Error', 'message' => 'Invalid Cart ID.'], 400);
        }
        
        $items = $this->cartProvider->getCartItemsWithDetails($cartId);
        if (empty($items)) {
            sendJsonResponse(['error' => 'Not Found', 'message' => 'Cart is empty or does not exist.'], 404);
        }

        $totalPrice = 0.0;
        $processedItems = [];
        $today = new DateTime();

        foreach ($items as $item) {
            $currentPrice = (float)$item['normal_price'];
            $isSeasonal = false;

            if ($item['season_price'] !== null && $item['season_start_date'] !== null && $item['season_end_date'] !== null) {
                try {
                    $start = new DateTime($item['season_start_date']);
                    $end = new DateTime($item['season_end_date']);
                    $seasonPrice = (float)$item['season_price'];

                    if ($today >= $start && $today <= $end && $seasonPrice < $currentPrice) {
                        $currentPrice = $seasonPrice;
                        $isSeasonal = true;
                    }
                } catch (Exception $e) {
                }
            }

            $itemSubtotal = $currentPrice * $item['cart_quantity'];
            $totalPrice += $itemSubtotal;

            $processedItems[] = [
                'book_id' => (int)$item['book_id'],
                'title' => $item['title'],
                'quantity' => (int)$item['cart_quantity'],
                'unit_price' => round($currentPrice, 2),
                'is_seasonal_discount' => $isSeasonal,
                'subtotal' => round($itemSubtotal, 2)
            ];
        }

        sendJsonResponse([
            'cart_id' => $cartId,
            'total_items' => count($items),
            'items' => $processedItems,
            'grand_total' => round($totalPrice, 2)
        ], 200);
    }
    
    // --- CHECKOUT and COMPLETE ORDER ---
    public function checkout(int $cartId) {
        if ($cartId <= 0) {
            sendJsonResponse(['error' => 'Validation Error', 'message' => 'Invalid Cart ID.'], 400);
        }

        $items = $this->cartProvider->getCartItemsWithDetails($cartId);
        if (empty($items)) {
            sendJsonResponse(['error' => 'Not Found', 'message' => 'Cart is empty or does not exist.'], 404);
        }

        $totalPrice = 0.0;
        $orderItems = [];
        $today = new DateTime();

        // 1. Price Check 
        foreach ($items as $item) {
            $currentPrice = (float)$item['normal_price'];
            
            // Re-run seasonal price check
            if ($item['season_price'] !== null && $item['season_start_date'] !== null && $item['season_end_date'] !== null) {
                try {
                    $start = new DateTime($item['season_start_date']);
                    $end = new DateTime($item['season_end_date']);
                    $seasonPrice = (float)$item['season_price'];
                    if ($today >= $start && $today <= $end && $seasonPrice < $currentPrice) {
                        $currentPrice = $seasonPrice;
                    }
                } catch (Exception $e) {}
            }
            
            if ($item['cart_quantity'] > $item['inventory']) {
                 sendJsonResponse(['error' => 'Inventory Error', 'message' => "Book '{$item['title']}' is out of stock or quantity is reduced. Inventory: {$item['inventory']}, Requested: {$item['cart_quantity']}"], 409);
            }

            $totalPrice += $currentPrice * $item['cart_quantity'];

            $orderItems[] = [
                'book_id' => (int)$item['book_id'],
                'quantity' => (int)$item['cart_quantity'],
                'unit_price' => round($currentPrice, 2)
            ];
        }

        // Complete the order transaction and set cart status to 'complete'
        $orderId = $this->cartProvider->completeOrder($cartId, round($totalPrice, 2), $orderItems);

        if ($orderId) {
            sendJsonResponse(['message' => 'Checkout complete, order placed.', 'order_id' => $orderId], 201);
        } else {
            sendJsonResponse(['error' => 'Server Error', 'message' => 'Failed to complete order. (Transaction rollback)'], 500);
        }
    }
    
    // --- VIEW ORDER LIST ---
    public function listOrders() {
        $orders = $this->cartProvider->listOrders();
        sendJsonResponse($orders, 200);
    }
    
    // --- VIEW ORDER DETAILS ---
    public function getOrder(int $orderId) {
        if ($orderId <= 0) {
            sendJsonResponse(['error' => 'Validation Error', 'message' => 'Invalid Order ID.'], 400);
        }
        
        $order = $this->cartProvider->getOrderDetails($orderId);
        
        if ($order) {
            sendJsonResponse($order, 200);
        } else {
            sendJsonResponse(['error' => 'Not Found', 'message' => 'Order not found.'], 404);
        }
    }
}