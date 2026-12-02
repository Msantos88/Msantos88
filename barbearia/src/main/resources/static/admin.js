'use strict';

const $ = (s) => document.querySelector(s);
const brl = (v) => Number(v).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
const hora = (iso) => iso.slice(11, 16);
const ROTULOS = {
  AGUARDANDO_PAGAMENTO: 'Aguardando sinal', CONFIRMADO: 'Confirmado', CONCLUIDO: 'Concluído',
  EXPIRADO: 'Expirado', CANCELADO: 'Cancelado', REEMBOLSO_PENDENTE: 'Devolver sinal', NAO_COMPARECEU: 'Não veio',
};

function csrf() {
  const m = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/);
  return m ? decodeURIComponent(m[1]) : '';
}

async function api(caminho, opcoes = {}) {
  const resp = await fetch('/api/admin' + caminho, {
    ...opcoes,
    headers: { 'Content-Type': 'application/json', 'X-XSRF-TOKEN': csrf() },
  });
  const corpo = await resp.json().catch(() => null);
  if (resp.status === 429) throw new Error((corpo && corpo.mensagem) || 'Muitas tentativas. Aguarde.');
  if (!resp.ok) throw new Error((corpo && corpo.mensagem) || `Erro ${resp.status}`);
  return corpo;
}

function td(rotulo, ...conteudo) {
  const c = document.createElement('td');
  c.dataset.rotulo = rotulo;
  c.append(...conteudo);
  return c;
}

function botao(texto, acao) {
  const b = document.createElement('button');
  b.className = 'btn sec mini';
  b.textContent = texto;
  b.addEventListener('click', acao);
  return b;
}

async function acao(id, tipo, confirmacao) {
  if (!confirm(confirmacao)) return;
  try {
    await api(`/agendamentos/${id}/${tipo}`, { method: 'POST' });
    carregar();
  } catch (e) {
    alert(e.message);
  }
}

async function carregar() {
  const erro = $('#erro');
  erro.hidden = true;
  try {
    const lista = await api('/agendamentos?data=' + $('#data').value);
    const visiveis = lista.filter((a) => a.status !== 'EXPIRADO');
    $('#vazio').hidden = visiveis.length > 0;
    $('#linhas').replaceChildren(...visiveis.map((a) => {
      const tr = document.createElement('tr');
      const selo = document.createElement('span');
      selo.className = 'selo ' + a.status;
      selo.textContent = ROTULOS[a.status] || a.status;
      const contato = document.createElement('div');
      contato.append(a.clienteNome, document.createElement('br'));
      const tel = document.createElement('a');
      tel.href = 'https://wa.me/55' + a.clienteTelefone.replace(/\D/g, '').replace(/^55/, '');
      tel.target = '_blank';
      tel.rel = 'noopener';
      tel.textContent = a.clienteTelefone;
      contato.append(tel);
      if (a.percentualExigidoDoCliente > 0) {
        const marca = document.createElement('span');
        marca.className = 'selo NAO_COMPARECEU';
        marca.textContent = `Sinal ${a.percentualExigidoDoCliente}%`;
        contato.append(' ', marca);
      }
      const acoes = document.createElement('div');
      if (a.status === 'CONFIRMADO') {
        acoes.append(botao('Concluir', () => acao(a.id, 'concluir', `Marcar atendimento de ${a.clienteNome} como concluído?`)));
        acoes.append(' ', botao('Não veio', () => registrarFalta(a)));
      }
      if (a.status === 'CONCLUIDO') {
        acoes.append(pedirAvaliacao(a));
      }
      if (['CONFIRMADO', 'AGUARDANDO_PAGAMENTO'].includes(a.status)) {
        acoes.append(' ', botao('Cancelar', () => acao(a.id, 'cancelar',
          `Cancelar agendamento de ${a.clienteNome}? Se o sinal já foi pago, faça a devolução pelo Mercado Pago.`)));
      }
      tr.append(
        td('Horário', `${hora(a.inicio)}–${hora(a.fim)}`),
        td('Cliente', contato),
        td('Serviço', a.servico),
        td('Barbeiro', a.barbeiro),
        td('Status', selo),
        td('Valores', `Total ${brl(a.valorTotal)} · Sinal ${brl(a.valorSinal)}`),
        td('', acoes),
      );
      return tr;
    }));
    const confirmados = lista.filter((a) => ['CONFIRMADO', 'CONCLUIDO'].includes(a.status));
    $('#t-confirmados').textContent = confirmados.length;
    $('#t-sinais').textContent = brl(confirmados.reduce((s, a) => s + Number(a.valorSinal), 0));
    $('#t-receber').textContent = brl(lista.filter((a) => a.status === 'CONFIRMADO')
      .reduce((s, a) => s + Number(a.valorRestante), 0));
  } catch (e) {
    erro.textContent = e.message;
    erro.hidden = false;
  }
}

