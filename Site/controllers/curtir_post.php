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
$post_id = $_POST["post_id"] ?? "";

if (empty($post_id)) {
    echo json_encode([
        "status" => "erro",
        "mensagem" => "Post inválido."
    ]);
    exit();
}

try {
    $sqlVerificar = "SELECT id FROM curtidas WHERE usuario_id = :usuario_id AND post_id = :post_id";
    $stmtVerificar = $pdo->prepare($sqlVerificar);
    $stmtVerificar->bindParam(":usuario_id", $usuario_id);
    $stmtVerificar->bindParam(":post_id", $post_id);
    $stmtVerificar->execute();

    $curtidaExiste = $stmtVerificar->fetch(PDO::FETCH_ASSOC);

    if ($curtidaExiste) {
        $sqlRemover = "DELETE FROM curtidas WHERE usuario_id = :usuario_id AND post_id = :post_id";
        $stmtRemover = $pdo->prepare($sqlRemover);
        $stmtRemover->bindParam(":usuario_id", $usuario_id);
        $stmtRemover->bindParam(":post_id", $post_id);
        $stmtRemover->execute();

        $curtido = false;
    } else {
        $sqlInserir = "INSERT INTO curtidas (usuario_id, post_id) VALUES (:usuario_id, :post_id)";
        $stmtInserir = $pdo->prepare($sqlInserir);
        $stmtInserir->bindParam(":usuario_id", $usuario_id);
        $stmtInserir->bindParam(":post_id", $post_id);
        $stmtInserir->execute();

        $curtido = true;
    }

    $sqlTotal = "SELECT COUNT(*) AS total FROM curtidas WHERE post_id = :post_id";
    $stmtTotal = $pdo->prepare($sqlTotal);
    $stmtTotal->bindParam(":post_id", $post_id);
    $stmtTotal->execute();

    $total = $stmtTotal->fetch(PDO::FETCH_ASSOC)["total"];

    echo json_encode([
        "status" => "sucesso",
        "curtido" => $curtido,
        "total_curtidas" => $total
    ]);

} catch (PDOException $erro) {
    echo json_encode([
        "status" => "erro",
        "mensagem" => "Erro ao curtir post: " . $erro->getMessage()
    ]);
}

?>