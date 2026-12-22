# Política de Segurança

## Versões suportadas

Este projeto open-source mantém suporte contínuo na branch principal (`main`).

## Relatando vulnerabilidades

Se você encontrar alguma falha de segurança (como SQL Injection, XSS, CSRF, bypass de autenticação ou exposição de dados):

1. **Não** abra uma *issue* pública com detalhes exploráveis.
2. Entre em contato diretamente com os mantenedores pelo canal privado configurado no repositório (GitHub Security Advisories).
3. Descreva os passos para reprodução e o impacto observado.

## Recomendações de implantação

- Nunca versione o arquivo `.env` no controle de versão.
- Altere imediatamente as senhas dos usuários de demonstração (`database/seed.sql`) antes de colocar o sistema em produção.
- Sirva a aplicação apenas via HTTPS em ambientes públicos.
- Mantenha o bloqueio de execução de scripts dentro de `assets/img/produtos/` ativo.
