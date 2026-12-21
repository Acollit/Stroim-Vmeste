<?php
header('Content-Type: application/json; charset=utf-8');

// Файлы PHPMailer
require 'phpmailer/PHPMailer.php';
require 'phpmailer/SMTP.php';
require 'phpmailer/Exception.php';

// Конфигурация отправки: подставьте рабочие данные SMTP реального хостинга.
// Для локального теста можно оставить дефолты, но на боевом домене их обязательно заполнить.
$smtpHost = getenv('SMTP_HOST') ?: 'smtp.yandex.ru';
$smtpUser = getenv('SMTP_USERNAME') ?: 'info@stroim-vmeste.ru';
$smtpPass = getenv('SMTP_PASSWORD') ?: '';
$smtpFrom = getenv('SMTP_FROM') ?: 'info@stroim-vmeste.ru';
$smtpTo = getenv('SMTP_TO') ?: 'info@stroim-vmeste.ru';
$smtpSecure = getenv('SMTP_SECURE') ?: 'ssl';
$smtpPort = (int) (getenv('SMTP_PORT') ?: 465);

if (empty($smtpPass)) {
  http_response_code(500);
  echo json_encode([
    'status' => 'error',
    'message' => 'SMTP-пароль не настроен. Заполните SMTP_USERNAME / SMTP_PASSWORD / SMTP_TO.'
  ]);
  exit;
}

function escapeFieldValue($value)
{
  return is_array($value) ? implode(', ', $value) : htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$file = $_FILES['file'] ?? null;
$body = '';
$c = true;

foreach ($_POST as $key => $value) {
  if ($value === '' || in_array($key, ['project_name', 'admin_email', 'form_subject'], true)) {
    continue;
  }

  $body .= "
    " . (($c = !$c) ? '<tr>' : '<tr style="background-color: #f8f8f8;">') . "
      <td style='padding: 10px; border: #e9e9e9 1px solid;'><b>" . htmlspecialchars($key, ENT_QUOTES, 'UTF-8') . "</b></td>
      <td style='padding: 10px; border: #e9e9e9 1px solid;'>" . escapeFieldValue($value) . "</td>
    </tr>
  ";
}

if ($body === '') {
  $body = '<p>Письмо без текста.</p>';
} else {
  $body = "<table style='width: 100%;'>$body</table>";
}

$mail = new PHPMailer\PHPMailer\PHPMailer();

try {
  $mail->isSMTP();
  $mail->CharSet = 'UTF-8';
  $mail->SMTPAuth = true;
  $mail->Host = $smtpHost;
  $mail->Username = $smtpUser;
  $mail->Password = $smtpPass;
  $mail->SMTPSecure = $smtpSecure;
  $mail->Port = $smtpPort;
  $mail->setFrom($smtpFrom, 'Заявка с сайта');
  $mail->addAddress($smtpTo);

  if (!empty($file['name']) && is_array($file['name'])) {
    foreach ($file['name'] as $index => $filename) {
      if (empty($filename) || empty($file['tmp_name'][$index])) {
        continue;
      }

      $uploadfile = tempnam(sys_get_temp_dir(), sha1($filename));
      if ($uploadfile && move_uploaded_file($file['tmp_name'][$index], $uploadfile)) {
        $mail->addAttachment($uploadfile, $filename);
      }
    }
  }

  $mail->isHTML(true);
  $mail->Subject = 'Заявка с сайта';
  $mail->Body = $body;
  $mail->send();

  echo json_encode([
    'status' => 'success',
    'message' => 'Заявка отправлена.'
  ]);
} catch (Exception $e) {
  http_response_code(500);
  echo json_encode([
    'status' => 'error',
    'message' => 'Сообщение не было отправлено. Проверьте SMTP-настройки.'
  ]);
}
