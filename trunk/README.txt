=== Cálculo do frete somente com o CEP - WC Brasil ===
Contributors: alvsconcelos
Donate link: https://www.paypal.com/donate/?hosted_button_id=UUF8HHCVQNG6G
Tags: woocommerce, frete, cep, calculadora de frete, frete sem cidade
Requires at least: 5.0
Tested up to: 7.2
Stable tag: 1.3.3
Requires PHP: 7.4
License: GPLv3 or later
License URI: http://www.gnu.org/licenses/gpl-3.0.html
Requires Plugins: woocommerce
WC requires at least: 5.0
WC tested up to: 11.4.1

Permite calcular o frete no WooCommerce digitando apenas o CEP — sem precisar informar cidade ou estado.

== Description ==

O WooCommerce exige que o cliente preencha **País**, **Estado** e **Cidade** para calcular o frete no carrinho. Para compradores brasileiros isso é uma barreira desnecessária: todo mundo sabe o CEP, mas nem sempre lembra a sigla do estado.

Este plugin resolve o problema de forma simples:

* **Oculta** os campos de País, Estado e Cidade do mini-calculador de frete no carrinho.
* **Mantém o campo de CEP sempre visível**, sem precisar clicar em "Calcular frete" para abri-lo.
* **Detecta automaticamente o Estado (UF)** a partir do CEP digitado pelo cliente.
* Suporta todos os 27 estados brasileiros, incluindo faixas de CEP do Distrito Federal, Amazonas, Goiás e demais estados com múltiplas faixas.
* **Máscara opcional no campo de CEP** (formato `00000-000`) ativável nas configurações.

= Configurações =

Após ativar o plugin, acesse **WooCommerce → Configurações → Entrega → Opções** para ativar ou desativar a máscara de CEP.

= Compatibilidade =

* WordPress 7.2 (testado; mínimo 5.0)
* WooCommerce 11.4.1 (testado; mínimo 5.0), com HPOS declarado
* PHP 7.4 ou superior

== Installation ==

= Instalação automática =

1. No painel do WordPress, vá em **Plugins → Adicionar novo**.
2. Pesquise por `Cálculo do frete somente com o CEP`.
3. Clique em **Instalar agora** e depois em **Ativar**.

= Instalação manual =

1. Faça o download do arquivo `.zip` do plugin.
2. No painel do WordPress, vá em **Plugins → Adicionar novo → Enviar plugin**.
3. Selecione o arquivo `.zip` e clique em **Instalar agora**.
4. Ative o plugin.

= Após a instalação =

Nenhuma configuração é obrigatória — o plugin funciona imediatamente após a ativação. Para ativar a máscara de CEP, acesse **WooCommerce → Configurações → Entrega → Opções**.

== Frequently Asked Questions ==

= O plugin funciona sem o WooCommerce? =

Não. O WooCommerce precisa estar instalado e ativo.

= Em quais páginas o plugin age? =

Somente na página do **carrinho** (`/carrinho` ou `/cart`), onde fica o mini-calculador de frete do WooCommerce.

= O plugin interfere no checkout? =

Não. O plugin afeta apenas o calculador de frete do carrinho, não os campos de endereço do checkout.

= O que acontece com CEPs inválidos ou inexistentes? =

Se o CEP digitado não pertencer a nenhuma faixa conhecida, o estado não é alterado e o WooCommerce exibirá seu comportamento padrão.

= Funciona com o bloco de carrinho do WooCommerce (Block Cart)? =

O plugin foi desenvolvido para o carrinho clássico (shortcode `[woocommerce_cart]`). Compatibilidade com o bloco está planejada para versões futuras.

== Screenshots ==

1. Calculadora de frete no carrinho: somente o campo de CEP aparece, com a máscara `00000-000` ativa.

== Changelog ==

= 1.3.3 =
* Removido o link secundário de doação: lojas com moeda BRL usam somente PIX e lojas com outras moedas usam somente PayPal, tanto no banner quanto no link Doar/Donate.
* Tradução do fluxo PayPal em inglês com traduções em português do Brasil nos arquivos de idioma.

= 1.3.2 =
* Adicionado link Doar nas ações do plugin, sempre visível mesmo depois de fechar o banner.
* O link abre o modal de doação via PIX na tela de plugins, com QR Code, chave e código copia e cola.

= 1.3.1 =
* Melhoria: texto do banner de apoio atualizado para um tom mais informal e conversacional em português do Brasil.

= 1.3.0 =
* Atualizado: testado e compatível com WordPress 7.2 e WooCommerce 11.4.1, com compatibilidade HPOS declarada.
* Adicionado: registro de instalação e atualização nas options wcsowc_installed_at, wcsowc_updated_at e wcsowc_version.
* Adicionado: contagem de pedidos pagos (processing e completed) desde a instalação via wc_get_orders(), compatível com HPOS e armazenamento legado, com cache de 12 horas.
* Adicionado: banner administrativo de apoio via PIX para quem pode gerenciar a loja, com QR Code, chave, código copia e cola e opção de fechar permanentemente por usuário.
* Adicionado: assets locais do banner (CSS, JavaScript e QR Code), sem carregamento de recursos externos.

= 1.2.0 =
* Atualizado: testado e compatível com WordPress 6.9.4 e WooCommerce 9.x / 10.x.
* Adicionado: cabeçalho `Requires Plugins: woocommerce` (padrão WP 6.5+).
* Atualizado: requisito mínimo de PHP elevado para 7.4.
* Adicionado: suite de testes automatizados com PHPUnit (disponível no repositório Git).
* Melhoria: arquivo de tradução PT-BR (.pot/.po) adicionado ao pacote.

= 1.1.3 =
* Código testado em versões atuais do WordPress e removidos comentários que disparavam falso positivo para malware.

= 1.1.1 =
* Bug onde o link de configurações não aparecia foi corrigido.

= 1.1.0 =
* Adicionada máscara opcional no campo do CEP e link para doações atualizado.

= 1.0 =
* Versão inicial publicada na loja.

== Upgrade Notice ==

= 1.3.3 =
Lojas com moeda BRL mostram somente PIX; lojas com outras moedas mostram somente PayPal no banner e no link Doar/Donate.

= 1.3.2 =
Adiciona o link Doar nas ações do plugin na tela de Plugins, abrindo o modal PIX.

= 1.3.1 =
Atualização apenas do texto do banner de apoio, agora com tom mais informal. Sem mudanças de funcionamento.

= 1.3.0 =
Atualização de compatibilidade com WordPress 7.2 e WooCommerce 11.4.1, com registro de instalação e banner de apoio via PIX. Recomendada para todos os usuários.

= 1.2.0 =
Atualização de compatibilidade com WordPress 6.9.4 e WooCommerce 9.x/10.x. Recomendada para todos os usuários.
