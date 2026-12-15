-- Executado pelo MySQL só na PRIMEIRA vez que o volume é criado.
-- Cria um banco separado para os testes automatizados, para que eles
-- nunca apaguem os cadastros de verdade.
CREATE DATABASE IF NOT EXISTS cadastro_teste CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON cadastro_teste.* TO 'cadastro'@'%';
FLUSH PRIVILEGES;
