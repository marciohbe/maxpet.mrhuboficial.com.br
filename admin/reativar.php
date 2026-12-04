<?php
/**
 * MaxPet — admin/reativar.php
 * Reativa um produto inativo (POST, só com sessão admin).
 * Volta para /admin/ com mensagem na sessão.
 */
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../config/config.php';

if (empty($_SESSION['maxpet_admin'])) {
    header('Location: /admin/');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['id'])) {
    header('Location: /admin/');
    exit;
}
try {
    $pdo = getPDO();
    $st = $pdo->prepare("UPDATE produtos SET ativo = 1, ultima_verificacao = NOW() WHERE id = ?");
    $st->execute([(int) $_POST['id']]);
} catch (Throwable $e) {
    // Log simples — em produção, use error_log do PHP
    error_log('MaxPet reativar: ' . $e->getMessage());
}
header('Location: /admin/');
exit;
