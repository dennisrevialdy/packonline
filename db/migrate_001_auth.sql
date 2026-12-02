-- Adds login columns to the existing users table. Run once on your current database.
USE packonline;
ALTER TABLE users
  ADD COLUMN email VARCHAR(190) NULL UNIQUE AFTER name,
  ADD COLUMN password_hash VARCHAR(255) NULL AFTER email;
