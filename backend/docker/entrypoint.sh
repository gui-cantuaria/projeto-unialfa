#!/bin/sh
set -e
# Nos testes de unidade o entrypoint e substituido; aqui so a API sobe.
if [ "$1" = "apache2-foreground" ]; then
  php bin/init-db.php
fi
exec "$@"
