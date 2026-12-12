import { api } from './api.js';
import { mascaraCpf, mascaraTelefone, validarLeitor, validarEmprestimo } from './validadores.js';
import { iniciarTema } from './tema.js';
import { hojeISO, somarDias, formatarData } from './datas.js';

const $ = (seletor) => document.querySelector(seletor);
const estado = {
  leitores: { pagina: 1, totalPaginas: 1, editando: null },
  emprestimos: { pagina: 1, totalPaginas: 1, editando: null },
};

function mostrarMensagem(texto, erro = false) {
  const el = $('#mensagem');
  el.textContent = texto;
  el.className = erro ? 'erro' : (texto ? 'sucesso' : '');
}

const textoData = formatarData;

function criarTabela(colunas, linhas, aoEditar, aoExcluir, acoesExtras = []) {
  if (linhas.length === 0) return '<p class="vazio">Nada por aqui ainda. Cadastre o primeiro registro no formulário ao lado ou ajuste a busca.</p>';
  const cabecalho = colunas.map((c) => `<th>${c}</th>`).join('');
  const corpo = linhas.map((linha) => `<tr>${linha.celulas.map((c) => `<td></td>`).join('')}
    <td><div class="acoes-linha">${acoesExtras.map((a) => `<button type="button" data-acao="${a.nome}" data-id="${linha.id}">${a.rotulo}</button>`).join('')}
    <button type="button" data-editar="${linha.id}">Editar</button>
    <button type="button" data-excluir="${linha.id}">Excluir</button></div></td></tr>`).join('');
  const html = `<table><thead><tr>${cabecalho}<th>Ações</th></tr></thead><tbody>${corpo}</tbody></table>`;
  return { html, preencher(container) {
    // textContent evita XSS com dados vindos da API
    container.querySelectorAll('tbody tr').forEach((tr, i) => {
      linhas[i].celulas.forEach((valor, j) => {
        if (valor && typeof valor === 'object') {
          const selo = document.createElement('span');
          selo.className = `selo ${valor.classe}`;
          selo.textContent = valor.texto;
          tr.children[j].appendChild(selo);
        } else {
          tr.children[j].textContent = valor ?? '';
        }
      });
    });
    container.querySelectorAll('[data-editar]').forEach((b) => b.addEventListener('click', () => aoEditar(linhas.find((l) => l.id === Number(b.dataset.editar)).original)));
    container.querySelectorAll('[data-acao]').forEach((b) => b.addEventListener('click', () => {
      const acao = acoesExtras.find((a) => a.nome === b.dataset.acao);
      acao?.executar(linhas.find((l) => l.id === Number(b.dataset.id)).original);
    }));
    container.querySelectorAll('[data-excluir]').forEach((b) => b.addEventListener('click', () => aoExcluir(Number(b.dataset.excluir))));
  } };
}

async function carregarPainel() {
  try {
    const { data } = await api.estatisticas();
    $('#ind-leitores').textContent = data.total_leitores;
    $('#ind-ativos').textContent = data.emprestimos_ativos;
    $('#ind-atrasados').textContent = data.emprestimos_atrasados;
    $('#ind-vencendo').textContent = data.vencendo_em_7_dias;
  } catch { /* painel e opcional se a API falhar */ }
}

async function carregarLeitores() {
  try {
    const busca = $('#busca-leitores').value;
    const porPagina = Number($('#por-pagina-leitores').value);
    const resposta = await api.listarLeitores(busca, estado.leitores.pagina, porPagina, $('#ordenar-leitores').value);
    $('#exportar-leitores').href = `/api/leitores/exportar?busca=${encodeURIComponent(busca)}`;
    estado.leitores.totalPaginas = resposta.meta.total_paginas;
    const linhas = resposta.data.map((l) => ({
      id: l.id, original: l,
      celulas: [l.nome, mascaraCpf(l.cpf), mascaraTelefone(l.telefone), l.cidade],
    }));
    const container = $('#tabela-leitores');
    const tabela = criarTabela(['Nome', 'CPF', 'Celular', 'Cidade'], linhas, editarLeitor, excluirLeitor);
    container.innerHTML = typeof tabela === 'string' ? tabela : tabela.html;
    if (typeof tabela !== 'string') tabela.preencher(container);
    $('#info-leitores').textContent = `Página ${resposta.meta.pagina} de ${resposta.meta.total_paginas} — ${resposta.meta.total} ${resposta.meta.total === 1 ? 'leitor' : 'leitores'}`;
    await preencherSelectLeitores();
    carregarPainel();
  } catch (erro) { mostrarMensagem(erro.message, true); }
}

