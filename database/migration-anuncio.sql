-- Migração: prepara a tabela de anúncios para a página de anúncios.
-- Para bancos criados antes desta atualização. Execute uma única vez.
-- Instalações novas não precisam: o schema.sql já contém estas mudanças.

USE pokemontcg;

-- DECIMAL sem casas decimais arredondava R$ 12,50 para 13.
-- A condição segue a escala usada no Brasil (M, NM, SP, MP, HP, D).
ALTER TABLE anuncio
    MODIFY anuncio_valor DECIMAL(10,2) NOT NULL,
    ADD COLUMN anuncio_condicao VARCHAR(3) NOT NULL DEFAULT 'NM' AFTER anuncio_valor;
