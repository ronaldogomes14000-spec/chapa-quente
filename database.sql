-- =====================================
-- CHAPA QUENTE — BASE DE DADOS
-- Importar no Laragon: HeidiSQL → Ficheiro → Executar ficheiro SQL
-- (ou: mysql -u root < database.sql)
-- =====================================

DROP DATABASE IF EXISTS chapa_quente;
CREATE DATABASE chapa_quente CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE chapa_quente;

-- Clientes e contas do restaurante (admin = 1)
CREATE TABLE utilizadores (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    nome          VARCHAR(80)  NOT NULL,
    email         VARCHAR(120) NOT NULL UNIQUE,
    telemovel     VARCHAR(25)  NULL,
    password_hash VARCHAR(255) NOT NULL,
    admin         TINYINT(1)   NOT NULL DEFAULT 0,
    criado_em     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Categorias da ementa (o id é um texto curto, ex.: 'burgers')
CREATE TABLE categorias (
    id        VARCHAR(20) PRIMARY KEY,
    nome      VARCHAR(40) NOT NULL,
    descricao VARCHAR(80) NOT NULL,
    arte      VARCHAR(20) NOT NULL,
    ordem     TINYINT     NOT NULL
);

-- Produtos. "arte" e "cores" dizem à app que desenho usar.
CREATE TABLE produtos (
    id           VARCHAR(30)  PRIMARY KEY,
    categoria_id VARCHAR(20)  NOT NULL,
    nome         VARCHAR(60)  NOT NULL,
    preco        DECIMAL(6,2) NOT NULL CHECK (preco >= 0),
    kcal         SMALLINT     NOT NULL,
    minutos      VARCHAR(10)  NOT NULL,
    avaliacao    DECIMAL(2,1) NOT NULL,
    n_avaliacoes INT          NOT NULL DEFAULT 0,
    arte         VARCHAR(20)  NOT NULL,
    cores        VARCHAR(120) NOT NULL DEFAULT '',
    resumo       VARCHAR(160) NOT NULL,
    descricao    VARCHAR(400) NOT NULL,
    popular      TINYINT(1)   NOT NULL DEFAULT 0,
    disponivel   TINYINT(1)   NOT NULL DEFAULT 1,
    ordem        SMALLINT     NOT NULL,
    FOREIGN KEY (categoria_id) REFERENCES categorias(id),
    INDEX (categoria_id, ordem)
);

-- Cupões de desconto
CREATE TABLE cupoes (
    codigo             VARCHAR(20)  PRIMARY KEY,
    descricao          VARCHAR(60)  NOT NULL,
    percentagem        DECIMAL(4,2) NULL,            -- ex.: 0.15 = 15%
    entrega_gratis     TINYINT(1)   NOT NULL DEFAULT 0,
    so_primeiro_pedido TINYINT(1)   NOT NULL DEFAULT 0,
    ativo              TINYINT(1)   NOT NULL DEFAULT 1
);

-- Pedidos. Os valores são calculados pelo servidor (nunca confiamos no browser).
CREATE TABLE pedidos (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    utilizador_id INT          NOT NULL,
    estado        ENUM('confirmado','preparacao','a_caminho','entregue','cancelado') NOT NULL DEFAULT 'confirmado',
    morada        VARCHAR(200) NOT NULL,
    pagamento     ENUM('mbway','card','cash') NOT NULL,
    troco         DECIMAL(7,2) NULL,
    cupao         VARCHAR(20)  NULL,
    subtotal      DECIMAL(7,2) NOT NULL,
    desconto      DECIMAL(7,2) NOT NULL DEFAULT 0,
    entrega       DECIMAL(5,2) NOT NULL DEFAULT 0,
    total         DECIMAL(7,2) NOT NULL,
    avaliacao     TINYINT      NULL CHECK (avaliacao BETWEEN 1 AND 5),
    criado_em     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (utilizador_id) REFERENCES utilizadores(id) ON DELETE CASCADE,
    INDEX (utilizador_id, criado_em),
    INDEX (estado)
) AUTO_INCREMENT = 4801;

-- Produtos de cada pedido. Nome, descrição e preço ficam copiados
-- para o pedido não mudar se a ementa mudar mais tarde.
CREATE TABLE pedido_itens (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    pedido_id      INT          NOT NULL,
    produto_id     VARCHAR(30)  NOT NULL,
    nome           VARCHAR(60)  NOT NULL,
    tamanho        TINYINT      NOT NULL DEFAULT 0,
    extras         VARCHAR(120) NOT NULL DEFAULT '',   -- ids separados por vírgulas
    descricao      VARCHAR(200) NOT NULL DEFAULT '',
    nota           VARCHAR(120) NOT NULL DEFAULT '',
    quantidade     SMALLINT     NOT NULL CHECK (quantidade BETWEEN 1 AND 20),
    preco_unitario DECIMAL(6,2) NOT NULL,
    FOREIGN KEY (pedido_id)  REFERENCES pedidos(id) ON DELETE CASCADE,
    FOREIGN KEY (produto_id) REFERENCES produtos(id)
);

-- Tentativas de entrada falhadas (para bloquear quem tenta adivinhar palavras-passe)
CREATE TABLE tentativas_login (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    ip        VARCHAR(45)  NOT NULL,
    email     VARCHAR(120) NOT NULL,
    criado_em DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (ip, criado_em),
    INDEX (email, criado_em)
);

-- =====================================
-- DADOS
-- =====================================

INSERT INTO categorias (id, nome, descricao, arte, ordem) VALUES
    ('burgers', 'Hambúrgueres', 'Carne da casa, pão brioche', 'burger', 1),
    ('combos', 'Menus', 'Hambúrguer + batatas + bebida', 'combo', 2),
    ('bowls', 'Bowls', 'Leves e bem servidos', 'bowl', 3),
    ('bebidas', 'Bebidas', 'Refrigerantes e batidos', 'drink', 4),
    ('acomp', 'Acompanhamentos', 'Para partilhar (ou não)', 'fries', 5),
    ('doces', 'Sobremesas', 'Para acabar em grande', 'sundae', 6);

INSERT INTO produtos (id, categoria_id, nome, preco, kcal, minutos, avaliacao, n_avaliacoes, arte, cores, resumo, descricao, popular, ordem) VALUES
    ('smash', 'burgers', 'Smash Clássico', 8.90, 640, '15–20', 4.9, 1284, 'burger', '', '2 carnes de 80g, cheddar, pickles e molho da casa.', 'Duas carnes de 80g prensadas na chapa até ganharem crosta, cheddar derretido, pickles, cebola roxa e molho da casa em pão brioche tostado na manteiga.', 1, 1),
    ('bacon', 'burgers', 'Bacon Lovers', 10.90, 820, '18–25', 4.8, 932, 'burger', '--patty:#45210F;--cheese:#FFA51A', 'Carne de 180g, bacon estaladiço e cebola caramelizada.', 'Carne de vaca de 180g, fatias grossas de bacon fumado, cebola caramelizada em cerveja preta e cheddar cremoso.', 1, 2),
    ('frango', 'burgers', 'Frango Crocante', 9.50, 710, '15–20', 4.7, 611, 'burger', '--patty:#D48A2C;--cheese:#FFE07A', 'Frango panado, maionese de alho e alface.', 'Perna de frango desossada, marinada em leitelho e panada em panko, com maionese de alho assado, alface iceberg e tomate.', 0, 3),
    ('veggie', 'burgers', 'Veggie Grão', 8.50, 520, '15–20', 4.6, 388, 'burger', '--patty:#7C8A34;--cheese:#F6EBCB;--bun:#C9893A', 'Grão-de-bico, rúcula, tomate e tahini.', 'Hambúrguer de grão-de-bico e ervas, rúcula, tomate assado e molho de tahini com limão. 100% vegetal.', 0, 4),
    ('picanha', 'burgers', 'Picanha BBQ', 12.90, 890, '20–25', 4.9, 744, 'burger', '--patty:#3A1A0C;--cheese:#FF9419;--leaf:#4AA53A', 'Carne de picanha de 200g e molho barbecue da casa.', 'Carne de picanha de 200g, queijo flamengo, bacon estaladiço e molho barbecue feito na casa.', 1, 5),
    ('combo-smash', 'combos', 'Menu Smash', 12.90, 1180, '15–20', 4.9, 1530, 'combo', '', 'Smash Clássico + batatas médias + refrigerante.', 'O Smash Clássico com batatas rústicas médias e um refrigerante em lata. Poupa 1,40 € em relação aos produtos avulsos.', 1, 6),
    ('combo-frango', 'combos', 'Menu Frango', 13.50, 1240, '15–20', 4.7, 402, 'combo', '--patty:#D48A2C;--cheese:#FFE07A', 'Frango Crocante + batatas médias + refrigerante.', 'O Frango Crocante com batatas rústicas médias e um refrigerante em lata.', 0, 7),
    ('bowl-teri', 'bowls', 'Bowl Teriyaki', 10.50, 580, '15–20', 4.8, 296, 'bowl', '', 'Arroz, frango teriyaki, edamame e sésamo.', 'Arroz japonês, frango grelhado em molho teriyaki, edamame, cenoura, pepino e sésamo tostado.', 0, 8),
    ('bowl-mex', 'bowls', 'Bowl Mexicano', 9.90, 610, '15–20', 4.6, 180, 'bowl', '--top:#C9361F;--rim:#46C26B', 'Arroz, carne desfiada, feijão preto e guacamole.', 'Arroz com coentros, carne desfiada com pimentão-doce, feijão preto, milho tostado, guacamole e natas ácidas.', 0, 9),
    ('refri', 'bebidas', 'Refrigerante lata', 1.90, 140, '5', 4.8, 2010, 'drink', '', 'Cola, laranja ou ice tea. 330ml.', 'Lata de 330ml bem fresca. Indique o sabor nas observações.', 0, 10),
    ('shake', 'bebidas', 'Batido Ovomaltine', 4.90, 560, '8–10', 4.9, 870, 'drink', '--cup:#7A4A28', 'Gelado de baunilha batido com Ovomaltine.', 'Gelado de nata batido com leite gordo e flocos crocantes, finalizado com chantilly.', 1, 11),
    ('batata', 'acomp', 'Batatas Rústicas', 3.50, 420, '10', 4.8, 1410, 'fries', '', 'Com casca, alecrim e flor de sal.', 'Batatas com casca cortadas à mão, fritas duas vezes, com alecrim e flor de sal. Acompanham maionese de ervas.', 1, 12),
    ('nuggets', 'acomp', 'Nuggets (8 un.)', 4.50, 380, '10', 4.6, 520, 'nuggets', '', 'Peito de frango panado com molho de mostarda e mel.', 'Oito nuggets de peito de frango panados na hora, com molho de mostarda e mel.', 0, 13),
    ('sundae', 'doces', 'Sundae Caramelo', 3.90, 410, '5', 4.9, 690, 'sundae', '', 'Gelado de nata, caramelo e amendoim.', 'Gelado de nata com caramelo salgado e amendoim torrado.', 0, 14),
    ('sundae-choc', 'doces', 'Sundae Chocolate', 3.90, 440, '5', 4.8, 512, 'sundae', '--sauce:#4A2412', 'Gelado de nata, chocolate quente e granulado.', 'Gelado de nata com calda quente de chocolate e granulado belga.', 0, 15);

INSERT INTO cupoes (codigo, descricao, percentagem, entrega_gratis, so_primeiro_pedido) VALUES
    ('PRIMEIRA',      '15% no primeiro pedido', 0.15, 0, 1),
    ('ENTREGAGRATIS', 'Entrega gratuita',       NULL, 1, 0);

-- Conta do restaurante (para o painel): restaurante@chapaquente.pt
-- A palavra-passe de demonstração está no README.
INSERT INTO utilizadores (nome, email, password_hash, admin) VALUES
    ('Chapa Quente (restaurante)', 'restaurante@chapaquente.pt', '$2y$10$cDuWj9Cd.uhsBxINNtG0wOJLbs9Fmr6prjSNi5rj3Kjwx3HOZdPX.', 1);
