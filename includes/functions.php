<?php

function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function validateRequired($fields) {
    $errors = [];
    foreach ($fields as $field => $value) {
        if (empty($value)) {
            $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' is required';
        }
    }
    return $errors;
}

function formatCurrency($amount) {
    return 'Rs. ' . number_format($amount, 2) . ' PKR';
}

function formatDate($date, $format = 'Y-m-d H:i:s') {
    $dateObj = new DateTime($date);
    return $dateObj->format($format);
}

function generateRandomString($length = 10) {
    return substr(str_shuffle(str_repeat($x='0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ', ceil($length/strlen($x)) )),1,$length);
}

function uploadFile($file, $targetDir, $allowedTypes = ['jpg', 'jpeg', 'png', 'gif'], $maxSize = 2097152) {
    $result = ['success' => false, 'message' => '', 'filename' => ''];
    
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        $result['message'] = 'File upload error';
        return $result;
    }
    
    $fileName = basename($file['name']);
    $fileSize = $file['size'];
    $fileTmpName = $file['tmp_name'];
    $fileType = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    
    if (!in_array($fileType, $allowedTypes)) {
        $result['message'] = 'Only ' . implode(', ', $allowedTypes) . ' files are allowed';
        return $result;
    }
    
    if ($fileSize > $maxSize) {
        $result['message'] = 'File size must be less than ' . ($maxSize / 1024 / 1024) . 'MB';
        return $result;
    }
    
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0777, true);
    }
    
    $newFileName = uniqid() . '.' . $fileType;
    $targetPath = $targetDir . '/' . $newFileName;
    
    if (move_uploaded_file($fileTmpName, $targetPath)) {
        $result['success'] = true;
        $result['filename'] = $newFileName;
        $result['message'] = 'File uploaded successfully';
    } else {
        $result['message'] = 'Failed to move uploaded file';
    }
    
    return $result;
}

function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function redirect($url, $message = '', $type = 'success') {
    if (!empty($message)) {
        $_SESSION[$type] = $message;
    }
    header("Location: $url");
    exit;
}

function getSessionMessage($type) {
    if (isset($_SESSION[$type])) {
        $message = $_SESSION[$type];
        unset($_SESSION[$type]);
        return $message;
    }
    return '';
}

function paginate($query, $page = 1, $limit = 10) {
    $offset = ($page - 1) * $limit;
    
    $countQuery = "SELECT COUNT(*) as total FROM ($query) as count_table";
    $dataQuery = "$query LIMIT $limit OFFSET $offset";
    
    return [
        'query' => $dataQuery,
        'count_query' => $countQuery,
        'offset' => $offset,
        'limit' => $limit
    ];
}

function exportToCSV($data, $filename, $headers = []) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-cache, must-revalidate');
    header('Expires: 0');
    
    $output = fopen('php://output', 'w');
    
    if (!empty($headers)) {
        fputcsv($output, $headers);
    }
    
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    
    fclose($output);
    exit;
}

function logActivity($action, $details = '') {
    $logFile = __DIR__ . '/../logs/activity.log';
    $logDir = dirname($logFile);
    
    if (!is_dir($logDir)) {
        mkdir($logDir, 0777, true);
    }
    
    $timestamp = date('Y-m-d H:i:s');
    $user = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Unknown';
    $ip = $_SERVER['REMOTE_ADDR'];
    
    $logEntry = "[$timestamp] User: $user | IP: $ip | Action: $action | Details: $details" . PHP_EOL;
    
    file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
}

function calculateTax($amount, $taxRate = 0.05) {
    return $amount * $taxRate;
}

function calculateDiscount($amount, $discountPercent = 0) {
    return $amount * ($discountPercent / 100);
}

function calculateProfit($salePrice, $costPrice, $quantity) {
    return ($salePrice - $costPrice) * $quantity;
}

function isValidDate($date, $format = 'Y-m-d') {
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
}

function getLowStockProducts($conn, $threshold = 5) {
    $stmt = $conn->prepare("SELECT * FROM products WHERE stock <= ? ORDER BY stock ASC");
    $stmt->execute([$threshold]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getTodaySales($conn) {
    $stmt = $conn->prepare("SELECT COUNT(*) as count, SUM(total) as total FROM invoices WHERE DATE(created_at) = CURDATE()");
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getMonthSales($conn) {
    $stmt = $conn->prepare("SELECT COUNT(*) as count, SUM(total) as total FROM invoices WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())");
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getTopSellingProducts($conn, $limit = 5) {
    $stmt = $conn->prepare("
        SELECT p.*, SUM(ii.quantity) as total_sold 
        FROM products p 
        JOIN invoice_items ii ON p.id = ii.product_id 
        GROUP BY p.id 
        ORDER BY total_sold DESC 
        LIMIT ?
    ");
    $stmt->execute([$limit]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
