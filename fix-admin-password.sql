-- Fix Admin Password in Users Table
-- Admin email: admin@securewyoming.com
-- Admin password: support@securewyoming.com

UPDATE users
SET password = '$2y$10$GFrUvuONPKvcqTFUGMWtr.N9vC7JzScZbeVwN/m1aNP5wOfox0VQu'
WHERE email = 'admin@securewyoming.com';

-- Verify the update
SELECT id, email, username, password FROM users WHERE email = 'admin@securewyoming.com';
