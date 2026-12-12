export function somenteDigitos(valor) {
  return String(valor ?? '').replace(/\D+/g, '');
}

export function cpfValido(valor) {
  const d = somenteDigitos(valor);
  if (d.length !== 11 || /^(\d)\1{10}$/.test(d)) return false;
  for (const posicao of [9, 10]) {
    let soma = 0;
    for (let i = 0; i < posicao; i++) soma += Number(d[i]) * (posicao + 1 - i);
    if (Number(d[posicao]) !== ((10 * soma) % 11) % 10) return false;
  }
  return true;
}

export function mascaraCpf(valor) {
  const d = somenteDigitos(valor).slice(0, 11);
  return d.replace(/(\d{3})(\d)/, '$1.$2').replace(/(\d{3})(\d)/, '$1.$2').replace(/(\d{3})(\d{1,2})$/, '$1-$2');
}

export function mascaraTelefone(valor) {
  const d = somenteDigitos(valor).slice(0, 11);
  if (d.length <= 2) return d;
  if (d.length <= 7) return `(${d.slice(0, 2)}) ${d.slice(2)}`;
  return `(${d.slice(0, 2)}) ${d.slice(2, 7)}-${d.slice(7)}`;
}

export function validarLeitor(dados) {
  const erros = {};
  if (!dados.nome || dados.nome.trim().split(/\s+/).length < 2) erros.nome = 'Informe nome e sobrenome.';
  if (!cpfValido(dados.cpf)) erros.cpf = 'Informe um CPF valido.';
  if (!dados.data_nascimento) erros.data_nascimento = 'Informe a data de nascimento.';
  const tel = somenteDigitos(dados.telefone);
  if (tel.length !== 11 || tel[2] !== '9') erros.telefone = 'Informe um celular com DDD comecando com 9.';
  if (dados.email && !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(dados.email)) erros.email = 'Informe um e-mail valido.';
  if (!dados.cidade || dados.cidade.trim().length < 2) erros.cidade = 'Informe a cidade.';
  return erros;
}

export function validarEmprestimo(dados) {
  const erros = {};
  if (!dados.leitor_id) erros.leitor_id = 'Selecione o leitor.';
  if (!dados.titulo?.trim()) erros.titulo = 'Informe o titulo.';
  if (!dados.autor?.trim()) erros.autor = 'Informe o autor.';
  if (!dados.data_retirada) erros.data_retirada = 'Informe a retirada.';
  if (!dados.data_devolucao_prevista) erros.data_devolucao_prevista = 'Informe a devolucao prevista.';
  if (dados.data_retirada && dados.data_devolucao_prevista && dados.data_devolucao_prevista < dados.data_retirada) {
    erros.data_devolucao_prevista = 'A devolucao nao pode ser antes da retirada.';
  }
  return erros;
}
