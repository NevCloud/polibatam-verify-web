-- M11 Langkah 10 (sesi root): periksa hak akun aplikasi lab
SHOW GRANTS FOR 'p11_lab'@'127.0.0.1';
SELECT user, host, account_locked FROM mysql.user WHERE user IN ('p11_lab','root');
