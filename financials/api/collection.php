<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';
require_once '../includes/functions.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    switch($method) {
        case 'GET':
            if($action === 'list') {
                $page = (int)($_GET['page'] ?? 1);
                $limit = (int)($_GET['limit'] ?? 10);
                $offset = ($page - 1) * $limit;
                
                $sql = "SELECT c.*, u.first_name, u.last_name as collector_name 
                        FROM collections c 
                        LEFT JOIN users u ON c.collected_by = u.id 
                        ORDER BY c.created_at DESC 
                        LIMIT :limit OFFSET :offset";
                
                $collections = $db->fetchAll($sql, ['limit' => $limit, 'offset' => $offset]);
                
                // Get total count
                $totalSql = "SELECT COUNT(*) as total FROM collections";
                $total = $db->fetchOne($totalSql)['total'];
                
                sendJsonResponse([
                    'success' => true,
                    'data' => $collections,
                    'pagination' => [
                        'page' => $page,
                        'limit' => $limit,
                        'total' => $total,
                        'pages' => ceil($total / $limit)
                    ]
                ]);
            } elseif($action === 'get') {
                $id = (int)$_GET['id'];
                $sql = "SELECT c.*, u.first_name, u.last_name as collector_name 
                        FROM collections c 
                        LEFT JOIN users u ON c.collected_by = u.id 
                        WHERE c.id = :id";
                
                $collection = $db->fetchOne($sql, ['id' => $id]);
                
                if($collection) {
                    sendJsonResponse(['success' => true, 'data' => $collection]);
                } else {
                    sendJsonResponse(['success' => false, 'message' => 'Collection not found'], 404);
                }
            }
            break;
            
        case 'POST':
            if($action === 'create') {
                $data = json_decode(file_get_contents('php://input'), true);
                
                $required = ['customer_name', 'amount', 'payment_method'];
                $missing = validateRequired($required, $data);
                
                if(!empty($missing)) {
                    sendJsonResponse(['success' => false, 'message' => 'Missing required fields: ' . implode(', ', $missing)], 400);
                }
                
                $collectionData = [
                    'transaction_id' => generateTransactionId('COL'),
                    'customer_name' => sanitizeInput($data['customer_name']),
                    'amount' => (float)$data['amount'],
                    'payment_method' => sanitizeInput($data['payment_method']),
                    'reference_number' => sanitizeInput($data['reference_number'] ?? ''),
                    'description' => sanitizeInput($data['description'] ?? ''),
                    'collected_by' => $_SESSION['user_id'] ?? 1
                ];
                
                $id = $db->insert('collections', $collectionData);
                
                logActivity('collection_created', "Created collection #{$id} from {$collectionData['customer_name']}");
                
                sendJsonResponse(['success' => true, 'data' => ['id' => $id]], 201);
            }
            break;
            
        case 'PUT':
            if($action === 'update') {
                $id = (int)$_GET['id'];
                $data = json_decode(file_get_contents('php://input'), true);
                
                $updateData = [];
                if(isset($data['customer_name'])) $updateData['customer_name'] = sanitizeInput($data['customer_name']);
                if(isset($data['amount'])) $updateData['amount'] = (float)$data['amount'];
                if(isset($data['payment_method'])) $updateData['payment_method'] = sanitizeInput($data['payment_method']);
                if(isset($data['reference_number'])) $updateData['reference_number'] = sanitizeInput($data['reference_number']);
                if(isset($data['description'])) $updateData['description'] = sanitizeInput($data['description']);
                if(isset($data['status'])) $updateData['status'] = sanitizeInput($data['status']);
                
                if(empty($updateData)) {
                    sendJsonResponse(['success' => false, 'message' => 'No data to update'], 400);
                }
                
                $rows = $db->update('collections', $updateData, 'id = :id', ['id' => $id]);
                
                if($rows > 0) {
                    logActivity('collection_updated', "Updated collection #{$id}");
                    sendJsonResponse(['success' => true, 'message' => 'Collection updated successfully']);
                } else {
                    sendJsonResponse(['success' => false, 'message' => 'Collection not found'], 404);
                }
            }
            break;
            
        case 'DELETE':
            if($action === 'delete') {
                $id = (int)$_GET['id'];
                
                $rows = $db->delete('collections', 'id = :id', ['id' => $id]);
                
                if($rows > 0) {
                    logActivity('collection_deleted', "Deleted collection #{$id}");
                    sendJsonResponse(['success' => true, 'message' => 'Collection deleted successfully']);
                } else {
                    sendJsonResponse(['success' => false, 'message' => 'Collection not found'], 404);
                }
            }
            break;
            
        default:
            sendJsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
    }
} catch(Exception $e) {
    sendJsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
}
?>
