# Veltro Commerce

Plataforma open-source de **loja virtual e frente de caixa (PDV)** desenvolvida em **PHP 8+**, **MySQL/MariaDB** e **Bootstrap 5**. Projetada para ser leve, modular, segura e fácil de personalizar para qualquer loja física com catálogo online e retirada no balcão.

## Funcionalidades

- **Vitrine e Catálogo Online (`index.php`, `loja/produtos.php`)**: busca por nome, SKU, marca ou categoria; filtros por categoria, marca e disponibilidade; ordenação por preço, nome ou mais recentes.
- **Página de Detalhes do Produto (`loja/produto.php`)**: galeria/imagem, SKU, marca, unidade, disponibilidade em tempo real e tabela de especificações técnicas.
- **Carrinho e Checkout Transacional (`loja/carrinho.php`, `loja/finalizar.php`, `loja/processar-pedido.php`)**: validação de estoque disponível, bloqueio transacional (`FOR UPDATE`) e reserva automática de estoque (`estoque_reservado`).
- **Área do Cliente (`cliente/`)**: cadastro com validação de CPF/CNPJ, login com proteção contra força bruta, perfil com mascaramento de documento e histórico de pedidos com paginação e filtros.
- **Painel Administrativo (`admin/`)**: dashboard de indicadores, gestão de categorias, cadastro e edição de produtos (com upload seguro de imagens e especificações técnicas) e gestão de pedidos online (confirmar pagamento, concluir com baixa automática de estoque ou cancelar liberando reserva).
- **PDV Balcão e Controle de Estoque (`balcao/`)**: frente de caixa com busca rápida, múltiplas formas de pagamento, emissão de cupom não fiscal para impressão térmica (80 mm), histórico de vendas e movimentações de estoque (`ENTRADA`, `SAIDA`, `AJUSTE`).

## Tecnologias Utilizadas

- **Backend**: PHP 8.0+ (PDO, `password_hash`, `finfo`, sessões seguras, CSRF tokens)
- **Banco de Dados**: MySQL 8.0+ ou MariaDB 10.4+
- **Frontend**: HTML5, CSS3 (variáveis CSS), JavaScript Vanilla, Bootstrap 5.3.3 e Bootstrap Icons 1.11.3 (via CDN)
- **Assets Visuais**: Ilustrações vetoriais (SVG) originais inclusas sob licença MIT

## Estrutura de Diretórios

```text
veltro-commerce/
├── admin/                  # Painel administrativo (produtos, categorias, pedidos)
├── assets/
│   ├── css/style.css       # Folha de estilos com variáveis de tema
│   └── img/produtos/       # Imagens dos produtos + .htaccess de proteção
├── balcao/                 # PDV, cupom não fiscal, vendas e controle de estoque
├── cliente/                # Cadastro, login, conta e histórico de pedidos
├── config/
│   ├── app.php             # Configurações da loja carregadas do .env
│   ├── database.php        # Conexão PDO configurada via .env
│   └── env.php             # Leitor leve de variáveis .env (zero dependências)
├── database/
│   ├── schema.sql          # Estrutura das tabelas e chaves estrangeiras
│   └── seed.sql            # Dados fictícios para demonstração
├── includes/
│   ├── footer.php          # Rodapé compartilhado
│   ├── header.php          # Cabeçalho compartilhado
│   └── helpers.php         # Funções utilitárias (escape, moeda, CSRF, imagens)
├── loja/                   # Catálogo, detalhes, carrinho e checkout
├── .env.example            # Modelo de variáveis de ambiente
├── .gitignore
├── .htaccess               # Regras de URLs amigáveis e proteção de arquivos
├── CONTRIBUTING.md
├── LICENSE                 # Licença MIT
├── README.md
└── SECURITY.md
```

## Requisitos

- PHP 8.0 ou superior com extensões `pdo_mysql`, `mbstring`, `fileinfo` e `openssl`
- MySQL 8.0+ ou MariaDB 10.4+
- Servidor web Apache (com `mod_rewrite`) ou servidor embutido do PHP para desenvolvimento local

## Instalação e Execução Local

1. **Clone ou copie o projeto** para o diretório desejado.
2. **Configure as variáveis de ambiente**:
   ```bash
   cp .env.example .env
   ```
   Edite o arquivo `.env` com o nome da sua loja e as credenciais do banco de dados (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`).

3. **Crie e popule o banco de dados**:
   ```bash
   mysql -u root -p < database/schema.sql
   mysql -u root -p < database/seed.sql
   ```
   *(Ou importe os dois arquivos via phpMyAdmin / DBeaver / MySQL Workbench.)*

4. **Inicie o servidor local**:
   ```bash
   php -S localhost:8080
   ```
   Acesse no navegador: `http://localhost:8080`

## Credenciais de Demonstração (`seed.sql`)

> **Importante:** Utilize estas credenciais apenas em ambiente local de testes e altere/remova antes de publicar em produção.

- **Painel Admin (`/admin/index.php`)**:
  - E-mail: `admin@veltro.example`
  - Senha: `Admin@123456`
- **Área do Cliente (`/cliente/login.php`)**:
  - E-mail: `cliente@veltro.example`
  - Senha: `Cliente@123456`

## Variáveis de Ambiente (`.env`)

| Variável | Descrição | Padrão |
| --- | --- | --- |
| `APP_NAME` | Nome exibido da loja | `Veltro Commerce` |
| `APP_TAGLINE` | Subtítulo institucional | `Ferramentas, Materiais & Equipamentos` |
| `APP_URL` | URL base da aplicação | `http://localhost:8080` |
| `STORE_CITY` | Cidade/UF exibida na vitrine e rodapé | `Cidade Exemplo, UF` |
| `STORE_PHONE` | Telefone exibido no rodapé e cupom | `(00) 90000-0000` |
| `STORE_WHATSAPP_NUMBER` | Número DDI+DDD+Número (opcional) | *(vazio)* |
| `STORE_EMAIL` | E-mail de contato exibido | `contato@veltro.example` |
| `STORE_MAPS_URL` | Link externo de mapa (opcional) | *(vazio)* |
| `DB_HOST` / `DB_PORT` | Host e porta do MySQL/MariaDB | `127.0.0.1` / `3306` |
| `DB_NAME` | Nome do banco de dados | `veltro_commerce` |
| `DB_USER` / `DB_PASS` | Usuário e senha do banco | `root` / *(vazio)* |

## Como Contribuir

Leia o guia em [CONTRIBUTING.md](CONTRIBUTING.md).

## Licença

Distribuído sob a licença **MIT**. Veja [LICENSE](LICENSE) para mais detalhes.
