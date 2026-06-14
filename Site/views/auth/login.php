<?php
session_start();

require_once dirname(__DIR__, 2) . "/config/database.php";

$erro = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = $_POST["email"] ?? "";
    $password = $_POST["password"] ?? "";

    if (empty($email) || empty($password)) {
        $erro = "Preencha todos os campos.";
    } else {
        $sql = "SELECT * FROM usuarios WHERE email = :email";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(":email", $email);
        $stmt->execute();

        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($usuario && password_verify($password, $usuario["senha"])) {
            $_SESSION["usuario_id"] = $usuario["id"];
            $_SESSION["usuario_nome"] = $usuario["nome"];
            $_SESSION["usuario_email"] = $usuario["email"];

            header("Location: ../feed/feed.php");
            exit;
        } else {
            $erro = "Email ou senha incorretos.";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="PT-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <title>Meu Site</title>
</head>
<body>
    <div class="container p-5 bg-light rounded-5 border border-dark-subtle border-1 mt-5 position-absolute top-50 start-50 translate-middle" style="max-width: 400px;">
        <h2>Login</h2>
        <form action="login.php" method="post">

            <div class="mb-3">
                <input type="email" name="email" placeholder="Email" class="form-control">
            </div>

            <div class="mb-3">
                <input type="password" name="password" placeholder="Senha" class="form-control">
            </div>
            
            <div><a href="cadastro.php">Cadastrar</a></div>
            <div>
                <button type="submit" class="btn btn-secondary">Entrar</button>
            </div>
        </form>
    </div>

</body>
</html>