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
                
                $sql = "SELECT b.*, u.first_name, u.last_name as creator_name 
                        FROM budgets b 
                        LEFT JOIN users u ON b.created_by = u.id 
                        ORDER BY b.created_at DESC 
                        LIMIT :limit OFFSET :offset";
                
                $budgets = $db->fetchAll($sql, ['limit' => $limit, 'offset' => $offset]);
                
                // Get total count
                $totalSql = "SELECT COUNT(*) as total FROM budgets";
                $total = $db->fetchOne($totalSql)['total'];
                
                sendJsonResponse([
                    'success' => true,
                    'data' => $budgets,
                    'pagination' => [
                        'page' => $page,
                        'limit' => $limit,
                        'total' => $total,
                        'pages' => ceil($total / $limit)
                    ]
                ]);
            } elseif($action === 'get') {
                $id = (int)$_GET['id'];
                $sql = "SELECT b.*, u.first_name, u.last_name as creator_name 
                        FROM budgets b 
                        LEFT JOIN users u ON b.created_by = u.id 
                        WHERE b.id = :id";
                
                $budget = $db->fetchOne($sql, ['id' => $id]);
                
                if($budget) {
                    sendJsonResponse(['success' => true, 'data' => $budget]);
                } else {
                    sendJsonResponse(['success' => false, 'message' => 'Budget not found'], 404);
                }
            }
            break;
            
        case 'POST':
            if($action === 'create') {
                $data = json_decode(file_get_contents('php://input'), true);
                
                $required = ['budget_name', 'category', 'allocated_amount', 'period_start', 'period_end'];
                $missing = validateRequired($required, $data);
                
                if(!empty($missing)) {
                    sendJsonResponse(['success' => false, 'message' => 'Missing required fields: ' . implode(', ', $missing)], 400);
                }
                
                $budgetData = [
                    'budget_name' => sanitizeInput($data['budget_name']),
                    'category' => sanitizeInput($data['category']),
                    'allocated_amount' => (float)$data['allocated_amount'],
                    'period_start' => $data['period_start'],
                    'period_end' => $data['period_end'],
                    'created_by' => $_SESSION['user_id'] ?? 1
                ];
                
                $id = $db->insert('budgets', $budgetData);
                
                logActivity('budget_created', "Created budget '{$budgetData['budget_name']}' for {$budgetData['category']}");
                
                sendJsonResponse(['success' => true, 'data' => ['id' => $id]], 201);
            }
            break;
            
        case 'PUT':
            if($action === 'update') {
                $id = (int)$_GET['id'];
                $data = json_decode(file_get_contents('php://input'), true);
                
                $updateData = [];
                if(isset($data['budget_name'])) $updateData['budget_name'] = sanitizeInput($data['budget_name']);
                if(isset($data['category'])) $updateData['category'] = sanitizeInput($data['category']);
                if(isset($data['allocated_amount'])) $updateData['allocated_amount'] = (float)$data['allocated_amount'];
                if(isset($data['period_start'])) $updateData['period_start'] = $data['period_start'];
                if(isset($data['period_end'])) $updateData['period_end'] = $data['period_end'];
                if(isset($data['status'])) $updateData['status'] = sanitizeInput($data['status']);
                
                if(empty($updateData)) {
                    sendJsonResponse(['success' => false, 'message' => 'No data to update'], 400);
                }
                
                $rows = $db->update('budgets', $updateData, 'id = :id', ['id' => $id]);
                
                if($rows > 0) {
                    logActivity('budget_updated', "Updated budget #{$id}");
                    sendJsonResponse(['success' => true, 'message' => 'Budget updated successfully']);
                } else {
                    sendJsonResponse(['success' => false, 'message' => 'Budget not found'], 404);
                }
            }
            break;
            
        case 'DELETE':
            if($action === 'delete') {
                $id = (int)$_GET['id'];
                
                $rows = $db->delete('budgets', 'id = :id', ['id' => $id]);
                
                if($rows > 0) {
                    logActivity('budget_deleted', "Deleted budget #{$id}");
                    sendJsonResponse(['success' => true, 'message' => 'Budget deleted successfully']);
                } else {
                    sendJsonResponse(['success' => false, 'message' => 'Budget not found'], 404);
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
