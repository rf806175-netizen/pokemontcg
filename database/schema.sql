-- Estrutura do projeto Pokémon TCG para MySQL 8.0.
-- Execute este arquivo no MySQL Workbench.

CREATE DATABASE IF NOT EXISTS pokemontcg;
USE pokemontcg;

CREATE TABLE IF NOT EXISTS usuario (
    usuario_id INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
    usuario_username VARCHAR(45) NOT NULL,
    usuario_senha BINARY(32) NOT NULL,
    usuario_primnome VARCHAR(45) NOT NULL,
    usuario_sobrenome VARCHAR(90) NOT NULL,
    usuario_email VARCHAR(60) NOT NULL,
    usuario_telefone VARCHAR(14),
    -- Perfil público: caminho da foto (uploads/avatars/...), descrição, cidade,
    -- contato exibido para outros usuários e cor do topo do perfil.
    usuario_foto VARCHAR(255),
    usuario_bio VARCHAR(300),
    usuario_cidade VARCHAR(80),
    usuario_contato VARCHAR(100),
    usuario_cor CHAR(7) NOT NULL DEFAULT '#9b5de5',
    usuario_criado TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (usuario_username, usuario_email)
);

CREATE TABLE IF NOT EXISTS fichario (
    fichario_id INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
    fichario_nome VARCHAR(80) NOT NULL DEFAULT 'Meu fichário',
    fichario_espacos INT NOT NULL,
    -- Cor da capa em hexadecimal (#rrggbb).
    fichario_cor CHAR(7) NOT NULL DEFAULT '#ed5a2d',
    fichario_publico TINYINT NOT NULL DEFAULT 1,
    fichario_criado TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    usuario_id INT NOT NULL,
    FOREIGN KEY (usuario_id) REFERENCES usuario(usuario_id),
    CONSTRAINT chk_fichario_espacos CHECK (fichario_espacos IN (60, 155, 200))
);

CREATE TABLE IF NOT EXISTS anuncio (
    anuncio_id INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
    anuncio_titulo VARCHAR(60) NOT NULL,
    anuncio_descricao VARCHAR(400) NOT NULL,
    anuncio_valor DECIMAL(10,2) NOT NULL,
    -- Condição da carta: M, NM, SP, MP, HP ou D.
    anuncio_condicao VARCHAR(3) NOT NULL DEFAULT 'NM',
    anuncio_ativo TINYINT NOT NULL DEFAULT 1,
    anuncio_criado TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    usuario_id INT NOT NULL,
    FOREIGN KEY (usuario_id) REFERENCES usuario(usuario_id)
);

CREATE TABLE IF NOT EXISTS carta (
    carta_id INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
    -- carta_nome armazena o ID do objeto carta retornado pela TCGdex.
    carta_nome VARCHAR(100) NOT NULL,
    carta_slot INT NOT NULL DEFAULT 0,
    carta_titulo VARCHAR(160) NOT NULL,
    carta_imagem VARCHAR(255),
    carta_raridade VARCHAR(80),
    carta_colecao VARCHAR(120),
    carta_numero VARCHAR(30),
    carta_dados JSON,
    fichario_id INT,
    anuncio_id INT,
    UNIQUE KEY uq_carta_fichario_slot (fichario_id, carta_slot),
    FOREIGN KEY (fichario_id) REFERENCES fichario(fichario_id) ON DELETE CASCADE,
    FOREIGN KEY (anuncio_id) REFERENCES anuncio(anuncio_id)
);

CREATE TABLE IF NOT EXISTS chat (
    chat_id INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
    chat_titulo VARCHAR(60) NOT NULL,
    chat_criado TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    chat_atualizado TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    chat_ultmensagem_id INT,
    -- Anúncio sobre o qual é a conversa (opcional). Some se o anúncio for excluído.
    anuncio_id INT,
    CONSTRAINT fk_chat_anuncio FOREIGN KEY (anuncio_id) REFERENCES anuncio(anuncio_id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS chat_usuario (
    chat_usuario_id INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
    chat_usuario_ingressou TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    chat_id INT NOT NULL,
    usuario_id INT NOT NULL,
    -- Última mensagem que este participante já leu.
    chat_usuario_lida_id INT,
    UNIQUE KEY uq_chat_usuario (chat_id, usuario_id),
    FOREIGN KEY (chat_id) REFERENCES chat(chat_id),
    FOREIGN KEY (usuario_id) REFERENCES usuario(usuario_id)
);

CREATE TABLE IF NOT EXISTS mensagem (
    mensagem_id INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
    mensagem_corpo TEXT NOT NULL,
    mensagem_enviada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    chat_id INT NOT NULL,
    usuario_id INT NOT NULL,
    INDEX idx_mensagem_chat (chat_id, mensagem_id),
    FOREIGN KEY (chat_id) REFERENCES chat(chat_id),
    FOREIGN KEY (usuario_id) REFERENCES usuario(usuario_id)
);

-- Execute esta alteração apenas uma vez, se a constraint ainda não existir.
ALTER TABLE chat
    ADD CONSTRAINT fk_chat_ultmensagem
    FOREIGN KEY (chat_ultmensagem_id) REFERENCES mensagem(mensagem_id);
