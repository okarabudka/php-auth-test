-- Modern hashes (password_hash) carry their own salt; the column is only filled for 2017 hashes not yet migrated.
ALTER TABLE users MODIFY salt VARCHAR(100) NULL;
