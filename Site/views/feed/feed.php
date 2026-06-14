<?php
session_start();

require_once dirname(__DIR__, 2) . "/config/database.php";

if (!isset($_SESSION["usuario_id"])) {
    header("Location: ../auth/login.php");
    exit();
}

$usuario_id = $_SESSION["usuario_id"];

// Buscar dados do usuário logado
$sqlUsuario = "SELECT id, nome, username, email, foto FROM usuarios WHERE id = :id";
$stmtUsuario = $pdo->prepare($sqlUsuario);
$stmtUsuario->bindParam(":id", $usuario_id);
$stmtUsuario->execute();

$usuarioLogado = $stmtUsuario->fetch(PDO::FETCH_ASSOC);

if (!$usuarioLogado) {
    session_destroy();
    header("Location: ../auth/login.php");
    exit();
}

function gerarFotoUsuario($nome, $foto)
{
    if (!empty($foto) && $foto !== "padrao.png") {

        if (filter_var($foto, FILTER_VALIDATE_URL)) {
            return $foto;
        }

        return "../../" . $foto;
    }

    return "https://ui-avatars.com/api/?name=" . urlencode($nome) . "&background=6c757d&color=fff&size=110";
}

// Buscar posts
$sqlPosts = "
    SELECT 
        posts.id,
        posts.conteudo,
        posts.created_at,
        usuarios.id AS autor_id,
        usuarios.nome,
        usuarios.username,
        usuarios.foto,
        COUNT(curtidas.id) AS total_curtidas,
        MAX(CASE WHEN curtidas.usuario_id = :usuario_id THEN 1 ELSE 0 END) AS curtido_por_mim
    FROM posts
    INNER JOIN usuarios ON posts.usuario_id = usuarios.id
    LEFT JOIN curtidas ON curtidas.post_id = posts.id
    GROUP BY 
        posts.id,
        posts.conteudo,
        posts.created_at,
        usuarios.id,
        usuarios.nome,
        usuarios.username,
        usuarios.foto
    ORDER BY posts.created_at DESC
";

$stmtPosts = $pdo->prepare($sqlPosts);
$stmtPosts->bindParam(":usuario_id", $usuario_id);
$stmtPosts->execute();

$posts = $stmtPosts->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="PT-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feed</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background-color: #f8f9fa;
        }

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

        textarea {
            resize: none;
        }
    </style>
</head>
<body>

<?php require_once dirname(__DIR__, 2) . "/includes/navbar.php"; ?>

<div class="feed-container">

    <div class="card p-4 mb-4 border border-dark-subtle post-card">
        <div class="d-flex align-items-center gap-3 mb-3">
            <a href="../auth/perfil.php">
                <img 
                    src="<?php echo htmlspecialchars(gerarFotoUsuario($usuarioLogado["nome"], $usuarioLogado["foto"])); ?>" 
                    alt="Foto do usuário" 
                    class="foto-usuario"
                >
            </a>

            <div>
                <h5 class="mb-0">
                    <?php echo htmlspecialchars($usuarioLogado["nome"]); ?>
                </h5>

                <small class="text-muted">
                    @<?php echo htmlspecialchars($usuarioLogado["username"]); ?>
                </small>
            </div>
            <div class="mt-2">
                <a href="../auth/perfil.php" class="btn btn-sm btn-outline-secondary">
                    Ver perfil
                </a>
            </div>
        </div>

        <form id="formPost" enctype="multipart/form-data">
            <div class="mb-3">
                <textarea 
                    name="texto" 
                    id="textoPost" 
                    class="form-control" 
                    rows="3" 
                    placeholder="O que você está pensando?"
                ></textarea>
            </div>

            <div class="mb-3">
                <input 
                    type="file" 
                    name="midia" 
                    id="midiaPost" 
                    class="form-control"
                    accept="image/*,video/*"
                >
                <small class="text-muted">
                    Você pode postar uma imagem ou vídeo.
                </small>
            </div>

            <div id="erroPost" class="alert alert-danger d-none"></div>

            <button type="submit" class="btn btn-secondary">
                Inserir novo post
            </button>
        </form>
    </div>

    <div id="listaPosts">
        <?php foreach ($posts as $post): ?>

            <?php 
                $fotoPost = gerarFotoUsuario($post["nome"], $post["foto"]);
                $curtido = $post["curtido_por_mim"] == 1;
            ?>

            <div class="card p-4 mb-3 border border-dark-subtle post-card">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <a href="../auth/perfil_usuario.php?id=<?php echo $post["autor_id"]; ?>">
                        <img 
                            src="<?php echo htmlspecialchars($fotoPost); ?>" 
                            alt="Foto do usuário" 
                            class="foto-usuario"
                        >
                    </a>

                    <div>
                        <h6 class="mb-0">
                            <?php echo htmlspecialchars($post["nome"]); ?>
                        </h6>

                        <small class="text-muted">
                            @<?php echo htmlspecialchars($post["username"]); ?>
                        </small>
                    </div>
                </div>

                <p>
                    <?php echo nl2br(htmlspecialchars($post["conteudo"])); ?>
                </p>

                <div class="d-flex align-items-center gap-2">
                    <button 
                        class="btn btn-sm <?php echo $curtido ? 'btn-dark' : 'btn-outline-secondary'; ?> btnCurtir"
                        data-post-id="<?php echo $post["id"]; ?>"
                    >
                        <?php echo $curtido ? "Descurtir" : "Curtir"; ?>
                    </button>

                    <span>
                        <strong class="totalCurtidas">
                            <?php echo $post["total_curtidas"]; ?>
                        </strong>
                        curtidas
                    </span>
                </div>
            </div>

        <?php endforeach; ?>
    </div>

</div>

<script src="../../public/js/script.js"></script>

</body>
</html>