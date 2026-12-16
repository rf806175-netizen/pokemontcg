

USE pokemontcg;


ALTER TABLE anuncio
    MODIFY anuncio_valor DECIMAL(10,2) NOT NULL,
    ADD COLUMN anuncio_condicao VARCHAR(3) NOT NULL DEFAULT 'NM' AFTER anuncio_valor;
