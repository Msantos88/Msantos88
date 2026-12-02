/* Conecta Zona Sul · comportamento leve, sem dependências obrigatórias */
(function () {
  'use strict';
  var base = document.body.getAttribute('data-base') || '';

  // QR codes: <div class="qrbox" data-qr="texto"></div>
  function drawQr() {
    if (typeof window.qrcode !== 'function') return;
    document.querySelectorAll('[data-qr]').forEach(function (el) {
      var qr = window.qrcode(0, 'M');
      qr.addData(el.getAttribute('data-qr'));
      qr.make();
      el.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 0, scalable: true });
      var svg = el.querySelector('svg');
      if (svg) { svg.setAttribute('role', 'img'); svg.setAttribute('aria-label', el.getAttribute('data-qr-label') || 'QR code'); }
    });
  }
  if (document.querySelector('[data-qr]')) {
    if (typeof window.qrcode === 'function') drawQr();
    else {
      var s = document.createElement('script');
      s.src = base + '/assets/js/vendor/qrcode.js';
      s.onload = drawQr;
      document.head.appendChild(s);
    }
  }

  // Copiar texto: <button data-copy="texto">
  document.addEventListener('click', function (ev) {
    var b = ev.target.closest('[data-copy]');
    if (!b) return;
    var t = b.getAttribute('data-copy');
    var done = function () { var o = b.textContent; b.textContent = 'Copiado'; setTimeout(function () { b.textContent = o; }, 1600); };
    if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(t).then(done, function () {});
    else { var ta = document.createElement('textarea'); ta.value = t; document.body.appendChild(ta); ta.select(); try { document.execCommand('copy'); done(); } catch (e) {} ta.remove(); }
  });

  // Confirmação antes de ações sensíveis: <form data-confirm="Tem certeza?">
  document.addEventListener('submit', function (ev) {
    var f = ev.target;
    var msg = f.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) ev.preventDefault();
  });

  // Mostra/esconde blocos conforme uma escolha: <div data-show-when="campo=valor1,valor2">
  function syncConditional() {
    document.querySelectorAll('[data-show-when]').forEach(function (el) {
      var p = el.getAttribute('data-show-when').split('=');
      var name = p[0], vals = p[1].split(',');
      var checked = document.querySelector('[name="' + name + '"]:checked') || document.querySelector('select[name="' + name + '"]');
      var v = checked ? checked.value : '';
      var on = vals.indexOf(v) >= 0;
      el.hidden = !on;
      el.querySelectorAll('[data-req]').forEach(function (i) { i.required = on; });
    });
  }
  document.addEventListener('change', syncConditional);
  syncConditional();

  // Filtro de busca instantâneo: <input data-filter="#lista"> filtra [data-search] dentro da lista
  document.querySelectorAll('[data-filter]').forEach(function (inp) {
    var list = document.querySelector(inp.getAttribute('data-filter'));
    if (!list) return;
    inp.addEventListener('input', function () {
      var q = inp.value.trim().toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
      var shown = 0;
      list.querySelectorAll('[data-search]').forEach(function (it) {
        var ok = !q || it.getAttribute('data-search').indexOf(q) >= 0;
        it.hidden = !ok; if (ok) shown++;
      });
      var empty = list.querySelector('.filter-empty');
      if (empty) empty.hidden = shown > 0;
    });
  });

  // Instalar como app (PWA)
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () {
      navigator.serviceWorker.register(base + '/sw.js', { scope: base + '/' }).catch(function () {});
    });
  }
  var deferred = null;
  window.addEventListener('beforeinstallprompt', function (e) {
    e.preventDefault(); deferred = e;
    document.querySelectorAll('[data-install]').forEach(function (b) { b.hidden = false; });
  });
  document.addEventListener('click', function (ev) {
    var b = ev.target.closest('[data-install]');
    if (!b || !deferred) return;
    deferred.prompt(); deferred = null; b.hidden = true;
  });
})();