async function preencherSelectLeitores() {
  const resposta = await api.listarLeitores('', 1, 100);
  const select = $('#select-leitor');
  const atual = select.value;
  select.innerHTML = '<option value="">Selecione o leitor</option>';
  for (const leitor of resposta.data) {
    const opcao = document.createElement('option');
    opcao.value = leitor.id;
    opcao.textContent = `${leitor.nome} (${mascaraCpf(leitor.cpf)})`;
    select.appendChild(opcao);
  }
  select.value = atual;
}

function editarLeitor(leitor) {
  estado.leitores.editando = leitor.id;
  const form = $('#form-leitor');
  form.nome.value = leitor.nome;
  form.cpf.value = mascaraCpf(leitor.cpf);
  form.data_nascimento.value = leitor.data_nascimento;
  form.telefone.value = mascaraTelefone(leitor.telefone);
  form.email.value = leitor.email || '';
  form.cidade.value = leitor.cidade;
  $('#titulo-form-leitor').textContent = 'Editar leitor';
  $('#cancelar-leitor').hidden = false;
  form.scrollIntoView({ behavior: 'smooth' });
}

function confirmarExclusao(texto) {
  return new Promise((resolve) => {
    const dialog = $('#confirmar');
    $('#confirmar-texto').textContent = texto;
    dialog.showModal();
    $('#confirmar-sim').onclick = () => { dialog.close(); resolve(true); };
    $('#confirmar-nao').onclick = () => { dialog.close(); resolve(false); };
    dialog.oncancel = () => resolve(false);
  });
}

async function excluirLeitor(id) {
  if (!await confirmarExclusao('Excluir este leitor? O cadastro sai da lista na hora.')) return;
  try {
    await api.excluirLeitor(id);
    mostrarMensagem('Leitor excluído.');
    await carregarLeitores();
  } catch (erro) { mostrarMensagem(erro.message, true); }
}

async function carregarEmprestimos() {
  try {
    const busca = $('#busca-emprestimos').value;
    const porPagina = Number($('#por-pagina-emprestimos').value);
    const status = $('#filtro-status').value;
    const resposta = await api.listarEmprestimos(busca, estado.emprestimos.pagina, porPagina, status, $('#ordenar-emprestimos').value);
    $('#exportar-emprestimos').href = `/api/emprestimos/exportar?busca=${encodeURIComponent(busca)}${status ? `&status=${status}` : ''}`;
    estado.emprestimos.totalPaginas = resposta.meta.total_paginas;
    const linhas = resposta.data.map((e) => ({
      id: e.id, original: e,
      celulas: [e.titulo, e.autor, e.leitor_nome, textoData(e.data_devolucao_prevista), { texto: e.atrasado ? 'atrasado' : e.status, classe: e.atrasado ? 'atrasado' : e.status }],
    }));
    const container = $('#tabela-emprestimos');
    const tabela = criarTabela(['Título', 'Autor', 'Leitor', 'Devolução', 'Status'], linhas, editarEmprestimo, excluirEmprestimo, [
      { nome: 'devolver', rotulo: 'Devolver', executar: devolverEmprestimo },
      { nome: 'renovar', rotulo: 'Renovar +7 dias', executar: renovarEmprestimo },
    ]);
    container.innerHTML = typeof tabela === 'string' ? tabela : tabela.html;
    if (typeof tabela !== 'string') tabela.preencher(container);
    $('#info-emprestimos').textContent = `Página ${resposta.meta.pagina} de ${resposta.meta.total_paginas} — ${resposta.meta.total} ${resposta.meta.total === 1 ? 'empréstimo' : 'empréstimos'}`;
  } catch (erro) { mostrarMensagem(erro.message, true); }
}

