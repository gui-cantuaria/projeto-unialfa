import { api } from './api.js';
import { mascaraCpf, mascaraTelefone, validarLeitor, validarEmprestimo } from './validadores.js';
import { iniciarTema } from './tema.js';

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

function textoData(iso) {
  if (!iso) return '';
  const [ano, mes, dia] = iso.split('-');
  return `${dia}/${mes}/${ano}`;
}

function criarTabela(colunas, linhas, aoEditar, aoExcluir) {
  if (linhas.length === 0) return '<p>Nenhum registro encontrado.</p>';
  const cabecalho = colunas.map((c) => `<th>${c}</th>`).join('');
  const corpo = linhas.map((linha) => `<tr>${linha.celulas.map((c) => `<td></td>`).join('')}
    <td><button type="button" data-editar="${linha.id}">Editar</button>
    <button type="button" data-excluir="${linha.id}">Excluir</button></td></tr>`).join('');
  const html = `<table><thead><tr>${cabecalho}<th>Acoes</th></tr></thead><tbody>${corpo}</tbody></table>`;
  return { html, preencher(container) {
    // textContent evita XSS com dados vindos da API
    container.querySelectorAll('tbody tr').forEach((tr, i) => {
      linhas[i].celulas.forEach((valor, j) => { tr.children[j].textContent = valor ?? ''; });
    });
    container.querySelectorAll('[data-editar]').forEach((b) => b.addEventListener('click', () => aoEditar(linhas.find((l) => l.id === Number(b.dataset.editar)).original)));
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
    $('#info-leitores').textContent = `Pagina ${resposta.meta.pagina} de ${resposta.meta.total_paginas} — ${resposta.meta.total} leitor(es)`;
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

async function excluirLeitor(id) {
  if (!confirm('Excluir este leitor?')) return;
  try {
    await api.excluirLeitor(id);
    mostrarMensagem('Leitor excluido.');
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
      celulas: [e.titulo, e.autor, e.leitor_nome, textoData(e.data_devolucao_prevista), e.atrasado ? `${e.status} — ATRASADO` : e.status],
    }));
    const container = $('#tabela-emprestimos');
    const tabela = criarTabela(['Titulo', 'Autor', 'Leitor', 'Devolucao', 'Status'], linhas, editarEmprestimo, excluirEmprestimo);
    container.innerHTML = typeof tabela === 'string' ? tabela : tabela.html;
    if (typeof tabela !== 'string') tabela.preencher(container);
    $('#info-emprestimos').textContent = `Pagina ${resposta.meta.pagina} de ${resposta.meta.total_paginas} — ${resposta.meta.total} emprestimo(s)`;
  } catch (erro) { mostrarMensagem(erro.message, true); }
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
  $('#titulo-form-emprestimo').textContent = 'Editar emprestimo';
  $('#cancelar-emprestimo').hidden = false;
  form.scrollIntoView({ behavior: 'smooth' });
}

async function excluirEmprestimo(id) {
  if (!confirm('Excluir este emprestimo?')) return;
  try {
    await api.excluirEmprestimo(id);
    mostrarMensagem('Emprestimo excluido.');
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
    mostrarMensagem('Emprestimo salvo.');
    estado.emprestimos.editando = null;
    formEmprestimo.reset();
    $('#titulo-form-emprestimo').textContent = 'Novo emprestimo';
    $('#cancelar-emprestimo').hidden = true;
    await carregarEmprestimos();
  } catch (erro) { mostrarMensagem(erro.message, true); }
});
$('#cancelar-emprestimo').addEventListener('click', () => {
  estado.emprestimos.editando = null;
  formEmprestimo.reset();
  $('#titulo-form-emprestimo').textContent = 'Novo emprestimo';
  $('#cancelar-emprestimo').hidden = true;
});

for (const [busca, carregar, estadoAtual] of [
  ['#busca-leitores', carregarLeitores, estado.leitores],
  ['#busca-emprestimos', carregarEmprestimos, estado.emprestimos],
]) {
  $(busca).addEventListener('input', () => { estadoAtual.pagina = 1; carregar(); });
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
carregarPainel();
carregarLeitores();
