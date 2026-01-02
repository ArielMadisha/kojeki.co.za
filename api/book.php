<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/config.php';

function db_connect() {
    $mysqli = new mysqli('www.kojeki.co.za', 'kojekid5v4g6_root','qxU?!eaDnh7#nGV0','kojeki_workshop');
    if ($mysqli->connect_error) {
        http_response_code(500);
        echo json_encode(['success'=>false,'error'=>'Database connection failed']);
        exit;
    }
    return $mysqli;
}

$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'POST') {
    http_response_code(405);
    echo json_encode(['success'=>false,'error'=>'Method not allowed']);
    exit;
}

$input = null;
$raw = file_get_contents('php://input');
if ($raw) {
    $data = json_decode($raw, true);
    if (json_last_error() === JSON_ERROR_NONE) $input = $data;
}
// fallback to POST form data
if (!$input) {
    $input = $_POST;
}

$name = isset($input['name']) ? trim($input['name']) : '';
$contact = isset($input['contact']) ? trim($input['contact']) : '';
$car = isset($input['car']) ? trim($input['car']) : '';

// determine client IP (respect X-Forwarded-For if present)
$ip = 'unknown';
if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
    $parts = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
    $ip = trim(reset($parts));
} elseif (!empty($_SERVER['REMOTE_ADDR'])) {
    $ip = $_SERVER['REMOTE_ADDR'];
}

// Server-side validation
if (mb_strlen($name) < 2 || mb_strlen($name) > 255) {
    http_response_code(400);
    echo json_encode(['success'=>false,'error'=>'Name must be between 2 and 255 characters']);
    exit;
}

// basic contact validation: allow digits, +, -, (), spaces
$cleanContact = preg_replace('/[^0-9+()\-\s]/u','',$contact);
if (mb_strlen($cleanContact) < 6 || mb_strlen($cleanContact) > 100) {
    http_response_code(400);
    echo json_encode(['success'=>false,'error'=>'Contact looks invalid']);
    exit;
}
$contact = $cleanContact;

if (mb_strlen($car) < 2 || mb_strlen($car) > 255) {
    http_response_code(400);
    echo json_encode(['success'=>false,'error'=>'Car make/model must be between 2 and 255 characters']);
    exit;
}

$mysqli = db_connect();

// Ensure optional columns exist: ip, mail_sent
try {
    $r = $mysqli->query("SHOW COLUMNS FROM bookings LIKE 'ip'");
    if ($r && $r->num_rows === 0) {
        $mysqli->query("ALTER TABLE bookings ADD COLUMN ip VARCHAR(45) NULL");
    }
    $r = $mysqli->query("SHOW COLUMNS FROM bookings LIKE 'mail_sent'");
    if ($r && $r->num_rows === 0) {
        $mysqli->query("ALTER TABLE bookings ADD COLUMN mail_sent TINYINT(1) DEFAULT 0");
    }
} catch (Exception $e) { /* ignore alter errors */ }

// Rate limiting: maximum bookings per IP per hour
$max_per_hour = 5;
$countStmt = $mysqli->prepare("SELECT COUNT(*) as c FROM bookings WHERE ip = ? AND created_at > (NOW() - INTERVAL 1 HOUR)");
if ($countStmt) {
    $countStmt->bind_param('s', $ip);
    $countStmt->execute();
    $res = $countStmt->get_result();
    $row = $res->fetch_assoc();
    $recent = (int)$row['c'];
    $countStmt->close();
    if ($recent >= $max_per_hour) {
        // log rate-limit event
        $logsDir = __DIR__ . '/logs';
        if (!is_dir($logsDir)) @mkdir($logsDir, 0755, true);
        $ua = isset($_SERVER['HTTP_USER_AGENT']) ? str_replace("\n", ' ', $_SERVER['HTTP_USER_AGENT']) : '';
        $line = date('c') . "\tRATE_LIMIT\tIP={$ip}\tname=" . substr(str_replace("\t"," ", $name),0,200) . "\tcontact=" . substr($contact,0,100) . "\tua=" . substr($ua,0,200) . "\n";
        @file_put_contents($logsDir . '/rate_limit.log', $line, FILE_APPEND | LOCK_EX);
        http_response_code(429);
        echo json_encode(['success'=>false,'error'=>'Rate limit exceeded. Please try again later.']);
        exit;
    }
}

