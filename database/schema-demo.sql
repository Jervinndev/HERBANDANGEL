-- Demo schema with sample data. Importing this file drops and recreates ham_motorshop tables.
-- Part image paths refer to files under uploads/parts.
CREATE DATABASE IF NOT EXISTS ham_motorshop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ham_motorshop;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS chat_read_receipts, chat_messages, password_resets, activity_logs, credit_payments, credits, transaction_details, transactions, appointments, job_order_parts, job_order_services, job_orders, services, stock_transfer_history, stock_transfer_items, stock_transfers, stock_movements, inventory_batches, branch_inventory, parts, suppliers, motorcycles, customers, users, role_permissions, roles, branches;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE branches (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  code VARCHAR(20) NOT NULL UNIQUE,
  address VARCHAR(255) NOT NULL,
  phone VARCHAR(40) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE roles (
  id TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role_key VARCHAR(30) NOT NULL UNIQUE,
  name VARCHAR(60) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE role_permissions (
  role_id TINYINT UNSIGNED NOT NULL,
  module_key VARCHAR(30) NOT NULL,
  can_access TINYINT(1) NOT NULL DEFAULT 0,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (role_id, module_key),
  CONSTRAINT fk_permissions_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  branch_id INT UNSIGNED NULL,
  role_id TINYINT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  last_login_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_users_branch FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE SET NULL,
  CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(id),
  INDEX idx_users_branch_role (branch_id, role_id)
) ENGINE=InnoDB;

CREATE TABLE customers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  phone VARCHAR(40) NOT NULL,
  email VARCHAR(190) NULL,
  address VARCHAR(255) NULL,
  notes TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_customer_name_phone (name, phone)
) ENGINE=InnoDB;

CREATE TABLE motorcycles (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id INT UNSIGNED NOT NULL,
  plate_no VARCHAR(30) NULL,
  make VARCHAR(80) NOT NULL,
  model VARCHAR(100) NOT NULL,
  year SMALLINT UNSIGNED NULL,
  color VARCHAR(50) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_motorcycles_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
  INDEX idx_motorcycle_plate (plate_no)
) ENGINE=InnoDB;

CREATE TABLE suppliers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  contact_person VARCHAR(120) NULL,
  phone VARCHAR(40) NULL,
  email VARCHAR(190) NULL,
  address VARCHAR(255) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE parts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sku VARCHAR(60) NOT NULL UNIQUE,
  barcode VARCHAR(80) NULL UNIQUE,
  name VARCHAR(160) NOT NULL,
  category VARCHAR(80) NOT NULL,
  brand VARCHAR(80) NULL,
  image_path VARCHAR(255) NULL,
  supplier_id INT UNSIGNED NULL,
  unit_cost DECIMAL(12,2) NOT NULL DEFAULT 0,
  selling_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  reorder_level INT UNSIGNED NOT NULL DEFAULT 5,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_parts_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL,
  INDEX idx_parts_name (name),
  INDEX idx_parts_category (category)
) ENGINE=InnoDB;

