CREATE DATABASE IF NOT EXISTS dental_clinic
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE dental_clinic;

CREATE TABLE IF NOT EXISTS patients (
  id INT AUTO_INCREMENT PRIMARY KEY,
  first_name VARCHAR(80) NOT NULL,
  last_name  VARCHAR(80) NOT NULL,
  phone      VARCHAR(30) NULL,
  email      VARCHAR(120) NULL,
  birth_date DATE NULL,
  address VARCHAR(255) NULL,
  notes TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS appointments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT NOT NULL,
  starts_at DATETIME NOT NULL,
  reason VARCHAR(180) NULL,
  status ENUM('programada','confirmada','completada','cancelada','no_asistio')
    NOT NULL DEFAULT 'programada',
  notes TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_appt_patient
    FOREIGN KEY (patient_id) REFERENCES patients(id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  INDEX idx_appt_starts_at (starts_at),
  INDEX idx_appt_patient (patient_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS push_subscriptions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  endpoint TEXT NOT NULL,
  p256dh VARCHAR(200) NOT NULL,
  auth VARCHAR(200) NOT NULL,
  user_agent VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_push_endpoint (endpoint(255))
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS clinical_records (
  id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT NOT NULL,
  diagnosis VARCHAR(255) NULL,
  treatment VARCHAR(255) NULL,
  notes TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE ON UPDATE CASCADE,
  INDEX idx_cr_patient (patient_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(180) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','doctor','recepcion') NOT NULL DEFAULT 'admin',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Usuario admin por defecto (cambia la contraseña luego)
INSERT INTO users (name, email, password_hash, role)
VALUES ('Administrador', 'admin@demo.com', '$2y$10$Qv.F5hA7Uvt5m.0fmvXOhe9EoQ8YfS35Sj6wh0MljiPzzXuJytlK.', 'admin')
ON DUPLICATE KEY UPDATE email=email;

-- Datos de ejemplo
INSERT INTO patients (first_name, last_name, phone, email, notes)
VALUES
('Ana', 'López', '5512345678', 'ana@example.com', 'Paciente nueva'),
('Luis', 'Martínez', '5522223333', 'luis@example.com', 'Sensibilidad al frío');

INSERT INTO appointments (patient_id, starts_at, reason, status, notes)
VALUES
(1, DATE_ADD(NOW(), INTERVAL 1 DAY), 'Limpieza', 'confirmada', 'Primera visita'),
(2, DATE_ADD(NOW(), INTERVAL 2 DAY), 'Dolor molar', 'programada', 'Revisar caries');