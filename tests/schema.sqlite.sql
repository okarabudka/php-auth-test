-- SQLite equivalent of migrations/*.sql for the tests; keep both in sync.
CREATE TABLE users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    salt VARCHAR(100) NOT NULL
);
