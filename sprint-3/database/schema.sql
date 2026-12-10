CREATE TABLE IF NOT EXISTS admins (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 username VARCHAR(60) NOT NULL UNIQUE,
 email VARCHAR(254) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS admin_access (
 admin_id INT UNSIGNED PRIMARY KEY,
 status ENUM('pending','active','rejected') NOT NULL DEFAULT 'pending',
 FOREIGN KEY(admin_id) REFERENCES admins(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS project_owner (
 singleton TINYINT PRIMARY KEY,
 admin_id INT UNSIGNED NOT NULL UNIQUE,
 FOREIGN KEY(admin_id) REFERENCES admins(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS simulation (
 id TINYINT PRIMARY KEY,
 running TINYINT NOT NULL DEFAULT 0,
 speed ENUM('slow','normal','fast') NOT NULL DEFAULT 'slow',
 next_event DATETIME NULL,
 next_repair DATETIME NULL
) ENGINE=InnoDB;
INSERT IGNORE INTO simulation(id) VALUES (1);
CREATE TABLE IF NOT EXISTS slots (
 id CHAR(4) PRIMARY KEY,
 status ENUM('empty','occupied','maintenance') NOT NULL DEFAULT 'empty',
 plate VARCHAR(20) NULL UNIQUE,
 since DATETIME NULL,
 repair_until DATETIME NULL
) ENGINE=InnoDB;
INSERT IGNORE INTO slots(id) VALUES
('M-01'),('M-02'),('M-03'),('M-04'),('M-05'),('M-06'),('M-07'),('M-08'),('M-09'),('M-10'),
('C-01'),('C-02'),('C-03'),('C-04'),('C-05'),('C-06'),('C-07'),('C-08'),('C-09'),('C-10');
CREATE TABLE IF NOT EXISTS events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 slot CHAR(4) NOT NULL,
 action ENUM('Masuk','Keluar','Perbaikan','Selesai','Reset') NOT NULL,
 plate VARCHAR(20) NULL,
 time DATETIME NOT NULL,
 FOREIGN KEY(slot) REFERENCES slots(id),
 INDEX(time,id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS daily_reports (
 report_date DATE NOT NULL,
 vehicle_code CHAR(1) NOT NULL,
 entries INT UNSIGNED NOT NULL DEFAULT 0,
 exits INT UNSIGNED NOT NULL DEFAULT 0,
 repairs INT UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY(report_date,vehicle_code)
) ENGINE=InnoDB;
