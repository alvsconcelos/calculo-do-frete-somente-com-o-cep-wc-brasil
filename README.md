# Cálculo do frete somente com o CEP — WC Brasil

> Plugin WordPress/WooCommerce que permite calcular o frete digitando apenas o CEP — sem precisar informar cidade ou estado.

[![WordPress](https://img.shields.io/badge/WordPress-5.0%2B-blue)](https://wordpress.org)
[![WooCommerce](https://img.shields.io/badge/WooCommerce-5.0%2B-96588a)](https://woocommerce.com)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777bb4)](https://php.net)
[![License](https://img.shields.io/badge/License-GPLv3-green)](http://www.gnu.org/licenses/gpl-3.0.html)
[![WordPress.org](https://img.shields.io/wordpress/plugin/v/calculo-do-frete-somente-com-o-cep-wc-brasil)](https://wordpress.org/plugins/calculo-do-frete-somente-com-o-cep-wc-brasil/)

---

## O problema

O WooCommerce exige que o cliente preencha **País**, **Estado** e **Cidade** para calcular o frete no carrinho. Para compradores brasileiros isso é uma barreira desnecessária: todo mundo sabe o CEP, mas nem sempre lembra a sigla do estado.

## A solução

- **Oculta** os campos de País, Estado e Cidade do mini-calculador de frete no carrinho
- **Mantém o campo de CEP sempre visível**, sem precisar clicar em "Calcular frete" para abri-lo
- **Detecta automaticamente o Estado (UF)** a partir do CEP digitado
- Suporta todos os 27 estados brasileiros, incluindo faixas de CEP do DF, AM, GO e demais estados com múltiplas faixas
- **Máscara opcional** no campo de CEP (formato `00000-000`) ativável nas configurações

## Instalação

### Via painel do WordPress

1. Vá em **Plugins → Adicionar novo**
2. Pesquise por `Cálculo do frete somente com o CEP`
3. Clique em **Instalar agora** e depois em **Ativar**

### Manual

1. Baixe o `.zip` em [wordpress.org/plugins](https://wordpress.org/plugins/calculo-do-frete-somente-com-o-cep-wc-brasil/)
2. Vá em **Plugins → Adicionar novo → Enviar plugin**
3. Selecione o `.zip` e ative

Após ativar, o plugin funciona imediatamente. Para habilitar a máscara de CEP acesse **WooCommerce → Configurações → Entrega → Opções**.

## Desenvolvimento

### Pré-requisitos

- PHP 7.4+
- [Composer](https://getcomposer.org)

### Rodar os testes

```bash
composer install
./vendor/bin/phpunit
```

Os testes usam [PHPUnit 10](https://phpunit.de) e [Brain\Monkey](https://brain-wp.github.io/BrainMonkey/) para mock de funções WordPress/WooCommerce.

### Estrutura do repositório

```
.
├── trunk/              # Código do plugin (sincronizado com SVN/WordPress.org)
│   ├── assets/
│   ├── includes/
│   ├── admin/
│   ├── public/
│   ├── languages/
│   └── wc-br-shipping-only-with-cep.php
├── tags/               # Versões publicadas (SVN)
├── tests/              # Suite de testes (apenas Git)
├── composer.json
└── phpunit.xml
```

## Compatibilidade

Testado com WordPress 7.2 e WooCommerce 11.4.1, incluindo HPOS ativado, fluxos de doação em BRL e USD, fechamento do banner, link Doar e limpeza na desinstalação.

## Changelog

### 1.3.3
- Banner administrativo de apoio exibido somente após uso real (instalado há pelo menos 7 dias ou pelo menos 1 pedido pago); instalações antigas sem `installed_at` usam o fallback de metade do total de pedidos pagos
- Telas do banner restritas a dashboard, plugins e configurações do WooCommerce; contagem mostra o número exato de pedidos e o texto com zero pedidos não afirma que o plugin já ajudou a loja
- Fluxo de doação pela option base de moeda da loja (`woocommerce_currency`): BRL usa somente PIX (banner, modal e link Doar); outras moedas, vazias ou desconhecidas usam somente PayPal (banner e link Doar/Donate), sem modal/QR/chave PIX
- Removida a doação secundária do trunk e o `Donate link` do readme agora aponta para o PayPal
- Modal PIX com QR Code, chave PIX, código copia e cola e botões de copiar; renderizado no footer para continuar abrindo pelo link Doar mesmo após fechar o banner
- Link Doar/Donate nas ações do plugin, sempre visível para quem gerencia a loja e mesmo após fechar o banner; em BRL abre o modal PIX e em não-BRL abre o PayPal em nova aba; **Configurações** permanece e agora é string traduzível
- Copy informal em português do Brasil no PIX mantida; textos-fonte de toda a interface em inglês com tradução pt_BR
- i18n alinhado ao slug do WordPress.org `calculo-do-frete-somente-com-o-cep-wc-brasil`: `.pot`, `.po` e `.mo` compilado incluídos no repositório
- Registro de ciclo de vida nas options `wcsowc_installed_at`, `wcsowc_updated_at` e `wcsowc_version`; ativação nova grava `installed_at`, upgrades antigos sem a option preservam o fallback de metade do total
- Corrigido o timestamp do ciclo de vida: argumentos de hook como `false` ou string vazia agora usam o horário atual em vez de gravar `0`
- Contagem de pedidos pagos (`processing` e `completed`) via `wc_get_orders()`, com cache de 12 horas e compatibilidade HPOS declarada
- Banner administrativo de apoio com fechamento permanente por usuário via AJAX e assets locais (CSS, JavaScript e QR Code), sem chamadas externas de rastreamento
- Desinstalação limpa options do plugin (incluindo a opção da máscara de CEP), user meta de fechamento do banner e transients de contagem de pedidos
- Verificação de segurança e compatibilidade com WordPress 7.2, WooCommerce 11.4.1 e PHP 8.x: AJAX de fechamento com nonce + capability (sem nopriv); sem caminhos de unserialize, eval ou include remoto
- Reforço na normalização de CEP: `preg_replace` com delimitadores explícitos e comparação por inteiros, para comportamento estável no PHP 8
- Compatibilidade confirmada com WordPress 7.2 e WooCommerce 11.4.1 (HPOS)
- Lógica pública de cálculo do frete/CEP preservada (apenas o hardening de entrada do CEP)

### 1.2.0
- Testado e compatível com WordPress 6.9.4 e WooCommerce 9.x / 10.x
- Adicionado cabeçalho `Requires Plugins: woocommerce` (padrão WP 6.5+)
- Requisito mínimo de PHP elevado para 7.4
- Suite de testes automatizados com PHPUnit adicionada
- Arquivo de tradução PT-BR (.pot/.po) adicionado ao pacote

### 1.1.3
- Código testado em versões atuais do WordPress; removidos comentários que disparavam falso positivo para malware

### 1.1.0
- Adicionada máscara opcional no campo do CEP

### 1.0.0
- Versão inicial

## Licença

GPLv3 ou superior — veja [LICENSE](http://www.gnu.org/licenses/gpl-3.0.html).
