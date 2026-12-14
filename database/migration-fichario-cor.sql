-- Migração: adiciona a cor da capa do fichário.
-- Para bancos criados antes desta atualização. Execute uma única vez.
-- Instalações novas não precisam: o schema.sql já contém a coluna.

USE pokemontcg;

ALTER TABLE fichario
    ADD COLUMN fichario_cor CHAR(7) NOT NULL DEFAULT '#ed5a2d' AFTER fichario_espacos;
