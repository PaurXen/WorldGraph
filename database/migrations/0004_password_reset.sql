ALTER TABLE account_tokens
    ADD COLUMN issued_session_version integer,
    DROP CONSTRAINT account_tokens_purpose_check,
    ADD CONSTRAINT account_tokens_purpose_check CHECK (
        (purpose = 'email_verification' AND issued_session_version IS NULL)
        OR (purpose = 'password_reset' AND issued_session_version IS NOT NULL AND issued_session_version > 0)
    );
