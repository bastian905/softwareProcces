USE db_majujaya;

UPDATE m_user 
SET password = '$2y$10$p6oZs5rNrKjiXUkK2/mxNOGq3FglV2PT4//SOu/.nU7NJ7tO8wHHu' 
WHERE username = 'admin';

UPDATE m_user 
SET password = '$2y$10$3JxFWcX6AcqCnftTWkUFDOSYGnnMZJwWPYb/j.cI/7wqfhzGpzo8q' 
WHERE username = 'kasir';

SELECT id_user, username, password FROM m_user;
