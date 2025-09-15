<?php
// Utility functions for the financial management system

function formatCurrency($amount, $currency = 'PHP') {
    return '₱' . number_format($amount, 2);
}

function formatDate($date, $format = 'Y-m-d') {
    return date($format, strtotime($date));
}

function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function generateTransactionId($prefix = 'TXN') {
    return $prefix . date('Ymd') . rand(1000, 9999);
}

function calculateAge($date) {
    $today = new DateTime();
    $birthDate = new DateTime($date);
    return $today->diff($birthDate)->y;
}

function getStatusClass($status) {
    $statusClasses = [
        'pending' => 'status-pending',
        'approved' => 'status-approved',
        'rejected' => 'status-rejected',
        'completed' => 'status-completed',
        'cancelled' => 'status-cancelled',
        'overdue' => 'status-overdue'
    ];
    
    return $statusClasses[$status] ?? 'status-default';
}

function sendJsonResponse($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function validateRequired($fields, $data) {
    $missing = [];
    foreach($fields as $field) {
        if(empty($data[$field])) {
            $missing[] = $field;
        }
    }
    return $missing;
}

function logActivity($action, $details, $userId = null) {
    global $db;
    
    $data = [
        'action' => $action,
        'details' => $details,
        'user_id' => $userId ?? $_SESSION['user_id'] ?? null,
        'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
        'created_at' => date('Y-m-d H:i:s')
    ];
    
    return $db->insert('activity_logs', $data);
}

// ---------- Domain helpers: Budgets ----------
function create_budget(array $data) {
    global $db;
    $required = ['budget_name', 'category', 'allocated_amount', 'period_start', 'period_end'];
    $missing = validateRequired($required, $data);
    if (!empty($missing)) {
        throw new InvalidArgumentException('Missing required fields: ' . implode(', ', $missing));
    }

    $payload = [
        'budget_name' => sanitizeInput($data['budget_name']),
        'category' => sanitizeInput($data['category']),
        'allocated_amount' => (float)$data['allocated_amount'],
        'period_start' => $data['period_start'],
        'period_end' => $data['period_end'],
        'status' => isset($data['status']) ? sanitizeInput($data['status']) : 'active',
        'created_by' => $_SESSION['user_id'] ?? null,
        'created_at' => date('Y-m-d H:i:s')
    ];

    $id = $db->insert('budgets', $payload);
    logActivity('budget_created', "Created budget '{$payload['budget_name']}' for {$payload['category']}");
    return $id;
}

function update_budget(int $id, array $data) {
    global $db;
    if ($id <= 0) {
        throw new InvalidArgumentException('Invalid budget id');
    }

    $update = [];
    if (isset($data['budget_name'])) $update['budget_name'] = sanitizeInput($data['budget_name']);
    if (isset($data['category'])) $update['category'] = sanitizeInput($data['category']);
    if (isset($data['allocated_amount'])) $update['allocated_amount'] = (float)$data['allocated_amount'];
    if (isset($data['period_start'])) $update['period_start'] = $data['period_start'];
    if (isset($data['period_end'])) $update['period_end'] = $data['period_end'];
    if (isset($data['status'])) $update['status'] = sanitizeInput($data['status']);

    if (empty($update)) {
        throw new InvalidArgumentException('No data to update');
    }

    $rows = $db->update('budgets', $update, 'id = :id', ['id' => $id]);
    if ($rows > 0) {
        logActivity('budget_updated', "Updated budget #{$id}");
    }
    return $rows;
}

function delete_budget(int $id) {
    global $db;
    if ($id <= 0) {
        throw new InvalidArgumentException('Invalid budget id');
    }
    $rows = $db->delete('budgets', 'id = :id', ['id' => $id]);
    if ($rows > 0) {
        logActivity('budget_deleted', "Deleted budget #{$id}");
    }
    return $rows;
}
?>
