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

Testado com WordPress 7.2 e WooCommerce 11.4.1 (HPOS ativado).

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

* WordPress 5.0 ou superior (testado até 7.2)
* WooCommerce 5.0 ou superior, com compatibilidade HPOS declarada (testado até 11.4.1, com HPOS ativado)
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
* Banner administrativo de apoio exibido somente após uso real (instalado há pelo menos 7 dias ou pelo menos 1 pedido pago); instalações antigas sem installed_at usam o fallback de metade do total de pedidos pagos.
* Telas do banner restritas a dashboard, plugins e configurações do WooCommerce; contagem mostra o número exato de pedidos e o texto com zero pedidos não afirma que o plugin já ajudou a loja.
* Fluxo de doação pela option base de moeda da loja (woocommerce_currency): BRL usa somente PIX (banner, modal e link Doar); outras moedas, vazias ou desconhecidas usam somente PayPal (banner e link Doar/Donate), sem modal/QR/chave PIX.
* Removida a doação secundária do trunk e o Donate link do readme agora aponta para o PayPal.
* Modal PIX com QR Code, chave PIX, código copia e cola e botões de copiar; renderizado no footer para continuar abrindo pelo link Doar mesmo após fechar o banner.
* Link Doar/Donate nas ações do plugin, sempre visível para quem gerencia a loja e mesmo após fechar o banner; em BRL abre o modal PIX e em não-BRL abre o PayPal em nova aba; Configurações permanece e agora é string traduzível.
* Copy informal em português do Brasil no PIX mantida; textos-fonte de toda a interface em inglês com tradução pt_BR.
* i18n alinhado ao slug do WordPress.org calculo-do-frete-somente-com-o-cep-wc-brasil: .pot, .po e .mo compilado incluídos no repositório.
* Registro de ciclo de vida nas options wcsowc_installed_at, wcsowc_updated_at e wcsowc_version; ativação nova grava installed_at, upgrades antigos sem a option preservam o fallback de metade do total.
* Corrigido o timestamp do ciclo de vida: argumentos de hook como false ou string vazia agora usam o horário atual em vez de gravar 0.
* Contagem de pedidos pagos (processing e completed) via wc_get_orders(), com cache de 12 horas e compatibilidade HPOS declarada.
* Banner administrativo de apoio com fechamento permanente por usuário via AJAX e assets locais (CSS, JavaScript e QR Code), sem chamadas externas de rastreamento.
* Desinstalação limpa options do plugin (incluindo a opção da máscara de CEP), user meta de fechamento do banner e transients de contagem de pedidos.
* Verificação de segurança e compatibilidade com WordPress 7.2, WooCommerce 11.4.1 e PHP 8.x: AJAX de fechamento com nonce + capability (sem nopriv); sem caminhos de unserialize, eval ou include remoto.
* Reforço na normalização de CEP: preg_replace com delimitadores explícitos e comparação por inteiros, para comportamento estável no PHP 8.
* Compatibilidade confirmada com WordPress 7.2 e WooCommerce 11.4.1 (HPOS).
* Lógica pública de cálculo do frete/CEP preservada (apenas o hardening de entrada do CEP).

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
Adiciona o banner de apoio com fechamento por usuário, modal PIX e link Doar/Donate para quem gerencia a loja. Lojas com moeda BRL mostram somente PIX; outras moedas mostram somente PayPal. Verificada para segurança e compatibilidade com WordPress 7.2, WooCommerce 11.4.1 e PHP 8.x. Recomendada para todos os usuários.

= 1.2.0 =
Atualização de compatibilidade com WordPress 6.9.4 e WooCommerce 9.x/10.x. Recomendada para todos os usuários.
