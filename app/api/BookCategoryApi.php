<?php
require_once __DIR__ . '/../controllers/CategoryController.php';
require_once __DIR__ . '/../util/DatabaseUtil.php';

class BookCategoryApi {
    private $controller;
    private $segments;   
    private $method;     

    public function __construct(array $segments) {
        $this->controller = new CategoryController();
        $this->segments = $segments;
        $this->method = $_SERVER['REQUEST_METHOD'];
    }

    public function handleRequest() {
        $action = $this->segments[0] ?? null;
        $id = $this->segments[1] ?? null;

        // If the first part is a number (like /category/5), treat it as the ID
        if (is_numeric($action) && $id === null) {
            $id = (int)$action;
            $action = 'get_by_id'; 
        }

        // Get any data sent by the user (needed for POST, PUT, and DELETE)
        $requestBody = [];
        if (in_array($this->method, ['POST', 'PUT', 'DELETE'])) {
            $input = file_get_contents('php://input');
            $requestBody = json_decode($input, true) ?? [];
        }

        switch ($this->method) {
            case 'GET':
                if ($action === 'get_by_id' && $id !== null) {
                    $this->controller->get($id); // GET /category/{id} (Get one category)
                } else if ($action === null) {
                    $this->controller->listAll(); // GET /category (List all categories with book count)
                } else {
                    sendJsonResponse(['error' => 'Not Found', 'message' => 'Invalid GET request.'], 404);
                }
                break;

            case 'POST':
                if ($action === 'create') {
                    $this->controller->create($requestBody); // POST /category/create (Create Book Category)
                } else {
                    sendJsonResponse(['error' => 'Not Found', 'message' => 'Invalid POST request.'], 404);
                }
                break;

            case 'PUT':
                if ($action === 'get_by_id' && $id !== null) {
                    $this->controller->update($id, $requestBody); // PUT /category/{id} (Update category)
                } else {
                    sendJsonResponse(['error' => 'Not Found', 'message' => 'Invalid PUT request.'], 404);
                }
                break;

            case 'DELETE':
                if ($action === 'get_by_id' && $id !== null) {
                    // Pass the body to the controller because it needs the new category ID to move books
                    $this->controller->delete($id, $requestBody); // DELETE /category/{id} (Delete category with book movement)
                } else {
                    sendJsonResponse(['error' => 'Not Found', 'message' => 'Invalid DELETE request.'], 404);
                }
                break;

            default:
                sendJsonResponse(['error' => 'Method Not Allowed', 'message' => 'Request method not supported.'], 405);
                break;
        }
    }
}
?>