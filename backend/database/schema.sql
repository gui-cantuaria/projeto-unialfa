CREATE EXTENSION IF NOT EXISTS unaccent;

CREATE TABLE IF NOT EXISTS leitores (
    id SERIAL PRIMARY KEY,
    nome VARCHAR(120) NOT NULL CHECK (char_length(btrim(nome)) >= 3),
    cpf CHAR(11) NOT NULL UNIQUE CHECK (cpf ~ '^[0-9]{11}$'),
    data_nascimento DATE NOT NULL CHECK (data_nascimento <= CURRENT_DATE),
    telefone VARCHAR(11) NOT NULL CHECK (telefone ~ '^[0-9]{10,11}$'),
    email VARCHAR(160) CHECK (email IS NULL OR email ~ '^[^@\s]+@[^@\s]+\.[^@\s]+$'),
    cidade VARCHAR(80) NOT NULL CHECK (char_length(btrim(cidade)) >= 2),
    criado_em TIMESTAMPTZ NOT NULL DEFAULT now(),
    atualizado_em TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE IF NOT EXISTS emprestimos (
    id SERIAL PRIMARY KEY,
    leitor_id INTEGER NOT NULL REFERENCES leitores(id) ON DELETE RESTRICT,
    titulo VARCHAR(160) NOT NULL CHECK (char_length(btrim(titulo)) >= 1),
    autor VARCHAR(120) NOT NULL CHECK (char_length(btrim(autor)) >= 1),
    data_retirada DATE NOT NULL,
    data_devolucao_prevista DATE NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'emprestado'
        CHECK (status IN ('emprestado', 'devolvido', 'cancelado')),
    observacoes VARCHAR(500),
    criado_em TIMESTAMPTZ NOT NULL DEFAULT now(),
    atualizado_em TIMESTAMPTZ NOT NULL DEFAULT now(),
    CHECK (data_devolucao_prevista >= data_retirada),
    CHECK (data_devolucao_prevista <= data_retirada + INTERVAL '30 days')
);

-- Um leitor nao pode ter dois emprestimos ativos do mesmo titulo.
CREATE UNIQUE INDEX IF NOT EXISTS emprestimos_ativo_unico
    ON emprestimos (leitor_id, lower(titulo))
    WHERE status = 'emprestado';

CREATE INDEX IF NOT EXISTS emprestimos_leitor_idx ON emprestimos (leitor_id);
CREATE INDEX IF NOT EXISTS emprestimos_status_idx ON emprestimos (status);

-- Melhorias v2 (idempotentes: rodam tambem num banco ja criado)
ALTER TABLE emprestimos ADD COLUMN IF NOT EXISTS data_devolucao_real DATE;

DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'emprestimos_devolucao_real_check') THEN
        ALTER TABLE emprestimos ADD CONSTRAINT emprestimos_devolucao_real_check
            CHECK (data_devolucao_real IS NULL OR data_devolucao_real >= data_retirada);
    END IF;
END $$;

CREATE UNIQUE INDEX IF NOT EXISTS leitores_email_unico
    ON leitores (lower(email)) WHERE email IS NOT NULL;
CREATE INDEX IF NOT EXISTS leitores_nome_idx ON leitores (lower(nome));
CREATE INDEX IF NOT EXISTS emprestimos_vencimento_idx
    ON emprestimos (data_devolucao_prevista) WHERE status = 'emprestado';
