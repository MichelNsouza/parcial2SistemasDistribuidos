<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php';

$destinatario = $_POST['destinatario'] ?? '';
$assunto = $_POST['assunto'] ?? '';
$mensagem = $_POST['mensagem'] ?? '';

if (empty($destinatario) || empty($assunto) || empty($mensagem)) {
    header('Location: index.html?erro=campos_vazios');
    exit;
}

$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = getenv('SMTP_USER');
    $mail->Password   = getenv('SMTP_PASS');
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = 587;
    $mail->CharSet    = 'UTF-8';

    $mail->setFrom(getenv('SMTP_USER'), 'Atividade 1 - Envio Direto');
    $mail->addAddress($destinatario);

    $mail->isHTML(true);
    $mail->Subject = $assunto;
    $mail->Body    = nl2br(htmlspecialchars($mensagem));
    $mail->AltBody = strip_tags($mensagem);

    $mail->send();
    header('Location: sucesso.html');
    exit;

} catch (Exception $e) {
    $erro = htmlspecialchars($mail->ErrorInfo);
    echo "<!DOCTYPE html>
    <html lang='pt-BR'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Erro</title>
        <style>
            body { font-family: Arial; background: #f4f4f4; padding: 20px; display: flex; align-items: center; justify-content: center; min-height: 100vh; }
            .container { max-width: 600px; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.2); }
            .alert-error { background: #f8d7da; color: #721c24; padding: 20px; border-radius: 5px; border-left: 4px solid #f5c6cb; margin-bottom: 20px; }
            a { display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin-top: 10px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='alert-error'>
                <h2>❌ Erro ao enviar e-mail</h2>
                <p><strong>Detalhes:</strong> {$erro}</p>
            </div>
            <a href='index.html'>← Voltar ao formulário</a>
        </div>
    </body>
    </html>";
}
?>
