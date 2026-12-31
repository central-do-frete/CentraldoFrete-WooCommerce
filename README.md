# Central do Frete para WooCommerce

Plugin oficial para integração entre WooCommerce e [Central do Frete](https://centraldofrete.com). Cotação de frete em tempo real com múltiplas transportadoras.

## Requisitos

- WordPress 5.6+
- WooCommerce 5.0+
- PHP 7.4+

## Funcionalidades

### Cotação em tempo real
- Integração direta com a API da Central do Frete
- Múltiplas transportadoras em uma única consulta
- Suporte a tipos de carga personalizados por produto

### Calculador na página do produto
- Campo de CEP para calcular frete antes de adicionar ao carrinho
- Exibe transportadora, prazo e valor
- CEP salvo na sessão para pré-preencher no checkout

### Restrição por classe de entrega
- Define, por área de entrega, com quais classes a Central do Frete trabalha
- Modo "apenas as classes selecionadas" e modo "todas, exceto as selecionadas"
- Produtos sem classe podem ser selecionados como se fossem uma classe
- Carrinho misto configurável: basta um produto atendido, ou todos precisam se enquadrar
- Carrinho bloqueado não consulta a API

### Opções de exibição
- Mostrar todas as transportadoras
- Apenas as 3 mais baratas
- Só a mais barata e a mais rápida
- Exibir prazo de entrega
- Exibir logo da transportadora
- Ocultar opções sem coleta (Balcão)

### Cache inteligente
- Cotações cacheadas para reduzir chamadas à API
- TTL configurável (15min, 30min, 1h, 2h)
- Invalidação automática quando parâmetros mudam

### Ajustes de preço e prazo
- Dias adicionais para preparação
- Taxa de manuseio adicional
- Dimensões padrão para produtos sem medidas

### Compatibilidade
- WooCommerce HPOS (High-Performance Order Storage)
- Checkout clássico e checkout em blocos
- Plugins brasileiros de checkout (Extra Checkout Fields for Brazil, etc.)
- Suporte a CPF/CNPJ para cotações mais precisas

## Instalação

### Via WordPress Admin

1. Faça o download do plugin (arquivo .zip)
2. No painel WordPress, vá em **Plugins > Adicionar novo > Enviar plugin**
3. Selecione o arquivo zip e clique em **Instalar agora**
4. Após instalar, clique em **Ativar plugin**

### Manual

1. Extraia o conteúdo do zip na pasta `/wp-content/plugins/`
2. Ative o plugin no menu **Plugins** do WordPress

## Configuração

### 1. Criar área de entrega

1. Acesse **WooCommerce > Configurações > Entrega**
2. Crie ou edite uma área de entrega para o Brasil
3. Clique em **Adicionar método de entrega**
4. Selecione **Central do Frete**

### 2. Configurar o plugin

1. Na área de entrega, clique em **Editar** no método Central do Frete
2. Insira seu **Token de acesso** (disponível em [app.centraldofrete.com](https://app.centraldofrete.com) > Integrações > API)
3. Clique em **Salvar**
4. Clique em **Atualizar Tipos de Carga** para carregar as opções disponíveis
5. Configure as demais opções conforme sua necessidade

### 3. Restringir por classe de entrega (opcional)

A seção **Restrição por classe de entrega** só aparece se a loja já tiver classes cadastradas em **WooCommerce > Configurações > Entrega > Classes de entrega**.

1. Cadastre as classes e marque cada produto na aba **Envio**
2. Nas configurações do método, escolha a regra:
   - **Todas as classes**: comportamento padrão, a Central do Frete cota tudo
   - **Apenas as classes selecionadas**: cota só o que estiver marcado
   - **Todas, exceto as selecionadas**: deixa de cotar o que estiver marcado
3. Selecione as classes. Sem nenhuma selecionada, a Central do Frete continua atendendo todas
4. Decida o carrinho misto. Com **Exigir que todos os produtos do carrinho se enquadrem** desligado, basta um produto atendido para a Central do Frete aparecer

**Atenção:** se o carrinho ficar sem nenhum método de entrega disponível, o cliente não consegue fechar o pedido. Mantenha outro método na mesma área de entrega para os produtos que você deixar de fora.

### 4. Configurar produtos

- Cada produto pode ter um **Tipo de Carga** específico (na aba Envio do produto)
- Produtos sem tipo de carga usam o padrão configurado no plugin
- Certifique-se de que os produtos têm peso e dimensões cadastrados, nas unidades configuradas no WooCommerce: o plugin converte para kg e cm
- As dimensões padrão do método são sempre em kg e cm

## Estrutura de arquivos

```
central-do-frete/
├── woo-central-do-frete.php          # Bootstrap do plugin
├── includes/
│   ├── class-cdfrete-loader.php          # Carregamento e hooks
│   ├── class-cdfrete-shipping-method.php # Método de envio WooCommerce
│   ├── class-cdfrete-shipping-class-rule.php # Regra de classe de entrega
│   ├── class-cdfrete-volumes.php         # Volumes da cotação, em cm e kg
│   ├── class-cdfrete-api-client.php      # Cliente da API
│   ├── class-cdfrete-cache.php           # Sistema de cache
│   ├── class-cdfrete-product-fields.php  # Campos no produto
│   └── class-cdfrete-frontend-calculator.php # Calculador na página do produto
├── assets/
│   ├── js/cdfrete-calculator.js          # JavaScript do calculador
│   ├── js/cdfrete-admin.js               # JavaScript da tela de configuração
│   └── css/cdfrete-calculator.css        # Estilos do calculador
├── templates/
│   └── product-shipping-calculator.php # Template do calculador
├── readme.txt                        # Ficha do diretório do WordPress.org
└── LICENSE                           # GPLv2
```

## Ficha do WordPress.org

Os arquivos da ficha do diretório (ícone, banner e screenshots) ficam em `.wordpress-org/`
e **não** vão no zip do plugin. No SVN eles são copiados para a pasta `assets/` do topo,
que é irmã de `trunk/` e `tags/`, não a pasta `assets/` que existe dentro do plugin.

```
.wordpress-org/
├── icon-128x128.png      # ícone da ficha
├── icon-256x256.png      # ícone em alta densidade
├── icon.svg              # versão vetorial
├── banner-772x250.png    # cabeçalho da ficha
├── banner-1544x500.png   # cabeçalho em alta densidade
└── screenshot-N.png      # screenshots, numeradas na ordem das legendas
```

As legendas das screenshots vivem na seção `== Screenshots ==` do `readme.txt`, na ordem
dos números dos arquivos.

## Gerando o pacote de distribuição

O zip entregue ao lojista sai do próprio git, sem os arquivos de desenvolvimento
(`.gitattributes` cuida disso) e com a pasta já nomeada como o slug:

```bash
git archive --format=zip --prefix=central-do-frete/ -o central-do-frete.zip HEAD
```

## Debug

Para diagnosticar problemas:

1. Ative o **Modo debug** nas configurações do plugin
2. Acesse **WooCommerce > Status > Logs**
3. Procure por arquivos `central-do-frete-*.log`

Os logs incluem:
- Requisições e respostas da API
- Cálculo de volumes e dimensões
- Cache hits/misses
- Erros e warnings

## Testes

Os testes rodam em PHPUnit sem carregar o WordPress nem o WooCommerce.
Além da regra de classe de entrega, cobrem os volumes e a conversão de unidades, os cabeçalhos enviados à API, a origem das cotações, a chave de cache, a expiração das cotações guardadas na sessão, o estado derivado do CEP, a instância que responde por cada área de entrega, as mensagens mostradas quando não há cotação, a conferência de versão antes de publicar e a lista de arquivos distribuídos.

```bash
composer install
composer test
composer lint   # padrão de código do WordPress (phpcs.xml.dist)
```

Sem PHP na máquina, dá para rodar em container:

```bash
docker run --rm -v "$PWD":/app -w /app composer:2 install
docker run --rm -v "$PWD":/app -w /app php:7.4-fpm-alpine php vendor/bin/phpunit
```

## Publicação

Suba a versão no cabeçalho e em `CDFRETE_VERSION` (`woo-central-do-frete.php`) e o
`Stable tag` do `readme.txt`, faça o merge e envie uma tag git com o mesmo número, sem `v`
(`git tag 3.4.0 && git push origin 3.4.0`). O workflow **Publish to WordPress.org** roda os
testes e o padrão de código, confere que os quatro números batem e que a versão ainda não existe
no diretório, e publica no SVN. A tag de uma versão já publicada falha: suba um número novo.

- Precisa do segredo `SVN_PASSWORD` no repositório: a senha de SVN da conta `centraldofrete`,
  gerada no perfil do WordPress.org. Se outra conta publicar, defina a variável `SVN_USERNAME`.
- Para ensaiar sem publicar, rode o workflow à mão em **Actions > Publish to WordPress.org >
  Run workflow**. A execução manual nunca faz commit no SVN.

## Changelog

O changelog vive na seção `== Changelog ==` do `readme.txt`, que é a versão publicada na ficha do WordPress.org.

## Suporte

- [Central do Frete](https://centraldofrete.com)
- [GitHub Issues](https://github.com/central-do-frete/CentraldoFrete-WooCommerce/issues)

## Licença

GPLv2 - Veja o arquivo LICENSE para mais detalhes.