async function registrarFalta(a) {
  const resposta = prompt(`Registrar que ${a.clienteNome} não compareceu.\n\n` +
    'Para exigir sinal nas próximas reservas deste cliente, informe o percentual (ex.: 50 ou 100). ' +
    'Deixe vazio para só registrar a falta.', a.percentualExigidoDoCliente || '50');
  if (resposta === null) return;
  const texto = resposta.trim();
  const percentual = texto === '' ? null : Number(texto);
  if (percentual !== null && !(Number.isInteger(percentual) && percentual >= 1 && percentual <= 100)) {
    alert('Informe um percentual de 1 a 100, ou deixe vazio.');
    return;
  }
  try {
    await api(`/agendamentos/${a.id}/falta`, { method: 'POST', body: JSON.stringify({ percentualSinal: percentual }) });
    carregar();
    carregarMarcados();
  } catch (e) {
    alert(e.message);
  }
}

async function carregarMarcados() {
  try {
    const lista = await api('/clientes-marcados');
    $('#sem-marcados').hidden = lista.length > 0;
    $('#lista-marcados').replaceChildren(...lista.map((c) => {
      const li = document.createElement('li');
      const cab = document.createElement('div');
      cab.className = 'cab';
      const nome = document.createElement('b');
      nome.textContent = c.nome;
      const selo = document.createElement('span');
      selo.className = 'selo NAO_COMPARECEU';
      selo.textContent = `Sinal ${c.percentualSinal}%`;
      const info = document.createElement('small');
      info.textContent = [c.telefone, c.motivo].filter(Boolean).join(' · ');
      cab.append(nome, selo, info);
      const acoes = document.createElement('div');
      acoes.className = 'acoes-av';
      acoes.append(botao('Remover marcação', async () => {
        if (!confirm(`${c.nome} volta a agendar sem sinal obrigatório?`)) return;
        try {
          await api(`/clientes-marcados/${c.id}/remover`, { method: 'POST' });
          carregarMarcados();
          carregar();
        } catch (e) { alert(e.message); }
      }));
      li.append(cab, acoes);
      return li;
    }));
  } catch (e) {
    $('#erro').textContent = e.message;
    $('#erro').hidden = false;
  }
}

$('#form-marcar').addEventListener('submit', async (ev) => {
  ev.preventDefault();
  const dados = Object.fromEntries(new FormData(ev.target));
  dados.percentualSinal = Number(dados.percentualSinal);
  try {
    await api('/clientes-marcados', { method: 'POST', body: JSON.stringify(dados) });
    ev.target.reset();
    carregarMarcados();
    carregar();
  } catch (e) {
    alert(e.message);
  }
});

function whatsapp(telefone, texto) {
  const numero = '55' + telefone.replace(/\D/g, '').replace(/^55/, '');
  return 'https://wa.me/' + numero + (texto ? '?text=' + encodeURIComponent(texto) : '');
}

