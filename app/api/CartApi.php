<?php
require_once __DIR__ . '/../controllers/CartController.php';
require_once __DIR__ . '/../util/DatabaseUtil.php';

class CartApi {
    private $controller;
    private $segments;   
    private $method;

    public function __construct(array $segments) {
        $this->controller = new CartController();
        $this->segments = $segments;
        $this->method = $_SERVER['REQUEST_METHOD'];
    }

    public function handleRequest() {
        $cartIdOrAction = $this->segments[0] ?? null; 
        $action = $this->segments[1] ?? null;
        $idOrBookId = $this->segments[2] ?? null;     

        // Get data sent for POST requests
        $requestBody = [];
        if (in_array($this->method, ['POST'])) {
            $input = file_get_contents('php://input');
            $requestBody = json_decode($input, true) ?? [];
        }

        // Check if the first part is a number (a cart ID)
        $cartId = is_numeric($cartIdOrAction) ? (int)$cartIdOrAction : null;

        switch ($this->method) {
            case 'GET':
                if ($cartIdOrAction === 'orders' && $action === null) {
                    $this->controller->listOrders(); // GET /cart/orders (View order list)
                } else if ($cartIdOrAction === 'orders' && is_numeric($action)) {
                    $this->controller->getOrder((int)$action); // GET /cart/orders/{order_id} (View order details)
                } else if ($cartId !== null && $action === 'calculate') {
                    $this->controller->calculatePrice($cartId); // GET /cart/{cart_id}/calculate (Calculate cart price, with seasons)
                } else {
                    sendJsonResponse(['error' => 'Not Found', 'message' => 'Invalid GET request for cart/order.'], 404);
                }
                break;

            case 'POST':
                if ($cartIdOrAction === 'create') {
                    $this->controller->getOrCreateActiveCart(); // POST /cart/create (Create cart)
                } else if ($cartId !== null && $action === 'add') {
                    $this->controller->addOrUpdateItem($cartId, $requestBody); // POST /cart/{cart_id}/add (Add books to cart)
                } else if ($cartId !== null && $action === 'checkout') {
                    $this->controller->checkout($cartId); // POST /cart/{cart_id}/checkout (Checkout / Complete order / Check price changes)
                } else {
                    sendJsonResponse(['error' => 'Not Found', 'message' => 'Invalid POST request for cart.'], 404);
                }
                break;

            case 'DELETE':
                if ($cartId !== null && $action === 'item' && is_numeric($idOrBookId)) {
                    // DELETE /cart/{cart_id}/item/{book_id} (delete item from cart)
                    $this->controller->deleteItem($cartId, (int)$idOrBookId);
                } else {
                    sendJsonResponse(['error' => 'Not Found', 'message' => 'Invalid DELETE request for cart item.'], 404);
                }
                break;

            default:
                sendJsonResponse(['error' => 'Method Not Allowed', 'message' => 'Request method not supported.'], 405);
                break;
        }
    }
}
?>