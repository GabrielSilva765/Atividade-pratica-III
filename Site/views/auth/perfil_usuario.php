<?php

session_start();

require_once dirname(__DIR__, 2) . "/config/database.php";

if (!isset($_SESSION["usuario_id"])) {
    header("Location: login.php");
    exit();
}

$usuario_logado_id = $_SESSION["usuario_id"];
$perfil_id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$perfil_id) {
    header("Location: ../feed/feed.php");
    exit();
}

// Não permitir acessar o próprio perfil por essa tela
if ($perfil_id == $usuario_logado_id) {
    header("Location: perfil.php");
    exit();
}

function gerarFotoUsuario($nome, $foto)
{
    if (!empty($foto) && $foto !== "padrao.png") {
        if (filter_var($foto, FILTER_VALIDATE_URL)) {
            return $foto;
        }

        return "../../" . ltrim($foto, "/");
    }

    return "https://ui-avatars.com/api/?name=" . urlencode($nome) . "&background=6c757d&color=fff&size=110";
}

// Buscar usuário selecionado
$sqlUsuario = "
    SELECT id, nome, username, foto, created_at
    FROM usuarios
    WHERE id = :id
";

$stmtUsuario = $pdo->prepare($sqlUsuario);
$stmtUsuario->bindParam(":id", $perfil_id);
$stmtUsuario->execute();

$usuario = $stmtUsuario->fetch(PDO::FETCH_ASSOC);

// Se o usuário não existir, volta para o feed
if (!$usuario) {
    header("Location: ../feed/feed.php");
    exit();
}

// Quantidade de posts
$sqlTotalPosts = "SELECT COUNT(*) AS total FROM posts WHERE usuario_id = :id";
$stmtTotalPosts = $pdo->prepare($sqlTotalPosts);
$stmtTotalPosts->bindParam(":id", $perfil_id);
$stmtTotalPosts->execute();
$totalPosts = $stmtTotalPosts->fetch(PDO::FETCH_ASSOC)["total"];

// Quantidade de seguidores
$sqlSeguidores = "SELECT COUNT(*) AS total FROM seguidores WHERE seguindo_id = :id";
$stmtSeguidores = $pdo->prepare($sqlSeguidores);
$stmtSeguidores->bindParam(":id", $perfil_id);
$stmtSeguidores->execute();
$totalSeguidores = $stmtSeguidores->fetch(PDO::FETCH_ASSOC)["total"];

// Quantidade seguindo
$sqlSeguindo = "SELECT COUNT(*) AS total FROM seguidores WHERE seguidor_id = :id";
$stmtSeguindo = $pdo->prepare($sqlSeguindo);
$stmtSeguindo->bindParam(":id", $perfil_id);
$stmtSeguindo->execute();
$totalSeguindo = $stmtSeguindo->fetch(PDO::FETCH_ASSOC)["total"];

// Verificar se o usuário logado já segue esse perfil
$sqlJaSegue = "
    SELECT id 
    FROM seguidores 
    WHERE seguidor_id = :usuario_logado_id 
    AND seguindo_id = :perfil_id
";

$stmtJaSegue = $pdo->prepare($sqlJaSegue);
$stmtJaSegue->bindParam(":usuario_logado_id", $usuario_logado_id);
$stmtJaSegue->bindParam(":perfil_id", $perfil_id);
$stmtJaSegue->execute();

$jaSegue = $stmtJaSegue->fetch(PDO::FETCH_ASSOC) ? true : false;

// Buscar posts do usuário selecionado
$sqlPosts = "
    SELECT 
        posts.id,
        posts.conteudo,
        posts.created_at,
        COUNT(curtidas.id) AS total_curtidas
    FROM posts
    LEFT JOIN curtidas ON curtidas.post_id = posts.id
    WHERE posts.usuario_id = :perfil_id
    GROUP BY posts.id, posts.conteudo, posts.created_at
    ORDER BY posts.created_at DESC
";

$stmtPosts = $pdo->prepare($sqlPosts);
$stmtPosts->bindParam(":perfil_id", $perfil_id);
$stmtPosts->execute();

$posts = $stmtPosts->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="PT-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perfil de <?php echo htmlspecialchars($usuario["nome"]); ?></title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        /*Todo o resto*/


    .feed-container {
        max-width: 650px;
        margin: 40px auto;
    }

    .foto-usuario {
        width: 55px;
        height: 55px;
        border-radius: 50%;
        object-fit: cover;
    }

    .post-card {
        border-radius: 18px;
    }

    .usuario-card {
        transition: 0.2s;
    }

    .usuario-card:hover {
        transform: translateY(-2px);
    }

    .foto-perfil-publico {
        width: 110px;
        height: 110px;
        border-radius: 50%;
        object-fit: cover;
        border: 3px solid #dee2e6;
    }

    .stats-box {
        text-align: center;
        min-width: 90px;
    }

    .stats-box .numero {
        font-weight: bold;
        font-size: 18px;
    }

    .stats-box .label {
        font-size: 13px;
        color: #6c757d;
    }
    </style>
