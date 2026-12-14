# DexFolio

Site demonstrativo de um fichário digital 3×3 para cartas de TCG, inspirado no visual e nas funções do Colecionadex.

> 📘 **Primeira vez?** Siga o [TUTORIAL.md](TUTORIAL.md): passo a passo para instalar o XAMPP e o MySQL Workbench, baixar o projeto, criar o banco e usar o site (fichários, anúncios, perfil e chat).

## Como abrir

Abra `index.html` no navegador para acessar a página inicial. A home e o fichário são estáticos e não exigem instalação, Node.js ou servidor; apenas o cadastro exige PHP e MySQL.

Para acessar o fichário completo, abra `collection.html`.

Para uma visualização mais consistente, também é possível servir a pasta com qualquer servidor HTTP estático.

## Cadastro de usuário

A página `cadastro.php` cadastra usuários no banco `pokemontcg`, tabela `usuario`, do MySQL 8.0 usando PDO e consultas preparadas. O formulário coleta primeiro nome, sobrenome, nome de usuário, e-mail, telefone opcional e senha. O arquivo `salvar.php` valida os dados e grava a senha com SHA-256 binário em `usuario_senha BINARY(32)`.

### Configurar o banco

1. Abra `database/schema.sql` no MySQL Workbench e execute o script.
2. Copie `config/database.local.example.php` para `config/database.local.php`.
3. Ajuste host, porta, nome do banco, usuário e senha no arquivo local.
4. Inicie o MySQL Server e o Apache/PHP.
5. Abra `cadastro.php` pelo navegador.

O MySQL Workbench administra o MySQL Server; ele não substitui o servidor MySQL nem o runtime PHP. Em instalações XAMPP locais, as configurações usuais são `127.0.0.1`, porta `3306`, banco `pokemontcg` e usuário `root`.

O telefone é opcional e, quando informado, é salvo somente com os 10 ou 11 dígitos em `usuario_telefone`. Como o login usa e-mail, o arquivo opcional `database/migration-usuario.sql` pode ser executado uma vez para criar um índice único para `usuario_email`.

O arquivo `config/database.local.php` está ignorado pelo Git para evitar publicação de credenciais. As mesmas opções podem ser fornecidas por `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` e `DB_PASS`.

## Login

A página `login.php` autentica por e-mail e senha no banco `pokemontcg`, tabela `usuario`. A senha é comparada usando SHA-256 em formato binário, compatível com a coluna `usuario_senha BINARY(32)` do trabalho escolar. Após o acesso, o usuário é redirecionado para `perfil.php` (Meus fichários).

Para um projeto em produção, prefira `password_hash`/`password_verify` com uma coluna `VARCHAR(255)` em vez de SHA-256 simples.

## Fichários e TCGdex

Depois do login, `perfil.php` permite criar e listar todos os fichários do usuário. Cada fichário começa vazio e pode ter nome personalizado — o padrão é **Meu fichário** — e capacidade de **60**, **155** ou **200** espaços.

