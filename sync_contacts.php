<?php
require_once 'includes/auth.php';
require_once 'models/Customer.php';

$auth = new Auth();
$auth->requireLogin();

$customer = new Customer();

// Handle different actions
$action = $_GET['action'] ?? 'sync';

switch ($action) {
    case 'sync':
        syncAllContactsToWhatsApp();
        break;
    case 'download_all':
        downloadAllContacts();
        break;
    case 'sync_single':
        $customerId = intval($_GET['id']);
        syncSingleContact($customerId);
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}

function syncAllContactsToWhatsApp() {
    global $customer;
    
    try {
        // Get all customers
        $customers = $customer->getAll();
        
        if (empty($customers)) {
            echo json_encode(['success' => false, 'message' => 'No customers found']);
            return;
        }
        
        // Generate combined vCard for all customers
        $allContactsVCards = "";
        
        foreach ($customers as $cust) {
            $vcard = generateCustomerVCard($cust);
            $allContactsVCards .= $vcard . "\r\n";
        }
        
        // Create a single file with all contacts
        $filename = 'manzar_computer_all_contacts_' . date('Y-m-d') . '.vcf';
        
        // Set headers for download
        header('Content-Type: text/vcard; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($allContactsVCards));
        header('Cache-Control: private, no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');
        
        echo $allContactsVCards;
        exit;
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

function syncSingleContact($customerId) {
    global $customer;
    
    try {
        $cust = $customer->getById($customerId);
        
        if (!$cust) {
            echo json_encode(['success' => false, 'message' => 'Customer not found']);
            return;
        }
        
        // Generate single vCard
        $vcard = generateCustomerVCard($cust);
        
        // Set headers for download
        $filename = 'contact_' . preg_replace('/[^a-zA-Z0-9]/', '_', $cust['name']) . '.vcf';
        
        header('Content-Type: text/vcard; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($vcard));
        header('Cache-Control: private, no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');
        
        echo $vcard;
        exit;
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

function downloadAllContacts() {
    global $customer;
    
    try {
        $customers = $customer->getAll();
        
        if (empty($customers)) {
            echo json_encode(['success' => false, 'message' => 'No customers found']);
            return;
        }
        
        // Create CSV format for easy import
        $csvContent = "Name,Phone,Email,Address,Customer Since\n";
        
        foreach ($customers as $cust) {
            $name = str_replace(',', ';', $cust['name'] ?? '');
            $phone = str_replace(',', ';', $cust['phone'] ?? '');
            $email = str_replace(',', ';', $cust['email'] ?? '');
            $address = str_replace(',', ';', $cust['address'] ?? '');
            $created = date('Y-m-d', strtotime($cust['created_at']));
            
            $csvContent .= "$name,$phone,$email,$address,$created\n";
        }
        
        // Set headers for CSV download
        $filename = 'manzar_computer_customers_' . date('Y-m-d') . '.csv';
        
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($csvContent));
        header('Cache-Control: private, no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');
        
        echo $csvContent;
        exit;
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

function generateCustomerVCard($customer) {
    $name = $customer['name'] ?? '';
    $phone = $customer['phone'] ?? '';
    $email = $customer['email'] ?? '';
    $address = $customer['address'] ?? '';
    
    // Handle 'C' suffix - separate as last name
    $firstName = $name;
    $lastName = '';
    
    if (str_ends_with($name, 'C') && strlen($name) > 1) {
        $firstName = substr($name, 0, -1);
        $lastName = 'C';
    } elseif (strpos($name, ' ') !== false) {
        $nameParts = explode(' ', $name, 2);
        $firstName = $nameParts[0] ?? '';
        $lastName = $nameParts[1] ?? '';
    }
    
    // Generate unique identifier
    $uid = 'customer_' . $customer['id'] . '_' . time() . '@manzarpos.com';
    
    // Escape special characters
    $name = escapeVCard($name);
    $firstName = escapeVCard($firstName);
    $lastName = escapeVCard($lastName);
    $phone = escapeVCard($phone);
    $email = escapeVCard($email);
    $address = escapeVCard($address);
    
    $vcard = "BEGIN:VCARD\r\n";
    $vcard .= "VERSION:3.0\r\n";
    $vcard .= "FN:" . $name . "\r\n";
    $vcard .= "N:" . $lastName . ";" . $firstName . ";;;\r\n";
    $vcard .= "UID:" . $uid . "\r\n";
    
    if (!empty($phone)) {
        $vcard .= "TEL;TYPE=CELL,MAIN:" . $phone . "\r\n";
        $vcard .= "TEL;TYPE=VOICE:" . $phone . "\r\n";
    }
    
    if (!empty($email)) {
        $vcard .= "EMAIL;TYPE=INTERNET,HOME:" . $email . "\r\n";
    }
    
    if (!empty($address)) {
        $vcard .= "ADR;TYPE=HOME:;;" . $address . ";;;;\r\n";
    }
    
    $vcard .= "ORG:MANZAR COMPUTER\r\n";
    $vcard .= "TITLE:Customer\r\n";
    $vcard .= "URL:https://manzarpos.com\r\n";
    $vcard .= "NOTE:Customer from MANZAR COMPUTER POS System - Since " . date('Y-m-d', strtotime($customer['created_at'])) . "\r\n";
    $vcard .= "REV:" . date('YmdHis') . "Z\r\n";
    $vcard .= "END:VCARD";
    
    return $vcard;
}

function escapeVCard($value) {
    $value = str_replace('\\', '\\\\', $value);
    $value = str_replace(',', '\\,', $value);
    $value = str_replace(';', '\\;', $value);
    $value = str_replace(':', '\\:', $value);
    $value = str_replace("\n", '\\n', $value);
    $value = str_replace("\r", '', $value);
    return $value;
}
?>
