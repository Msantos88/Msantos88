'use strict';

const $ = (sel) => document.querySelector(sel);
const brl = (v) => Number(v).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
const DIAS_SEMANA = ['SUNDAY', 'MONDAY', 'TUESDAY', 'WEDNESDAY', 'THURSDAY', 'FRIDAY', 'SATURDAY'];
const ROTULO_DIA = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];

const estado = { info: null, servico: null, barbeiro: null, data: null, horario: null, agendamento: null,
  reputacaoCarregada: false, notaEscolhida: 0 };
let timerPolling = null;
let timerContador = null;

async function api(caminho, opcoes = {}) {
  const xsrf = (document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/) || [])[1];
  const resp = await fetch('/api' + caminho, {
    ...opcoes,
    headers: { 'Content-Type': 'application/json', ...(xsrf ? { 'X-XSRF-TOKEN': decodeURIComponent(xsrf) } : {}) },
  });
  const corpo = resp.status === 204 ? null : await resp.json().catch(() => null);
  if (resp.status === 401) throw new Error('É preciso entrar com o login do painel da barbearia.');
  if (!resp.ok) throw new Error((corpo && corpo.mensagem) || 'Algo deu errado. Tente novamente.');
  return corpo;
}

function mostrarErro(msg) {
  const el = $('#erro');
  el.textContent = msg || '';
  el.hidden = !msg;
  if (msg) el.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

function irPara(passo) {
  mostrarErro(null);
  for (let i = 1; i <= 4; i++) {
    $('#etapa-' + i).hidden = i !== passo;
    const li = document.querySelector(`.passos li[data-passo="${i}"]`);
    li.classList.toggle('ativo', i === passo);
    li.classList.toggle('feito', i < passo);
  }
  $('#sobre').hidden = passo !== 1 || !estado.reputacaoCarregada;
  window.scrollTo({ top: 0, behavior: 'smooth' });
}

function isoData(d) {
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
}

function formatarDataHora(iso) {
  const d = new Date(iso);
  return d.toLocaleDateString('pt-BR', { weekday: 'long', day: '2-digit', month: 'long' }) +
    ' às ' + d.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });
}

function el(tag, attrs = {}, ...filhos) {
  const e = document.createElement(tag);
  for (const [k, v] of Object.entries(attrs)) {
    if (k === 'class') e.className = v;
    else if (k.startsWith('on')) e.addEventListener(k.slice(2), v);
    else e.setAttribute(k, v);
  }
  for (const f of filhos) e.append(f);
  return e;
}

function resumo(linhas) {
  const dl = el('dl');
  for (const [rotulo, valor, destaque] of linhas) {
    dl.append(el('dt', {}, rotulo), el('dd', destaque ? { class: 'destaque' } : {}, valor));
  }
  return dl;
}

// ---------------------------------------------------------------- etapa 1

function selecionarUnico(container, botao) {
  container.querySelectorAll('.sel').forEach((b) => b.classList.remove('sel'));
  botao.classList.add('sel');
}

function atualizarBotao1() {
  $('#ir-2').disabled = !(estado.servico && estado.barbeiro);
}

async function carregarEtapa1() {
  const [servicos, barbeiros] = await Promise.all([api('/servicos'), api('/barbeiros')]);
  const ls = $('#lista-servicos');
  ls.replaceChildren(...servicos.map((s) => {
    const b = el('button', { class: 'card', type: 'button' },
      el('div', { class: 'nome' }, s.nome),
      el('div', { class: 'desc' }, s.descricao || ''),
      el('div', { class: 'preco' }, el('b', {}, brl(s.preco)), el('span', { class: 'dur' }, `${s.duracaoMinutos} min`)),
    );
    b.addEventListener('click', () => { estado.servico = s; selecionarUnico(ls, b); atualizarBotao1(); });
    return b;
  }));

  const lb = $('#lista-barbeiros');
  const opcoes = barbeiros.map((bb) => {
    const b = el('button', { class: 'chip', type: 'button' }, bb.nome);
    b.addEventListener('click', () => { estado.barbeiro = bb; selecionarUnico(lb, b); atualizarBotao1(); });
    return b;
  });
  lb.replaceChildren(...opcoes);
  if (barbeiros.length === 1) opcoes[0].click();
}

// ---------------------------------------------------------------- etapa 2

