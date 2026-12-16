

USE pokemontcg;

ALTER TABLE fichario
    MODIFY fichario_nome VARCHAR(80) NOT NULL DEFAULT 'Meu fichário';

ALTER TABLE carta
    MODIFY carta_nome VARCHAR(100) NOT NULL,
    ADD COLUMN carta_slot INT NOT NULL DEFAULT 0 AFTER carta_nome,
    ADD COLUMN carta_titulo VARCHAR(160) NOT NULL DEFAULT '' AFTER carta_slot,
    ADD COLUMN carta_imagem VARCHAR(255) AFTER carta_titulo,
    ADD COLUMN carta_raridade VARCHAR(80) AFTER carta_imagem,
    ADD COLUMN carta_colecao VARCHAR(120) AFTER carta_raridade,
    ADD COLUMN carta_numero VARCHAR(30) AFTER carta_colecao,
    ADD COLUMN carta_dados JSON AFTER carta_numero;


UPDATE carta SET carta_slot = carta_id;

ALTER TABLE carta
    MODIFY carta_titulo VARCHAR(160) NOT NULL,
    ADD UNIQUE KEY uq_carta_fichario_slot (fichario_id, carta_slot);
