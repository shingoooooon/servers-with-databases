CREATE TABLE IF NOT EXISTS car_parts (
  car_id INT,
  part_id INT,
  quantity INT,
  PRIMARY KEY (car_id, part_id),
  FOREIGN KEY (car_id) REFERENCES cars(id),
  FOREIGN KEY (part_id) REFERENCES parts(id)
);