function montarDias() {
  const ld = $('#lista-dias');
  const hoje = new Date();
  const botoes = [];
  for (let i = 0; i <= estado.info.diasMaximosParaAgendar; i++) {
    const d = new Date(hoje.getFullYear(), hoje.getMonth(), hoje.getDate() + i);
    if (!estado.info.diasDeFuncionamento.includes(DIAS_SEMANA[d.getDay()])) continue;
    const rotulo = i === 0 ? 'Hoje' : i === 1 ? 'Amanhã' : ROTULO_DIA[d.getDay()];
    const b = el('button', { class: 'dia', type: 'button' },
      el('small', {}, rotulo), el('span', {}, String(d.getDate())),
      el('small', {}, d.toLocaleDateString('pt-BR', { month: 'short' }).replace('.', '')));
    b.addEventListener('click', () => { selecionarUnico(ld, b); estado.data = isoData(d); carregarHorarios(); });
    botoes.push(b);
  }
  ld.replaceChildren(...botoes);
}

async function carregarHorarios() {
  estado.horario = null;
  $('#ir-3').disabled = true;
  const lh = $('#lista-horarios');
  lh.replaceChildren(el('p', { class: 'vazio' }, 'Carregando…'));
  try {
    const q = new URLSearchParams({ barbeiroId: estado.barbeiro.id, servicoId: estado.servico.id, data: estado.data });
    const horarios = await api('/horarios?' + q);
    if (!horarios.length) {
      lh.replaceChildren(el('p', { class: 'vazio' }, 'Nenhum horário livre neste dia. Tente outro dia.'));
      return;
    }
    lh.replaceChildren(...horarios.map((h) => {
      const b = el('button', { class: 'chip', type: 'button' }, h.slice(0, 5));
      b.addEventListener('click', () => { estado.horario = h.slice(0, 5); selecionarUnico(lh, b); $('#ir-3').disabled = false; });
      return b;
    }));
  } catch (e) {
    lh.replaceChildren();
    mostrarErro(e.message);
  }
}

// ---------------------------------------------------------------- etapa 3

function prepararEtapa3() {
  const inicio = `${estado.data}T${estado.horario}:00`;
  $('#resumo').replaceChildren(resumo([
    ['Serviço', estado.servico.nome],
    ['Barbeiro', estado.barbeiro.nome],
    ['Quando', formatarDataHora(inicio)],
    ['Valor total', brl(estado.servico.preco)],
    ...(semSinal() ? [] : [[`Sinal (${estado.info.percentualSinal}%)`, brl(estado.servico.sinal), true]]),
  ]));
  $('#aviso-sem-sinal').hidden = !semSinal();
  $('#aviso-sinal').hidden = semSinal();
  $('#btn-reservar').textContent = textoBotaoReservar();
  $('#valor-sinal-form').textContent = brl(estado.servico.sinal);
  $('#valor-restante-form').textContent = brl(estado.servico.preco - estado.servico.sinal);
  $('#minutos-pagar').textContent = estado.info.minutosParaPagarSinal;
}

const semSinal = () => estado.info.percentualSinal === 0;
const textoBotaoReservar = () => (semSinal() ? 'Confirmar agendamento' : 'Reservar e pagar sinal');

async function reservar(ev) {
  ev.preventDefault();
  const form = ev.target;
  if (!form.reportValidity()) return;
  const dados = Object.fromEntries(new FormData(form));
  const botao = $('#btn-reservar');
  botao.disabled = true;
  botao.textContent = semSinal() ? 'Reservando…' : 'Gerando PIX…';
  try {
    const ag = await api('/agendamentos', {
      method: 'POST',
      body: JSON.stringify({
        servicoId: estado.servico.id,
        barbeiroId: estado.barbeiro.id,
        inicio: `${estado.data}T${estado.horario}:00`,
        ...dados,
      }),
    });
    history.replaceState(null, '', '?agendamento=' + ag.id);
    exibirAgendamento(ag);
  } catch (e) {
    mostrarErro(e.message);
  } finally {
    botao.disabled = false;
    botao.textContent = textoBotaoReservar();
  }
}

// ---------------------------------------------------------------- etapa 4

