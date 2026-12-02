document.addEventListener('DOMContentLoaded', function () {

    const botaoLimpar =
        document.getElementById('btn-limpar');

    if (botaoLimpar) {

        botaoLimpar.addEventListener('click', function () {

            const formulario =
                document.getElementById('form-relatorio');

            if (!formulario) {
                return;
            }

            const hoje = new Date();

            const ano =
                hoje.getFullYear();

            const mes =
                String(
                    hoje.getMonth() + 1
                ).padStart(2, '0');

            const primeiroDia =
                `${ano}-${mes}-01`;

            const ultimoDia =
                new Date(
                    ano,
                    hoje.getMonth() + 1,
                    0
                ).getDate();

            const dataFinal =
                `${ano}-${mes}-${String(
                    ultimoDia
                ).padStart(2, '0')}`;

            document.getElementById(
                'data_inicial'
            ).value = primeiroDia;

            document.getElementById(
                'data_final'
            ).value = dataFinal;

            document.getElementById(
                'setor_id'
            ).value = '';

            document.getElementById(
                'categoria'
            ).value = '';

            document.getElementById(
                'prioridade'
            ).value = '';

            document.getElementById(
                'status'
            ).value = '';

            document.getElementById(
                'responsavel_id'
            ).value = '';

            formulario.submit();

        });

    }


    function criarGrafico(id, dados, campo) {

        const canvas =
            document.getElementById(id);

        if (
            !canvas ||
            typeof dados === 'undefined'
        ) {
            return;
        }

        const labels =
            dados.map(function (item) {
                return item[campo];
            });

        const quantidades =
            dados.map(function (item) {
                return Number(
                    item.quantidade
                );
            });

        new Chart(canvas, {

            type: 'bar',

            data: {

                labels: labels,

                datasets: [

                    {
                        label: 'Chamados',
                        data: quantidades
                    }

                ]

            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                plugins: {

                    legend: {
                        display: false
                    }

                },

                scales: {

                    y: {

                        beginAtZero: true,

                        ticks: {
                            precision: 0
                        }

                    }

                }

            }

        });

    }


    criarGrafico(
        'graficoPorSetor',
        typeof dadosPorSetor !== 'undefined'
            ? dadosPorSetor
            : [],
        'setor'
    );


    criarGrafico(
        'graficoPorCategoria',
        typeof dadosPorCategoria !== 'undefined'
            ? dadosPorCategoria
            : [],
        'categoria'
    );


    criarGrafico(
        'graficoPorPrioridade',
        typeof dadosPorPrioridade !== 'undefined'
            ? dadosPorPrioridade
            : [],
        'prioridade'
    );


    criarGrafico(
        'graficoPorStatus',
        typeof dadosPorStatus !== 'undefined'
            ? dadosPorStatus
            : [],
        'status'
    );


    criarGrafico(
        'graficoPorResponsavel',
        typeof dadosPorResponsavel !== 'undefined'
            ? dadosPorResponsavel
            : [],
        'responsavel'
    );


    criarGrafico(
        'graficoPorMotivoCancelamento',
        typeof dadosPorMotivoCancelamento !== 'undefined'
            ? dadosPorMotivoCancelamento
            : [],
        'motivo'
    );

});