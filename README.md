# Biblioteca — Leitores e Empréstimos

Sistema web para uma biblioteca pequena: cadastro de leitores e controle dos
livros emprestados para eles. Feito para a disciplina de Programação Web,
sem frameworks, com frontend e backend separados.

## O que o sistema faz

- **Leitores**: nome, CPF, nascimento, celular, e-mail e cidade.
- **Empréstimos**: leitor, título, autor, retirada, devolução prevista e status.
- Painel com totais, empréstimos ativos, atrasados e vencendo em 7 dias.
- Busca sem acento, filtros, ordenação, paginação e exportação em CSV.
- Tema claro e escuro (branco e preto), salvo no navegador.

Regras principais: CPF válido e único, e-mail único quando informado, celular
com DDD começando com 9, prazo máximo de 30 dias, um leitor não fica com dois
empréstimos ativos do mesmo título e leitor com empréstimos não é excluído.
Ao marcar como devolvido, a data real da devolução é registrada.

## Tecnologias

| Parte | Tecnologia | Porta |
| --- | --- | --- |
| Tela | HTML, CSS e JavaScript puro, servidos por nginx | 8080 |
| API | PHP 8.3 com Apache e PDO, sem Composer | 8081 |
| Banco | PostgreSQL 16 | interno |
| Testes | PHP e Node, sem bibliotecas externas | — |

A API é organizada em camadas: o Controller traduz HTTP, o Service guarda as
regras, o Repository conversa com o banco e o Domain valida os dados.
As mesmas validações existem na tela, na API e nas restrições do banco.

## Como rodar

Precisa do Docker com Compose v2. No Windows, abra o Docker Desktop antes.

```bash
docker compose up --build
```

Depois abra http://localhost:8080. A API responde em
http://localhost:8081/health e o banco é criado sozinho na primeira subida.

Para parar: `Ctrl+C` e depois `docker compose down`.
Para apagar também os dados: `docker compose down -v`.

Dados fictícios para apresentação, com o sistema rodando:

```bash
./scripts/dados-exemplo.sh
```

No Windows (PowerShell, dentro da pasta do projeto):

```powershell
.\scripts\dados-exemplo.ps1
```

## API resumida

| Método | Rota | Uso |
| --- | --- | --- |
| GET | `/health` | saber se a API está no ar |
| GET | `/estatisticas` | números do painel |
| GET, POST | `/leitores` | listar (busca, ordem, página) e cadastrar |
| GET, PUT, DELETE | `/leitores/{id}` | consultar, editar e excluir |
| GET | `/leitores/exportar` | baixar leitores em CSV |
| GET, POST | `/emprestimos` | listar (filtros, ordem, página) e registrar |
| GET, PUT, DELETE | `/emprestimos/{id}` | consultar, editar e excluir |
| GET | `/emprestimos/exportar` | baixar empréstimos em CSV |

Listas retornam `data` e `meta` com total e páginas. Erros retornam
`error` com código, mensagem e campos: 422 validação, 404 não encontrado,
409 conflito e 400 requisição inválida.

## Testes

Com o sistema rodando:

```bash
docker compose --profile testes run --rm unidade
docker compose --profile testes run --rm testes
docker compose --profile testes run --rm frontend-testes
```

## Estrutura

```text
backend/    API em PHP, esquema do banco e testes
frontend/   tela em HTML, CSS e JavaScript, com testes
scripts/    teste rápido e dados de exemplo
docker-compose.yml
```

## Onde cada requisito está

| Requisito | Como foi atendido |
| --- | --- |
| Duas entidades relacionadas | Leitores e empréstimos, com chave estrangeira |
| CRUD completo | Cadastrar, listar, editar e excluir nas duas abas |
| Máscaras e validações | CPF, celular, datas e prazos na tela, na API e no banco |
| Busca e paginação | Busca sem acento e páginas calculadas no servidor |
| Segundo formulário | Empréstimo ligado ao leitor, com status e devolução |
| Banco relacional | PostgreSQL com restrições, índices e busca sem acento |
| Docker | Um comando sobe tela, API e banco |
| Testes | Unidade, integração e frontend, rodáveis pelo Docker |

## Roteiro rápido de apresentação

1. Suba o sistema e rode `scripts/dados-exemplo.ps1` para ter dados na tela.
2. Mostre o painel: ativos, atrasados e próximos vencimentos.
3. Cadastre um leitor com CPF inválido e mostre a validação.
4. Registre um empréstimo, renove o prazo e depois devolva pelo botão da lista.
5. Busque sem acento, ordene, pagine e exporte o CSV.
6. Alterne o tema claro e escuro e mostre os testes passando.

## Limitações

Projeto acadêmico: não tem login nem HTTPS. Use somente dados fictícios,
porque CPF, telefone e e-mail são dados pessoais.
