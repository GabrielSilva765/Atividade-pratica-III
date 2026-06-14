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

$seguidor_id = $_SESSION["usuario_id"];
$seguindo_id = $_POST["usuario_id"] ?? "";

if (empty($seguindo_id) || !is_numeric($seguindo_id)) {
    echo json_encode([
        "status" => "erro",
        "mensagem" => "Usuário inválido."
    ]);
    exit();
}

if ($seguidor_id == $seguindo_id) {
    echo json_encode([
        "status" => "erro",
        "mensagem" => "Você não pode seguir a si mesmo."
    ]);
    exit();
}

try {
    $sqlUsuario = "SELECT id FROM usuarios WHERE id = :id";
    $stmtUsuario = $pdo->prepare($sqlUsuario);
    $stmtUsuario->bindParam(":id", $seguindo_id);
    $stmtUsuario->execute();

    if ($stmtUsuario->rowCount() === 0) {
        echo json_encode([
            "status" => "erro",
            "mensagem" => "Usuário não encontrado."
        ]);
        exit();
    }

    $sqlVerificar = "
        SELECT id 
        FROM seguidores 
        WHERE seguidor_id = :seguidor_id 
        AND seguindo_id = :seguindo_id
    ";

    $stmtVerificar = $pdo->prepare($sqlVerificar);
    $stmtVerificar->bindParam(":seguidor_id", $seguidor_id);
    $stmtVerificar->bindParam(":seguindo_id", $seguindo_id);
    $stmtVerificar->execute();

    $jaSegue = $stmtVerificar->fetch(PDO::FETCH_ASSOC);

    if ($jaSegue) {
        $sqlRemover = "
            DELETE FROM seguidores 
            WHERE seguidor_id = :seguidor_id 
            AND seguindo_id = :seguindo_id
        ";

        $stmtRemover = $pdo->prepare($sqlRemover);
        $stmtRemover->bindParam(":seguidor_id", $seguidor_id);
        $stmtRemover->bindParam(":seguindo_id", $seguindo_id);
        $stmtRemover->execute();

        $seguindo = false;
    } else {
        $sqlInserir = "
            INSERT INTO seguidores (seguidor_id, seguindo_id) 
            VALUES (:seguidor_id, :seguindo_id)
        ";

        $stmtInserir = $pdo->prepare($sqlInserir);
        $stmtInserir->bindParam(":seguidor_id", $seguidor_id);
        $stmtInserir->bindParam(":seguindo_id", $seguindo_id);
        $stmtInserir->execute();

        $seguindo = true;
    }

    $sqlTotal = "SELECT COUNT(*) AS total FROM seguidores WHERE seguindo_id = :seguindo_id";
    $stmtTotal = $pdo->prepare($sqlTotal);
    $stmtTotal->bindParam(":seguindo_id", $seguindo_id);
    $stmtTotal->execute();

    $totalSeguidores = $stmtTotal->fetch(PDO::FETCH_ASSOC)["total"];

    echo json_encode([
        "status" => "sucesso",
        "seguindo" => $seguindo,
        "total_seguidores" => $totalSeguidores
    ]);

} catch (PDOException $erro) {
    echo json_encode([
        "status" => "erro",
        "mensagem" => "Erro ao seguir usuário: " . $erro->getMessage()
    ]);
}