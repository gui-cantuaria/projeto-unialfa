const BASE = '/api';

export async function requisitar(caminho, opcoes = {}) {
  const resposta = await fetch(BASE + caminho, {
    headers: { 'Content-Type': 'application/json' },
    ...opcoes,
    body: opcoes.body ? JSON.stringify(opcoes.body) : undefined,
  });
  if (resposta.status === 204) return null;
  const dados = await resposta.json().catch(() => null);
  if (!resposta.ok) {
    const erro = new Error(dados?.error?.message || 'Erro ao falar com a API.');
    erro.campos = dados?.error?.fields || {};
    erro.status = resposta.status;
    throw erro;
  }
  return dados;
}

export const api = {
  estatisticas: () => requisitar('/estatisticas'),
  listarLeitores: (busca, pagina, porPagina, ordenar = 'nome') =>
    requisitar(`/leitores?busca=${encodeURIComponent(busca)}&pagina=${pagina}&por_pagina=${porPagina}&ordenar=${ordenar}`),
  criarLeitor: (dados) => requisitar('/leitores', { method: 'POST', body: dados }),
  atualizarLeitor: (id, dados) => requisitar(`/leitores/${id}`, { method: 'PUT', body: dados }),
  excluirLeitor: (id) => requisitar(`/leitores/${id}`, { method: 'DELETE' }),
  listarEmprestimos: (busca, pagina, porPagina, status, ordenar = 'devolucao') =>
    requisitar(`/emprestimos?busca=${encodeURIComponent(busca)}&pagina=${pagina}&por_pagina=${porPagina}&ordenar=${ordenar}${status ? `&status=${status}` : ''}`),
  criarEmprestimo: (dados) => requisitar('/emprestimos', { method: 'POST', body: dados }),
  atualizarEmprestimo: (id, dados) => requisitar(`/emprestimos/${id}`, { method: 'PUT', body: dados }),
  excluirEmprestimo: (id) => requisitar(`/emprestimos/${id}`, { method: 'DELETE' }),
};
