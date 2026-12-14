# Tutorial: como baixar e usar o DexFolio

Passo a passo para rodar o site no seu computador (Windows) com **XAMPP** e **MySQL Workbench**, do zero até conversar com outro usuário pelo chat.

> Tempo estimado: 20 a 30 minutos na primeira vez (a maior parte é download e instalação).

## Sumário

1. [O que você vai precisar](#1-o-que-você-vai-precisar)
2. [Instalar o XAMPP](#2-instalar-o-xampp)
3. [Instalar o MySQL Workbench 8.0](#3-instalar-o-mysql-workbench-80)
4. [Baixar o projeto](#4-baixar-o-projeto)
5. [Ligar o Apache e o MySQL](#5-ligar-o-apache-e-o-mysql)
6. [Criar o banco de dados](#6-criar-o-banco-de-dados)
7. [Abrir o site](#7-abrir-o-site)
8. [Usando o site](#8-usando-o-site)
9. [Vendo os dados no MySQL Workbench](#9-vendo-os-dados-no-mysql-workbench)
10. [Atualizar para uma versão nova](#10-atualizar-para-uma-versão-nova)
11. [Problemas comuns](#11-problemas-comuns)

---

## 1. O que você vai precisar

| Programa | Para que serve | Onde baixar |
| --- | --- | --- |
| **XAMPP** (com PHP 8.1 ou mais novo) | Roda o site (Apache + PHP) e o banco de dados (MySQL/MariaDB) | <https://www.apachefriends.org/pt_br/download.html> |
| **MySQL Workbench 8.0** | Cria o banco e mostra as tabelas | <https://dev.mysql.com/downloads/workbench/> |
| Internet | A busca de cartas usa a API pública [TCGdex](https://tcgdex.dev/pt-br) | — |

> ⚠️ Use o **Workbench 8.0**. As versões novas (26.x) não funcionam com o banco do XAMPP e mostram o erro `Unknown system variable 'explain_json_format_version'`.

---

## 2. Instalar o XAMPP

1. Baixe o instalador para **Windows** no site do XAMPP (qualquer versão com **PHP 8.1, 8.2 ou mais novo**).
2. Execute o instalador e clique em **Next** até o fim, mantendo a pasta padrão **`C:\xampp`**.
3. Se o Windows perguntar sobre o firewall, clique em **Permitir acesso**.

> Se aparecer um aviso sobre o "Controle de Conta de Usuário (UAC)", é só clicar em **OK**: ele só pede para não instalar dentro de `C:\Arquivos de Programas`.

---

## 3. Instalar o MySQL Workbench 8.0

**Opção A — pelo site:**

1. Abra <https://dev.mysql.com/downloads/workbench/>.
2. Clique em **Looking for previous GA versions?** e escolha uma versão **8.0.x** (por exemplo 8.0.47) para **Microsoft Windows**.
3. Baixe o `.msi` (clique em **No thanks, just start my download**) e instale com as opções padrão.

**Opção B — pelo terminal** (PowerShell):

```powershell
winget install --id Oracle.MySQLWorkbench --version 8.0.47 -e
```

---

## 4. Baixar o projeto

**Opção A — ZIP (mais fácil):**

1. Na página do repositório no GitHub, clique no botão verde **Code** → **Download ZIP**.
2. Extraia o ZIP. Ele cria uma pasta chamada **`pokemontcg-main`**.
3. **Renomeie** a pasta para **`pokemontcg`** (sem o `-main`).
4. Mova a pasta para dentro de **`C:\xampp\htdocs`**.

**Opção B — Git:**

```powershell
cd C:\xampp\htdocs
git clone https://github.com/rf806175-netizen/pokemontcg.git
```

No fim, os arquivos precisam estar assim:

```text
C:\xampp\htdocs\pokemontcg\
├── index.html
├── login.php
├── cadastro.php
├── conversas.php
├── database\schema.sql
└── ... (outros arquivos)
```

> O endereço do site depende do nome da pasta. Se a pasta se chamar `pokemontcg-main`, o site ficará em `http://localhost/pokemontcg-main/`.

---

## 5. Ligar o Apache e o MySQL

1. Abra o **XAMPP Control Panel** (menu Iniciar → XAMPP, ou `C:\xampp\xampp-control.exe`).
2. Clique em **Start** na linha **Apache** e na linha **MySQL**.
3. Os nomes **Apache** e **MySQL** ficam com fundo **verde** quando estão funcionando.

> Faça isso **toda vez** que for usar o site. Se fechar o XAMPP ou desligar o computador, o site para de funcionar até você clicar em **Start** de novo.

---

## 6. Criar o banco de dados

### 6.1 Conectar o Workbench ao XAMPP

1. Abra o **MySQL Workbench**.
2. Clique no **+** ao lado de **MySQL Connections**.
3. Preencha:

   | Campo | Valor |
   | --- | --- |
   | Connection Name | `XAMPP` (qualquer nome) |
   | Hostname | `127.0.0.1` |
   | Port | `3306` |
   | Username | `root` |
   | Password | deixe **vazio** (o XAMPP vem sem senha) |

4. Clique em **Test Connection** → deve aparecer *Successfully made the MySQL connection*. Se aparecer um aviso de versão incompatível, clique em **Continue Anyway**.
5. Clique em **OK** e depois clique no quadrado da conexão para abri-la.

> Atenção: em **Username** vai `root`, não o nome do banco. Colocar `pokemontcg` ali causa o erro `Access denied for user 'pokemontcg'`.

### 6.2 Executar o script do banco

1. No Workbench, menu **File → Open SQL Script...**
2. Abra **`C:\xampp\htdocs\pokemontcg\database\schema.sql`**.
3. Clique no **raio ⚡** (o primeiro, *Execute*) para rodar o arquivo inteiro.
4. No painel **Output** embaixo, todas as linhas devem ficar com ✔ verde.
5. Na barra lateral **Schemas**, clique no ícone de **atualizar** (🔄). O banco **`pokemontcg`** aparece com as tabelas `usuario`, `fichario`, `carta`, `anuncio`, `chat`, `chat_usuario` e `mensagem`.

> Execute o `schema.sql` **só uma vez**. Se rodar de novo, a última linha dá o erro `Duplicate key` — é inofensivo, porque o banco já está criado.

### 6.3 (Opcional) Senha diferente no MySQL

Se o seu MySQL tiver senha ou outra porta, copie `config/database.local.example.php` para `config/database.local.php` e ajuste os valores. Esse arquivo não vai para o GitHub.

---

## 7. Abrir o site

Com o Apache e o MySQL ligados, abra no navegador:

**<http://localhost/pokemontcg/>**

> Digite exatamente assim. Endereços como `localhost//:pokemontcg/` dão erro **Forbidden**.

Páginas principais:

| Página | Endereço |
| --- | --- |
| Início | <http://localhost/pokemontcg/> |
| Criar conta | <http://localhost/pokemontcg/cadastro.php> |
| Entrar | <http://localhost/pokemontcg/login.php> |
| Meus fichários | <http://localhost/pokemontcg/perfil.php> |
| Comunidade | <http://localhost/pokemontcg/usuarios.php> |
| Anúncios | <http://localhost/pokemontcg/anuncios.php> |
| Mensagens | <http://localhost/pokemontcg/conversas.php> |

---

## 8. Usando o site

### Criar conta e entrar

1. Clique em **Criar conta** e preencha nome, sobrenome, nome de usuário, e-mail e senha (mínimo de 8 caracteres, com letras e números).
2. Entre com o **e-mail** e a **senha**. Você vai para **Meus fichários**.

### Fichários

1. Em **Meus fichários**, dê um nome, escolha a **quantidade de espaços** (60, 155 ou 200) e a **cor da capa**.
2. Deixe marcado **Público** se quiser que outras pessoas vejam o fichário (desmarque para deixá-lo privado).
3. Clique em **Criar fichário** e depois clique na **capa** dele para abrir. A capa vira sozinha e as páginas são 3×3.
4. Clique em um **espaço vazio**, digite o nome da carta (ex.: `Pikachu`), clique em **Buscar** e depois **clique na carta** que você quer: ela é salva naquele espaço.
5. Vire as páginas pelas setas, pelos botões **Anterior/Próxima**, pelas setas do teclado ou deslizando o dedo no celular.
6. Clique em uma carta já salva para **trocar** (é só buscar outra), **Remover carta atual** ou **Anunciar esta carta**.
7. No fim da página do fichário dá para mudar o nome, a cor e a visibilidade (**Salvar alterações**) ou **Excluir fichário**.

### Comunidade

Use a **barra de pesquisa** no topo para encontrar outros colecionadores pelo nome de usuário e ver os **fichários públicos** deles.

### Perfil

Clique em **Perfil** (com a sua foto) no topo para colocar **foto**, **cidade**, **descrição**, **contato público** (ex.: `@seu.instagram`) e a **cor do perfil**. A foto é recortada em quadrado automaticamente.

### Anúncios

1. Em **Anúncios**, clique em **Anunciar uma carta** (ou use **Anunciar esta carta** dentro do fichário).
2. Escolha a carta, defina o **preço** (ex.: `12,50`), a **condição** (M, NM, SP, MP, HP ou D) e uma descrição.
3. Na página do anúncio, você pode **editar**, **marcar como vendido**, **reativar** ou **excluir**.
4. A aba **Meus anúncios** mostra todos os seus anúncios, inclusive os encerrados.

### Mensagens (chat)

1. Em um anúncio de outra pessoa, clique em **Enviar mensagem ao vendedor**. Também dá para clicar em **Enviar mensagem** no perfil de alguém.
2. Escreva e aperte **Enter** para enviar (**Shift + Enter** quebra a linha).
3. As respostas aparecem sozinhas em alguns segundos. O link **Mensagens** no topo mostra quantas mensagens você ainda não leu.

> **Para testar o chat sozinho:** crie duas contas. Entre com uma no navegador normal e com a outra em uma **janela anônima** (Ctrl + Shift + N no Chrome), porque o mesmo navegador só fica logado em uma conta por vez.

---

## 9. Vendo os dados no MySQL Workbench

Tudo o que você faz no site fica salvo no banco `pokemontcg`. Para ver uma tabela, clique com o botão direito nela (em **Schemas → pokemontcg → Tables**) e escolha **Select Rows - Limit 1000**.

Também dá para escrever consultas. Abra uma aba nova (ícone **SQL+**), cole a consulta e clique no raio ⚡:

```sql
-- Cartas de cada fichário, com o dono
SELECT u.usuario_username, f.fichario_nome, c.carta_slot + 1 AS espaco, c.carta_titulo, c.carta_colecao
FROM carta c
JOIN fichario f ON f.fichario_id = c.fichario_id
JOIN usuario u ON u.usuario_id = f.usuario_id
ORDER BY u.usuario_username, f.fichario_nome, c.carta_slot;

-- Anúncios ativos com o vendedor
SELECT a.anuncio_titulo, a.anuncio_valor, a.anuncio_condicao, u.usuario_username AS vendedor
FROM anuncio a
JOIN usuario u ON u.usuario_id = a.usuario_id
WHERE a.anuncio_ativo = 1;

-- Mensagens do chat, da mais nova para a mais antiga
SELECT c.chat_titulo, u.usuario_username AS autor, m.mensagem_corpo, m.mensagem_enviada
FROM mensagem m
JOIN chat c ON c.chat_id = m.chat_id
JOIN usuario u ON u.usuario_id = m.usuario_id
ORDER BY m.mensagem_id DESC;
```

> Por segurança, as senhas são guardadas como **SHA-256** (coluna `usuario_senha`) e aparecem como `BLOB` no Workbench, nunca como texto.

---

## 10. Atualizar para uma versão nova

1. Baixe o projeto de novo (ZIP ou `git pull`) e substitua os arquivos em `C:\xampp\htdocs\pokemontcg`. As fotos de perfil em `uploads/avatars` continuam no seu computador.
2. Se o seu banco foi criado com uma versão **antiga** do `schema.sql`, rode no Workbench, **uma vez cada e nesta ordem**, as migrações da pasta `database` que você ainda não rodou:

   | Arquivo | O que adiciona |
   | --- | --- |
   | `migration-fichario-cor.sql` | Cor da capa dos fichários |
   | `migration-anuncio.sql` | Preço com centavos e condição da carta nos anúncios |
   | `migration-perfil.sql` | Foto, descrição, cidade, contato e cor do perfil |
   | `migration-chat.sql` | Ligação do chat com o anúncio e mensagens lidas |

3. Para saber se uma migração já foi aplicada, procure a coluna que ela cria (por exemplo, se a tabela `usuario` já tem `usuario_foto`, a `migration-perfil.sql` já foi rodada). Rodar de novo dá um erro como `Duplicate column name` — é inofensivo.

> Quem cria o banco **do zero** com o `schema.sql` atual **não precisa** de nenhuma migração.

---

## 11. Problemas comuns

| Problema | Solução |
| --- | --- |
| **Forbidden** ou **Object not found** ao abrir o site | Confira o endereço: `http://localhost/pokemontcg/` e se a pasta se chama `pokemontcg` dentro de `C:\xampp\htdocs`. |
| **Apache** não fica verde | Outro programa está usando a porta 80 (Skype, IIS, outro servidor). Feche-o, ou em **Config → Apache (httpd.conf)** troque `Listen 80` por `Listen 8080` e use `http://localhost:8080/pokemontcg/`. |
| **MySQL** não fica verde | Outro MySQL instalado está usando a porta 3306. Pare o serviço dele em **Serviços do Windows** (procure por *MySQL*) e clique em **Start** de novo. |
| *Não foi possível conectar ao banco de dados* | O MySQL está desligado no XAMPP, ou o `schema.sql` não foi executado. |
| Workbench: `Access denied for user ...` | Em **Username** use `root` e deixe a senha vazia. |
| Workbench: `Unknown system variable 'explain_json_format_version'` | Você está usando o Workbench 26.x. Instale o **8.0** (passo 3). |
| Erro `Unknown column 'fichario_cor'`, `'anuncio_condicao'`, `'usuario_foto'` ou `'anuncio_id'` | O banco é de uma versão antiga. Rode as migrações do passo 10. |
| A busca de cartas não encontra nada | Verifique a internet. A busca tenta em português e depois em inglês; teste com nomes como `Pikachu` ou `Charizard`. |
| A foto de perfil não envia | Use JPG, PNG ou WebP de até 3 MB. |
| A página parece desatualizada depois de atualizar o projeto | Recarregue com **Ctrl + F5** para limpar o cache do navegador. |
| Erro com `never`, `match` ou `str_contains` | O PHP é antigo. Instale um XAMPP com **PHP 8.1 ou mais novo**. |

Para detalhes técnicos de cada parte (tabelas, regras e arquivos), veja o [README](README.md).
