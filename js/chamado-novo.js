document.addEventListener('DOMContentLoaded', function () {
    const prioridade = document.getElementById('prioridade');
    const campoUrgente = document.getElementById('campoUrgente');
    const justificativa = document.getElementById('justificativa_urgente');

    if (!prioridade || !campoUrgente || !justificativa) {
        return;
    }

    function atualizarUrgencia() {
        const urgente = prioridade.value === 'Urgente';

        campoUrgente.style.display = urgente ? 'block' : 'none';
        justificativa.required = urgente;

        if (!urgente) {
            justificativa.value = '';
        }
    }

    prioridade.addEventListener('change', atualizarUrgencia);

    atualizarUrgencia();
});