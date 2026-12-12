#!/bin/sh
# Cadastra dados ficticios para apresentacao. Sistema precisa estar rodando.
set -eu
API="${API_BASE_URL:-http://localhost:8081}"

criar_leitor() {
  curl -fsS -X POST "$API/leitores" -H 'Content-Type: application/json' -d "$1"
  echo
}

criar_leitor '{"nome":"Maria da Silva","cpf":"52998224725","data_nascimento":"1990-05-10","telefone":"62999990000","email":"maria@exemplo.com","cidade":"Goiania"}'
criar_leitor '{"nome":"Joao Pereira","cpf":"11144477735","data_nascimento":"1985-03-22","telefone":"62988880000","email":"joao@exemplo.com","cidade":"Anapolis"}'
echo "Leitores de exemplo criados. Cadastre os emprestimos pela tela em http://localhost:8080"
