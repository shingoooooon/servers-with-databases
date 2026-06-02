CREATE TABLE IF NOT EXISTS users (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50),
    email VARCHAR(255),
    password VARCHAR(255),
    email_confirmed_at DATETIME,
    created_at DATETIME,
    updated_at DATETIME
);
