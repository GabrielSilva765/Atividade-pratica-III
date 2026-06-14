const formPost = document.getElementById("formPost");
const textoPost = document.getElementById("textoPost");
const midiaPost = document.getElementById("midiaPost");
const erroPost = document.getElementById("erroPost");

formPost.addEventListener("submit", async function(event) {
    event.preventDefault();

    const texto = textoPost.value.trim();
    const arquivo = midiaPost.files[0];

    if (texto === "" && !arquivo) {
        erroPost.textContent = "Digite um texto ou selecione uma foto/vídeo.";
        erroPost.classList.remove("d-none");
        return;
    }

    erroPost.classList.add("d-none");

    const dados = new FormData(formPost);

    const resposta = await fetch("../../controllers/criar_post.php", {
        method: "POST",
        body: dados
    });

    const resultado = await resposta.json();

    if (resultado.status === "sucesso") {
        location.reload();
    } else {
        erroPost.textContent = resultado.mensagem;
        erroPost.classList.remove("d-none");
    }
});

document.querySelectorAll(".btnCurtir").forEach(function(botao) {
    botao.addEventListener("click", async function() {
        const postId = this.getAttribute("data-post-id");
        const card = this.closest(".card");
        const totalCurtidas = card.querySelector(".totalCurtidas");

        const dados = new FormData();
        dados.append("post_id", postId);

        const resposta = await fetch("../../controllers/curtir_post.php", {
            method: "POST",
            body: dados
        });

        const resultado = await resposta.json();

        if (resultado.status === "sucesso") {
            totalCurtidas.textContent = resultado.total_curtidas;

            if (resultado.curtido) {
                this.textContent = "Descurtir";
                this.classList.remove("btn-outline-secondary");
                this.classList.add("btn-dark");
            } else {
                this.textContent = "Curtir";
                this.classList.remove("btn-dark");
                this.classList.add("btn-outline-secondary");
            }
        } else {
            alert(resultado.mensagem);
        }
    });
});