function pedirAvaliacao(a) {
  const link = document.createElement('a');
  link.className = 'btn sec mini';
  link.target = '_blank';
  link.rel = 'noopener';
  link.textContent = 'Pedir avaliação';
  const primeiroNome = a.clienteNome.trim().split(/\s+/)[0];
  link.href = whatsapp(a.clienteTelefone,
    `Oi, ${primeiroNome}! Obrigado pela visita hoje. Se puder, avalie seu atendimento aqui, leva 1 minuto: ` +
    `${location.origin}/?agendamento=${a.id}`);
  return link;
}

async function carregarAvaliacoes() {
  try {
    const lista = await api('/avaliacoes');
    $('#sem-avaliacoes').hidden = lista.length > 0;
    $('#lista-avaliacoes').replaceChildren(...lista.map((av) => {
      const li = document.createElement('li');
      if (av.oculta) li.classList.add('oculta');
      const cab = document.createElement('div');
      cab.className = 'cab';
      const estrelas = document.createElement('span');
      estrelas.className = 'estrelas-fixas';
      estrelas.textContent = '★'.repeat(av.nota) + '☆'.repeat(5 - av.nota);
      const nome = document.createElement('b');
      nome.textContent = av.cliente;
      const info = document.createElement('small');
      info.textContent = `${av.servico} com ${av.barbeiro} · ${new Date(av.atendimento).toLocaleDateString('pt-BR')}` +
        (av.oculta ? ' · oculta do site' : '');
      cab.append(estrelas, nome, info);
      li.append(cab);
      if (av.comentario) {
        const p = document.createElement('p');
        p.textContent = av.comentario;
        li.append(p);
      }
      if (av.resposta) {
        const r = document.createElement('p');
        r.className = 'resposta';
        r.textContent = 'Sua resposta: ' + av.resposta;
        li.append(r);
      }
      const acoes = document.createElement('div');
      acoes.className = 'acoes-av';
      acoes.append(
        botao(av.resposta ? 'Editar resposta' : 'Responder', async () => {
          const texto = prompt('Resposta pública para esta avaliação (deixe vazio para apagar):', av.resposta || '');
          if (texto === null) return;
          try {
            await api(`/avaliacoes/${av.id}/responder`, { method: 'POST', body: JSON.stringify({ texto }) });
            carregarAvaliacoes();
          } catch (e) { alert(e.message); }
        }),
        botao(av.oculta ? 'Mostrar no site' : 'Ocultar do site', async () => {
          if (!av.oculta && !confirm('Ocultar esta avaliação do site? Use só para ofensas ou dados pessoais: ' +
            'esconder críticas tira a credibilidade das notas.')) return;
          try {
            await api(`/avaliacoes/${av.id}/ocultar`, { method: 'POST', body: JSON.stringify({ oculta: !av.oculta }) });
            carregarAvaliacoes();
          } catch (e) { alert(e.message); }
        }),
      );
      const contato = document.createElement('a');
      contato.className = 'btn sec mini';
      contato.href = whatsapp(av.clienteTelefone);
      contato.target = '_blank';
      contato.rel = 'noopener';
      contato.textContent = 'WhatsApp do cliente';
      acoes.append(contato);
      li.append(acoes);
      return li;
    }));
  } catch (e) {
    $('#erro').textContent = e.message;
    $('#erro').hidden = false;
  }
}

function mudarDia(delta) {
  const d = $('#data').valueAsDate || new Date();
  d.setUTCDate(d.getUTCDate() + delta);
  $('#data').valueAsDate = d;
  carregar();
}

function hojeLocal() {
  const d = new Date();
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
}

$('#data').value = hojeLocal();
$('#data').addEventListener('change', carregar);
$('#anterior').addEventListener('click', () => mudarDia(-1));
$('#proximo').addEventListener('click', () => mudarDia(1));
$('#hoje').addEventListener('click', () => { $('#data').value = hojeLocal(); carregar(); });
carregar();
carregarAvaliacoes();
carregarMarcados();
setInterval(carregar, 60000);
