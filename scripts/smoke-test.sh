#!/bin/sh
# Teste de fumaca: sobe o CRUD basico contra a API ja rodando.
set -eu
API="${API_BASE_URL:-http://localhost:8081}"
echo "Health:"
curl -fsS "$API/health"
echo
echo "Listando leitores:"
curl -fsS "$API/leitores?pagina=1&por_pagina=5"
echo
echo "OK"
