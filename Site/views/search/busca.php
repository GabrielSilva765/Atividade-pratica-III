<?php

session_start();

require_once dirname(__DIR__, 2) . "/config/database.php";

if (!isset($_SESSION["usuario_id"])) {
    header("Location: ../auth/login.php");
    exit();
}

$usuario_id = $_SESSION["usuario_id"];

$erro = "";
$mensagem = "";
$usuariosEncontrados = [];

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

if (isset($_GET["q"])) {

    $busca = trim($_GET["q"]);
    $busca = strip_tags($busca);

    if (empty($busca)) {
        $erro = "O campo de busca não pode estar vazio.";
    } else {
        $termo = "%" . $busca . "%";

        $sql = "
            SELECT 
                usuarios.id,
                usuarios.nome,
                usuarios.username,
                usuarios.foto,
                CASE 
                    WHEN seguidores.id IS NULL THEN 0 
                    ELSE 1 
                END AS ja_sigo
            FROM usuarios
            LEFT JOIN seguidores 
                ON seguidores.seguindo_id = usuarios.id
                AND seguidores.seguidor_id = :usuario_logado
            WHERE usuarios.nome LIKE :termo
               OR usuarios.username LIKE :termo
            ORDER BY usuarios.nome ASC
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(":usuario_logado", $usuario_id);
        $stmt->bindParam(":termo", $termo);
        $stmt->execute();

        $usuariosEncontrados = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (count($usuariosEncontrados) === 0) {
            $mensagem = "Nenhum usuário encontrado.";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="PT-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buscar Usuários</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../public/css/estilos.css">
</head>
<body>

<?php require_once dirname(__DIR__, 2) . "/includes/navbar.php"; ?>

<div class="feed-container">

    <div class="card p-4 mb-4 border border-dark-subtle post-card">
        <h2 class="mb-3">Buscar usuários</h2>

        <?php if (!empty($erro)): ?>
            <div class="alert alert-danger">
                <?php echo htmlspecialchars($erro); ?>
            </div>
        <?php endif; ?>

        <form method="get" action="busca.php" id="formBusca">
            <div class="input-group">
                <input 
                    type="text" 
                    name="q" 
                    id="campoBusca"
                    class="form-control"
                    placeholder="Pesquisar por nome ou username"
                    value="<?php echo isset($_GET["q"]) ? htmlspecialchars($_GET["q"]) : ""; ?>"
                >

                <button type="submit" class="btn btn-secondary">
                    Buscar
                </button>
            </div>
        </form>
    </div>

    <?php if (!empty($mensagem)): ?>
        <div class="alert alert-warning">
            <?php echo htmlspecialchars($mensagem); ?>
        </div>
    <?php endif; ?>

    <div id="resultadoBusca">

        <?php foreach ($usuariosEncontrados as $usuario): ?>

            <?php
                $foto = gerarFotoUsuario($usuario["nome"], $usuario["foto"]);
                $ehProprioUsuario = $usuario["id"] == $usuario_id;
                $jaSigo = $usuario["ja_sigo"] == 1;
            ?>

            <div class="card p-4 mb-3 border border-dark-subtle post-card usuario-card">
                <div class="d-flex align-items-center gap-3">

                    <a href="../auth/perfil_usuario.php?id=<?php echo $usuario["id"]; ?>">
                        <img 
                            src="<?php echo htmlspecialchars($foto); ?>" 
                            alt="Foto do usuário" 
                            class="foto-usuario"
                        >
                    </a>

                    <div class="flex-grow-1">
                        <h6 class="mb-0">
                            <?php echo htmlspecialchars($usuario["nome"]); ?>
                        </h6>

                        <small class="text-muted">
                            @<?php echo htmlspecialchars($usuario["username"]); ?>
                        </small>
                    </div>

                    <div class="d-flex gap-2">

                        <a 
                            href="../auth/perfil_usuario.php?id=<?php echo $usuario["id"]; ?>" 
                            class="btn btn-sm btn-outline-secondary"
                        >
                            Ver perfil
                        </a>

                        <?php if ($ehProprioUsuario): ?>

                            <button class="btn btn-sm btn-secondary" disabled>
                                Você
                            </button>

                        <?php else: ?>

                            <button 
                                class="btn btn-sm <?php echo $jaSigo ? 'btn-dark' : 'btn-outline-secondary'; ?> btnSeguir"
                                data-usuario-id="<?php echo $usuario["id"]; ?>"
                            >
                                <?php echo $jaSigo ? "Deixar de seguir" : "Seguir"; ?>
                            </button>

                        <?php endif; ?>

                    </div>

                </div>
            </div>

        <?php endforeach; ?>

    </div>

</div>

<script>
const formBusca = document.getElementById("formBusca");
const campoBusca = document.getElementById("campoBusca");

formBusca.addEventListener("submit", function(event) {
    if (campoBusca.value.trim() === "") {
        event.preventDefault();
        alert("O campo de busca não pode estar vazio.");
    }
});

document.querySelectorAll(".btnSeguir").forEach(function(botao) {
    botao.addEventListener("click", async function() {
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

        } else {
            alert(resultado.mensagem);
        }
    });
});
</script>

</body>
</html>