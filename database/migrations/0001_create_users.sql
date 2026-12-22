CREATE TABLE users (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    email text COLLATE "C" NOT NULL CHECK (
        char_length(email) BETWEEN 3 AND 254
        AND email ~ '^[!-~]+@[!-~]+$'
    ),
    display_name text NOT NULL CHECK (
        char_length(display_name) BETWEEN 1 AND 100
        AND display_name = btrim(display_name)
        AND display_name !~ '[[:cntrl:]]'
    ),
    password_hash text NOT NULL CHECK (password_hash <> ''),
    created_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE UNIQUE INDEX users_email_unique ON users (lower(email));

CREATE TABLE demo_seed_records (
    seed_name text NOT NULL,
    record_key text NOT NULL,
    user_id bigint NOT NULL UNIQUE REFERENCES users (id) ON DELETE RESTRICT,
    PRIMARY KEY (seed_name, record_key)
);
