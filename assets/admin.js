(function () {
  function reindexar() {
    document.querySelectorAll('#fcgp-campos .fcgp-campo').forEach(function (campo, indice) {
      campo.querySelectorAll('[name]').forEach(function (el) {
        el.name = el.name.replace(/campos\[\d+\]/, 'campos[' + indice + ']');
      });
    });
  }
  function ligar(campo) {
    var tipo = campo.querySelector('.fcgp-tipo');
    var opcoes = campo.querySelector('.fcgp-opcoes');
    var rotulo = campo.querySelector('.fcgp-rotulo');
    var titulo = campo.querySelector('.fcgp-campo-titulo');
    if (tipo && opcoes) {
      tipo.addEventListener('change', function () {
        opcoes.style.display = ['select', 'radio', 'checkbox'].indexOf(tipo.value) >= 0 ? '' : 'none';
      });
    }
    if (rotulo && titulo) {
      rotulo.addEventListener('input', function () {
        titulo.textContent = rotulo.value || 'Novo campo';
      });
    }
    var remover = campo.querySelector('.fcgp-remover-campo');
    if (remover) remover.addEventListener('click', function () {
      if (window.confirm('Remover este campo do formulário?')) { campo.remove(); reindexar(); }
    });
    var cima = campo.querySelector('.fcgp-mover-cima');
    if (cima) cima.addEventListener('click', function () {
      var anterior = campo.previousElementSibling;
      if (anterior) { campo.parentNode.insertBefore(campo, anterior); reindexar(); }
    });
    var baixo = campo.querySelector('.fcgp-mover-baixo');
    if (baixo) baixo.addEventListener('click', function () {
      var proximo = campo.nextElementSibling;
      if (proximo) { campo.parentNode.insertBefore(proximo, campo); reindexar(); }
    });
  }
  document.querySelectorAll('#fcgp-campos .fcgp-campo').forEach(ligar);
  var adicionar = document.getElementById('fcgp-adicionar-campo');
  var modelo = document.getElementById('fcgp-modelo-campo');
  var lista = document.getElementById('fcgp-campos');
  if (adicionar && modelo && lista) {
    adicionar.addEventListener('click', function () {
      var novo = modelo.content.firstElementChild.cloneNode(true);
      lista.appendChild(novo);
      ligar(novo);
      reindexar();
      var rotulo = novo.querySelector('.fcgp-rotulo');
      if (rotulo) { rotulo.focus(); rotulo.select(); }
    });
  }
  document.querySelectorAll('.fcgp-excluir').forEach(function (link) {
    link.addEventListener('click', function (event) {
      if (!window.confirm('Tem certeza? Esta ação não pode ser desfeita.')) event.preventDefault();
    });
  });
})();
