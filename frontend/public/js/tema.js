const CHAVE = 'biblioteca-tema';

export function temaInicial(salvo, prefereEscuro) {
  if (salvo === 'claro' || salvo === 'escuro') return salvo;
  return prefereEscuro ? 'escuro' : 'claro';
}

export function aplicarTema(tema) {
  document.documentElement.dataset.tema = tema;
  const botao = document.querySelector('#alternar-tema');
  if (botao) {
    botao.textContent = tema === 'escuro' ? 'Tema claro' : 'Tema escuro';
    botao.setAttribute('aria-pressed', tema === 'escuro' ? 'true' : 'false');
  }
  try { localStorage.setItem(CHAVE, tema); } catch { /* sem persistencia */ }
}

export function iniciarTema() {
  let salvo = null;
  try { salvo = localStorage.getItem(CHAVE); } catch { /* sem persistencia */ }
  const prefereEscuro = window.matchMedia?.('(prefers-color-scheme: dark)').matches ?? false;
  aplicarTema(temaInicial(salvo, prefereEscuro));
  document.querySelector('#alternar-tema')?.addEventListener('click', () => {
    aplicarTema(document.documentElement.dataset.tema === 'escuro' ? 'claro' : 'escuro');
  });
}
