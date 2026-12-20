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

## Changelog

### 1.3.3
- Removido o link secundário de doação: lojas com moeda BRL usam somente PIX e lojas com outras moedas usam somente PayPal no banner e no link Doar/Donate
- Fluxo PayPal espelhado do add-to-cart, com strings em inglês e tradução pt_BR

### 1.3.2
- Link Doar nas ações do plugin, sempre visível mesmo após fechar o banner; abre o modal PIX na lista de plugins
- Tradução do rótulo do link para português do Brasil (`Doar`)

### 1.3.1
- Texto do banner de apoio atualizado para um tom mais informal e conversacional em português do Brasil

### 1.3.0
- Testado e compatível com WordPress 7.2 e WooCommerce 11.4.1; compatibilidade HPOS declarada
- Registro de instalação/atualização nas options `wcsowc_installed_at`, `wcsowc_updated_at` e `wcsowc_version`
- Contagem de pedidos pagos (`processing` e `completed`) desde a instalação via `wc_get_orders()`, com fallback para metade do total e cache de 12 horas
- Banner administrativo de apoio via PIX, com copy recomendada, modal com QR Code, chave e código copia e cola; fechamento permanente por usuário via AJAX
- Assets locais do banner (CSS, JavaScript e QR Code), sem chamadas externas de rastreamento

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
