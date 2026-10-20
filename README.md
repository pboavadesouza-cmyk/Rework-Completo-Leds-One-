# LEDS ONE — Novo visual da loja

Código do novo visual da loja **LEDS ONE** ([ledsone.com.br](https://ledsone.com.br)), distribuidora exclusiva INTERONE.

O visual é um plugin de WordPress (`ledsone-redesign`, versão 1.0.9) que funciona por cima do tema Martfury e do WooCommerce. Ele muda só a aparência: produtos, estoque, carrinho, frete, cupons, pagamentos e pedidos continuam no WooCommerce, sem nenhuma alteração.

## O que está incluído

| Pasta / arquivo | O que faz |
| --- | --- |
| `ledsone-redesign/ledsone-redesign.php` | Arquivo principal do plugin (versão, WhatsApp, cupom). |
| `ledsone-redesign/inc/admin.php` | Página **Configurações › Novo visual LEDS ONE**, com o botão de publicar ou voltar para prévia. |
| `ledsone-redesign/inc/frontend.php` | Cabeçalho, rodapé, mascote do WhatsApp, faixas de topo (categorias, carrinho e finalizar pedido) e a página Contato. |
| `ledsone-redesign/inc/helpers.php` | Funções de apoio: ícones, imagens, categorias, cards de produto. |
| `ledsone-redesign/templates/home.php` | Página inicial nova. |
| `ledsone-redesign/templates/content-product.php` | Card de produto usado nas listagens do WooCommerce. |
| `ledsone-redesign/assets/css/` | Estilos (`lo-design.css`, `lo-site.css`, `lo-fx.css`, `lo-mobile.css`). |
| `ledsone-redesign/assets/js/lo.js` | Carrossel, filtros do catálogo, cupom, mini barra no celular, horário de atendimento. |
| `ledsone-redesign/assets/img/` | Imagens de reserva (as principais ficam na Biblioteca de Mídia do WordPress). |

## Como instalar em outro WordPress

1. Compacte a pasta `ledsone-redesign` em um arquivo `.zip`.
2. No painel do WordPress: **Plugins › Adicionar plugin › Enviar plugin**, escolha o `.zip` e ative.
3. Por padrão o visual aparece só para administradores. Para liberar para todos: **Configurações › Novo visual LEDS ONE › Publicar para todos os visitantes**.

Requisitos: WordPress 6.0+, PHP 7.4+, WooCommerce ativo.

## Como voltar ao visual antigo

- **Só para você ver:** logado, adicione `?lo_preview=0` ao fim do endereço.
- **Para todos:** **Configurações › Novo visual LEDS ONE › Voltar para prévia (só administradores)**.
- **De vez:** desative o plugin em **Plugins**. Nada é perdido.

## Segurança

- O plugin não cria formulários próprios e não guarda nem envia dados de clientes.
- Só administradores podem publicar ou despublicar o visual, com verificação de segurança do WordPress (nonce).
- Todo texto exibido passa pelas funções de escape do WordPress.
- Este repositório **não** contém o WordPress, o banco de dados, senhas, chaves ou dados de clientes e pedidos.

## Design

O arquivo de design fica no Figma: **LEDS ONE — Novo visual do site**.
