<?php
require_once 'vendor/autoload.php';

use PhpAmqpLib\Connection\AMQPStreamConnection;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

echo "════════════════════════════════════════════\n";
echo "🐰 CONSUMIDOR RABBITMQ - ATIVIDADE 2\n";
echo "════════════════════════════════════════════\n";
echo "Status: Aguardando mensagens na fila...\n";
echo "Pressione CTRL+C para sair\n";
echo "════════════════════════════════════════════\n\n";

$connection = new AMQPStreamConnection(
    getenv('RABBITMQ_HOST') ?: 'rabbitmq',
    getenv('RABBITMQ_PORT') ?: 5672,
    getenv('RABBITMQ_USER') ?: 'admin',
    getenv('RABBITMQ_PASS') ?: 'senha123'
);
$channel = $connection->channel();

$channel->queue_declare('emails', false, true, false, false);

$callback = function ($msg) {
    echo "[" . date('Y-m-d H:i:s') . "] 📨 Nova mensagem recebida!\n";

    $dados = json_decode($msg->body, true);

    echo "  → Destinatário: {$dados['destinatario']}\n";
    echo "  → Assunto: {$dados['assunto']}\n";
    echo "  → Processando envio...\n";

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

        $mail->setFrom(getenv('SMTP_USER'), 'Atividade 2 - Fila RabbitMQ');
        $mail->addAddress($dados['destinatario']);

        $mail->isHTML(true);
        $mail->Subject = $dados['assunto'];
        $mail->Body    = nl2br(htmlspecialchars($dados['mensagem']));
        $mail->AltBody = strip_tags($dados['mensagem']);

        $mail->send();
        echo "  ✅ E-mail enviado com sucesso!\n";
        echo "────────────────────────────────────────────\n\n";

        $msg->ack();

    } catch (Exception $e) {
        echo "  ❌ ERRO ao enviar: {$mail->ErrorInfo}\n";
        echo "────────────────────────────────────────────\n\n";
        $msg->nack();
    }
};

$channel->basic_qos(null, 1, null);
$channel->basic_consume('emails', '', false, false, false, false, $callback);

while ($channel->is_consuming()) {
    $channel->wait();
}

$channel->close();
$connection->close();
?>
