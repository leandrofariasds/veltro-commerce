# Contribuindo com o Veltro Commerce

Contribuições são muito bem-vindas! Para manter o projeto organizado e seguro:

## Fluxo de contribuição

1. Faça um fork do repositório e crie uma branch descritiva (`feat/nova-funcionalidade` ou `fix/correcao-bug`).
2. Copie `.env.example` para `.env` e configure seu ambiente local.
3. Mantenha o código compatível com PHP 8.0+ e MySQL 8+ / MariaDB 10.4+.
4. Nunca inclua dados pessoais reais, credenciais, chaves de API ou imagens proprietárias nos commits.
5. Valide a sintaxe PHP de todos os arquivos alterados (`php -l`).
6. Envie um Pull Request descrevendo claramente o problema resolvido ou a melhoria proposta.

## Boas práticas do projeto

- Utilize `PDO` com *prepared statements* em todas as consultas SQL.
- Escape toda saída HTML com `esc()` / `h()`.
- Proteja formulários `POST` com `csrfToken()` e `verificarCsrf()`.
- Use transações (`beginTransaction` + `FOR UPDATE`) ao alterar estoque ou registrar pedidos.
