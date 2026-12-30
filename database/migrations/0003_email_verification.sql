ALTER TABLE users ADD COLUMN email_verified_at timestamptz;

-- A session issued before verification was required must stay invalid after confirmation.
UPDATE users
SET session_version = session_version + 1
WHERE NOT EXISTS (
    SELECT 1 FROM demo_seed_records WHERE user_id = users.id AND seed_name = 'demo_users'
);

CREATE TABLE account_tokens (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id bigint NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    purpose text NOT NULL CHECK (purpose = 'email_verification'),
    token_hash text COLLATE "C" NOT NULL UNIQUE CHECK (token_hash ~ '^[0-9a-f]{64}$'),
    created_at timestamptz NOT NULL DEFAULT statement_timestamp(),
    expires_at timestamptz NOT NULL CHECK (expires_at > created_at),
    used_at timestamptz CHECK (used_at >= created_at AND used_at < expires_at)
);

CREATE INDEX account_tokens_recent ON account_tokens (user_id, purpose, created_at);
