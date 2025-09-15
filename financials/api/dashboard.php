<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';
require_once '../includes/functions.php';

try {
    // Get financial summary
    $summary = [];
    
    // Total disbursements this month
    $disbursementsSql = "SELECT COALESCE(SUM(amount), 0) as total 
                        FROM disbursements 
                        WHERE MONTH(created_at) = MONTH(CURRENT_DATE()) 
                        AND YEAR(created_at) = YEAR(CURRENT_DATE())";
    $summary['total_disbursements'] = $db->fetchOne($disbursementsSql)['total'];
    
    // Total collections this month
    $collectionsSql = "SELECT COALESCE(SUM(amount), 0) as total 
                      FROM collections 
                      WHERE MONTH(collected_at) = MONTH(CURRENT_DATE()) 
                      AND YEAR(collected_at) = YEAR(CURRENT_DATE())";
    $summary['total_collections'] = $db->fetchOne($collectionsSql)['total'];
    
    // Total accounts payable
    $apSql = "SELECT COALESCE(SUM(amount - paid_amount), 0) as total 
              FROM accounts_payable 
              WHERE status IN ('open', 'partial')";
    $summary['total_payable'] = $db->fetchOne($apSql)['total'];
    
    // Total accounts receivable
    $arSql = "SELECT COALESCE(SUM(amount - paid_amount), 0) as total 
              FROM accounts_receivable 
              WHERE status IN ('open', 'partial')";
    $summary['total_receivable'] = $db->fetchOne($arSql)['total'];
    
    // Recent transactions
    $recentSql = "SELECT 'disbursement' as type, transaction_id, payee as name, amount, created_at, status
                  FROM disbursements 
                  WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                  UNION ALL
                  SELECT 'collection' as type, transaction_id, customer_name as name, amount, collected_at as created_at, status
                  FROM collections 
                  WHERE collected_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                  ORDER BY created_at DESC 
                  LIMIT 10";
    $recent_transactions = $db->fetchAll($recentSql);
    
    // Budget status
    $budgetSql = "SELECT category, allocated_amount, spent_amount, 
                  (allocated_amount - spent_amount) as remaining_amount,
                  ROUND((spent_amount / allocated_amount) * 100, 2) as percentage_used
                  FROM budgets 
                  WHERE status = 'active' 
                  AND period_start <= CURRENT_DATE() 
                  AND period_end >= CURRENT_DATE()";
    $budget_status = $db->fetchAll($budgetSql);
    
    // Monthly trends (last 6 months)
    $trendsSql = "SELECT 
                    DATE_FORMAT(created_at, '%Y-%m') as month,
                    SUM(amount) as disbursements
                  FROM disbursements 
                  WHERE created_at >= DATE_SUB(CURRENT_DATE(), INTERVAL 6 MONTH)
                  GROUP BY DATE_FORMAT(created_at, '%Y-%m')
                  ORDER BY month";
    $disbursement_trends = $db->fetchAll($trendsSql);
    
    $trendsSql2 = "SELECT 
                     DATE_FORMAT(collected_at, '%Y-%m') as month,
                     SUM(amount) as collections
                   FROM collections 
                   WHERE collected_at >= DATE_SUB(CURRENT_DATE(), INTERVAL 6 MONTH)
                   GROUP BY DATE_FORMAT(collected_at, '%Y-%m')
                   ORDER BY month";
    $collection_trends = $db->fetchAll($trendsSql2);
    
    sendJsonResponse([
        'success' => true,
        'data' => [
            'summary' => $summary,
            'recent_transactions' => $recent_transactions,
            'budget_status' => $budget_status,
            'trends' => [
                'disbursements' => $disbursement_trends,
                'collections' => $collection_trends
            ]
        ]
    ]);
    
} catch(Exception $e) {
    sendJsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
}
?>
