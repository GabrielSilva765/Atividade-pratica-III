<?php

require_once dirname(__DIR__, 2) . "/config/database.php";

$erro = "";

$nome = $username = $email = $data_nascimento = $genero = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Pegando os dados do formulário
    $nome = trim($_POST["name"] ?? "");
    $username = trim($_POST["username"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $senha = $_POST["password"] ?? "";
    $confirmar = $_POST["confirm_password"] ?? "";
    $data_nascimento = $_POST["data_nascimento"] ?? "";
    $genero = $_POST["genero"] ?? "";

    // Validação dos campos vazios
    if (empty($nome) || empty($username) || empty($email) || empty($senha) || empty($confirmar) || empty($data_nascimento) || empty($genero)) {
        $erro = "Todos os campos são obrigatórios.";
    }

    // Validação de email
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = "Email inválido.";
    }

    // Validação da senha
    elseif (strlen($senha) < 6 || !preg_match('/[A-Z]/', $senha) || !preg_match('/[0-9]/', $senha)) {
        $erro = "A senha deve ter no mínimo 6 caracteres, 1 letra maiúscula e 1 número.";
    }

    // Confirmar senha
    elseif ($senha !== $confirmar) {
        $erro = "As senhas não coincidem.";
    }

    // Validar data
    elseif (!strtotime($data_nascimento)) {
        $erro = "Data de nascimento inválida.";
    }

    // Validar gênero
    elseif (!in_array($genero, ["Feminino", "Masculino", "Outro"])) {
        $erro = "Gênero inválido.";
    }

    else {
        try {
            // Verifica se email ou usuário já existem
            $sqlVerificar = "SELECT id FROM usuarios WHERE email = :email OR username = :username";
            $stmtVerificar = $pdo->prepare($sqlVerificar);
            $stmtVerificar->bindParam(":email", $email);
            $stmtVerificar->bindParam(":username", $username);
            $stmtVerificar->execute();

            if ($stmtVerificar->rowCount() > 0) {
                $erro = "Email ou nome de usuário já cadastrado.";
            } else {
                // Criptografa a senha
                $senhaCriptografada = password_hash($senha, PASSWORD_DEFAULT);

                // Insere no banco
                $sql = "INSERT INTO usuarios 
                        (nome, username, email, senha, data_nascimento, genero) 
                        VALUES 
                        (:nome, :username, :email, :senha, :data_nascimento, :genero)";

                $stmt = $pdo->prepare($sql);

                $stmt->bindParam(":nome", $nome);
                $stmt->bindParam(":username", $username);
                $stmt->bindParam(":email", $email);
                $stmt->bindParam(":senha", $senhaCriptografada);
                $stmt->bindParam(":data_nascimento", $data_nascimento);
                $stmt->bindParam(":genero", $genero);

                $stmt->execute();

                header("Location: login.php");
                exit();
            }

        } catch (PDOException $e) {
            $erro = "Erro ao cadastrar: " . $e->getMessage();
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
    <title>Mein Site</title>
</head>
<body>
    <div class="container p-5 bg-light rounded-5 border border-dark-subtle border-1 mt-5 position-absolute top-50 start-50 translate-middle" style="max-width: 400px;">
        <h2>Cadastro</h2>

        <?php if (!empty($erro)): ?>
                <p style="color:red;"><?php echo $erro; ?></p>
        <?php endif; ?>

        <form action="cadastro.php" method="post">

            <div class="mb-3">
                <input type="text" name="name" placeholder="Nome" class="form-control" value="<?php echo $nome; ?>" required>
            </div>

            <div class="mb-3">
                <input type="text" name="username" placeholder="Usuário" class="form-control" value="<?php echo $username; ?>" required>
            </div>

            <div class="mb-3">
                <input type="email" name="email" placeholder="Email" class="form-control" value="<?php echo $email; ?>" required>
            </div>

            <div class="mb-3">
                <input type="password" name="password" placeholder="Senha" class="form-control" required>
            </div>
            <div class="form-text">Mínimo: 6 caracteres, 1 letra maiúscula e 1 número.</div>

            <div class="mb-3">
                <input type="password" name="confirm_password" placeholder="Confirmar Senha" class="form-control" required>
            </div>
            
            <div class="mb-3">
                <input type="date" id="data_nascimento" name="data_nascimento" placeholder="Data de Nascimento" class="form-control" value="<?php echo $data_nascimento; ?>" required><br><br>
            </div>

                <label> Gênero: </label>
                <select name="genero">
                    <option value="Masculino" <?php if($genero=="Masculino") echo "selected"; ?>>Masculino</option>
                    <option value="Feminino" <?php if($genero=="Feminino") echo "selected"; ?>>Feminino</option>
                    <option value="Outro" <?php if($genero=="Outro") echo "selected"; ?>>Outro</option>
                </select><br><br>

            <div>
                <button type="submit" class="btn btn-secondary">Cadastrar</button>
            </div>
        </form>
    </div>
</body>
</html>