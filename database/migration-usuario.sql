USE pokemontcg;

ALTER TABLE usuario
    ADD UNIQUE KEY uq_usuario_email (usuario_email);
