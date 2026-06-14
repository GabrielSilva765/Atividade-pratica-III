<?php

session_start();

header("Content-Type: application/json");

require_once __DIR__ . "/../config/database.php";

if (!isset($_SESSION["usuario_id"])) {
    echo json_encode([
        "status" => "erro",
        "mensagem" => "Usuário não autenticado."
    ]);
    exit();
}

$usuario_id = $_SESSION["usuario_id"];
$conteudo = trim($_POST["texto"] ?? "");

if (empty($conteudo)) {
    echo json_encode([
        "status" => "erro",
        "mensagem" => "O campo de post não pode estar vazio."
    ]);
    exit();
}

try {
    $sql = "INSERT INTO posts (usuario_id, conteudo) VALUES (:usuario_id, :conteudo)";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(":usuario_id", $usuario_id);
    $stmt->bindParam(":conteudo", $conteudo);
    $stmt->execute();

    echo json_encode([
        "status" => "sucesso",
        "mensagem" => "Post criado com sucesso."
    ]);

} catch (PDOException $erro) {
    echo json_encode([
        "status" => "erro",
        "mensagem" => "Erro ao criar post: " . $erro->getMessage()
    ]);
}
?>