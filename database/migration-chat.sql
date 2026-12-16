

USE pokemontcg;


ALTER TABLE chat
    ADD COLUMN anuncio_id INT NULL AFTER chat_ultmensagem_id,
    ADD CONSTRAINT fk_chat_anuncio FOREIGN KEY (anuncio_id) REFERENCES anuncio(anuncio_id) ON DELETE SET NULL;


ALTER TABLE chat_usuario
    ADD COLUMN chat_usuario_lida_id INT NULL AFTER usuario_id,
    ADD UNIQUE KEY uq_chat_usuario (chat_id, usuario_id);


ALTER TABLE mensagem
    ADD INDEX idx_mensagem_chat (chat_id, mensagem_id);
