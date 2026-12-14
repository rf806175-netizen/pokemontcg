-- Migração: campos do perfil do usuário (foto, descrição, cidade, contato e cor).
-- Para bancos criados antes desta atualização. Execute uma única vez.
-- Instalações novas não precisam: o schema.sql já contém estas colunas.

USE pokemontcg;

ALTER TABLE usuario
    ADD COLUMN usuario_foto VARCHAR(255) NULL AFTER usuario_telefone,
    ADD COLUMN usuario_bio VARCHAR(300) NULL AFTER usuario_foto,
    ADD COLUMN usuario_cidade VARCHAR(80) NULL AFTER usuario_bio,
    ADD COLUMN usuario_contato VARCHAR(100) NULL AFTER usuario_cidade,
    ADD COLUMN usuario_cor CHAR(7) NOT NULL DEFAULT '#9b5de5' AFTER usuario_contato;
