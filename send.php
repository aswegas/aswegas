<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

function respond(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    respond(['ok' => false, 'error' => 'method'], 405);
}

/* ловушка для ботов: поле company скрыто в форме */
if (!empty($_POST['company'])) {
    respond(['ok' => true]);
}

$to      = 'aswegakom@mail.ru';
$name    = trim((string)($_POST['name'] ?? ''));
$phone   = trim((string)($_POST['phone'] ?? ''));
$email   = trim((string)($_POST['email'] ?? ''));
$message = trim((string)($_POST['message'] ?? ''));
$consent = (string)($_POST['consent'] ?? '');

$name    = str_replace(["\r", "\n"], ' ', $name);
$email   = str_replace(["\r", "\n"], '', $email);
$phone   = str_replace(["\r", "\n"], ' ', $phone);

if (mb_strlen($name) < 2 || mb_strlen($phone) < 5 || $consent !== 'on') {
    respond(['ok' => false, 'error' => 'validation'], 422);
}
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respond(['ok' => false, 'error' => 'email'], 422);
}

$subject = 'Заявка с сайта — ' . $name;
$body  = "Новая заявка с сайта\n\n";
$body .= "Имя: {$name}\n";
$body .= "Телефон: {$phone}\n";
$body .= "E-mail: " . ($email !== '' ? $email : '—') . "\n\n";
$body .= "Сообщение:\n" . ($message !== '' ? $message : '—') . "\n";

$boundary = '=_b' . bin2hex(random_bytes(8));

$headers  = 'MIME-Version: 1.0' . "\r\n";
$headers .= 'From: Сайт aswegas.ru <no-reply@aswegas.ru>' . "\r\n";
if ($email !== '') {
    $headers .= 'Reply-To: ' . $email . "\r\n";
}
$headers .= 'Content-Type: multipart/mixed; boundary="' . $boundary . '"' . "\r\n";

$encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';

$mailBody  = "--{$boundary}\r\n";
$mailBody .= "Content-Type: text/plain; charset=UTF-8\r\n";
$mailBody .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
$mailBody .= $body . "\r\n";

/* вложение */
if (!empty($_FILES['file']['tmp_name']) && ($_FILES['file']['error'] ?? 1) === UPLOAD_ERR_OK) {
    $maxSize = 8 * 1024 * 1024;
    $allowed = ['pdf', 'xls', 'xlsx', 'csv'];
    $size    = (int)$_FILES['file']['size'];
    $orig    = (string)$_FILES['file']['name'];
    $ext     = mb_strtolower(pathinfo($orig, PATHINFO_EXTENSION));

    if ($size > 0 && $size <= $maxSize && in_array($ext, $allowed, true)) {
        $content = file_get_contents($_FILES['file']['tmp_name']);
        if ($content !== false) {
            $safeName = 'prilozhenie.' . $ext;
            $mailBody .= "--{$boundary}\r\n";
            $mailBody .= "Content-Type: application/octet-stream; name=\"{$safeName}\"\r\n";
            $mailBody .= "Content-Transfer-Encoding: base64\r\n";
            $mailBody .= "Content-Disposition: attachment; filename=\"{$safeName}\"\r\n\r\n";
            $mailBody .= chunk_split(base64_encode($content)) . "\r\n";
        }
    }
}

$mailBody .= "--{$boundary}--";

$sent = @mail($to, $encodedSubject, $mailBody, $headers);

respond(['ok' => (bool)$sent]);