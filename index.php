<?php

require_once 'conf.php';

header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$input_data = json_decode(file_get_contents('php://input'), true);


switch ($method) {
    case 'GET':
        if ($id) {
            getProduct($pdo, $id);
        } else {
            getProducts($pdo, $_GET);
        }      
        break;
    case 'POST':
        createProduct($pdo, $input_data);
        break;
    case 'PUT':
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'ID is required for update']);
            exit;
        }
        updateProduct($pdo, $id, $input_data);
        break;
    case 'DELETE':
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'ID is required for delete']);
            exit;
        }
        deleteProduct($pdo, $id);
        break;
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
}



function getProducts($pdo, $params) {
    try {
        $categoryId = $params['category'] ?? '';
        $sort = $params['sort'] ?? '';

        $sql = "SELECT * FROM products WHERE 1=1";
        $values = [];

        if (!empty($categoryId)) {
            $sql .= " AND category_id = ?";
            $values[] = $categoryId;
        }

        $allowedSort = ['price_asc' => 'ASC', 'price_desc' => 'DESC'];
        if (isset($allowedSort[$sort])) {
            $sql .= " ORDER BY price " . $allowedSort[$sort];
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($values);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);


        $categories = $pdo->query("SELECT * FROM categories")->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'products' => $products,
            'categories' => $categories
        ], JSON_UNESCAPED_UNICODE);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
}

function getProduct($pdo, $id) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            http_response_code(404);
            echo json_encode(['error' => 'Product not found']);
            return;
        }
        echo json_encode($product, JSON_UNESCAPED_UNICODE);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Database error']);
    }
}

function createProduct($pdo, $data) {
    if (empty($data['name']) || !isset($data['price']) || empty($data['category_id'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Missing required fields: name, price, category_id']);
        return;
    }

    try {
        $sql = "INSERT INTO products (category_id, name, description, price) VALUES (?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$data['category_id'], $data['name'], $data['description'] ?? '', $data['price']]);

        $newId = $pdo->lastInsertId();
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$newId]);
        
        http_response_code(201);
        echo json_encode($stmt->fetch(PDO::FETCH_ASSOC), JSON_UNESCAPED_UNICODE);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Database error while creating product']);
    }
}

function deleteProduct($pdo, $id) {
    try {
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$id]);

        if ($stmt->rowCount() > 0) {
            echo json_encode(['message' => 'Product deleted']);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Product not found']);
        }
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Database error during deletion']);
    }
}

function updateProduct($pdo, $id, $data) {
    
    try {
        $sql = "UPDATE products SET name = ?, price = ?, description = ?, category_id = ? WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$data['name'], $data['price'], $data['description'], $data['category_id'], $id]);
        echo json_encode(['message' => 'Product updated']);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Database error during update']);
    }
}