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
                
                $sql = "SELECT je.*, u.first_name, u.last_name as creator_name 
                        FROM journal_entries je 
                        LEFT JOIN users u ON je.created_by = u.id 
                        ORDER BY je.created_at DESC 
                        LIMIT :limit OFFSET :offset";
                
                $entries = $db->fetchAll($sql, ['limit' => $limit, 'offset' => $offset]);
                
                // Get total count
                $totalSql = "SELECT COUNT(*) as total FROM journal_entries";
                $total = $db->fetchOne($totalSql)['total'];
                
                sendJsonResponse([
                    'success' => true,
                    'data' => $entries,
                    'pagination' => [
                        'page' => $page,
                        'limit' => $limit,
                        'total' => $total,
                        'pages' => ceil($total / $limit)
                    ]
                ]);
            } elseif($action === 'get') {
                $id = (int)$_GET['id'];
                $sql = "SELECT je.*, u.first_name, u.last_name as creator_name 
                        FROM journal_entries je 
                        LEFT JOIN users u ON je.created_by = u.id 
                        WHERE je.id = :id";
                
                $entry = $db->fetchOne($sql, ['id' => $id]);
                
                if($entry) {
                    // Get journal entry lines
                    $linesSql = "SELECT jel.*, coa.account_code, coa.account_name 
                                FROM journal_entry_lines jel 
                                LEFT JOIN chart_of_accounts coa ON jel.account_id = coa.id 
                                WHERE jel.journal_entry_id = :id";
                    $lines = $db->fetchAll($linesSql, ['id' => $id]);
                    
                    $entry['lines'] = $lines;
                    sendJsonResponse(['success' => true, 'data' => $entry]);
                } else {
                    sendJsonResponse(['success' => false, 'message' => 'Journal entry not found'], 404);
                }
            }
            break;
            
        case 'POST':
            if($action === 'create') {
                $data = json_decode(file_get_contents('php://input'), true);
                
                $required = ['entry_number', 'entry_date', 'description', 'lines'];
                $missing = validateRequired($required, $data);
                
                if(!empty($missing)) {
                    sendJsonResponse(['success' => false, 'message' => 'Missing required fields: ' . implode(', ', $missing)], 400);
                }
                
                // Validate that debits equal credits
                $totalDebit = 0;
                $totalCredit = 0;
                
                foreach($data['lines'] as $line) {
                    $totalDebit += (float)$line['debit_amount'];
                    $totalCredit += (float)$line['credit_amount'];
                }
                
                if($totalDebit !== $totalCredit) {
                    sendJsonResponse(['success' => false, 'message' => 'Total debits must equal total credits'], 400);
                }
                
                // Start transaction
                $db->getConnection()->beginTransaction();
                
                try {
                    // Insert journal entry
                    $entryData = [
                        'entry_number' => sanitizeInput($data['entry_number']),
                        'entry_date' => $data['entry_date'],
                        'description' => sanitizeInput($data['description']),
                        'total_debit' => $totalDebit,
                        'total_credit' => $totalCredit,
                        'status' => 'draft',
                        'created_by' => $_SESSION['user_id'] ?? 1
                    ];
                    
                    $entryId = $db->insert('journal_entries', $entryData);
                    
                    // Insert journal entry lines
                    foreach($data['lines'] as $line) {
                        $lineData = [
                            'journal_entry_id' => $entryId,
                            'account_id' => (int)$line['account_id'],
                            'debit_amount' => (float)$line['debit_amount'],
                            'credit_amount' => (float)$line['credit_amount'],
                            'description' => sanitizeInput($line['description'] ?? '')
                        ];
                        
                        $db->insert('journal_entry_lines', $lineData);
                    }
                    
                    $db->getConnection()->commit();
                    
                    logActivity('journal_entry_created', "Created journal entry #{$entryId} - {$entryData['entry_number']}");
                    
                    sendJsonResponse(['success' => true, 'data' => ['id' => $entryId]], 201);
                    
                } catch(Exception $e) {
                    $db->getConnection()->rollBack();
                    throw $e;
                }
            }
            break;
            
        case 'PUT':
            if($action === 'update') {
                $id = (int)$_GET['id'];
                $data = json_decode(file_get_contents('php://input'), true);
                
                $updateData = [];
                if(isset($data['entry_date'])) $updateData['entry_date'] = $data['entry_date'];
                if(isset($data['description'])) $updateData['description'] = sanitizeInput($data['description']);
                if(isset($data['status'])) $updateData['status'] = sanitizeInput($data['status']);
                
                if(empty($updateData)) {
                    sendJsonResponse(['success' => false, 'message' => 'No data to update'], 400);
                }
                
                $rows = $db->update('journal_entries', $updateData, 'id = :id', ['id' => $id]);
                
                if($rows > 0) {
                    logActivity('journal_entry_updated', "Updated journal entry #{$id}");
                    sendJsonResponse(['success' => true, 'message' => 'Journal entry updated successfully']);
                } else {
                    sendJsonResponse(['success' => false, 'message' => 'Journal entry not found'], 404);
                }
            }
            break;
            
        case 'DELETE':
            if($action === 'delete') {
                $id = (int)$_GET['id'];
                
                // Start transaction
                $db->getConnection()->beginTransaction();
                
                try {
                    // Delete journal entry lines first (due to foreign key constraint)
                    $db->delete('journal_entry_lines', 'journal_entry_id = :id', ['id' => $id]);
                    
                    // Delete journal entry
                    $rows = $db->delete('journal_entries', 'id = :id', ['id' => $id]);
                    
                    $db->getConnection()->commit();
                    
                    if($rows > 0) {
                        logActivity('journal_entry_deleted', "Deleted journal entry #{$id}");
                        sendJsonResponse(['success' => true, 'message' => 'Journal entry deleted successfully']);
                    } else {
                        sendJsonResponse(['success' => false, 'message' => 'Journal entry not found'], 404);
                    }
                    
                } catch(Exception $e) {
                    $db->getConnection()->rollBack();
                    throw $e;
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