function exibirAgendamento(ag) {
  estado.agendamento = ag;
  irPara(4);
  $('#pagamento-pendente').hidden = ag.status !== 'AGUARDANDO_PAGAMENTO';
  $('#pagamento-ok').hidden = !['CONFIRMADO', 'CONCLUIDO'].includes(ag.status);
  $('#pagamento-falhou').hidden = !['EXPIRADO', 'CANCELADO', 'REEMBOLSO_PENDENTE', 'NAO_COMPARECEU'].includes(ag.status);

  const linhas = [
    ['Serviço', ag.servico],
    ['Barbeiro', ag.barbeiro],
    ['Quando', formatarDataHora(ag.inicio)],
    ['Valor total', brl(ag.valorTotal)],
  ];

  if (ag.status === 'AGUARDANDO_PAGAMENTO') {
    $('#resumo-pagamento').replaceChildren(resumo([...linhas,
      [`Sinal a pagar agora (${ag.percentualSinal}%)`, brl(ag.valorSinal), true]]));
    const exigidoDoCliente = ag.percentualSinal > estado.info.percentualSinal;
    $('#aviso-sinal-cliente').hidden = !exigidoDoCliente;
    $('#aviso-sinal-cliente').textContent = exigidoDoCliente
      ? `Por causa de uma falta anterior, a barbearia pede sinal de ${ag.percentualSinal}% para garantir este horário.`
      : '';
    const pix = ag.pix || {};
    $('#pix-codigo').value = pix.copiaECola || '';
    $('#pix-qr').hidden = !pix.qrCodeBase64;
    if (pix.qrCodeBase64) $('#pix-qr').src = 'data:image/png;base64,' + pix.qrCodeBase64;
    $('#pix-sem-qr').hidden = !!pix.qrCodeBase64;
    $('#pix-link').hidden = !pix.url;
    if (pix.url) $('#pix-link').href = pix.url;
    $('#btn-simular').hidden = !estado.info.pagamentoSimulado;
    iniciarContador(ag.pagarAte);
    iniciarPolling(ag.id);
  } else {
    pararTimers();
  }

  if (['CONFIRMADO', 'CONCLUIDO'].includes(ag.status)) {
    $('#resumo-ok').replaceChildren(resumo([
      ...linhas,
      ...(Number(ag.valorSinal) > 0 ? [['Sinal pago', brl(ag.valorSinal)]] : []),
      ['Pagar na barbearia', brl(ag.valorRestante), true],
    ]));
    $('#link-agendamento').value = location.href;
    const concluido = ag.status === 'CONCLUIDO';
    $('#pagamento-ok h2').textContent = concluido ? 'Atendimento concluído' : 'Horário garantido!';
    $('#texto-link').hidden = concluido;
    $('#link-agendamento').hidden = concluido;
    if (concluido) carregarAvaliacao(ag.id);
  }
  if (ag.status === 'CANCELADO') {
    $('#falha-titulo').textContent = 'Agendamento cancelado';
    $('#falha-texto').textContent = 'Este agendamento foi cancelado. Em caso de dúvida, fale com a barbearia.';
  }
  if (ag.status === 'NAO_COMPARECEU') {
    $('#falha-titulo').textContent = 'Você não compareceu';
    $('#falha-texto').textContent = 'A barbearia registrou falta neste horário. Em caso de dúvida, fale com a barbearia.';
  }
  if (ag.status === 'REEMBOLSO_PENDENTE') {
    $('#falha-titulo').textContent = 'Pagamento recebido após o prazo';
    $('#falha-texto').textContent = 'Seu PIX chegou depois que o horário foi liberado e ele já foi ocupado. ' +
      'A barbearia fará a devolução do sinal. Você pode escolher outro horário.';
  }
}

function pararTimers() {
  clearInterval(timerPolling);
  clearInterval(timerContador);
}

function iniciarPolling(id) {
  clearInterval(timerPolling);
  timerPolling = setInterval(async () => {
    try {
      const ag = await api('/agendamentos/' + id);
      if (ag.status !== 'AGUARDANDO_PAGAMENTO') exibirAgendamento(ag);
    } catch (_) { /* tenta de novo no próximo ciclo */ }
  }, 4000);
}

