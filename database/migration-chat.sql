-- Migração: chat entre usuários.
-- Para bancos criados antes desta atualização. Execute uma única vez.
-- Instalações novas não precisam: o schema.sql já contém estas alterações.

USE pokemontcg;

-- Conversa pode ser sobre um anúncio. Se o anúncio for excluído, a conversa fica.
ALTER TABLE chat
    ADD COLUMN anuncio_id INT NULL AFTER chat_ultmensagem_id,
    ADD CONSTRAINT fk_chat_anuncio FOREIGN KEY (anuncio_id) REFERENCES anuncio(anuncio_id) ON DELETE SET NULL;

-- Última mensagem que cada participante já leu (para contar as não lidas).
-- Cada usuário entra uma única vez em cada conversa.
ALTER TABLE chat_usuario
    ADD COLUMN chat_usuario_lida_id INT NULL AFTER usuario_id,
    ADD UNIQUE KEY uq_chat_usuario (chat_id, usuario_id);

-- Acelera a busca das mensagens de uma conversa em ordem.
ALTER TABLE mensagem
    ADD INDEX idx_mensagem_chat (chat_id, mensagem_id);
