-- Veltro Commerce - SQLite Demo Schema & Seed
-- Instant zero-setup database for local UI verification.

CREATE TABLE IF NOT EXISTS administradores (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  nome TEXT NOT NULL,
  email TEXT NOT NULL UNIQUE,
  senha_hash TEXT NOT NULL,
  criado_em TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS categorias (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  nome TEXT NOT NULL UNIQUE,
  ativo INTEGER NOT NULL DEFAULT 1
);

CREATE TABLE IF NOT EXISTS produtos (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  codigo TEXT NOT NULL UNIQUE,
  sku TEXT DEFAULT NULL,
  nome TEXT NOT NULL,
  descricao TEXT DEFAULT NULL,
  categoria_id INTEGER DEFAULT NULL REFERENCES categorias(id),
  marca TEXT DEFAULT NULL,
  preco_venda REAL NOT NULL DEFAULT 0.00,
  preco_custo REAL NOT NULL DEFAULT 0.00,
  estoque REAL NOT NULL DEFAULT 0.000,
  estoque_reservado REAL NOT NULL DEFAULT 0.000,
  estoque_minimo REAL NOT NULL DEFAULT 0.000,
  unidade TEXT NOT NULL DEFAULT 'UN',
  imagem TEXT DEFAULT NULL,
  ativo INTEGER NOT NULL DEFAULT 1,
  criado_em TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS produto_especificacoes (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  produto_id INTEGER NOT NULL REFERENCES produtos(id) ON DELETE CASCADE,
  caracteristica TEXT NOT NULL,
  valor TEXT NOT NULL,
  ordem INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE IF NOT EXISTS clientes (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  tipo_pessoa TEXT NOT NULL,
  nome TEXT NOT NULL,
  documento TEXT NOT NULL UNIQUE,
  email TEXT NOT NULL UNIQUE,
  telefone TEXT DEFAULT NULL,
  senha_hash TEXT NOT NULL,
  ativo INTEGER NOT NULL DEFAULT 1,
  criado_em TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS pedidos_online (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  protocolo TEXT NOT NULL UNIQUE,
  cliente_id INTEGER DEFAULT NULL REFERENCES clientes(id),
  nome_cliente TEXT NOT NULL,
  tipo_pessoa TEXT NOT NULL,
  documento TEXT NOT NULL,
  email TEXT NOT NULL,
  telefone TEXT NOT NULL,
  modalidade_entrega TEXT NOT NULL DEFAULT 'RETIRADA',
  modalidade_pagamento TEXT NOT NULL DEFAULT 'NA_RETIRADA',
  situacao TEXT NOT NULL DEFAULT 'AGUARDANDO_PAGAMENTO',
  subtotal REAL NOT NULL,
  frete REAL NOT NULL DEFAULT 0.00,
  total REAL NOT NULL,
  observacao TEXT DEFAULT NULL,
  criado_em TEXT NOT NULL DEFAULT (datetime('now')),
  atualizado_em TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS pedido_online_itens (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  pedido_id INTEGER NOT NULL REFERENCES pedidos_online(id),
  produto_id INTEGER NOT NULL REFERENCES produtos(id),
  sku TEXT NOT NULL,
  nome_produto TEXT NOT NULL,
  quantidade REAL NOT NULL,
  preco_unitario REAL NOT NULL,
  subtotal REAL NOT NULL
);

CREATE TABLE IF NOT EXISTS vendas (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  administrador_id INTEGER NOT NULL REFERENCES administradores(id),
  origem TEXT NOT NULL DEFAULT 'BALCAO',
  forma_pagamento TEXT NOT NULL,
  subtotal REAL NOT NULL,
  total REAL NOT NULL,
  observacao TEXT DEFAULT NULL,
  criada_em TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS venda_itens (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  venda_id INTEGER NOT NULL REFERENCES vendas(id),
  produto_id INTEGER NOT NULL REFERENCES produtos(id),
  sku TEXT NOT NULL,
  descricao TEXT NOT NULL,
  quantidade REAL NOT NULL,
  preco_unitario REAL NOT NULL,
  total REAL NOT NULL
);

CREATE TABLE IF NOT EXISTS movimentacoes_estoque (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  produto_id INTEGER NOT NULL REFERENCES produtos(id),
  tipo TEXT NOT NULL,
  quantidade_anterior REAL NOT NULL,
  quantidade_movimentada REAL NOT NULL,
  quantidade_final REAL NOT NULL,
  origem TEXT NOT NULL,
  referencia TEXT DEFAULT NULL,
  observacao TEXT DEFAULT NULL,
  criado_em TEXT NOT NULL DEFAULT (datetime('now'))
);

INSERT INTO administradores (id, nome, email, senha_hash) VALUES
(1, 'Administrador Demo', 'admin@veltro.example', '$2y$10$pXLF2gs.XrGaBhyejAgy2OBdU/VYca/ivabzg0TJezm/qCQ/7aimu');

INSERT INTO clientes (id, tipo_pessoa, nome, documento, email, telefone, senha_hash, ativo) VALUES
(1, 'PF', 'Cliente Demonstração', '52998224725', 'cliente@veltro.example', '00900000000', '$2y$10$VKJLAI3tis9kukSCHJbg0.JlAilJSE/kh9IQlS3r7NMBqoxsirxhi', 1);

INSERT INTO categorias (id, nome, ativo) VALUES
(1, 'Parafusos e Fixadores', 1),
(2, 'Ferramentas Manuais', 1),
(3, 'Ferramentas Elétricas', 1),
(4, 'Materiais Elétricos', 1),
(5, 'Materiais Hidráulicos', 1),
(6, 'Equipamentos e Acessórios', 1);

INSERT INTO produtos (id, codigo, sku, nome, descricao, categoria_id, marca, preco_venda, preco_custo, estoque, estoque_reservado, estoque_minimo, unidade, imagem, ativo) VALUES
(1, 'PAR-M8', 'PAR-M8', 'Kit Parafuso Sextavado M8 (10 un.)', 'Conjunto com 10 parafusos sextavados em aço zincado para fixação estrutural.', 1, 'VeltroFix', 14.90, 8.20, 120.000, 0.000, 15.000, 'KIT', 'assets/img/produtos/prod-parafuso.svg', 1),
(2, 'FER-001', 'FER-001', 'Alicate Universal 8 Polegadas', 'Alicate em aço cromo-vanádio com cabo ergonômico isolado.', 2, 'VeltroTools', 42.90, 24.00, 25.000, 0.000, 5.000, 'UN', 'assets/img/produtos/prod-alicate.svg', 1),
(3, 'FER-002', 'FER-002', 'Chave Phillips 1/4 x 6"', 'Chave com ponta imantada e cabo anatômico antiderrapante.', 2, 'VeltroTools', 18.50, 9.80, 40.000, 0.000, 8.000, 'UN', 'assets/img/produtos/prod-chave.svg', 1),
(4, 'ELE-001', 'ELE-001', 'Fita Isolante Antichama 20m', 'Fita isolante de PVC para uso residencial e predial até 750V.', 4, 'VoltSafe', 9.90, 4.90, 80.000, 0.000, 15.000, 'UN', 'assets/img/produtos/prod-fita.svg', 1),
(5, 'ELT-650', 'ELT-650', 'Furadeira de Impacto 650W', 'Furadeira com controle de velocidade e função impacto para madeira, metal e alvenaria.', 3, 'VeltroPro', 249.90, 165.00, 12.000, 0.000, 3.000, 'UN', 'assets/img/produtos/prod-furadeira.svg', 1),
(6, 'HID-025', 'HID-025', 'Registro de Gaveta 3/4" Latão', 'Registro hidráulico robusto para controle de fluxo em tubulações prediais.', 5, 'HidroFlow', 39.90, 22.50, 30.000, 0.000, 5.000, 'UN', 'assets/img/produtos/prod-registro.svg', 1),
(7, 'EPI-001', 'EPI-001', 'Capacete de Segurança Classe B', 'Capacete com suspensão ajustável e proteção contra impactos.', 6, 'SafeWork', 29.90, 16.00, 35.000, 0.000, 6.000, 'UN', 'assets/img/produtos/prod-capacete.svg', 1),
(8, 'INS-100', 'INS-100', 'Multímetro Digital Portátil', 'Medidor digital para tensão AC/DC, corrente, resistência e continuidade.', 4, 'VoltSafe', 79.90, 45.00, 18.000, 0.000, 4.000, 'UN', 'assets/img/produtos/prod-multimetro.svg', 1);

INSERT INTO produto_especificacoes (produto_id, caracteristica, valor, ordem) VALUES
(1, 'Bitola', 'M8 x 40 mm', 1),
(1, 'Material', 'Aço carbono zincado', 2),
(2, 'Tamanho', '8 polegadas (200 mm)', 1),
(2, 'Material', 'Aço cromo-vanádio', 2),
(5, 'Potência', '650W', 1),
(5, 'Mandril', '1/2" (13 mm)', 2),
(5, 'Tensão', '220V', 3),
(8, 'Display', 'LCD 3 1/2 dígitos', 1);

INSERT INTO pedidos_online (id, protocolo, cliente_id, nome_cliente, tipo_pessoa, documento, email, telefone, modalidade_entrega, modalidade_pagamento, situacao, subtotal, frete, total) VALUES
(1, 'demo-protocolo-0001', 1, 'Cliente Demonstração', 'PF', '52998224725', 'cliente@veltro.example', '00900000000', 'RETIRADA', 'NA_RETIRADA', 'CONCLUIDO', 52.80, 0.00, 52.80);

INSERT INTO pedido_online_itens (pedido_id, produto_id, sku, nome_produto, quantidade, preco_unitario, subtotal) VALUES
(1, 2, 'FER-001', 'Alicate Universal 8 Polegadas', 1.000, 42.90, 42.90),
(1, 4, 'ELE-001', 'Fita Isolante Antichama 20m', 1.000, 9.90, 9.90);

INSERT INTO vendas (id, administrador_id, origem, forma_pagamento, subtotal, total, observacao) VALUES
(1, 1, 'BALCAO', 'PIX', 18.50, 18.50, 'Venda demonstrativa no balcão');

INSERT INTO venda_itens (venda_id, produto_id, sku, descricao, quantidade, preco_unitario, total) VALUES
(1, 3, 'FER-002', 'Chave Phillips 1/4 x 6"', 1.000, 18.50, 18.50);

INSERT INTO movimentacoes_estoque (produto_id, tipo, quantidade_anterior, quantidade_movimentada, quantidade_final, origem, referencia, observacao) VALUES
(3, 'SAIDA', 41.000, -1.000, 40.000, 'BALCAO', 'VENDA-1', 'Venda demonstrativa no balcão');
