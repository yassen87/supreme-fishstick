<?php
session_start();
require_once __DIR__ . '/../db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$id_token = trim($_POST['credential'] ?? '');
if (!$id_token) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing credential']);
    exit;
}

$google_config = config('google_oauth');
$client_id = $google_config['client_id'] ?? '';

if (!$client_id) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Google OAuth not configured']);
    exit;
}

// Verify the ID token with Google
$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => 'https://oauth2.googleapis.com/tokeninfo?id_token=' . urlencode($id_token),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 10,
    CURLOPT_SSL_VERIFYPEER => true,
]);
$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($http_code !== 200 || !$response) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Invalid Google token']);
    exit;
}

$payload = json_decode($response, true);
if (!$payload || !isset($payload['sub'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Invalid token payload']);
    exit;
}

// Verify audience matches our client ID
if ($payload['aud'] !== $client_id) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Token audience mismatch']);
    exit;
}

$google_id = $payload['sub'];
$email = $payload['email'] ?? '';
$name = $payload['name'] ?? '';
$picture = $payload['picture'] ?? '';
$given_name = $payload['given_name'] ?? '';

try {
    // Check if google_id already linked
    $stmt = $db->prepare("SELECT * FROM users WHERE google_id = :gid LIMIT 1");
    $stmt->execute([':gid' => $google_id]);
    $user = $stmt->fetch();

    if ($user) {
        // Existing Google-linked user - log them in
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['user_role'] = $user['role'];

        echo json_encode(['success' => true, 'redirect' => get_redirect_url($user['role'])]);
        exit;
    }

    // Check if email already registered
    if ($email) {
        $stmt = $db->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if ($user) {
            // Link google_id to existing account
            $stmt = $db->prepare("UPDATE users SET google_id = :gid, avatar = :avatar WHERE id = :id");
            $stmt->execute([':gid' => $google_id, ':avatar' => $picture, ':id' => $user['id']]);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_role'] = $user['role'];

            echo json_encode(['success' => true, 'redirect' => get_redirect_url($user['role'])]);
            exit;
        }
    }

    // Create new user with Google info
    $username = $email ? explode('@', $email)[0] : 'user_' . substr($google_id, 0, 8);
    $username = preg_replace('/[^a-zA-Z0-9_]/', '_', $username);

    // Ensure unique username
    $base = $username;
    $counter = 1;
    $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE username = :u");
    $stmt->execute([':u' => $username]);
    while ($stmt->fetchColumn() > 0) {
        $username = $base . '_' . $counter;
        $stmt->execute([':u' => $username]);
        $counter++;
    }

    $random_pass = bin2hex(random_bytes(16));
    $hash = password_hash($random_pass, PASSWORD_DEFAULT);

    $stmt = $db->prepare("INSERT INTO users (username, email, password, google_id, avatar, phone, whatsapp, role) 
                          VALUES (:u, :e, :p, :g, :a, '', '', 'client')");
    $stmt->execute([
        ':u' => $username,
        ':e' => $email,
        ':p' => $hash,
        ':g' => $google_id,
        ':a' => $picture,
    ]);

    $user_id = $db->lastInsertId();
    $_SESSION['user_id'] = $user_id;
    $_SESSION['username'] = $username;
    $_SESSION['user_role'] = 'client';

    echo json_encode(['success' => true, 'redirect' => 'dashboard.php']);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}

function get_redirect_url($role) {
    switch ($role) {
        case 'admin': return '../admin.php';
        case 'moderator': return '../admin_crm.php';
        case 'programmer': return '../programmer_dashboard.php';
        default: return '../dashboard.php';
    }
}
