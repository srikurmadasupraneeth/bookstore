<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// get the helper file for JSON response functions
require_once __DIR__ . '/app/util/DatabaseUtil.php';

// get the requested URL path
$requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$basePath = '/bookstore'; 
$path = substr($requestUri, strlen($basePath));
// Split the path into segments (e.g., /category/5 -> ['category', '5'])
$segments = array_filter(explode('/', $path));
$entity = array_shift($segments); // The first segment tells us what API class to use ('category', 'book', or 'cart')

$apiClass = null;
$apiFile = null;

// --- routing logic: Decide which API file to load ---
switch ($entity) {
    case 'category':
        $apiFile = 'app/api/BookCategoryApi.php';
        $apiClass = 'BookCategoryApi';
        break;
    case 'book':
        $apiFile = 'app/api/BookApi.php';
        $apiClass = 'BookApi';
        break;
    case 'cart':
        $apiFile = 'app/api/CartApi.php';
        $apiClass = 'CartApi';
        break;
    default:
        // No valid entity found
        sendJsonResponse([
            'error' => 'Not Found',
            'message' => 'The requested resource was not found.'
        ], 404);
        break; 
}

// run the selected API handler
if ($apiFile && file_exists($apiFile)) {
    require_once $apiFile;
    $api = new $apiClass($segments);
    $api->handleRequest();
} else {
    sendJsonResponse([
        'error' => 'Not Found',
        'message' => 'API handler not found for entity: ' . $entity
    ], 404);
}