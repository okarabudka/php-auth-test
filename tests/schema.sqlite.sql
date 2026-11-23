-- SQLite equivalent of migrations/*.sql for the tests; keep both in sync.
CREATE TABLE users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    salt VARCHAR(100) NULL
);

CREATE TABLE login_attempts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    throttle_key CHAR(64) NOT NULL,
    attempted_at INTEGER NOT NULL
);
CREATE INDEX idx_login_attempts_key_time ON login_attempts (throttle_key, attempted_at);
CREATE INDEX idx_login_attempts_time ON login_attempts (attempted_at);