async function atualizarEmprestimoRapido(emprestimo, mudancas, mensagem) {
  try {
    await api.atualizarEmprestimo(emprestimo.id, {
      leitor_id: emprestimo.leitor_id, titulo: emprestimo.titulo, autor: emprestimo.autor,
      data_retirada: emprestimo.data_retirada, data_devolucao_prevista: emprestimo.data_devolucao_prevista,
      status: emprestimo.status, observacoes: emprestimo.observacoes || '', ...mudancas,
    });
    mostrarMensagem(mensagem);
    await carregarEmprestimos();
    carregarPainel();
    carregarVencimentos();
  } catch (erro) { mostrarMensagem(erro.message, true); }
}

function devolverEmprestimo(emprestimo) {
  if (emprestimo.status !== 'emprestado') { mostrarMensagem('Este empréstimo já foi encerrado.', true); return; }
  atualizarEmprestimoRapido(emprestimo, { status: 'devolvido' }, `“${emprestimo.titulo}” devolvido. Obrigado!`);
}

function renovarEmprestimo(emprestimo) {
  if (emprestimo.status !== 'emprestado') { mostrarMensagem('Só empréstimo ativo pode ser renovado.', true); return; }
  const novaData = somarDias(emprestimo.data_devolucao_prevista, 7);
  atualizarEmprestimoRapido(emprestimo, { data_devolucao_prevista: novaData },
    `Prazo de “${emprestimo.titulo}” renovado até ${textoData(novaData)}.`);
}

async function carregarVencimentos() {
  try {
    const resposta = await api.listarEmprestimos('', 1, 5, 'emprestado', 'devolucao');
    const lista = $('#lista-vencimentos');
    lista.innerHTML = '';
    if (resposta.data.length === 0) {
      lista.innerHTML = '<li>Nenhum empréstimo ativo no momento.</li>';
      return;
    }
    for (const e of resposta.data) {
      const item = document.createElement('li');
      const titulo = document.createElement('strong');
      titulo.textContent = e.titulo;
      item.append(titulo, ` com ${e.leitor_nome} — devolução em ${textoData(e.data_devolucao_prevista)}`);
      if (e.atrasado) {
        const aviso = document.createElement('span');
        aviso.className = 'atrasado';
        aviso.textContent = ' (atrasado)';
        item.appendChild(aviso);
      }
      lista.appendChild(item);
    }
  } catch { /* lista e complementar */ }
}

function editarEmprestimo(emprestimo) {
  estado.emprestimos.editando = emprestimo.id;
  const form = $('#form-emprestimo');
  form.leitor_id.value = emprestimo.leitor_id;
  form.titulo.value = emprestimo.titulo;
  form.autor.value = emprestimo.autor;
  form.data_retirada.value = emprestimo.data_retirada;
  form.data_devolucao_prevista.value = emprestimo.data_devolucao_prevista;
  form.status.value = emprestimo.status;
  form.observacoes.value = emprestimo.observacoes || '';
  $('#titulo-form-emprestimo').textContent = 'Editar empréstimo';
  $('#cancelar-emprestimo').hidden = false;
  form.scrollIntoView({ behavior: 'smooth' });
}

async function excluirEmprestimo(id) {
  if (!await confirmarExclusao('Excluir este empréstimo? O registro sai da lista na hora.')) return;
  try {
    await api.excluirEmprestimo(id);
    mostrarMensagem('Empréstimo excluído.');
    await carregarEmprestimos();
  } catch (erro) { mostrarMensagem(erro.message, true); }
}

function trocarAba(emprestimos) {
  $('#painel-leitores').hidden = emprestimos;
  $('#painel-emprestimos').hidden = !emprestimos;
  $('#aba-leitores').classList.toggle('ativa', !emprestimos);
  $('#aba-emprestimos').classList.toggle('ativa', emprestimos);
  if (emprestimos) carregarEmprestimos();
}

$('#aba-leitores').addEventListener('click', () => trocarAba(false));
$('#aba-emprestimos').addEventListener('click', () => trocarAba(true));