CREATE TABLE branch_inventory (
  branch_id INT UNSIGNED NOT NULL,
  part_id INT UNSIGNED NOT NULL,
  quantity INT NOT NULL DEFAULT 0,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (branch_id, part_id),
  CONSTRAINT fk_inventory_branch FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE CASCADE,
  CONSTRAINT fk_inventory_part FOREIGN KEY (part_id) REFERENCES parts(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE inventory_batches (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  branch_id INT UNSIGNED NOT NULL,
  part_id INT UNSIGNED NOT NULL,
  quantity_remaining INT UNSIGNED NOT NULL,
  unit_cost DECIMAL(12,2) NOT NULL,
  received_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_batches_branch FOREIGN KEY (branch_id) REFERENCES branches(id),
  CONSTRAINT fk_batches_part FOREIGN KEY (part_id) REFERENCES parts(id),
  INDEX idx_batches_fifo (branch_id, part_id, received_at, id)
) ENGINE=InnoDB;

CREATE TABLE stock_movements (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  branch_id INT UNSIGNED NOT NULL,
  part_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  movement_type ENUM('IN','OUT','SALE','TRANSFER_IN','TRANSFER_OUT','ADJUSTMENT') NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  unit_cost DECIMAL(12,2) NULL,
  reference VARCHAR(100) NULL,
  notes VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_movements_branch FOREIGN KEY (branch_id) REFERENCES branches(id),
  CONSTRAINT fk_movements_part FOREIGN KEY (part_id) REFERENCES parts(id),
  CONSTRAINT fk_movements_user FOREIGN KEY (user_id) REFERENCES users(id),
  INDEX idx_movements_branch_date (branch_id, created_at),
  INDEX idx_movements_part_date (part_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE stock_transfers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  from_branch_id INT UNSIGNED NOT NULL,
  to_branch_id INT UNSIGNED NOT NULL,
  requested_by INT UNSIGNED NOT NULL,
  reviewed_by INT UNSIGNED NULL,
  status ENUM('Pending','Approved','Rejected','Completed') NOT NULL DEFAULT 'Pending',
  request_notes VARCHAR(255) NULL,
  review_notes VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_transfers_from FOREIGN KEY (from_branch_id) REFERENCES branches(id),
  CONSTRAINT fk_transfers_to FOREIGN KEY (to_branch_id) REFERENCES branches(id),
  CONSTRAINT fk_transfers_requester FOREIGN KEY (requested_by) REFERENCES users(id),
  CONSTRAINT fk_transfers_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id),
  INDEX idx_transfers_status_date (status, created_at)
) ENGINE=InnoDB;

CREATE TABLE stock_transfer_items (
  transfer_id BIGINT UNSIGNED NOT NULL,
  part_id INT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  PRIMARY KEY (transfer_id, part_id),
  CONSTRAINT fk_transfer_items_transfer FOREIGN KEY (transfer_id) REFERENCES stock_transfers(id) ON DELETE CASCADE,
  CONSTRAINT fk_transfer_items_part FOREIGN KEY (part_id) REFERENCES parts(id)
) ENGINE=InnoDB;

CREATE TABLE stock_transfer_history (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  transfer_id BIGINT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  status VARCHAR(20) NOT NULL,
  notes VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_transfer_history_transfer FOREIGN KEY (transfer_id) REFERENCES stock_transfers(id) ON DELETE CASCADE,
  CONSTRAINT fk_transfer_history_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE services (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  branch_id INT UNSIGNED NULL,
  name VARCHAR(140) NOT NULL,
  description TEXT NULL,
  price DECIMAL(12,2) NOT NULL DEFAULT 0,
  estimated_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 30,
  warranty_days SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_services_branch FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE CASCADE,
  INDEX idx_services_branch_active (branch_id, is_active)
) ENGINE=InnoDB;

CREATE TABLE job_orders (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  branch_id INT UNSIGNED NOT NULL,
  customer_id INT UNSIGNED NOT NULL,
  motorcycle_id INT UNSIGNED NOT NULL,
  created_by INT UNSIGNED NOT NULL,
  mechanic_id INT UNSIGNED NULL,
  status ENUM('Pending','In Progress','Completed','Released','Cancelled') NOT NULL DEFAULT 'Pending',
  complaint TEXT NULL,
  diagnosis TEXT NULL,
  labor_total DECIMAL(12,2) NOT NULL DEFAULT 0,
  parts_total DECIMAL(12,2) NOT NULL DEFAULT 0,
  warranty_until DATE NULL,
  scheduled_at DATETIME NULL,
  released_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_jobs_branch FOREIGN KEY (branch_id) REFERENCES branches(id),
  CONSTRAINT fk_jobs_customer FOREIGN KEY (customer_id) REFERENCES customers(id),
  CONSTRAINT fk_jobs_motorcycle FOREIGN KEY (motorcycle_id) REFERENCES motorcycles(id),
  CONSTRAINT fk_jobs_creator FOREIGN KEY (created_by) REFERENCES users(id),
  CONSTRAINT fk_jobs_mechanic FOREIGN KEY (mechanic_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_jobs_branch_status_date (branch_id, status, created_at),
  INDEX idx_jobs_mechanic_status (mechanic_id, status)
) ENGINE=InnoDB;

CREATE TABLE job_order_services (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  job_order_id BIGINT UNSIGNED NOT NULL,
  service_id INT UNSIGNED NULL,
  description VARCHAR(160) NOT NULL,
  price DECIMAL(12,2) NOT NULL,
  warranty_days SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  CONSTRAINT fk_job_services_job FOREIGN KEY (job_order_id) REFERENCES job_orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_job_services_service FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE job_order_parts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  job_order_id BIGINT UNSIGNED NOT NULL,
  part_id INT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  unit_price DECIMAL(12,2) NOT NULL,
  CONSTRAINT fk_job_parts_job FOREIGN KEY (job_order_id) REFERENCES job_orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_job_parts_part FOREIGN KEY (part_id) REFERENCES parts(id)
) ENGINE=InnoDB;

CREATE TABLE appointments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  branch_id INT UNSIGNED NOT NULL,
  customer_id INT UNSIGNED NOT NULL,
  motorcycle_id INT UNSIGNED NOT NULL,
  mechanic_id INT UNSIGNED NULL,
  job_order_id BIGINT UNSIGNED NULL,
  scheduled_at DATETIME NOT NULL,
  duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 60,
  notes VARCHAR(255) NULL,
  status ENUM('Scheduled','Confirmed','Completed','Cancelled','No Show') NOT NULL DEFAULT 'Scheduled',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_appointments_branch FOREIGN KEY (branch_id) REFERENCES branches(id),
  CONSTRAINT fk_appointments_customer FOREIGN KEY (customer_id) REFERENCES customers(id),
  CONSTRAINT fk_appointments_motorcycle FOREIGN KEY (motorcycle_id) REFERENCES motorcycles(id),
  CONSTRAINT fk_appointments_mechanic FOREIGN KEY (mechanic_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_appointments_job FOREIGN KEY (job_order_id) REFERENCES job_orders(id) ON DELETE SET NULL,
  INDEX idx_appointments_branch_date (branch_id, scheduled_at),
  INDEX idx_appointments_mechanic_date (mechanic_id, scheduled_at)
) ENGINE=InnoDB;

CREATE TABLE transactions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  receipt_no VARCHAR(40) NOT NULL UNIQUE,
  branch_id INT UNSIGNED NOT NULL,
  cashier_id INT UNSIGNED NOT NULL,
  customer_id INT UNSIGNED NULL,
  subtotal DECIMAL(12,2) NOT NULL,
  discount DECIMAL(12,2) NOT NULL DEFAULT 0,
  total DECIMAL(12,2) NOT NULL,
  amount_paid DECIMAL(12,2) NOT NULL,
  change_due DECIMAL(12,2) NOT NULL DEFAULT 0,
  payment_method ENUM('Cash','Credit') NOT NULL DEFAULT 'Cash',
  status ENUM('Completed','Voided') NOT NULL DEFAULT 'Completed',
  void_reason VARCHAR(255) NULL,
  voided_by INT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_transactions_branch FOREIGN KEY (branch_id) REFERENCES branches(id),
  CONSTRAINT fk_transactions_cashier FOREIGN KEY (cashier_id) REFERENCES users(id),
  CONSTRAINT fk_transactions_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
  CONSTRAINT fk_transactions_voider FOREIGN KEY (voided_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_transactions_branch_date (branch_id, created_at),
  INDEX idx_transactions_status (status)
) ENGINE=InnoDB;

CREATE TABLE transaction_details (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  transaction_id BIGINT UNSIGNED NOT NULL,
  part_id INT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  unit_price DECIMAL(12,2) NOT NULL,
  unit_cost DECIMAL(12,2) NOT NULL DEFAULT 0,
  line_total DECIMAL(12,2) NOT NULL,
  CONSTRAINT fk_details_transaction FOREIGN KEY (transaction_id) REFERENCES transactions(id),
  CONSTRAINT fk_details_part FOREIGN KEY (part_id) REFERENCES parts(id),
  INDEX idx_details_part (part_id)
) ENGINE=InnoDB;

CREATE TABLE credits (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  transaction_id BIGINT UNSIGNED NOT NULL UNIQUE,
  customer_id INT UNSIGNED NOT NULL,
  original_amount DECIMAL(12,2) NOT NULL,
  balance DECIMAL(12,2) NOT NULL,
  due_date DATE NOT NULL,
  status ENUM('Open','Partially Paid','Paid','Overdue') NOT NULL DEFAULT 'Open',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_credits_transaction FOREIGN KEY (transaction_id) REFERENCES transactions(id),
  CONSTRAINT fk_credits_customer FOREIGN KEY (customer_id) REFERENCES customers(id),
  INDEX idx_credits_due_status (due_date, status)
) ENGINE=InnoDB;

CREATE TABLE credit_payments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  credit_id BIGINT UNSIGNED NOT NULL,
  received_by INT UNSIGNED NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  notes VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_payments_credit FOREIGN KEY (credit_id) REFERENCES credits(id),
  CONSTRAINT fk_payments_user FOREIGN KEY (received_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE activity_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  branch_id INT UNSIGNED NULL,
  action VARCHAR(80) NOT NULL,
  entity_type VARCHAR(60) NULL,
  entity_id VARCHAR(60) NULL,
  details TEXT NULL,
  ip_address VARCHAR(45) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_logs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_logs_branch FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE SET NULL,
  INDEX idx_logs_branch_date (branch_id, created_at),
  INDEX idx_logs_user_date (user_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE password_resets (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_resets_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE chat_messages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  message VARCHAR(2000) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_chat_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_chat_created (created_at)
) ENGINE=InnoDB;

CREATE TABLE chat_read_receipts (
  user_id INT UNSIGNED NOT NULL PRIMARY KEY,
  last_read_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_chat_read_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO branches (id, name, code, address, phone) VALUES
(1, 'Dalig Main', 'DALIG', 'Dalig, Binangonan, Rizal', '0917-000-1001'),
(2, 'Binangonan East', 'BINEAST', 'Binangonan, Rizal', '0917-000-1002'),
(3, 'Angono Service Point', 'ANGONO', 'Angono, Rizal', '0917-000-1003');

INSERT INTO roles (id, role_key, name) VALUES
(1, 'super_admin', 'Super Admin'),
(2, 'admin', 'Admin'),
(3, 'cashier', 'Cashier'),
(4, 'mechanic', 'Mechanic');

INSERT INTO role_permissions (role_id,module_key,can_access)
SELECT r.id,m.module_key,
  CASE r.role_key
    WHEN 'super_admin' THEN 1
    WHEN 'admin' THEN m.module_key IN ('dashboard','inventory','transfers','pos','sales','customers','jobs','services','schedule','reports','users','activity','chat','help')
    WHEN 'cashier' THEN m.module_key IN ('dashboard','inventory','pos','sales','customers','chat','help')
    WHEN 'mechanic' THEN m.module_key IN ('dashboard','jobs','schedule','chat','help')
    ELSE 0
  END
FROM roles r
CROSS JOIN (
  SELECT 'dashboard' module_key UNION ALL SELECT 'inventory' UNION ALL SELECT 'transfers' UNION ALL
  SELECT 'pos' UNION ALL SELECT 'sales' UNION ALL SELECT 'customers' UNION ALL SELECT 'jobs' UNION ALL
  SELECT 'services' UNION ALL SELECT 'schedule' UNION ALL SELECT 'reports' UNION ALL SELECT 'users' UNION ALL
  SELECT 'branches' UNION ALL SELECT 'activity' UNION ALL SELECT 'chat' UNION ALL SELECT 'help' UNION ALL SELECT 'permissions'
) m;

-- Demo password for every account: password
INSERT INTO users (id, branch_id, role_id, name, email, password_hash) VALUES
(1, NULL, 1, 'HAM Owner', 'owner@ham.local', '$2y$10$1U1WJKkUsun.eZnInmkA7.uffvA5dIr4G0bFnu3xXWJ1kA0VM0fQa'),
(2, 1, 2, 'Dalig Manager', 'admin@ham.local', '$2y$10$1U1WJKkUsun.eZnInmkA7.uffvA5dIr4G0bFnu3xXWJ1kA0VM0fQa'),
(3, 1, 3, 'Dalig Cashier', 'cashier@ham.local', '$2y$10$1U1WJKkUsun.eZnInmkA7.uffvA5dIr4G0bFnu3xXWJ1kA0VM0fQa'),
(4, 1, 4, 'HAM Mechanic', 'mechanic@ham.local', '$2y$10$1U1WJKkUsun.eZnInmkA7.uffvA5dIr4G0bFnu3xXWJ1kA0VM0fQa'),
(5, 2, 2, 'East Manager', 'eastadmin@ham.local', '$2y$10$1U1WJKkUsun.eZnInmkA7.uffvA5dIr4G0bFnu3xXWJ1kA0VM0fQa'),
(6, 2, 3, 'East Cashier', 'eastcashier@ham.local', '$2y$10$1U1WJKkUsun.eZnInmkA7.uffvA5dIr4G0bFnu3xXWJ1kA0VM0fQa'),
(7, 2, 4, 'East Mechanic', 'eastmechanic@ham.local', '$2y$10$1U1WJKkUsun.eZnInmkA7.uffvA5dIr4G0bFnu3xXWJ1kA0VM0fQa');

INSERT INTO customers (id, name, phone, email, address) VALUES
(1, 'Juan Dela Cruz', '09171234567', 'juan@example.com', 'Dalig, Binangonan'),
(2, 'Maria Santos', '09181234567', 'maria@example.com', 'Pantok, Binangonan'),
(3, 'Pedro Reyes', '09201234567', NULL, 'Angono, Rizal');

INSERT INTO motorcycles (customer_id, plate_no, make, model, year) VALUES
(1, 'ABC-1234', 'Honda', 'Click 125i', 2022),
(2, 'XYZ-5678', 'Yamaha', 'Mio i125', 2021),
(3, 'NCD-9012', 'Suzuki', 'Raider 150', 2023);

INSERT INTO suppliers (id, name, contact_person, phone, email) VALUES
(1, 'Rizal Moto Supply', 'Alex Cruz', '02-8000-1000', 'sales@rizalmoto.local'),
(2, 'Eastline Parts Trading', 'Mia Santos', '02-8000-2000', 'orders@eastline.local');

INSERT INTO parts (id, sku, barcode, name, category, brand, image_path, supplier_id, unit_cost, selling_price, reorder_level) VALUES
(1, 'OIL-10W40', '480000000001', '10W-40 Engine Oil 1L', 'Lubricants', 'Motul', NULL, 1, 280, 380, 8),
(2, 'BRK-PAD-H01', '480000000002', 'Front Brake Pad - Honda', 'Brake', 'Elig', NULL, 1, 180, 280, 5),
(3, 'SPK-CR7', '480000000003', 'Spark Plug CR7HSA', 'Electrical', 'NGK', 'uploads/parts/8c14584192e6baec8eeda068465fcd18.jpg', 2, 75, 120, 10),
(4, 'AIR-FLT-C125', '480000000004', 'Air Filter - Click 125', 'Filters', 'Honda', NULL, 1, 160, 250, 5),
(5, 'CVT-BLT-MIO', '480000000005', 'CVT Drive Belt - Mio', 'Transmission', 'Bando', NULL, 2, 420, 620, 4),
(6, 'CHAIN-428-120', '480000000006', 'Drive Chain 428 x 120L', 'Transmission', 'DID', NULL, 2, 480, 700, 4),
(7, 'TIRE-9090-14', '480000000007', 'Scooter Tire 90/90-14', 'Tires', 'Corsa', NULL, 1, 1250, 1650, 3),
(8, 'TUBE-275-17', '480000000008', 'Inner Tube 2.75-17', 'Tires', 'IRC', NULL, 1, 150, 230, 5),
(9, 'BAT-12N5', '480000000009', 'Motorcycle Battery 12N5', 'Electrical', 'Motolite', NULL, 2, 680, 950, 3),
(10, 'CLT-PLT-150', '480000000010', 'Clutch Plate Set 150cc', 'Transmission', 'FCC', NULL, 2, 360, 550, 4),
(11, 'BRK-FLD-250', '480000000011', 'Brake Fluid DOT 4 250ml', 'Fluids', 'Prestone', NULL, 1, 95, 160, 6),
(12, 'LMP-H4-35', '480000000012', 'Headlight Bulb H4 35W', 'Electrical', 'Osram', NULL, 2, 110, 180, 5),
(13, 'MIR-UNIV-BLK', '480000000013', 'Universal Side Mirror Pair', 'Accessories', 'Racing Boy', NULL, 1, 240, 380, 4),
(14, 'LEVR-BRK-HND', '480000000014', 'Brake Lever - Honda', 'Controls', 'Honda', NULL, 1, 130, 220, 4),
(15, 'OIL-FLT-C125', '480000000015', 'Oil Filter - Click 125', 'Filters', 'Honda', NULL, 1, 85, 140, 6),
(16, 'COOL-500', '480000000016', 'Radiator Coolant 500ml', 'Fluids', 'Prestone', NULL, 2, 120, 190, 5),
(17, 'FUSE-10A-5', '480000000017', 'Blade Fuse 10A (5pcs)', 'Electrical', 'Universal', NULL, 2, 35, 70, 8),
(18, 'GRIP-RUB-BLK', '480000000018', 'Rubber Handle Grip Pair', 'Accessories', 'Universal', NULL, 1, 90, 150, 5),
(19, 'SPRO-14T-428', '480000000019', 'Front Sprocket 14T 428', 'Transmission', 'JVT', NULL, 2, 170, 270, 4),
(20, 'PAD-REAR-MIO', '480000000020', 'Rear Brake Shoe - Mio', 'Brake', 'Elig', NULL, 1, 155, 250, 5),
(21, 'OIL-10W40-4T', '480000000021', '4T Motorcycle Oil 800ml', 'Lubricants', 'Shell', NULL, 1, 190, 280, 8),
(22, 'CABLE-THR-UNI', '480000000022', 'Universal Throttle Cable', 'Controls', 'Universal', NULL, 2, 110, 190, 4),
(23, 'PSTN-150', '480000000023', 'Piston and Connecting Rod Assembly 150cc', 'Engine', 'Universal', 'uploads/parts/9bc18ddf43114839ac1032841d7236e2.jpg', 2, 520, 780, 3),
(24, 'BRK-DISC-UNI', '480000000024', 'Universal Motorcycle Brake Disc', 'Brake', 'Universal', 'uploads/parts/daa1d30c04959e4a9b7ef44b94171d93.jpg', 1, 850, 1250, 3);

INSERT INTO branch_inventory (branch_id, part_id, quantity)
SELECT b.id, p.id, CASE WHEN p.id IN (3,17) THEN 3 WHEN p.id = 7 THEN 2 ELSE 12 END
FROM branches b CROSS JOIN parts p;

INSERT INTO inventory_batches (branch_id, part_id, quantity_remaining, unit_cost, received_at)
SELECT branch_id, part_id, quantity, (SELECT unit_cost FROM parts WHERE id = part_id), NOW() - INTERVAL 10 DAY
FROM branch_inventory WHERE quantity > 0;

INSERT INTO services (branch_id, name, description, price, estimated_minutes, warranty_days)
VALUES
(1, 'Basic Tune-up', 'General inspection and tune-up', 450, 60, 7),
(1, 'Engine Oil Change', 'Drain and replace engine oil', 150, 30, 0),
(1, 'Brake Service', 'Inspect, clean and adjust brakes', 250, 45, 7),
(1, 'CVT Cleaning', 'Clean and inspect CVT assembly', 500, 60, 7),
(1, 'Tire Replacement Labor', 'Remove and install one tire', 250, 45, 0),
(2, 'Basic Tune-up', 'General inspection and tune-up', 450, 60, 7),
(2, 'Engine Oil Change', 'Drain and replace engine oil', 150, 30, 0),
(2, 'Brake Service', 'Inspect, clean and adjust brakes', 250, 45, 7);
