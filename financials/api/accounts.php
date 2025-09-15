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
            if($action === 'list_payable') {
                $page = (int)($_GET['page'] ?? 1);
                $limit = (int)($_GET['limit'] ?? 10);
                $offset = ($page - 1) * $limit;
                
                $sql = "SELECT * FROM accounts_payable 
                        ORDER BY created_at DESC 
                        LIMIT :limit OFFSET :offset";
                
                $payables = $db->fetchAll($sql, ['limit' => $limit, 'offset' => $offset]);
                
                // Get total count
                $totalSql = "SELECT COUNT(*) as total FROM accounts_payable";
                $total = $db->fetchOne($totalSql)['total'];
                
                sendJsonResponse([
                    'success' => true,
                    'data' => $payables,
                    'pagination' => [
                        'page' => $page,
                        'limit' => $limit,
                        'total' => $total,
                        'pages' => ceil($total / $limit)
                    ]
                ]);
            } elseif($action === 'list_receivable') {
                $page = (int)($_GET['page'] ?? 1);
                $limit = (int)($_GET['limit'] ?? 10);
                $offset = ($page - 1) * $limit;
                
                $sql = "SELECT * FROM accounts_receivable 
                        ORDER BY created_at DESC 
                        LIMIT :limit OFFSET :offset";
                
                $receivables = $db->fetchAll($sql, ['limit' => $limit, 'offset' => $offset]);
                
                // Get total count
                $totalSql = "SELECT COUNT(*) as total FROM accounts_receivable";
                $total = $db->fetchOne($totalSql)['total'];
                
                sendJsonResponse([
                    'success' => true,
                    'data' => $receivables,
                    'pagination' => [
                        'page' => $page,
                        'limit' => $limit,
                        'total' => $total,
                        'pages' => ceil($total / $limit)
                    ]
                ]);
            } elseif($action === 'chart') {
                $sql = "SELECT * FROM chart_of_accounts WHERE is_active = 1 ORDER BY account_code";
                $accounts = $db->fetchAll($sql);
                
                sendJsonResponse(['success' => true, 'data' => $accounts]);
            } elseif($action === 'get_payable') {
                $id = (int)$_GET['id'];
                $sql = "SELECT * FROM accounts_payable WHERE id = :id";
                $payable = $db->fetchOne($sql, ['id' => $id]);
                
                if($payable) {
                    sendJsonResponse(['success' => true, 'data' => $payable]);
                } else {
                    sendJsonResponse(['success' => false, 'message' => 'Accounts payable not found'], 404);
                }
            } elseif($action === 'get_receivable') {
                $id = (int)$_GET['id'];
                $sql = "SELECT * FROM accounts_receivable WHERE id = :id";
                $receivable = $db->fetchOne($sql, ['id' => $id]);
                
                if($receivable) {
                    sendJsonResponse(['success' => true, 'data' => $receivable]);
                } else {
                    sendJsonResponse(['success' => false, 'message' => 'Accounts receivable not found'], 404);
                }
            }
            break;
            
        case 'POST':
            if($action === 'create_payable') {
                $data = json_decode(file_get_contents('php://input'), true);
                
                $required = ['vendor_name', 'invoice_number', 'invoice_date', 'due_date', 'amount'];
                $missing = validateRequired($required, $data);
                
                if(!empty($missing)) {
                    sendJsonResponse(['success' => false, 'message' => 'Missing required fields: ' . implode(', ', $missing)], 400);
                }
                
                $payableData = [
                    'vendor_name' => sanitizeInput($data['vendor_name']),
                    'invoice_number' => sanitizeInput($data['invoice_number']),
                    'invoice_date' => $data['invoice_date'],
                    'due_date' => $data['due_date'],
                    'amount' => (float)$data['amount'],
                    'paid_amount' => 0,
                    'status' => 'open',
                    'description' => sanitizeInput($data['description'] ?? '')
                ];
                
                $id = $db->insert('accounts_payable', $payableData);
                
                logActivity('accounts_payable_created', "Created accounts payable #{$id} for {$payableData['vendor_name']}");
                
                sendJsonResponse(['success' => true, 'data' => ['id' => $id]], 201);
            } elseif($action === 'create_receivable') {
                $data = json_decode(file_get_contents('php://input'), true);
                
                $required = ['customer_name', 'invoice_number', 'invoice_date', 'due_date', 'amount'];
                $missing = validateRequired($required, $data);
                
                if(!empty($missing)) {
                    sendJsonResponse(['success' => false, 'message' => 'Missing required fields: ' . implode(', ', $missing)], 400);
                }
                
                $receivableData = [
                    'customer_name' => sanitizeInput($data['customer_name']),
                    'invoice_number' => sanitizeInput($data['invoice_number']),
                    'invoice_date' => $data['invoice_date'],
                    'due_date' => $data['due_date'],
                    'amount' => (float)$data['amount'],
                    'paid_amount' => 0,
                    'status' => 'open',
                    'description' => sanitizeInput($data['description'] ?? '')
                ];
                
                $id = $db->insert('accounts_receivable', $receivableData);
                
                logActivity('accounts_receivable_created', "Created accounts receivable #{$id} for {$receivableData['customer_name']}");
                
                sendJsonResponse(['success' => true, 'data' => ['id' => $id]], 201);
            }
            break;
            
        case 'PUT':
            if($action === 'update_payable') {
                $id = (int)$_GET['id'];
                $data = json_decode(file_get_contents('php://input'), true);
                
                $updateData = [];
                if(isset($data['vendor_name'])) $updateData['vendor_name'] = sanitizeInput($data['vendor_name']);
                if(isset($data['invoice_number'])) $updateData['invoice_number'] = sanitizeInput($data['invoice_number']);
                if(isset($data['invoice_date'])) $updateData['invoice_date'] = $data['invoice_date'];
                if(isset($data['due_date'])) $updateData['due_date'] = $data['due_date'];
                if(isset($data['amount'])) $updateData['amount'] = (float)$data['amount'];
                if(isset($data['paid_amount'])) $updateData['paid_amount'] = (float)$data['paid_amount'];
                if(isset($data['status'])) $updateData['status'] = sanitizeInput($data['status']);
                if(isset($data['description'])) $updateData['description'] = sanitizeInput($data['description']);
                
                if(empty($updateData)) {
                    sendJsonResponse(['success' => false, 'message' => 'No data to update'], 400);
                }
                
                $rows = $db->update('accounts_payable', $updateData, 'id = :id', ['id' => $id]);
                
                if($rows > 0) {
                    logActivity('accounts_payable_updated', "Updated accounts payable #{$id}");
                    sendJsonResponse(['success' => true, 'message' => 'Accounts payable updated successfully']);
                } else {
                    sendJsonResponse(['success' => false, 'message' => 'Accounts payable not found'], 404);
                }
            } elseif($action === 'update_receivable') {
                $id = (int)$_GET['id'];
                $data = json_decode(file_get_contents('php://input'), true);
                
                $updateData = [];
                if(isset($data['customer_name'])) $updateData['customer_name'] = sanitizeInput($data['customer_name']);
                if(isset($data['invoice_number'])) $updateData['invoice_number'] = sanitizeInput($data['invoice_number']);
                if(isset($data['invoice_date'])) $updateData['invoice_date'] = $data['invoice_date'];
                if(isset($data['due_date'])) $updateData['due_date'] = $data['due_date'];
                if(isset($data['amount'])) $updateData['amount'] = (float)$data['amount'];
                if(isset($data['paid_amount'])) $updateData['paid_amount'] = (float)$data['paid_amount'];
                if(isset($data['status'])) $updateData['status'] = sanitizeInput($data['status']);
                if(isset($data['description'])) $updateData['description'] = sanitizeInput($data['description']);
                
                if(empty($updateData)) {
                    sendJsonResponse(['success' => false, 'message' => 'No data to update'], 400);
                }
                
                $rows = $db->update('accounts_receivable', $updateData, 'id = :id', ['id' => $id]);
                
                if($rows > 0) {
                    logActivity('accounts_receivable_updated', "Updated accounts receivable #{$id}");
                    sendJsonResponse(['success' => true, 'message' => 'Accounts receivable updated successfully']);
                } else {
                    sendJsonResponse(['success' => false, 'message' => 'Accounts receivable not found'], 404);
                }
            }
            break;
            
        case 'DELETE':
            if($action === 'delete_payable') {
                $id = (int)$_GET['id'];
                
                $rows = $db->delete('accounts_payable', 'id = :id', ['id' => $id]);
                
                if($rows > 0) {
                    logActivity('accounts_payable_deleted', "Deleted accounts payable #{$id}");
                    sendJsonResponse(['success' => true, 'message' => 'Accounts payable deleted successfully']);
                } else {
                    sendJsonResponse(['success' => false, 'message' => 'Accounts payable not found'], 404);
                }
            } elseif($action === 'delete_receivable') {
                $id = (int)$_GET['id'];
                
                $rows = $db->delete('accounts_receivable', 'id = :id', ['id' => $id]);
                
                if($rows > 0) {
                    logActivity('accounts_receivable_deleted', "Deleted accounts receivable #{$id}");
                    sendJsonResponse(['success' => true, 'message' => 'Accounts receivable deleted successfully']);
                } else {
                    sendJsonResponse(['success' => false, 'message' => 'Accounts receivable not found'], 404);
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