function iniciarContador(pagarAte) {
  clearInterval(timerContador);
  const limite = new Date(pagarAte).getTime();
  const tick = () => {
    const restante = Math.max(0, limite - Date.now());
    const m = Math.floor(restante / 60000);
    const s = Math.floor((restante % 60000) / 1000);
    $('#contador').textContent = `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
  };
  tick();
  timerContador = setInterval(tick, 1000);
}

async function copiarPix() {
  const campo = $('#pix-codigo');
  try {
    await navigator.clipboard.writeText(campo.value);
  } catch (_) {
    campo.select();
    document.execCommand('copy');
  }
  $('#btn-copiar').textContent = 'Copiado!';
  setTimeout(() => { $('#btn-copiar').textContent = 'Copiar código'; }, 2000);
}

async function simularPagamento() {
  try {
    exibirAgendamento(await api(`/simulador/agendamentos/${estado.agendamento.id}/pagar`, { method: 'POST' }));
  } catch (e) {
    mostrarErro(e.message);
  }
}

// ---------------------------------------------------------------- avaliações

const fmtNota = (n) => Number(n).toLocaleString('pt-BR', { minimumFractionDigits: 1, maximumFractionDigits: 1 });
const estrelasTexto = (n) => '★'.repeat(Math.round(n)) + '☆'.repeat(5 - Math.round(n));
const plural = (n, um, varios) => `${n} ${n === 1 ? um : varios}`;

function itemAvaliacao(a) {
  const quando = a.data ? new Date(a.data + 'T12:00:00').toLocaleDateString('pt-BR', { month: 'short', year: 'numeric' }) : '';
  const li = el('li', {},
    el('div', { class: 'cab' },
      el('span', { class: 'estrelas-fixas', 'aria-label': `${a.nota} de 5 estrelas` }, estrelasTexto(a.nota)),
      el('b', {}, a.cliente), el('small', {}, [a.barbeiro ? 'com ' + a.barbeiro : '', quando].filter(Boolean).join(' · '))));
  if (a.comentario) li.append(el('p', {}, a.comentario));
  if (a.resposta) li.append(el('p', { class: 'resposta' }, el('b', {}, 'Resposta da barbearia: '), a.resposta));
  return li;
}

function itemGoogle(a) {
  const autor = a.urlAutor ? el('a', { href: a.urlAutor, target: '_blank', rel: 'noopener' }, a.autor) : el('b', {}, a.autor);
  const li = el('li', {},
    el('div', { class: 'cab' },
      el('span', { class: 'estrelas-fixas', 'aria-label': `${a.nota} de 5 estrelas` }, estrelasTexto(a.nota)),
      autor, el('small', {}, a.quando || '')));
  if (a.texto) li.append(el('p', {}, a.texto));
  return li;
}

async function carregarReputacao() {
  const p = estado.info.perfil || {};
  if (p.endereco || p.whatsapp || p.instagram) {
    $('#onde').hidden = false;
    $('#endereco').textContent = p.endereco || '';
    if (p.linkGoogleMaps || p.endereco) {
      $('#link-mapa').href = p.linkGoogleMaps ||
        'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(p.endereco);
      $('#link-mapa').hidden = false;
    }
    if (p.whatsapp) {
      $('#link-whatsapp').href = 'https://wa.me/55' + p.whatsapp.replace(/\D/g, '').replace(/^55/, '');
      $('#link-whatsapp').hidden = false;
    }
    if (p.instagram) {
      $('#link-instagram').href = 'https://instagram.com/' + encodeURIComponent(p.instagram.replace(/^@/, ''));
      $('#link-instagram').hidden = false;
    }
  }

  let r;
  try { r = await api('/reputacao'); } catch (_) { return; }
  const c = r.clientes;
  if (c.total > 0) {
    $('#nota-clientes').hidden = false;
    $('#media-clientes').textContent = fmtNota(c.media);
    $('#estrelas-clientes').textContent = estrelasTexto(c.media);
    $('#total-clientes').textContent = plural(c.total, 'avaliação de cliente', 'avaliações de clientes');
    $('#lista-avaliacoes').replaceChildren(...c.avaliacoes.map(itemAvaliacao));
  }
  const topo = [];
  if (c.total > 0) topo.push(`★ ${fmtNota(c.media)} · ${plural(c.total, 'avaliação', 'avaliações')}`);
  if (r.google) {
    $('#nota-google').hidden = false;
    if (r.google.urlGoogleMaps) $('#nota-google').href = r.google.urlGoogleMaps;
    $('#media-google').textContent = fmtNota(r.google.nota);
    $('#estrelas-google').textContent = estrelasTexto(r.google.nota);
    $('#total-google').textContent = plural(r.google.totalAvaliacoes, 'avaliação no Google', 'avaliações no Google');
    if (r.google.avaliacoes && r.google.avaliacoes.length) {
      $('#bloco-google').hidden = false;
      $('#lista-google').replaceChildren(...r.google.avaliacoes.map(itemGoogle));
    }
    topo.push(`Google ★ ${fmtNota(r.google.nota)} (${r.google.totalAvaliacoes})`);
  }
  $('#sem-avaliacoes').hidden = c.total > 0 || !!r.google;
  if (r.linkAvaliarNoGoogle) {
    $('#link-avaliar-google').href = r.linkAvaliarNoGoogle;
    $('#link-avaliar-google').hidden = false;
  }
  if (topo.length) {
    $('#reputacao-topo').textContent = topo.join('   ·   ');
    $('#reputacao-topo').hidden = false;
  }
  estado.reputacaoCarregada = true;
  $('#sobre').hidden = $('#etapa-1').hidden;
}

function montarEstrelas() {
  const box = $('#estrelas');
  const botoes = [1, 2, 3, 4, 5].map((n) => {
    const b = el('button', { type: 'button', class: 'estrela', role: 'radio', 'aria-checked': 'false',
      'aria-label': plural(n, 'estrela', 'estrelas') }, '★');
    b.addEventListener('click', () => {
      estado.notaEscolhida = n;
      botoes.forEach((x, i) => {
        x.classList.toggle('acesa', i < n);
        x.setAttribute('aria-checked', String(i + 1 === n));
      });
      $('#btn-avaliar').disabled = false;
    });
    return b;
  });
  box.replaceChildren(...botoes);
}

function mostrarAvaliado(nota) {
  $('#avaliar').hidden = true;
  $('#avaliado').hidden = false;
  $('#nota-dada').textContent = estrelasTexto(nota);
  const link = (estado.info.perfil || {}).linkAvaliarNoGoogle;
  if (link) $('#btn-google-avaliar').href = link;
  $('#convite-google').hidden = !link || nota < 4;
  $('#btn-google-avaliar').hidden = !link || nota < 4;
}

async function carregarAvaliacao(id) {
  try {
    const s = await api(`/agendamentos/${encodeURIComponent(id)}/avaliacao`);
    if (s.avaliacao) {
      mostrarAvaliado(s.avaliacao.nota);
    } else if (s.podeAvaliar) {
      montarEstrelas();
      $('#avaliar').hidden = false;
    }
  } catch (_) { /* sem avaliação: segue normalmente */ }
}

async function enviarAvaliacao(ev) {
  ev.preventDefault();
  if (!estado.notaEscolhida) return;
  const botao = $('#btn-avaliar');
  botao.disabled = true;
  try {
    const comentario = new FormData(ev.target).get('comentario');
    const a = await api(`/agendamentos/${estado.agendamento.id}/avaliacao`, {
      method: 'POST', body: JSON.stringify({ nota: estado.notaEscolhida, comentario }),
    });
    mostrarAvaliado(a.nota);
  } catch (e) {
    mostrarErro(e.message);
    botao.disabled = false;
  }
}

// ---------------------------------------------------------------- início

async function iniciar() {
  try {
    estado.info = await api('/info');
    document.title = `Agendamento | ${estado.info.nome}`;
    $('#nome-barbearia').textContent = estado.info.nome;
    $('#pct-sinal').textContent = estado.info.percentualSinal + '%';
    $('#sub-sinal').hidden = semSinal();
    $('#sub-sem-sinal').hidden = !semSinal();

    $('#ir-2').addEventListener('click', () => { montarDias(); $('#lista-horarios').replaceChildren(el('p', { class: 'vazio' }, 'Selecione um dia.')); irPara(2); });
    $('#ir-3').addEventListener('click', () => { prepararEtapa3(); irPara(3); });
    document.querySelectorAll('[data-voltar]').forEach((b) =>
      b.addEventListener('click', () => irPara(Number(b.dataset.voltar))));
    $('#form-cliente').addEventListener('submit', reservar);
    $('#btn-copiar').addEventListener('click', copiarPix);
    $('#btn-simular').addEventListener('click', simularPagamento);
    $('#form-avaliacao').addEventListener('submit', enviarAvaliacao);
    const reputacao = carregarReputacao();

    const id = new URLSearchParams(location.search).get('agendamento');
    if (id) {
      exibirAgendamento(await api('/agendamentos/' + encodeURIComponent(id)));
    }
    await carregarEtapa1();
    await reputacao;
  } catch (e) {
    mostrarErro(e.message);
  }
}

iniciar();
