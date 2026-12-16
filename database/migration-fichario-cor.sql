

USE pokemontcg;

ALTER TABLE fichario
    ADD COLUMN fichario_cor CHAR(7) NOT NULL DEFAULT '#ed5a2d' AFTER fichario_espacos;
