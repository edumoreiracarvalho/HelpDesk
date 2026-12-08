const config = window.verChamadoConfig;

const chamadoId = config.chamadoId;

let ultimaRespostaId = config.ultimaRespostaId;

function escapeHtml(texto) {

    if (texto === null || texto === undefined) {
        return '';
    }

    return String(texto)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function formatarTamanhoJS(bytes) {

    bytes = Number(bytes);

    if (!bytes || bytes <= 0) {
        return '0 B';
    }

    const unidades = ['B', 'KB', 'MB', 'GB'];

    let indice = 0;
    let tamanho = bytes;

    while (
        tamanho >= 1024 &&
        indice < unidades.length - 1
    ) {
        tamanho /= 1024;
        indice++;
    }

    return tamanho.toFixed(
        indice === 0 ? 0 : 2
    ) + ' ' + unidades[indice];
}

function iconeArquivo(extensao) {

    extensao = String(extensao).toLowerCase();

    if (extensao === 'pdf') {
        return '📕';
    }

    if (
        extensao === 'doc' ||
        extensao === 'docx'
    ) {
        return '📘';
    }

    if (
        extensao === 'xls' ||
        extensao === 'xlsx'
    ) {
        return '📗';
    }

    if (
        extensao === 'jpg' ||
        extensao === 'jpeg'
    ) {
        return '🖼️';
    }

    return '📎';
}

function urlAnexoJS(anexoId) {

    return 'download_anexo.php?id=' +
        encodeURIComponent(Number(anexoId) || 0);
}

function renderizarAnexo(anexo) {

    const extensao =
        String(anexo.extensao || '').toLowerCase();

    const url =
                urlAnexoJS(anexo.id);

    if (anexo.eh_imagem) {

        return `
            <a
                href="${escapeHtml(url)}"
                target="_blank"
                rel="noopener noreferrer"
            >
                <img
                    src="${escapeHtml(url)}"
                    alt="${escapeHtml(anexo.nome_original)}"
                    class="anexo-imagem"
                >
            </a>
        `;
    }

    return `
        <a
            href="${escapeHtml(url)}"
            target="_blank"
            rel="noopener noreferrer"
            class="arquivo-card"
            download
        >
            <div class="arquivo-icone">
                ${iconeArquivo(extensao)}
            </div>

            <div class="arquivo-info">

                <div class="arquivo-nome">
                    ${escapeHtml(anexo.nome_original)}
                </div>

                <div class="arquivo-tamanho">
                    ${formatarTamanhoJS(anexo.tamanho_bytes)}
                </div>

            </div>
        </a>
    `;
}

function renderizarConversa(
    respostas,
    anexosAbertura = []
) {

    const conversa =
        document.getElementById('conversa');

    if (!conversa) {
        return;
    }

    let html = '';

    if (anexosAbertura.length > 0) {

        html += `
            <div class="mensagem-card">

                <div class="mb-2">
                    <strong>
                        Anexos da abertura
                    </strong>
                </div>
        `;

        anexosAbertura.forEach(anexo => {
            html += renderizarAnexo(anexo);
        });

        html += `
            </div>
        `;
    }

    respostas.forEach(resposta => {

        html += `
            <div class="mensagem-card">

                <div class="d-flex justify-content-between mb-2">

                    <strong>
                        ${escapeHtml(resposta.nome)}
                    </strong>

                    <small class="text-muted">
                        ${escapeHtml(resposta.enviado_em)}
                    </small>

                </div>
        `;

        if (resposta.mensagem) {

            html += `
                <div class="mensagem-texto">
                    ${escapeHtml(
                        resposta.mensagem
                    ).replace(/\n/g, '<br>')}
                </div>
            `;
        }

        if (
            resposta.anexos &&
            resposta.anexos.length > 0
        ) {

            resposta.anexos.forEach(anexo => {
                html += renderizarAnexo(anexo);
            });
        }

        html += `
            </div>
        `;
    });

    if (html === '') {

        html = `
            <div class="text-center text-muted py-5">
                Nenhuma mensagem ainda.
            </div>
        `;
    }

    conversa.innerHTML = html;

    conversa.scrollTop =
        conversa.scrollHeight;
}

async function atualizarConversa() {

    try {

        const resposta = await fetch(
            `ver.php?id=${chamadoId}&ajax=conversa`,
            {
                headers: {
                    'X-Requested-With':
                        'XMLHttpRequest'
                },

                cache: 'no-store'
            }
        );

        if (!resposta.ok) {
            return;
        }

        const dados =
            await resposta.json();

        if (!dados.sucesso) {
            return;
        }

        const respostas =
            dados.respostas || [];

        const anexosAbertura =
            dados.anexos_abertura || [];

        const novoUltimoId =
            respostas.length > 0
                ? Number(
                    respostas[
                        respostas.length - 1
                    ].id
                )
                : 0;

        if (
            novoUltimoId !==
            ultimaRespostaId
        ) {

            ultimaRespostaId =
                novoUltimoId;

            renderizarConversa(
                respostas,
                anexosAbertura
            );
        }

    } catch (erro) {

        console.error(
            'Erro ao atualizar conversa:',
            erro
        );
    }
}

const inputAnexos =
    document.getElementById('anexos');

if (inputAnexos) {

    inputAnexos.addEventListener(
        'change',
        function () {

            const container =
                document.getElementById(
                    'arquivos-selecionados'
                );

            if (!container) {
                return;
            }

            container.innerHTML = '';

            Array.from(this.files)
                .forEach(arquivo => {

                    const item =
                        document.createElement(
                            'div'
                        );

                    item.className =
                        'arquivo-selecionado';

                    item.innerHTML = `
                        <span>
                            📎
                            ${escapeHtml(
                                arquivo.name
                            )}
                        </span>

                        <span class="text-muted">
                            ${formatarTamanhoJS(
                                arquivo.size
                            )}
                        </span>
                    `;

                    container.appendChild(item);

                });
        }
    );
}

const formularioResposta =
    document.getElementById(
        'form-resposta'
    );

if (formularioResposta) {

    formularioResposta.addEventListener(
        'submit',
        async function (event) {

            event.preventDefault();

            const botao =
                formularioResposta.querySelector(
                    'button[type="submit"]'
                );

            if (botao) {

                botao.disabled = true;

                botao.dataset.textoOriginal =
                    botao.innerHTML;

                botao.innerHTML =
                    'Enviando...';
            }

            try {

                const formData =
                    new FormData(
                        formularioResposta
                    );

                const resposta =
                    await fetch(
                        `ver.php?id=${chamadoId}&ajax=responder`,
                        {
                            method: 'POST',

                            body: formData,

                            headers: {
                                'X-Requested-With':
                                    'XMLHttpRequest'
                            }
                        }
                    );

                const dados =
                    await resposta.json();

                if (!dados.sucesso) {

                    alert(
                        dados.mensagem ||
                        'Não foi possível enviar a resposta.'
                    );

                    return;
                }

                formularioResposta.reset();

                const container =
                    document.getElementById(
                        'arquivos-selecionados'
                    );

                if (container) {
                    container.innerHTML = '';
                }

                await atualizarConversa();

            } catch (erro) {

                console.error(erro);

                alert(
                    'Ocorreu um erro ao enviar a resposta.'
                );

            } finally {

                if (botao) {

                    botao.disabled = false;

                    botao.innerHTML =
                        botao.dataset.textoOriginal ||
                        'Enviar resposta';
                }
            }
        }
    );
}

const campoMensagem =
    document.getElementById('mensagem');

if (campoMensagem) {

    campoMensagem.addEventListener(
        'keydown',
        function (event) {

            if (
                event.key === 'Enter' &&
                !event.shiftKey
            ) {

                event.preventDefault();

                const formulario =
                    campoMensagem.closest('form');

                if (formulario) {
                    formulario.requestSubmit();
                }
            }
        }
    );
}

document.addEventListener(
    'DOMContentLoaded',
    function () {

        if (
            config.abaInicial ===
            'conversa'
        ) {

            const abaConversa =
                document.querySelector(
                    '[data-bs-target="#conversa-pane"]'
                );

            if (abaConversa) {

                const tab =
                    new bootstrap.Tab(
                        abaConversa
                    );

                tab.show();
            }
        }

        atualizarConversa();
    }
);

setInterval(
    atualizarConversa,
    5000
);