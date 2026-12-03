# Chapa Quente

Site, app instalável e backend de uma loja de entrega de hambúrgueres, em preto e amarelo. Projeto escolar (PAP): a loja é fictícia e os pagamentos são simulados.

- **Site:** https://ronaldogomes14000-spec.github.io/chapa-quente/
- **App:** https://ronaldogomes14000-spec.github.io/chapa-quente/app/

## Estrutura
- `index.html` – página principal do site (apresentação, ementa, como funciona, instalar a app)
- `app/index.html` – a app (HTML, CSS e JavaScript)
- `api/` – backend em PHP (contas, ementa e pedidos)
- `painel/index.html` – painel do restaurante: pedidos (mudar o estado), ementa (preços e esgotados) e resumo do dia
- `database.sql` – base de dados MySQL com a ementa
- `manifest.webmanifest`, `sw.js`, `icons/`, `screenshots/` – app instalável e modo sem internet

## Dois modos
| Onde | Modo | O que acontece |
|---|---|---|
| Laragon (`http://localhost/chapa-quente/`) | **Servidor** | Contas, ementa e pedidos na base de dados MySQL. O restaurante muda o estado no painel e a app atualiza sozinha. |
| GitHub Pages | **Demonstração** | O GitHub Pages não corre PHP, por isso a app guarda tudo só no dispositivo e o pedido avança sozinho. |

A app escolhe sozinha: se `api/ementa.php` responder, usa o servidor. O Perfil mostra em que modo está.

## Instalar o backend (Laragon)
1. Copie a pasta para `C:\laragon\www\chapa-quente` e carregue em **Iniciar tudo** no Laragon.
2. Importe a base de dados: HeidiSQL → *Ficheiro → Executar ficheiro SQL* → `database.sql`
   (ou na consola: `mysql -u root < database.sql`). Cria a base `chapa_quente` do zero.
3. Abra `http://localhost/chapa-quente/app/` (clientes) e `http://localhost/chapa-quente/painel/` (restaurante).

Os dados de ligação estão em `api/config.php` (utilizador `root` sem palavra-passe, como no Laragon).

**Conta do restaurante (demonstração):** `restaurante@chapaquente.pt` / `chapa-restaurante`
Mude-a antes de usar fora do computador da escola.

Nota: o painel e a app partilham a sessão no mesmo browser. Para testar os dois ao mesmo tempo, abra o painel noutro browser ou numa janela anónima.

## API (`api/`)
Todas as respostas são JSON. Os pedidos POST têm de ser enviados em JSON.

| Ficheiro | Método | Para quê |
|---|---|---|
| `ementa.php` | GET | Categorias e produtos disponíveis, com tamanhos e extras |
| `registo.php` | POST | Criar conta `{ nome, email, password }` |
| `entrar.php` | POST | Iniciar sessão `{ email, password }` |
| `sair.php` | POST | Terminar sessão |
| `eu.php` | GET | Utilizador com sessão iniciada e os seus pedidos |
| `perfil.php` | POST | Guardar o telemóvel `{ telemovel }` |
| `pedidos.php` | POST | Fazer pedido `{ itens, morada, pagamento, troco, cupao }` |
| `pedido.php?id=` | GET | Estado de um pedido (só o dono) |
| `avaliar.php` | POST | Avaliar um pedido entregue `{ id, estrelas }` |
| `admin_pedidos.php` | GET / POST | Painel: listar pedidos / mudar estado `{ id, estado }` (só o restaurante) |
| `admin_produtos.php` | GET / POST | Painel: ver a ementa / mudar preço ou esgotar `{ id, preco, disponivel }` (só o restaurante) |
| `admin_resumo.php` | GET | Painel: pedidos, faturação, valor médio, avaliação e mais vendidos de hoje (só o restaurante) |

Estados de um pedido: `confirmado` → `preparacao` → `a_caminho` → `entregue` (ou `cancelado`).

## Segurança
- Palavras-passe guardadas com `password_hash` e verificadas com `password_verify`.
- No máximo 5 tentativas de entrada erradas por conta (e 20 por computador) em 15 minutos; depois disso a entrada fica bloqueada.
- Consultas com *prepared statements* (PDO), sem SQL montado com texto do utilizador.
- O servidor recalcula sempre preços, extras, desconto, entrega e total: o browser só diz o que quer.
- Cada cliente só vê e avalia os seus pedidos; o painel exige uma conta com `admin = 1`.
- Sessão com cookie `HttpOnly` e `SameSite=Strict`, e a API só aceita JSON (protege contra pedidos de outros sites).
- O service worker nunca guarda respostas da API.

## Instalar no telemóvel
Abra o site no telemóvel (ou leia o código QR da página com a câmara).
- **Android (Chrome):** toque em *Instalar app*, ou no menu ⋮ → *Instalar app*.
- **iPhone (Safari):** botão Partilhar → *Adicionar ao ecrã principal*.

## Dados de teste
Cupões: `PRIMEIRA` (15% de desconto, só no primeiro pedido) e `ENTREGAGRATIS`. O código SMS aceita quaisquer 4 dígitos (não há envio de SMS real).