const formLeitor = $('#form-leitor');
formLeitor.cpf.addEventListener('input', () => { formLeitor.cpf.value = mascaraCpf(formLeitor.cpf.value); });
formLeitor.telefone.addEventListener('input', () => { formLeitor.telefone.value = mascaraTelefone(formLeitor.telefone.value); });
formLeitor.addEventListener('submit', async (evento) => {
  evento.preventDefault();
  const dados = Object.fromEntries(new FormData(formLeitor));
  const erros = validarLeitor(dados);
  if (Object.keys(erros).length) { mostrarMensagem(Object.values(erros)[0], true); return; }
  try {
    if (estado.leitores.editando) await api.atualizarLeitor(estado.leitores.editando, dados);
    else await api.criarLeitor(dados);
    mostrarMensagem('Leitor salvo.');
    estado.leitores.editando = null;
    formLeitor.reset();
    $('#titulo-form-leitor').textContent = 'Novo leitor';
    $('#cancelar-leitor').hidden = true;
    await carregarLeitores();
  } catch (erro) { mostrarMensagem(erro.message, true); }
});
$('#cancelar-leitor').addEventListener('click', () => {
  estado.leitores.editando = null;
  formLeitor.reset();
  $('#titulo-form-leitor').textContent = 'Novo leitor';
  $('#cancelar-leitor').hidden = true;
});

const formEmprestimo = $('#form-emprestimo');
formEmprestimo.addEventListener('submit', async (evento) => {
  evento.preventDefault();
  const dados = Object.fromEntries(new FormData(formEmprestimo));
  dados.leitor_id = Number(dados.leitor_id);
  const erros = validarEmprestimo(dados);
  if (Object.keys(erros).length) { mostrarMensagem(Object.values(erros)[0], true); return; }
  try {
    if (estado.emprestimos.editando) await api.atualizarEmprestimo(estado.emprestimos.editando, dados);
    else await api.criarEmprestimo(dados);
    mostrarMensagem('Empréstimo salvo.');
    estado.emprestimos.editando = null;
    formEmprestimo.reset();
    $('#titulo-form-emprestimo').textContent = 'Novo empréstimo';
    $('#cancelar-emprestimo').hidden = true;
    datasPadrao();
    await carregarEmprestimos();
    carregarPainel();
    carregarVencimentos();
  } catch (erro) { mostrarMensagem(erro.message, true); }
});
$('#cancelar-emprestimo').addEventListener('click', () => {
  estado.emprestimos.editando = null;
  formEmprestimo.reset();
  $('#titulo-form-emprestimo').textContent = 'Novo empréstimo';
  $('#cancelar-emprestimo').hidden = true;
});

function datasPadrao() {
  formEmprestimo.data_retirada.value = hojeISO();
  formEmprestimo.data_devolucao_prevista.value = somarDias(hojeISO(), 14);
}

for (const [busca, carregar, estadoAtual] of [
  ['#busca-leitores', carregarLeitores, estado.leitores],
  ['#busca-emprestimos', carregarEmprestimos, estado.emprestimos],
]) {
  let temporizador;
  $(busca).addEventListener('input', () => {
    clearTimeout(temporizador);
    temporizador = setTimeout(() => { estadoAtual.pagina = 1; carregar(); }, 250);
  });
}
$('#por-pagina-leitores').addEventListener('change', () => { estado.leitores.pagina = 1; carregarLeitores(); });
$('#por-pagina-emprestimos').addEventListener('change', () => { estado.emprestimos.pagina = 1; carregarEmprestimos(); });
$('#filtro-status').addEventListener('change', () => { estado.emprestimos.pagina = 1; carregarEmprestimos(); });
$('#ordenar-leitores').addEventListener('change', () => { estado.leitores.pagina = 1; carregarLeitores(); });
$('#ordenar-emprestimos').addEventListener('change', () => { estado.emprestimos.pagina = 1; carregarEmprestimos(); });
$('#anterior-leitores').addEventListener('click', () => { if (estado.leitores.pagina > 1) { estado.leitores.pagina--; carregarLeitores(); } });
$('#proxima-leitores').addEventListener('click', () => { if (estado.leitores.pagina < estado.leitores.totalPaginas) { estado.leitores.pagina++; carregarLeitores(); } });
$('#anterior-emprestimos').addEventListener('click', () => { if (estado.emprestimos.pagina > 1) { estado.emprestimos.pagina--; carregarEmprestimos(); } });
$('#proxima-emprestimos').addEventListener('click', () => { if (estado.emprestimos.pagina < estado.emprestimos.totalPaginas) { estado.emprestimos.pagina++; carregarEmprestimos(); } });

iniciarTema();
datasPadrao();
carregarPainel();
carregarVencimentos();
carregarLeitores();