</head>
<body>

<?php require_once dirname(__DIR__, 2) . "/includes/navbar.php"; ?>

<div class="feed-container">

    <div class="card p-4 mb-4 border border-dark-subtle post-card text-center">

        <img 
            src="<?php echo htmlspecialchars(gerarFotoUsuario($usuario["nome"], $usuario["foto"])); ?>" 
            alt="Foto do usuário" 
            class="foto-perfil-publico mx-auto mb-3"
        >

        <h3 class="mb-0">
            <?php echo htmlspecialchars($usuario["nome"]); ?>
        </h3>

        <p class="text-muted mb-3">
            @<?php echo htmlspecialchars($usuario["username"]); ?>
        </p>

        <div class="d-flex justify-content-center border-top border-bottom py-3 mb-3">
            <div class="stats-box">
                <div class="numero"><?php echo $totalPosts; ?></div>
                <div class="label">Posts</div>
            </div>

            <div class="vr mx-3"></div>

            <div class="stats-box">
                <div class="numero" id="totalSeguidores">
                    <?php echo $totalSeguidores; ?>
                </div>
                <div class="label">Seguidores</div>
            </div>

            <div class="vr mx-3"></div>

            <div class="stats-box">
                <div class="numero"><?php echo $totalSeguindo; ?></div>
                <div class="label">Seguindo</div>
            </div>
        </div>

        <button 
            id="btnSeguirPerfil"
            class="btn <?php echo $jaSegue ? 'btn-dark' : 'btn-outline-secondary'; ?>"
            data-usuario-id="<?php echo $usuario["id"]; ?>"
        >
            <?php echo $jaSegue ? "Deixar de seguir" : "Seguir"; ?>
        </button>

    </div>

    <h4 class="mb-3">Posts de <?php echo htmlspecialchars($usuario["nome"]); ?></h4>

    <?php if (count($posts) === 0): ?>

        <div class="alert alert-warning">
            Este usuário ainda não possui posts.
        </div>

    <?php else: ?>

        <?php foreach ($posts as $post): ?>

            <div class="card p-4 mb-3 border border-dark-subtle post-card">

                <div class="d-flex align-items-center gap-3 mb-3">
                    <img 
                        src="<?php echo htmlspecialchars(gerarFotoUsuario($usuario["nome"], $usuario["foto"])); ?>" 
                        alt="Foto do usuário" 
                        class="foto-usuario"
                    >

                    <div>
                        <h6 class="mb-0">
                            <?php echo htmlspecialchars($usuario["nome"]); ?>
                        </h6>

                        <small class="text-muted">
                            @<?php echo htmlspecialchars($usuario["username"]); ?>
                        </small>
                    </div>
                </div>

                <p>
                    <?php echo nl2br(htmlspecialchars($post["conteudo"])); ?>
                </p>

                <div class="d-flex justify-content-between align-items-center">
                    <small class="text-muted">
                        <?php echo date("d/m/Y H:i", strtotime($post["created_at"])); ?>
                    </small>

                    <span>
                        <strong><?php echo $post["total_curtidas"]; ?></strong>
                        curtidas
                    </span>
                </div>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>

</div>

<script>
    const btnSeguirPerfil = document.getElementById("btnSeguirPerfil");
const totalSeguidores = document.getElementById("totalSeguidores");

btnSeguirPerfil.addEventListener("click", async function() {
    const usuarioId = this.getAttribute("data-usuario-id");

    const dados = new FormData();
    dados.append("usuario_id", usuarioId);

    const resposta = await fetch("../../controllers/seguir_usuario.php", {
        method: "POST",
        body: dados
    });

    const resultado = await resposta.json();

    if (resultado.status === "sucesso") {

        if (resultado.seguindo) {
            this.textContent = "Deixar de seguir";
            this.classList.remove("btn-outline-secondary");
            this.classList.add("btn-dark");
        } else {
            this.textContent = "Seguir";
            this.classList.remove("btn-dark");
            this.classList.add("btn-outline-secondary");
        }

        if (resultado.total_seguidores !== undefined) {
            totalSeguidores.textContent = resultado.total_seguidores;
        } else {
            let totalAtual = parseInt(totalSeguidores.textContent);

            if (resultado.seguindo) {
                totalSeguidores.textContent = totalAtual + 1;
            } else {
                totalSeguidores.textContent = totalAtual - 1;
            }
        }

    } else {
        alert(resultado.mensagem);
    }
});
</script>

</body>
</html>