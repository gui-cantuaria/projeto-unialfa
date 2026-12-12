import { cpfValido, mascaraCpf, mascaraTelefone, validarLeitor, validarEmprestimo } from '../public/js/validadores.js';
import { temaInicial } from '../public/js/tema.js';
import { hojeISO, somarDias, formatarData } from '../public/js/datas.js';

let casos = 0;
let falhas = 0;
function afirmar(condicao, nome) {
  casos++;
  if (condicao) console.log(`ok    ${nome}`);
  else { falhas++; console.log(`FALHA ${nome}`); }
}

afirmar(cpfValido('529.982.247-25'), 'cpf valido');
afirmar(!cpfValido('111.111.111-11'), 'cpf repetido rejeitado');
afirmar(!cpfValido('52998224724'), 'cpf digito errado rejeitado');
afirmar(mascaraCpf('52998224725') === '529.982.247-25', 'mascara de cpf');
afirmar(mascaraTelefone('62999990000') === '(62) 99999-0000', 'mascara de telefone');
afirmar(Object.keys(validarLeitor({ nome: 'Maria Silva', cpf: '52998224725', data_nascimento: '1990-01-01', telefone: '62999990000', email: '', cidade: 'Goiania' })).length === 0, 'leitor valido sem erros');
afirmar(Boolean(validarLeitor({ nome: 'Maria', cpf: '123', data_nascimento: '', telefone: '123', email: 'x', cidade: '' }).cpf), 'leitor invalido aponta cpf');
afirmar(Object.keys(validarEmprestimo({ leitor_id: 1, titulo: 'Livro', autor: 'Autor', data_retirada: '2026-01-01', data_devolucao_prevista: '2026-01-10' })).length === 0, 'emprestimo valido sem erros');
afirmar(Boolean(validarEmprestimo({ leitor_id: 1, titulo: 'Livro', autor: 'Autor', data_retirada: '2026-01-10', data_devolucao_prevista: '2026-01-01' }).data_devolucao_prevista), 'devolucao antes da retirada rejeitada');

afirmar(temaInicial('escuro', false) === 'escuro', 'tema salvo escuro e respeitado');
afirmar(temaInicial('claro', true) === 'claro', 'tema salvo claro vence a preferencia do sistema');
afirmar(temaInicial(null, true) === 'escuro', 'sem tema salvo, segue o sistema escuro');
afirmar(temaInicial(null, false) === 'claro', 'sem tema salvo, segue o sistema claro');

afirmar(somarDias('2026-12-11', 14) === '2026-12-25', 'somar 14 dias para devolucao padrao');
afirmar(somarDias('2026-12-28', 7) === '2027-01-04', 'renovacao atravessa o ano');
afirmar(formatarData('2026-12-25') === '25/12/2026', 'data exibida em dd/mm/aaaa');
afirmar(hojeISO(new Date(2026, 0, 5)) === '2026-01-05', 'hoje em ISO com zeros');

console.log(`\n${casos} casos, ${falhas} falha(s)`);
process.exit(falhas === 0 ? 0 : 1);
