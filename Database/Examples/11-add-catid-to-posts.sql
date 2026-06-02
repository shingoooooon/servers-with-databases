ALTER TABLE posts ADD COLUMN category_id INT;
ALTER TABLE posts ADD FOREIGN KEY (category_id) REFERENCES categories(category_id);
UPDATE posts SET category_id = 1 WHERE category_id IS NULL;
ALTER TABLE posts MODIFY COLUMN category_id INT NOT NULL;
