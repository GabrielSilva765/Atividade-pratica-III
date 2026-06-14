<?php

session_start();

require_once dirname(__DIR__, 2) . "/config/database.php";

if (!isset($_SESSION["usuario_id"])) {
    header("Location: ../auth/login.php");
    exit();
}

$usuario_id = $_SESSION["usuario_id"];

$erro_perfil = "";
$erro_senha = "";
$sucesso = "";

function buscarUsuario($pdo, $usuario_id)
{
    $sql = "SELECT id, nome, username, email, senha, data_nascimento, genero, foto 
            FROM usuarios 
            WHERE id = :id";

    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(":id", $usuario_id);
    $stmt->execute();

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function contarPosts($pdo, $usuario_id)
{
    $sql = "SELECT COUNT(*) AS total FROM posts WHERE usuario_id = :usuario_id";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(":usuario_id", $usuario_id);
    $stmt->execute();

    return $stmt->fetch(PDO::FETCH_ASSOC)["total"];
}

function contarSeguidores($pdo, $usuario_id)
{
    $sql = "SELECT COUNT(*) AS total FROM seguidores WHERE seguindo_id = :usuario_id";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(":usuario_id", $usuario_id);
    $stmt->execute();

    return $stmt->fetch(PDO::FETCH_ASSOC)["total"];
}

function contarSeguindo($pdo, $usuario_id)
{
    $sql = "SELECT COUNT(*) AS total FROM seguidores WHERE seguidor_id = :usuario_id";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(":usuario_id", $usuario_id);
    $stmt->execute();

    return $stmt->fetch(PDO::FETCH_ASSOC)["total"];
}

function gerarFotoPerfil($nome, $foto)
{
    if (!empty($foto) && $foto !== "padrao.png") {

        if (filter_var($foto, FILTER_VALIDATE_URL)) {
            return $foto;
        }

        return "../../" . ltrim($foto, "/");
    }

    return "https://ui-avatars.com/api/?name=" . urlencode($nome) . "&background=6c757d&color=fff&size=110";
}

$usuario = buscarUsuario($pdo, $usuario_id);

if (!$usuario) {
    session_destroy();
    header("Location: ../auth/login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Atualizar perfil
    if (isset($_POST["salvar_perfil"])) {

        $nome = trim($_POST["nome"] ?? "");
        $username = trim($_POST["username"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $data = $_POST["data_nascimento"] ?? "";
        $genero = $_POST["genero"] ?? "";

        if (empty($nome) || empty($username) || empty($email) || empty($data) || empty($genero)) {
            $erro_perfil = "Todos os campos são obrigatórios.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erro_perfil = "E-mail inválido.";
        } elseif (!strtotime($data)) {
            $erro_perfil = "Data de nascimento inválida.";
        } elseif (!in_array($genero, ["Feminino", "Masculino", "Outro"])) {
            $erro_perfil = "Gênero inválido.";
        } else {
            try {
                // Verificar se email ou username já existem em outro usuário
                $sqlVerificar = "SELECT id FROM usuarios 
                                 WHERE (email = :email OR username = :username) 
                                 AND id != :id";

                $stmtVerificar = $pdo->prepare($sqlVerificar);
                $stmtVerificar->bindParam(":email", $email);
                $stmtVerificar->bindParam(":username", $username);
                $stmtVerificar->bindParam(":id", $usuario_id);
                $stmtVerificar->execute();

                if ($stmtVerificar->rowCount() > 0) {
                    $erro_perfil = "E-mail ou username já está sendo usado por outro usuário.";
                } else {

                    $novaFoto = null;

                    // Upload de foto
                    if (isset($_FILES["foto"]) && $_FILES["foto"]["error"] !== UPLOAD_ERR_NO_FILE) {

                        if ($_FILES["foto"]["error"] !== UPLOAD_ERR_OK) {
                            $erro_perfil = "Erro ao enviar a foto.";
                        } else {
                            $tiposPermitidos = [
                                "image/jpeg" => "jpg",
                                "image/png" => "png",
                                "image/gif" => "gif",
                                "image/webp" => "webp"
                            ];

                            $tipoArquivo = mime_content_type($_FILES["foto"]["tmp_name"]);

                            if (!array_key_exists($tipoArquivo, $tiposPermitidos)) {
                                $erro_perfil = "Formato de imagem inválido. Use JPG, PNG, GIF ou WEBP.";
                            } elseif ($_FILES["foto"]["size"] > 5 * 1024 * 1024) {
                                $erro_perfil = "A foto deve ter no máximo 5MB.";
                            } else {
                                $extensao = $tiposPermitidos[$tipoArquivo];
                                $novoNome = uniqid("perfil_", true) . "." . $extensao;

                                $pastaDestino = dirname(__DIR__, 2) . "/public/uploads/perfis/";

                                if (!is_dir($pastaDestino)) {
                                    mkdir($pastaDestino, 0777, true);
                                }

                                $caminhoCompleto = $pastaDestino . $novoNome;

                                if (move_uploaded_file($_FILES["foto"]["tmp_name"], $caminhoCompleto)) {
                                    $novaFoto = "public/uploads/perfis/" . $novoNome;
                                } else {
                                    $erro_perfil = "Não foi possível salvar a foto.";
                                }
                            }
                        }
                    }

                    if (empty($erro_perfil)) {

                        if ($novaFoto) {
                            $sqlAtualizar = "UPDATE usuarios 
                                             SET nome = :nome,
                                                 username = :username,
                                                 email = :email,
                                                 data_nascimento = :data_nascimento,
                                                 genero = :genero,
                                                 foto = :foto
                                             WHERE id = :id";

                            $stmtAtualizar = $pdo->prepare($sqlAtualizar);
                            $stmtAtualizar->bindParam(":foto", $novaFoto);
                        } else {
                            $sqlAtualizar = "UPDATE usuarios 
                                             SET nome = :nome,
                                                 username = :username,
                                                 email = :email,
                                                 data_nascimento = :data_nascimento,
                                                 genero = :genero
                                             WHERE id = :id";

                            $stmtAtualizar = $pdo->prepare($sqlAtualizar);
                        }

                        $stmtAtualizar->bindParam(":nome", $nome);
                        $stmtAtualizar->bindParam(":username", $username);
                        $stmtAtualizar->bindParam(":email", $email);
                        $stmtAtualizar->bindParam(":data_nascimento", $data);
                        $stmtAtualizar->bindParam(":genero", $genero);
                        $stmtAtualizar->bindParam(":id", $usuario_id);

                        $stmtAtualizar->execute();

                        $_SESSION["usuario_nome"] = $nome;
                        $_SESSION["usuario_username"] = $username;
                        $_SESSION["usuario_email"] = $email;

                        $sucesso = "Perfil atualizado com sucesso!";
                    }
                }

            } catch (PDOException $erro) {
                $erro_perfil = "Erro ao atualizar perfil: " . $erro->getMessage();
            }
        }
    }

    // Alterar senha
    if (isset($_POST["alterar_senha"])) {

        $senha_atual = $_POST["senha_atual"] ?? "";
        $nova_senha = $_POST["nova_senha"] ?? "";
        $confirmar = $_POST["confirmar_senha"] ?? "";

        if (empty($senha_atual) || empty($nova_senha) || empty($confirmar)) {
            $erro_senha = "Todos os campos de senha são obrigatórios.";
        } elseif (!password_verify($senha_atual, $usuario["senha"])) {
            $erro_senha = "Senha atual incorreta.";
        } elseif (strlen($nova_senha) < 6 || !preg_match('/[A-Z]/', $nova_senha) || !preg_match('/[0-9]/', $nova_senha)) {
            $erro_senha = "A nova senha deve ter mínimo 6 caracteres, 1 letra maiúscula e 1 número.";
        } elseif ($nova_senha !== $confirmar) {
            $erro_senha = "As novas senhas não coincidem.";
        } else {
            try {
                $senhaCriptografada = password_hash($nova_senha, PASSWORD_DEFAULT);

                $sqlSenha = "UPDATE usuarios SET senha = :senha WHERE id = :id";
                $stmtSenha = $pdo->prepare($sqlSenha);
                $stmtSenha->bindParam(":senha", $senhaCriptografada);
                $stmtSenha->bindParam(":id", $usuario_id);
                $stmtSenha->execute();

                $sucesso = "Senha alterada com sucesso!";

            } catch (PDOException $erro) {
                $erro_senha = "Erro ao alterar senha: " . $erro->getMessage();
            }
        }
    }

    // Recarrega os dados atualizados do banco
    $usuario = buscarUsuario($pdo, $usuario_id);
}

$totalPosts = contarPosts($pdo, $usuario_id);
$totalSeguidores = contarSeguidores($pdo, $usuario_id);
$totalSeguindo = contarSeguindo($pdo, $usuario_id);

?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu Perfil</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" type="text/css" href="../../public/css/estilos.css">

</head>
<body>

<?php require_once dirname(__DIR__, 2) . "/includes/navbar.php"; ?>

<div class="container py-5">
    <div class="card-perfil">

        <?php if (!empty($sucesso)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($sucesso); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="bg-light rounded-5 border border-dark-subtle border-1 p-4 mb-4">

            <form action="perfil.php" method="post" enctype="multipart/form-data">

                <input type="hidden" name="salvar_perfil" value="1">

                <div class="foto-perfil-wrapper">
                    <img 
                        src="<?php echo htmlspecialchars(gerarFotoPerfil($usuario["nome"], $usuario["foto"])); ?>"
                        alt="Foto de perfil" 
                        class="foto-perfil"
                    >

                    <label for="foto" class="btn-foto" title="Alterar foto">&#128247;</label>

                    <input 
                        type="file" 
                        id="foto" 
                        name="foto" 
                        accept="image/*" 
                        class="d-none"
                        onchange="this.form.submit()"
                    >
                </div>

                <div class="d-flex justify-content-center border-top border-bottom py-2 mb-3">
                    <div class="stats-box">
                        <div class="numero"><?php echo $totalPosts; ?></div>
                        <div class="label">Posts</div>
                    </div>

                    <div class="vr mx-2"></div>

                    <div class="stats-box">
                        <div class="numero"><?php echo $totalSeguidores; ?></div>
                        <div class="label">Seguidores</div>
                    </div>

                    <div class="vr mx-2"></div>

                    <div class="stats-box">
                        <div class="numero"><?php echo $totalSeguindo; ?></div>
                        <div class="label">Seguindo</div>
                    </div>
                </div>

                <h5 class="mb-3">Informações do Perfil</h5>

                <?php if (!empty($erro_perfil)): ?>
                    <div class="alert alert-danger">
                        <?php echo htmlspecialchars($erro_perfil); ?>
                    </div>
                <?php endif; ?>

                <div class="mb-3">
                    <input 
                        type="text" 
                        name="nome" 
                        placeholder="Nome completo"
                        class="form-control"
                        value="<?php echo htmlspecialchars($usuario["nome"]); ?>" 
                        required
                    >
                </div>

                <div class="mb-3">
                    <input 
                        type="text" 
                        name="username" 
                        placeholder="Usuário"
                        class="form-control"
                        value="<?php echo htmlspecialchars($usuario["username"]); ?>" 
                        required
                    >
                </div>

                <div class="mb-3">
                    <input 
                        type="email" 
                        name="email" 
                        placeholder="E-mail"
                        class="form-control"
                        value="<?php echo htmlspecialchars($usuario["email"]); ?>" 
                        required
                    >
                </div>

                <div class="mb-3">
                    <label class="form-label text-muted small mb-1">Data de Nascimento</label>
                    <input 
                        type="date" 
                        name="data_nascimento"
                        class="form-control"
                        value="<?php echo htmlspecialchars($usuario["data_nascimento"]); ?>" 
                        required
                    >
                </div>

                <div class="mb-3">
                    <label class="form-label text-muted small mb-1">Gênero</label>
                    <select name="genero" class="form-select">
                        <option value="Masculino" <?php if($usuario["genero"] == "Masculino") echo "selected"; ?>>
                            Masculino
                        </option>

                        <option value="Feminino" <?php if($usuario["genero"] == "Feminino") echo "selected"; ?>>
                            Feminino
                        </option>

                        <option value="Outro" <?php if($usuario["genero"] == "Outro") echo "selected"; ?>>
                            Outro
                        </option>
                    </select>
                </div>

                <div>
                    <button type="submit" class="btn btn-secondary w-100">
                        Salvar Alterações
                    </button>
                </div>

            </form>
        </div>

        <div class="bg-light rounded-5 border border-dark-subtle border-1 p-4">

            <h5 class="mb-3">Alterar Senha</h5>

            <?php if (!empty($erro_senha)): ?>
                <div class="alert alert-danger">
                    <?php echo htmlspecialchars($erro_senha); ?>
                </div>
            <?php endif; ?>

            <form action="perfil.php" method="post">

                <div class="mb-3">
                    <input 
                        type="password" 
                        name="senha_atual" 
                        placeholder="Senha atual"
                        class="form-control" 
                        required
                    >
                </div>

                <div class="mb-3">
                    <input 
                        type="password" 
                        name="nova_senha" 
                        placeholder="Nova senha"
                        class="form-control" 
                        required
                    >
                </div>

                <div class="form-text mb-3">
                    Mínimo: 6 caracteres, 1 letra maiúscula e 1 número.
                </div>

                <div class="mb-3">
                    <input 
                        type="password" 
                        name="confirmar_senha" 
                        placeholder="Confirmar nova senha"
                        class="form-control" 
                        required
                    >
                </div>

                <div>
                    <button type="submit" name="alterar_senha" class="btn btn-secondary w-100">
                        Alterar Senha
                    </button>
                </div>
                <div class="bg-light rounded-5 border border-dark-subtle border-1 p-4 mt-4 text-center">
                    <a href="logout.php" class="btn btn-outline-danger w-100">
                        Sair da conta
                    </a>
                </div>
            </form>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>