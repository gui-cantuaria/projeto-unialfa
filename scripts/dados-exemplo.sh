#!/bin/sh
# Cadastra dados fictícios para apresentação. O sistema precisa estar rodando.
# Uso: ./scripts/dados-exemplo.sh
# Rodar de novo não duplica: reaproveita os leitores que já existem.
set -eu
API="${API_BASE_URL:-http://localhost:8081}"

# Data de hoje mais/menos N dias, no formato AAAA-MM-DD (GNU e BSD/macOS).
dia() {
  date -d "$1 days" +%F 2>/dev/null || date -v"$1"d +%F
}

extrair_id() {
  printf '%s' "$1" | sed -n 's/.*"id"[[:space:]]*:[[:space:]]*\([0-9][0-9]*\).*/\1/p' | head -n 1
}

criar_leitor() {
  cpf="$1"
  nome="$2"
  corpo="$3"
  resposta="$(curl -sS -X POST "$API/leitores" -H 'Content-Type: application/json' -d "$corpo" || true)"
  id="$(extrair_id "$resposta")"
  if [ -z "$id" ]; then
    # Já existe (CPF duplicado): busca o id para reaproveitar.
    resposta="$(curl -fsS "$API/leitores?busca=$cpf")"
    id="$(extrair_id "$resposta")"
    echo "Leitor já existia: $nome" >&2
  else
    echo "Leitor criado: $nome" >&2
  fi
  if [ -z "$id" ]; then
    echo "Não consegui criar nem encontrar o leitor $nome. A API está no ar em $API?" >&2
    exit 1
  fi
  printf '%s' "$id"
}

criar_emprestimo() {
  titulo="$1"
  corpo="$2"
  if curl -fsS -X POST "$API/emprestimos" -H 'Content-Type: application/json' -d "$corpo" >/dev/null 2>&1; then
    echo "Empréstimo criado: $titulo"
  else
    echo "Empréstimo já existia ou foi recusado: $titulo"
  fi
}

maria="$(criar_leitor 52998224725 'Maria da Silva' \
  '{"nome":"Maria da Silva","cpf":"52998224725","data_nascimento":"1990-05-10","telefone":"62999990000","email":"maria@exemplo.com","cidade":"Goiânia"}')"
joao="$(criar_leitor 11144477735 'João Pereira' \
  '{"nome":"João Pereira","cpf":"11144477735","data_nascimento":"1985-03-22","telefone":"62988880000","email":"joao@exemplo.com","cidade":"Anápolis"}')"

# Um vencendo em 3 dias, um atrasado e um já devolvido: o painel mostra os três.
criar_emprestimo 'Dom Casmurro' \
  "{\"leitor_id\":$maria,\"titulo\":\"Dom Casmurro\",\"autor\":\"Machado de Assis\",\"data_retirada\":\"$(dia -12)\",\"data_devolucao_prevista\":\"$(dia 3)\",\"status\":\"emprestado\"}"
criar_emprestimo 'O Cortiço' \
  "{\"leitor_id\":$joao,\"titulo\":\"O Cortiço\",\"autor\":\"Aluísio Azevedo\",\"data_retirada\":\"$(dia -20)\",\"data_devolucao_prevista\":\"$(dia -5)\",\"status\":\"emprestado\"}"
criar_emprestimo 'Capitães da Areia' \
  "{\"leitor_id\":$maria,\"titulo\":\"Capitães da Areia\",\"autor\":\"Jorge Amado\",\"data_retirada\":\"$(dia -25)\",\"data_devolucao_prevista\":\"$(dia -10)\",\"status\":\"devolvido\",\"data_devolucao_real\":\"$(dia -11)\"}"

echo 'Pronto. Abra http://localhost:8080 e veja o painel.'
