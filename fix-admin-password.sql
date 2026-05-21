-- Fix Admin Password in Users Table
-- Run this SQL to set the admin user's password to the correct bcrypt hash

UPDATE users 
SET password = '$2y$10$SuhOML2/Z6uiSnJp42yFPOPLUY7qtIQhWSGxU3mSMbRpEzkGxE2g6'
WHERE email = 'admin@web3guardedbackup.com';

-- Verify the update
SELECT id, email, username, password FROM users WHERE email = 'admin@web3guardedbackup.com';
