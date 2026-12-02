const perfilSelect =
    document.getElementById("perfil_id");

const setorSelect =
    document.getElementById("setor_id");

const campoSetor =
    document.getElementById("campo-setor");

function atualizarCampoSetor() {

    const perfil =
        perfilSelect.options[
            perfilSelect.selectedIndex
        ]?.text.trim();

    if (perfil === "Equipe de TI") {

        campoSetor.style.display = "none";

        setorSelect.required = false;

        setorSelect.value = "";

    } else {

        campoSetor.style.display = "block";

        setorSelect.required = true;
    }
}

if (
    perfilSelect &&
    setorSelect &&
    campoSetor
) {

    perfilSelect.addEventListener(
        "change",
        atualizarCampoSetor
    );

    atualizarCampoSetor();
}