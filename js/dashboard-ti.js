let filtrosAtivos = false;

function alternarFiltros() {
    const painel = document.getElementById('painelFiltros');
    const botao = document.getElementById('botaoFiltros');

    if (painel.style.display === 'none') {
        painel.style.display = 'block';
        botao.textContent = '✕ Fechar filtros';
    } else {
        painel.style.display = 'none';
        botao.textContent = '🔎 Filtros';
    }
}

function obterFiltros() {
    const parametros = new URLSearchParams();

    const id = document.getElementById('filtroId').value.trim();
    const titulo = document.getElementById('filtroTitulo').value.trim();
    const funcionario = document.getElementById('filtroFuncionario').value.trim();
    const setor = document.getElementById('filtroSetor').value.trim();
    const categoria = document.getElementById('filtroCategoria').value;
    const prioridade = document.getElementById('filtroPrioridade').value;
    const status = document.getElementById('filtroStatus').value;
    const responsavel = document.getElementById('filtroResponsavel').value.trim();

    if (id !== '') {
        parametros.append('id', id);
    }

    if (titulo !== '') {
        parametros.append('titulo', titulo);
    }

    if (funcionario !== '') {
        parametros.append('funcionario', funcionario);
    }

    if (setor !== '') {
        parametros.append('setor', setor);
    }

    if (categoria !== '') {
        parametros.append('categoria', categoria);
    }

    if (prioridade !== '') {
        parametros.append('prioridade', prioridade);
    }

    if (status !== '') {
        parametros.append('status', status);
    }

    if (responsavel !== '') {
        parametros.append('responsavel', responsavel);
    }

    return parametros;
}

function filtrarPorStatus(status) {
    document.getElementById('filtroStatus').value = status;

    filtrosAtivos = status !== '';

    atualizarCardsAtivos();
    atualizarDashboard();
}

function aplicarFiltros() {
    filtrosAtivos = obterFiltros().toString() !== '';

    atualizarCardsAtivos();
    atualizarDashboard();
}

function limparFiltros() {
    document.getElementById('filtroId').value = '';
    document.getElementById('filtroTitulo').value = '';
    document.getElementById('filtroFuncionario').value = '';
    document.getElementById('filtroSetor').value = '';
    document.getElementById('filtroCategoria').value = '';
    document.getElementById('filtroPrioridade').value = '';
    document.getElementById('filtroStatus').value = '';
    document.getElementById('filtroResponsavel').value = '';

    filtrosAtivos = false;

    atualizarCardsAtivos();
    atualizarDashboard();
}

function atualizarCardsAtivos() {
    const cards = [
        'cardTotal',
        'cardAberto',
        'cardAndamento',
        'cardConfirmacao',
        'cardFinalizado',
        'cardCancelado'
    ];

    cards.forEach(id => {
        document.getElementById(id).classList.remove('ativo');
    });

    const status = document.getElementById('filtroStatus').value;

    if (status === '') {
        document.getElementById('cardTotal').classList.add('ativo');
        return;
    }

    const mapa = {
        'Aberto': 'cardAberto',
        'Em andamento': 'cardAndamento',
        'Esperando confirmação': 'cardConfirmacao',
        'Finalizado': 'cardFinalizado',
        'Cancelado': 'cardCancelado'
    };

    if (mapa[status]) {
        document.getElementById(mapa[status]).classList.add('ativo');
    }
}

async function atualizarDashboard() {
    try {
        const parametros = obterFiltros();

        const url =
            'atualizar.php' +
            (
                parametros.toString()
                    ? '?' + parametros.toString()
                    : ''
            );

        const resposta = await fetch(
            url,
            {
                cache: 'no-store'
            }
        );

        if (!resposta.ok) {
            throw new Error(
                'Erro ao atualizar dashboard.'
            );
        }

        const dados = await resposta.json();

        if (!dados.sucesso) {
            return;
        }

        document.getElementById(
            'totalChamados'
        ).textContent =
            dados.contadores.total;

        document.getElementById(
            'chamadosAbertos'
        ).textContent =
            dados.contadores.abertos;

        document.getElementById(
            'chamadosAndamento'
        ).textContent =
            dados.contadores.em_andamento;

        document.getElementById(
            'chamadosConfirmacao'
        ).textContent =
            dados.contadores.esperando_confirmacao;

        document.getElementById(
            'chamadosFinalizados'
        ).textContent =
            dados.contadores.finalizados;

        document.getElementById(
            'chamadosCancelados'
        ).textContent =
            dados.contadores.cancelados;

        const tabela =
            document.getElementById(
                'listaChamados'
            );

        tabela.innerHTML = '';

        if (dados.chamados.length === 0) {
            tabela.innerHTML = `
                <tr>
                    <td
                        colspan="8"
                        class="text-center text-muted py-5"
                    >
                        Nenhum chamado encontrado.
                    </td>
                </tr>
            `;
        } else {
            dados.chamados.forEach(chamado => {
                const linha =
                    document.createElement('tr');

                linha.innerHTML = `
                    <td>
                        <strong>
                            #${chamado.id}
                        </strong>
                    </td>

                    <td>
                        <a
                            href="../chamados/ver.php?id=${chamado.id}"
                            class="text-decoration-none fw-semibold"
                        >
                            ${escapeHtml(chamado.titulo)}
                        </a>
                    </td>

                    <td>
                        ${escapeHtml(chamado.funcionario_nome)}
                    </td>

                    <td>
                        ${escapeHtml(chamado.setor_nome)}
                    </td>

                    <td>
                        ${escapeHtml(chamado.categoria)}
                    </td>

                    <td>
                        ${escapeHtml(chamado.prioridade)}
                    </td>

                    <td>
                        ${escapeHtml(chamado.status)}
                    </td>

                    <td>
                        ${
                            chamado.responsavel_nome
                                ? escapeHtml(
                                    chamado.responsavel_nome
                                )
                                : '<span class="text-muted">Não assumido</span>'
                        }
                    </td>
                `;

                tabela.appendChild(linha);
            });
        }

        const quantidade =
            dados.chamados.length;

        const informacao =
            document.getElementById(
                'informacaoLista'
            );

        if (parametros.toString() !== '') {
            informacao.textContent =
                quantidade +
                (
                    quantidade === 1
                        ? ' chamado encontrado.'
                        : ' chamados encontrados.'
                );
        } else {
            informacao.textContent =
                'Exibindo os 20 chamados mais recentes.';
        }

        document.getElementById(
            'statusAtualizacao'
        ).textContent =
            '● Atualizado agora';

    } catch (erro) {
        console.error(
            'Erro ao atualizar dashboard:',
            erro
        );

        document.getElementById(
            'statusAtualizacao'
        ).textContent =
            '● Erro na atualização';
    }
}

document
    .querySelectorAll(
        '#filtroId, ' +
        '#filtroTitulo, ' +
        '#filtroFuncionario, ' +
        '#filtroSetor, ' +
        '#filtroResponsavel'
    )
    .forEach(campo => {
        campo.addEventListener(
            'keydown',
            function(event) {
                if (event.key === 'Enter') {
                    aplicarFiltros();
                }
            }
        );
    });

function escapeHtml(valor) {
    const div =
        document.createElement('div');

    div.textContent =
        valor ?? '';

    return div.innerHTML;
}

atualizarCardsAtivos();
atualizarDashboard();

setInterval(
    atualizarDashboard,
    5000
);