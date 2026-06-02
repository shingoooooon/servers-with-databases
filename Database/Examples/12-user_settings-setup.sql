CREATE TABLE IF NOT EXISTS user_settings (
    entry_id INT PRIMARY KEY AUTO_INCREMENT,
    meta_key VARCHAR(50),
    meta_value VARCHAR(50),
    user_id INT,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
);
