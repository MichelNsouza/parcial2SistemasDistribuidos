<?php
require_once 'vendor/autoload.php';

use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;

$destinatario = $_POST['destinatario'] ?? '';
$assunto = $_POST['assunto'] ?? '';
$mensagem = $_POST['mensagem'] ?? '';

if (empty($destinatario) || empty($assunto) || empty($mensagem)) {
    die('Todos os campos são obrigatórios');
}

try {
    $connection = new AMQPStreamConnection(
        getenv('RABBITMQ_HOST') ?: 'rabbitmq',
        getenv('RABBITMQ_PORT') ?: 5672,
        getenv('RABBITMQ_USER') ?: 'admin',
        getenv('RABBITMQ_PASS') ?: 'senha123'
    );
    $channel = $connection->channel();

    $channel->queue_declare('emails', false, true, false, false);

    $dados = json_encode([
        'destinatario' => $destinatario,
        'assunto' => $assunto,
        'mensagem' => $mensagem,
        'data_hora' => date('Y-m-d H:i:s')
    ]);

    $msg = new AMQPMessage($dados, ['delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT]);
    $channel->basic_publish($msg, '', 'emails');

    $channel->close();
    $connection->close();

    header('Location: sucesso.html');
    exit;

} catch (Exception $e) {
    $erro = htmlspecialchars($e->getMessage());
    echo "<!DOCTYPE html>
    <html lang='pt-BR'>
    <head>
        <meta charset='UTF-8'>
        <title>Erro</title>
        <style>
            body { font-family: Arial; background: #f4f4f4; padding: 20px; display: flex; align-items: center; justify-content: center; min-height: 100vh; }
            .container { max-width: 600px; background: white; padding: 30px; border-radius: 10px; }
            .alert-error { background: #f8d7da; color: #721c24; padding: 20px; border-radius: 5px; }
            a { display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin-top: 10px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='alert-error'>
                <h2>❌ Erro ao adicionar à fila</h2>
                <p>{$erro}</p>
            </div>
            <a href='index.html'>← Voltar</a>
        </div>
    </body>
    </html>";
}
?>
