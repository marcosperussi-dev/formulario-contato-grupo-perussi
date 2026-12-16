(function () {
  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (!form.classList || !form.classList.contains('fcgp-form')) return;
    event.preventDefault();
    var botao = form.querySelector('.fcgp-botao');
    var caixa = form.querySelector('.fcgp-mensagem');
    var textoOriginal = botao ? botao.textContent : '';
    if (botao) { botao.disabled = true; botao.textContent = 'Enviando…'; }
    if (caixa) { caixa.className = 'fcgp-mensagem'; caixa.textContent = ''; }

    fetch(window.fcgpFormulario.ajaxUrl, {
      method: 'POST',
      credentials: 'same-origin',
      body: new FormData(form)
    })
      .then(function (resposta) { return resposta.json(); })
      .then(function (json) {
        var mensagem = (json && json.data && json.data.mensagem) || 'Mensagem enviada com sucesso!';
        if (caixa) {
          caixa.textContent = mensagem;
          caixa.className = 'fcgp-mensagem ' + (json && json.success ? 'fcgp-sucesso' : 'fcgp-erro');
          caixa.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
        if (json && json.success) form.reset();
      })
      .catch(function () {
        if (caixa) {
          caixa.textContent = 'Não foi possível enviar agora. Verifique sua conexão e tente novamente.';
          caixa.className = 'fcgp-mensagem fcgp-erro';
        }
      })
      .finally(function () {
        if (botao) { botao.disabled = false; botao.textContent = textoOriginal; }
      });
  });
})();
