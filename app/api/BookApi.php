<?php
require_once __DIR__ . '/../controllers/BookController.php';
require_once __DIR__ . '/../util/DatabaseUtil.php';

class BookApi {
    private $controller;
    private $segments;   
    private $method;    

    public function __construct(array $segments) {
        $this->controller = new BookController();
        $this->segments = $segments;
        $this->method = $_SERVER['REQUEST_METHOD'];
    }

    public function handleRequest() {
        $action = $this->segments[0] ?? null;        
        $idOrPattern = $this->segments[1] ?? null; 

        // Get data sent for POST/PUT requests
        $requestBody = [];
        if (in_array($this->method, ['POST', 'PUT'])) {
            $input = file_get_contents('php://input');
            $requestBody = json_decode($input, true) ?? [];
        }

        switch ($this->method) {
            case 'GET':
                if ($action === null) {
                    $this->controller->listAll(); // GET /book (List books)
                } else if (is_numeric($action)) {
                    $this->controller->get((int)$action); // GET /book/{id} (Book details / get book with category name)
                } else if ($action === 'search' && $idOrPattern !== null) {
                    $this->controller->search($idOrPattern); // GET /book/search/{pattern} (Search book by pattern)
                } else {
                    sendJsonResponse(['error' => 'Not Found', 'message' => 'Invalid GET request for book.'], 404);
                }
                break;

            case 'POST':
                if ($action === 'add') {
                    $this->controller->create($requestBody); // POST /book/add (Add book)
                } else {
                    sendJsonResponse(['error' => 'Not Found', 'message' => 'Invalid POST request for book.'], 404);
                }
                break;

            case 'PUT':
                if (is_numeric($action)) {
                    $this->controller->update((int)$action, $requestBody); // PUT /book/{id} (Update book)
                } else {
                    sendJsonResponse(['error' => 'Not Found', 'message' => 'Invalid PUT request for book.'], 404);
                }
                break;

            case 'DELETE':
                if (is_numeric($action)) {
                    $this->controller->delete((int)$action); // DELETE /book/{id} (Delete book)
                } else {
                    sendJsonResponse(['error' => 'Not Found', 'message' => 'Invalid DELETE request for book.'], 404);
                }
                break;

            default:
                sendJsonResponse(['error' => 'Method Not Allowed', 'message' => 'Request method not supported.'], 405);
                break;
        }
    }
}
?>