(function () {
  'use strict';
  var WHATSAPP = '5511947922990';
  var SERVICOS = ['Desentupimento', 'Caça-vazamento', 'Vídeo-inspeção', 'Hidrojateamento e sucção', "Limpeza de caixa d'água", 'Dedetização', 'Outro'];

  // v2: marca que o JS rodou (animações de entrada só valem com JS)
  var raiz = document.documentElement;
  raiz.classList.add('js');
  var reduzMov = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Menu do celular/tablet
  var menuBtn = document.getElementById('menu-btn');
  var menu = document.getElementById('menu');
  if (menuBtn && menu) {
    var abrir = function (sim) {
      menu.classList.toggle('is-open', sim);
      menuBtn.setAttribute('aria-expanded', sim ? 'true' : 'false');
      menuBtn.setAttribute('aria-label', sim ? 'Fechar menu' : 'Abrir menu');
    };
    menuBtn.hidden = false;
    menuBtn.addEventListener('click', function () { abrir(!menu.classList.contains('is-open')); });
    menu.addEventListener('click', function (e) { if (e.target.closest('a')) abrir(false); });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && menu.classList.contains('is-open')) { abrir(false); menuBtn.focus(); }
    });
    document.addEventListener('click', function (e) {
      if (menu.classList.contains('is-open') && !menu.contains(e.target) && !menuBtn.contains(e.target)) abrir(false);
    });
    window.addEventListener('resize', function () { if (window.innerWidth > 1020) abrir(false); });
  }

  // Sombra no topo depois de rolar
  var topo = document.querySelector('.top');
  if (topo) {
    var marcarTopo = function () { topo.classList.toggle('is-scrolled', window.scrollY > 8); };
    window.addEventListener('scroll', marcarTopo, { passive: true });
    marcarTopo();
  }

  // Entrada suave dos blocos ao aparecerem na tela
  if (!reduzMov && 'IntersectionObserver' in window) {
    var alvos = document.querySelectorAll('.head, .cards > li > .card, .nq__fig, .nq__txt, .works > li, .quote__txt, .form');
    var io = new IntersectionObserver(function (itens) {
      itens.forEach(function (it) {
        if (it.isIntersecting) { var t = it.target; t.classList.add('is-in'); io.unobserve(t); setTimeout(function () { t.classList.remove('rv-d1', 'rv-d2'); }, 900); }
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    [].forEach.call(alvos, function (el, i) {
      el.classList.add('rv');
      var irmaos = el.parentNode && el.parentNode.parentNode && el.parentNode.parentNode.classList.contains('cards')
        ? [].indexOf.call(el.parentNode.parentNode.children, el.parentNode)
        : (el.parentNode && el.parentNode.classList.contains('works') ? [].indexOf.call(el.parentNode.children, el) : 0);
      if (irmaos > 0) el.classList.add('rv-d' + Math.min(irmaos % 3, 2));
      io.observe(el);
    });
  }

  var ano = document.getElementById('ano');
  if (ano) ano.textContent = String(new Date().getFullYear());

  // Vídeo de apresentação do topo: começa mudo, com botões de pausa e som.
  var vid = document.getElementById('hero-video');
  var vbPlay = document.getElementById('v-play');
  var vbSound = document.getElementById('v-sound');
  if (vid && vbPlay && vbSound) {
    var userPaused = false;
    var tentar = function () { var p = vid.play(); if (p && p.catch) p.catch(function () {}); };
    var icone = function (btn, id) { var u = btn.querySelector('use'); if (u) u.setAttribute('href', '#' + id); };
    var syncPlay = function () {
      var rodando = !vid.paused;
      icone(vbPlay, rodando ? 'i-pause' : 'i-play');
      vbPlay.setAttribute('aria-label', rodando ? 'Pausar vídeo' : 'Reproduzir vídeo');
    };
    var syncSom = function () {
      var ligado = !vid.muted;
      icone(vbSound, ligado ? 'i-sound' : 'i-mute');
      vbSound.setAttribute('aria-label', ligado ? 'Desativar som' : 'Ativar som');
      vbSound.querySelector('span').textContent = ligado ? 'Som ligado' : 'Ativar som';
    };
    vid.addEventListener('play', syncPlay);
    vid.addEventListener('pause', syncPlay);
    vid.addEventListener('volumechange', syncSom);
    vbPlay.addEventListener('click', function () {
      if (vid.paused) { userPaused = false; tentar(); } else { userPaused = true; vid.pause(); }
    });
    vbSound.addEventListener('click', function () {
      vid.muted = !vid.muted;
      if (!vid.muted && vid.paused) { userPaused = false; tentar(); }
    });
    var reduzido = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)');
    if (reduzido && reduzido.matches) { userPaused = true; vid.removeAttribute('autoplay'); vid.pause(); }
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (itens) {
        itens.forEach(function (it) {
          if (!it.isIntersecting) vid.pause();
          else if (!userPaused) tentar();
        });
      }, { threshold: 0.25 }).observe(vid);
    }
    syncPlay();
    syncSom();
    vbPlay.parentNode.hidden = false;
  }

  // Eventos de clique (só enviados se houver Google Tag Manager/Analytics instalado)
  document.addEventListener('click', function (e) {
    var a = e.target.closest ? e.target.closest('[data-track]') : null;
    if (!a) return;
    window.dataLayer = window.dataLayer || [];
    window.dataLayer.push({ event: 'contato_click', contato: a.getAttribute('data-track') });
  });

  // Formulário: monta a mensagem no aparelho do visitante e abre o WhatsApp.
  // Nada é enviado para servidor nenhum.
  var form = document.getElementById('form-orcamento');
  if (!form) return;
  var err = document.getElementById('f-err');

  function limpar(valor, max) {
    return String(valor || '')
      .replace(/[\u0000-\u001f\u007f<>]/g, ' ')
      .replace(/\s+/g, ' ')
      .trim()
      .slice(0, max);
  }
  function erro(msg, campo) {
    err.textContent = msg;
    err.hidden = false;
    [].forEach.call(form.elements, function (el) { el.classList.remove('bad'); });
    if (campo) { campo.classList.add('bad'); campo.focus(); }
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var nome = limpar(form.elements.nome.value, 60);
    var servico = limpar(form.elements.servico.value, 40);
    var local = limpar(form.elements.local.value, 80);
    var msg = limpar(form.elements.msg.value, 400);

    if (nome.length < 2) return erro('Informe seu nome.', form.elements.nome);
    if (SERVICOS.indexOf(servico) === -1) return erro('Escolha o serviço que você precisa.', form.elements.servico);
    if (local.length < 2) return erro('Informe a cidade e o bairro.', form.elements.local);

    err.hidden = true;
    [].forEach.call(form.elements, function (el) { el.classList.remove('bad'); });

    var texto = 'Olá! Meu nome é ' + nome + '. Preciso de: ' + servico + '. Local: ' + local + '.';
    if (msg) texto += ' Detalhes: ' + msg;
    var url = 'https://wa.me/' + WHATSAPP + '?text=' + encodeURIComponent(texto);

    window.dataLayer = window.dataLayer || [];
    window.dataLayer.push({ event: 'contato_click', contato: 'form-orcamento' });

    var w = window.open(url, '_blank', 'noopener,noreferrer');
    if (!w) window.location.href = url;
  });
})();
