<?php
// submit_request.php - Handle system request form submissions
session_start();
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $client_name = filter_input(INPUT_POST, 'client_name', FILTER_SANITIZE_SPECIAL_CHARS);
    $business_name = filter_input(INPUT_POST, 'business_name', FILTER_SANITIZE_SPECIAL_CHARS);
    $phone = filter_input(INPUT_POST, 'phone', FILTER_SANITIZE_SPECIAL_CHARS);
    $whatsapp = filter_input(INPUT_POST, 'whatsapp', FILTER_SANITIZE_SPECIAL_CHARS);
    $system_type = filter_input(INPUT_POST, 'system_type', FILTER_SANITIZE_SPECIAL_CHARS);
    $notes = filter_input(INPUT_POST, 'notes', FILTER_SANITIZE_SPECIAL_CHARS);

    // Bind request to user if logged in
    $user_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : null;
    $user_role = $_SESSION['user_role'] ?? '';

    if (empty($client_name) || empty($business_name) || empty($phone) || empty($system_type)) {
        $_SESSION['alert'] = [
            'type' => 'error',
            'message' => 'الرجاء ملء جميع الحقول المطلوبة بشكل صحيح.'
        ];
        $redirect = ($user_role === 'client') ? 'dashboard.php' : 'request.php';
        header("Location: $redirect");
        exit;
    }

    try {
        $stmt = $db->prepare("INSERT INTO requests (user_id, client_name, business_name, phone, whatsapp, system_type, notes, status, created_at) 
                              VALUES (:user_id, :client_name, :business_name, :phone, :whatsapp, :system_type, :notes, 'Pending', datetime('now', 'localtime'))");
        
        $stmt->execute([
            ':user_id' => $user_id,
            ':client_name' => $client_name,
            ':business_name' => $business_name,
            ':phone' => $phone,
            ':whatsapp' => $whatsapp ?: $phone, // Use phone if whatsapp is empty
            ':system_type' => $system_type,
            ':notes' => $notes
        ]);

        $_SESSION['alert'] = [
            'type' => 'success',
            'message' => 'تم إرسال طلبك بنجاح! سيتواصل معك فريق TransSystem في أقرب وقت.'
        ];
    } catch (PDOException $e) {
        $_SESSION['alert'] = [
            'type' => 'error',
            'message' => 'حدث خطأ أثناء حفظ طلبك: ' . $e->getMessage()
        ];
    }

    $redirect = ($user_role === 'client') ? 'dashboard.php' : 'request.php';
    header("Location: $redirect");
    exit;
} else {
    header("Location: index.php");
    exit;
}