Em `fichario.php`, o usuário pode renomear ou excluir o fichário e adicionar, substituir ou remover cartas de cada espaço. As buscas usam a API pública [TCGdex](https://tcgdex.dev/), primeiro em português e depois em inglês quando não houver resultado.

Cada carta salva no MySQL contém:

- `carta_nome`: ID do objeto carta retornado pela TCGdex;
- `carta_slot`: posição no fichário, começando em zero;
- título, imagem, raridade, coleção e número local;
- `carta_dados`: JSON completo retornado pela API.

Para aplicar o editor em um banco antigo, faça backup e execute `database/migration-fichario.sql` uma única vez. O arquivo `database/schema.sql` já contém a estrutura atualizada para instalações novas.

### Cor, páginas e virada de página

Ao criar um fichário, o usuário escolhe a **cor da capa** entre 10 cores prontas ou uma cor personalizada; a cor fica em `fichario_cor` (formato `#rrggbb`). Nome, cor e visibilidade (público/privado) podem ser alterados depois na página do fichário.

O fichário abre como um fichário de verdade: a capa colorida vira sozinha e as cartas ficam em páginas 3×3 (60 espaços = 7 páginas, 155 = 18, 200 = 23). As páginas viram com animação pelas setas, pelos botões Anterior/Próxima, pelas setas do teclado ou deslizando o dedo no celular. Há modo **Fichário** (duas páginas) e modo **Página** (uma por vez, usado automaticamente em telas pequenas).

Quem já tinha o banco criado antes desta atualização precisa executar **uma vez** `database/migration-fichario-cor.sql`.

### Comunidade e busca de usuários

A barra de pesquisa no topo das páginas leva a `usuarios.php`, que busca usuários pelo nome de usuário ou nome e fichários públicos pelo nome. Sem termo de busca, a página mostra os fichários públicos mais recentes.

- `usuario.php?u=nome` — perfil público com os fichários públicos do usuário.
- `ver-fichario.php?id=N` — fichário em modo visitante (somente leitura, com detalhes de cada carta).

Fichários privados não aparecem na busca nem no perfil e só podem ser abertos pelo dono.

### Anúncios

Em `anuncios.php` qualquer pessoa vê as cartas à venda, com busca por carta, coleção ou vendedor, filtro por condição e ordenação por preço. Usuários logados podem anunciar em `anunciar.php`: escolhem a carta (busca na TCGdex ou cartas dos próprios fichários), o preço, a condição (M, NM, SP, MP, HP ou D) e uma descrição. No editor do fichário, o botão **Anunciar esta carta** abre o formulário com a carta já escolhida.

Em `anuncio.php?id=N` o dono pode editar, marcar como vendido (encerra o anúncio), reativar ou excluir. A aba **Meus anúncios** mostra também os encerrados, e o perfil público lista os anúncios ativos do usuário.

Cada anúncio guarda a sua própria linha em `carta` (`fichario_id` nulo e `anuncio_id` preenchido), então ele continua existindo mesmo se a carta sair do fichário. Quem já tinha o banco criado precisa executar **uma vez** `database/migration-anuncio.sql`, que muda `anuncio_valor` para `DECIMAL(10,2)` (antes R$ 12,50 virava 13) e cria `anuncio_condicao`.

### Perfil

Em `editar-perfil.php` (link **Perfil**, com a sua foto, no topo do site) cada usuário coloca foto, nome, cidade, descrição (até 300 caracteres), um contato público (ex.: `@instagram`, e-mail ou link) e escolhe a cor do perfil. Uma prévia mostra o resultado enquanto você digita. O telefone continua privado.

A foto é recortada em quadrado e reduzida para 400×400 no próprio navegador (o PHP do XAMPP vem sem a extensão GD). O servidor confere se é mesmo JPG, PNG ou WebP de até 3 MB e salva em `uploads/avatars/`. Essa pasta não executa scripts e não entra no Git, então as fotos ficam só no computador de cada um. A foto e o contato aparecem no perfil público, na busca da comunidade e nos anúncios.

Quem já tinha o banco criado precisa executar **uma vez** `database/migration-perfil.sql`.

### Mensagens (chat)

Usuários logados conversam entre si em `conversas.php` (link **Mensagens** no topo, com o número de mensagens não lidas). Para começar, clique em **Enviar mensagem ao vendedor** num anúncio ou em **Enviar mensagem** no perfil de alguém. Uma conversa iniciada por um anúncio mostra o anúncio no topo e já sugere a primeira mensagem.

- A conversa só é criada quando a primeira mensagem é enviada (nada de conversas vazias). Para o mesmo par de usuários existe uma conversa geral e uma por anúncio.
- O `chat.js` envia sem recarregar a página e busca mensagens novas a cada 3 segundos (a cada 20 s se a aba estiver em segundo plano). Sem JavaScript, o formulário funciona com recarga normal.
- Só os dois participantes leem ou escrevem na conversa. Mensagens têm até 1000 caracteres, e cada usuário pode enviar no máximo 20 por minuto.
- Se o anúncio for excluído, a conversa continua e aparece como "Anúncio removido".

Usa as tabelas `chat`, `chat_usuario` e `mensagem`. Quem já tinha o banco criado precisa executar **uma vez** `database/migration-chat.sql`, que liga a conversa ao anúncio (`chat.anuncio_id`) e guarda a última mensagem lida por cada participante (`chat_usuario.chat_usuario_lida_id`).

O PHP do XAMPP vem com o fuso de Berlim; o `includes/auth.php` passa o PHP e a conexão com o MySQL para o horário de Brasília, então os horários das mensagens saem certos.

### Login na página inicial

`index.html` e `collection.html` são estáticas; o `sessao.js` consulta `api/sessao.php` e, se houver alguém logado, troca "Entrar / Criar conta" por "Sair / Meus fichários". Na busca e no perfil público são exibidos apenas o primeiro nome e o nome de usuário — e-mail e telefone nunca são mostrados.

## Recursos

### Página inicial

- Hero com prévia 3D do fichário e chamada para abrir a demonstração.
- Métricas calculadas a partir dos dados reais da coleção.
- Destaques das cartas, resumo dos recursos e etapas de uso.
- Layout responsivo para desktop, tablet e celular.

### Fichário

- Fichário 3×3 com 20 folhas e visualização em livro ou página individual.
- Navegação entre páginas com animação de virada direcionada para frente e para trás, atalhos de teclado e indicador de posição.
- Modo colorido / preto e branco.
- Visualização ampliada em tela cheia.
- Arrastar e soltar para reorganizar as cartas, com a posição persistida no `localStorage`.
- Filtro por raridade e busca por nome, set ou número.
- Modal com detalhes, raridade e valores Liga/Myp.
- Exportação da página atual ou do spread atual em PNG.
- Layout responsivo para desktop, tablet e celular.

## Arquivos

- `index.html` — página inicial do DexFolio.
- `collection.html` — página completa do fichário.
- `home.css` — estilos da página inicial.
- `styles.css` — tema, componentes compartilhados e estilos do fichário.
- `home.js` — preenchimento dos grids, métricas e showcase da home.
- `app.js` — estado, navegação, filtros, arrastar/soltar, modal e exportação do fichário.
- `data/collection.js` — dados compactos da coleção usada na demonstração.
- `assets/collection/` — imagens locais dos registros adicionais da coleção.
- `cadastro.php` — formulário de cadastro de usuário.
- `salvar.php` — validação e inserção do usuário no MySQL.
- `login.php` — autenticação por e-mail e senha.
- `perfil.php` — criação e listagem dos fichários do usuário.
- `fichario.php` e `fichario-acao.php` — editor e ações dos fichários e cartas.
- `fichario.js` e `fichario.css` — busca de cartas, modal e estilos do editor, perfil e comunidade.
- `fichario-viewer.js` — fichário com capa, páginas 3×3 e animação de virar página.
- `fichario-form.js` — seletor de cor e prévia da capa nos formulários.
- `usuarios.php` — busca de usuários e fichários públicos.
- `usuario.php` — perfil público de um usuário.
- `ver-fichario.php` — visualização de um fichário público.
- `includes/ficharios.php` — cores, consultas e componentes compartilhados dos fichários.
- `includes/layout.php` — `<head>` e cabeçalho com a barra de pesquisa.
- `anuncios.php`, `anuncio.php`, `anunciar.php` e `anuncio-acao.php` — lista, detalhe, formulário e ações dos anúncios.
- `anuncios.css`, `anunciar.js` e `anuncio.js` — estilos e scripts dos anúncios.
- `includes/anuncios.php` — condições, preço e consultas dos anúncios.
- `api/sessao.php` e `sessao.js` — mostram o login nas páginas estáticas.
- `editar-perfil.php`, `perfil-acao.php`, `editar-perfil.js` e `perfil.css` — edição do perfil e da foto.
- `includes/perfil.php` — avatar, envio da foto e link do contato.
- `conversas.php`, `chat-acao.php`, `api/chat.php`, `chat.js` e `chat.css` — chat: tela, envio, atualização e estilos.
- `includes/chat.php` — consultas e regras do chat.
- `uploads/avatars/` — fotos enviadas (ignoradas pelo Git).
- `api/cartas.php` — endpoint interno para consultas à TCGdex.
- `includes/auth.php` — conexão, sessão, login e CSRF.
- `includes/tcgdex.php` — integração e normalização dos dados da TCGdex.
- `logout.php` — encerramento da sessão.
- `cadastro.css` — estilos das páginas de cadastro e login.
- `config/database.php` — configuração-base da conexão PDO.
- `config/database.local.example.php` — modelo de configuração local do banco.
- `database/schema.sql` — criação do banco `pokemontcg` e das tabelas do projeto.
- `database/migration-usuario.sql` — índice único opcional para o e-mail de login.
- `database/migration-fichario-cor.sql` — adiciona a cor do fichário em bancos antigos.
- `database/migration-anuncio.sql` — preço com centavos e condição nos anúncios em bancos antigos.
- `database/migration-perfil.sql` — foto, descrição, cidade, contato e cor do perfil em bancos antigos.
- `database/migration-chat.sql` — anúncio da conversa e mensagens lidas em bancos antigos.

## Dados

A coleção exibida foi preparada a partir do fichário público usado como referência. As imagens das cartas são carregadas dos endereços públicos fornecidos pela fonte, e os registros adicionais da coleção foram salvos localmente em `assets/collection/`. Os valores e a organização são demonstrativos e podem ser atualizados diretamente em `data/collection.js`.
