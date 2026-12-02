const perfil = document.getElementById("perfil");

const campoSetor =
    document.getElementById("campoSetor");

const setor =
    document.getElementById("setor");

function atualizarSetor() {

    const textoPerfil =
        perfil.options[
            perfil.selectedIndex
        ]?.text.trim();

    const ehFuncionario =
        textoPerfil === "Funcionário";

    campoSetor.style.display =
        ehFuncionario
            ? "block"
            : "none";

    setor.required =
        ehFuncionario;

    if (!ehFuncionario) {
        setor.value = "";
    }
}

if (perfil && campoSetor && setor) {

    perfil.addEventListener(
        "change",
        atualizarSetor
    );

    atualizarSetor();
}

const campoSenha =
    document.getElementById("senha");

const botaoSenha =
    document.getElementById("alternarSenha");

if (campoSenha && botaoSenha) {

    botaoSenha.addEventListener(
        "click",
        function () {

            const ocultando =
                campoSenha.type === "password";

            campoSenha.type =
                ocultando
                    ? "text"
                    : "password";

            botaoSenha.textContent =
                ocultando
                    ? "Ocultar"
                    : "Mostrar";
        }
    );
}