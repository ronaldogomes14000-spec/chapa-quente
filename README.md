# Chapa Quente

Site e app de entrega de hambúrgueres, em preto e amarelo. Projeto escolar (PAP): a loja é fictícia e os pedidos, pagamentos e entregas são simulados.

- **Site:** https://ronaldogomes14000-spec.github.io/chapa-quente/
- **App:** https://ronaldogomes14000-spec.github.io/chapa-quente/app/

## Estrutura
- `index.html` – página principal do site (apresentação, ementa, como funciona, instalar a app)
- `app/index.html` – a app toda (HTML, CSS e JavaScript)
- `manifest.webmanifest` – nome, cores e ícones da app instalada
- `sw.js` – service worker que guarda o site e a app para funcionarem sem internet
- `icons/` – ícones da app

## Instalar no telemóvel
Abra o site no telemóvel (ou leia o código QR da página com a câmara).
- **Android (Chrome):** toque em *Instalar app*, ou no menu ⋮ → *Instalar app*.
- **iPhone (Safari):** botão Partilhar → *Adicionar ao ecrã principal*.

A app abre em ecrã inteiro, com ícone próprio, e funciona sem internet depois de aberta uma vez.

## Abrir no computador
Copie a pasta para `C:\laragon\www`, inicie o Laragon e abra `http://localhost/chapa-quente/`. (Com duplo clique no ficheiro a página abre, mas a instalação e o modo sem internet não funcionam.)

## Dados de teste
Cupões: `PRIMEIRA` (15% de desconto, só no primeiro pedido) e `ENTREGAGRATIS`. O código SMS aceita quaisquer 4 dígitos.

A app guarda tudo no próprio dispositivo (localStorage): sessão, carrinho, favoritos, morada, pagamento, notificações e histórico de pedidos. A palavra-passe fica guardada apenas como código cifrado (SHA-256).
