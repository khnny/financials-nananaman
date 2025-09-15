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
                
                $sql = "SELECT d.*, u.first_name, u.last_name as creator_name 
                        FROM disbursements d 
                        LEFT JOIN users u ON d.created_by = u.id 
                        ORDER BY d.created_at DESC 
                        LIMIT :limit OFFSET :offset";
                
                $disbursements = $db->fetchAll($sql, ['limit' => $limit, 'offset' => $offset]);
                
                // Get total count
                $totalSql = "SELECT COUNT(*) as total FROM disbursements";
                $total = $db->fetchOne($totalSql)['total'];
                
                sendJsonResponse([
                    'success' => true,
                    'data' => $disbursements,
                    'pagination' => [
                        'page' => $page,
                        'limit' => $limit,
                        'total' => $total,
                        'pages' => ceil($total / $limit)
                    ]
                ]);
            } elseif($action === 'get') {
                $id = (int)$_GET['id'];
                $sql = "SELECT d.*, u.first_name, u.last_name as creator_name 
                        FROM disbursements d 
                        LEFT JOIN users u ON d.created_by = u.id 
                        WHERE d.id = :id";
                
                $disbursement = $db->fetchOne($sql, ['id' => $id]);
                
                if($disbursement) {
                    sendJsonResponse(['success' => true, 'data' => $disbursement]);
                } else {
                    sendJsonResponse(['success' => false, 'message' => 'Disbursement not found'], 404);
                }
            }
            break;
            
        case 'POST':
            if($action === 'create') {
                $data = json_decode(file_get_contents('php://input'), true);
                
                $required = ['payee', 'amount', 'category', 'payment_method'];
                $missing = validateRequired($required, $data);
                
                if(!empty($missing)) {
                    sendJsonResponse(['success' => false, 'message' => 'Missing required fields: ' . implode(', ', $missing)], 400);
                }
                
                $disbursementData = [
                    'transaction_id' => generateTransactionId('DIS'),
                    'payee' => sanitizeInput($data['payee']),
                    'amount' => (float)$data['amount'],
                    'category' => sanitizeInput($data['category']),
                    'description' => sanitizeInput($data['description'] ?? ''),
                    'payment_method' => sanitizeInput($data['payment_method']),
                    'check_number' => sanitizeInput($data['check_number'] ?? ''),
                    'bank_reference' => sanitizeInput($data['bank_reference'] ?? ''),
                    'created_by' => $_SESSION['user_id'] ?? 1
                ];
                
                $id = $db->insert('disbursements', $disbursementData);
                
                logActivity('disbursement_created', "Created disbursement #{$id} for {$disbursementData['payee']}");
                
                sendJsonResponse(['success' => true, 'data' => ['id' => $id]], 201);
            }
            break;
            
        case 'PUT':
            if($action === 'update') {
                $id = (int)$_GET['id'];
                $data = json_decode(file_get_contents('php://input'), true);
                
                $updateData = [];
                if(isset($data['payee'])) $updateData['payee'] = sanitizeInput($data['payee']);
                if(isset($data['amount'])) $updateData['amount'] = (float)$data['amount'];
                if(isset($data['category'])) $updateData['category'] = sanitizeInput($data['category']);
                if(isset($data['description'])) $updateData['description'] = sanitizeInput($data['description']);
                if(isset($data['payment_method'])) $updateData['payment_method'] = sanitizeInput($data['payment_method']);
                if(isset($data['check_number'])) $updateData['check_number'] = sanitizeInput($data['check_number']);
                if(isset($data['bank_reference'])) $updateData['bank_reference'] = sanitizeInput($data['bank_reference']);
                if(isset($data['status'])) $updateData['status'] = sanitizeInput($data['status']);
                
                if(empty($updateData)) {
                    sendJsonResponse(['success' => false, 'message' => 'No data to update'], 400);
                }
                
                $rows = $db->update('disbursements', $updateData, 'id = :id', ['id' => $id]);
                
                if($rows > 0) {
                    logActivity('disbursement_updated', "Updated disbursement #{$id}");
                    sendJsonResponse(['success' => true, 'message' => 'Disbursement updated successfully']);
                } else {
                    sendJsonResponse(['success' => false, 'message' => 'Disbursement not found'], 404);
                }
            } elseif($action === 'approve') {
                $id = (int)$_GET['id'];
                
                $updateData = [
                    'status' => 'approved',
                    'approved_by' => $_SESSION['user_id'] ?? 1,
                    'approved_at' => date('Y-m-d H:i:s')
                ];
                
                $rows = $db->update('disbursements', $updateData, 'id = :id', ['id' => $id]);
                
                if($rows > 0) {
                    logActivity('disbursement_approved', "Approved disbursement #{$id}");
                    sendJsonResponse(['success' => true, 'message' => 'Disbursement approved successfully']);
                } else {
                    sendJsonResponse(['success' => false, 'message' => 'Disbursement not found'], 404);
                }
            } elseif ($action === 'complete') {
                $id = (int)$_GET['id'];
                $rows = $db->update('disbursements', ['status' => 'completed'], 'id = :id', ['id' => $id]);
                if ($rows > 0) {
                    logActivity('disbursement_completed', "Completed disbursement #{$id}");
                    sendJsonResponse(['success' => true, 'message' => 'Disbursement marked completed']);
                } else {
                    sendJsonResponse(['success' => false, 'message' => 'Disbursement not found'], 404);
                }
            }
            break;
            
        case 'DELETE':
            if($action === 'delete') {
                $id = (int)$_GET['id'];
                
                $rows = $db->delete('disbursements', 'id = :id', ['id' => $id]);
                
                if($rows > 0) {
                    logActivity('disbursement_deleted', "Deleted disbursement #{$id}");
                    sendJsonResponse(['success' => true, 'message' => 'Disbursement deleted successfully']);
                } else {
                    sendJsonResponse(['success' => false, 'message' => 'Disbursement not found'], 404);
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