// Insert booking (including ip and mail_sent)
$stmt = $mysqli->prepare('INSERT INTO bookings (name, contact, car, ip, mail_sent) VALUES (?, ?, ?, ?, 0)');
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success'=>false,'error'=>'Prepare failed']);
    exit;
}
$stmt->bind_param('ssss', $name, $contact, $car, $ip);
$ok = $stmt->execute();
if (!$ok) {
    http_response_code(500);
    echo json_encode(['success'=>false,'error'=>'Insert failed']);
    exit;
}
$id = $stmt->insert_id;
$stmt->close();
$mysqli->close();

// log booking (basic)
$logsDir = __DIR__ . '/logs';
if (!is_dir($logsDir)) @mkdir($logsDir, 0755, true);
$bookLine = date('c') . "\tBOOKING\tID={$id}\tIP={$ip}\tname=" . substr(str_replace("\t"," ", $name),0,200) . "\tcontact=" . substr($contact,0,100) . "\tcar=" . substr($car,0,200) . "\n";
@file_put_contents($logsDir . '/bookings.log', $bookLine, FILE_APPEND | LOCK_EX);

// Send email notification (best-effort). Configure EMAIL_TO and EMAIL_FROM in api/config.php
$mail_sent = false;
if (defined('EMAIL_TO') && defined('EMAIL_FROM')) {
    $to = EMAIL_TO;
    $subject = (defined('EMAIL_SUBJECT_PREFIX')?EMAIL_SUBJECT_PREFIX.' ':'') . "New booking #$id";
    $body = "New booking received:\n\n";
    $body .= "ID: $id\n";
    $body .= "Name: $name\n";
    $body .= "Contact: $contact\n";
    $body .= "Car: $car\n";
    $body .= "IP: $ip\n";
    $body .= "\nView bookings at: /api/admin.php (protected)\n";

    // Prefer PHPMailer (installed via Composer). If not available, fallback to mail().
    $phPMailerAvailable = false;
    if (file_exists(__DIR__ . '/vendor/autoload.php')) {
        require_once __DIR__ . '/vendor/autoload.php';
        if (class_exists('PHPMailer\\PHPMailer\\PHPMailer')) $phPMailerAvailable = true;
    }

    if ($phPMailerAvailable) {
        try {
            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            if (defined('USE_SMTP') && USE_SMTP) {
                $mail->isSMTP();
                $mail->Host = 'mail.kojeki.co.za';
                $mail->SMTPAuth = true;
                $mail->Username = 'pass';
                $mail->Password = 'pass';
                $mail->SMTPSecure = 'ssl';
                $mail->Port = 465;
            }
            $mail->setFrom(EMAIL_FROM);
            $mail->addAddress(EMAIL_TO);
            $mail->Subject = $subject;
            $mail->Body = $body;
            $mail_sent = (bool)$mail->send();
        } catch (Exception $e) {
            $mail_sent = false;
        }
    } else {
        $headers = 'From: ' . EMAIL_FROM . "\r\n";
        try {
            $mail_sent = @mail($to, $subject, $body, $headers);
        } catch (Exception $e) { $mail_sent = false; }
    }

    // Update mail_sent flag in DB if column exists
    try {
        $mysqli2 = db_connect();
        $u = $mysqli2->prepare('UPDATE bookings SET mail_sent = ? WHERE id = ?');
        if ($u) {
            $ms = $mail_sent ? 1 : 0;
            $u->bind_param('ii', $ms, $id);
            $u->execute();
            $u->close();
        }
        $mysqli2->close();
    } catch (Exception $e) { /* ignore */ }
}

// Return booking confirmation and follow-up number
echo json_encode([
    'success' => true,
    'id' => $id,
    'mail_sent' => $mail_sent,
    'message' => 'Your car has been booked please contact this number +27 (60) 633-5115 for follow-up'
]);
