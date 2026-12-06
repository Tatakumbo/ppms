-- Pharmacy Prescription Management System (PPMS)
-- Database Schema + Demo Data
-- My demo login are in the code below, find it if you can and want to test the system.

CREATE DATABASE IF NOT EXISTS phar_db;
USE phar_db;

-- ---------------------------------------------------------
-- USERS (Pharmacist / Admin / Super Admin)
-- ---------------------------------------------------------
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('super_admin', 'admin', 'pharmacist') NOT NULL DEFAULT 'pharmacist',
    status ENUM('active', 'disabled') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------
-- PATIENTS
-- ---------------------------------------------------------
CREATE TABLE patients (
    patient_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    date_of_birth DATE,
    gender ENUM('male', 'female', 'other'),
    phone VARCHAR(20),
    address VARCHAR(255),
    allergies_notes TEXT,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE SET NULL
);

-- ---------------------------------------------------------
-- MEDICINES (Catalogue)
-- ---------------------------------------------------------
CREATE TABLE medicines (
    medicine_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    formulation VARCHAR(50),      -- e.g. tablet, syrup, injection
    strength VARCHAR(50),         -- e.g. 500mg
    unit VARCHAR(20),             -- e.g. tablet, ml, sachet
    category VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------
-- INVENTORY (current stock per medicine)
-- ---------------------------------------------------------
CREATE TABLE inventory (
    inventory_id INT AUTO_INCREMENT PRIMARY KEY,
    medicine_id INT NOT NULL,
    batch_number VARCHAR(50),
    quantity_on_hand INT NOT NULL DEFAULT 0,
    low_stock_threshold INT NOT NULL DEFAULT 10,
    expiry_date DATE,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (medicine_id) REFERENCES medicines(medicine_id) ON DELETE CASCADE
);

-- ---------------------------------------------------------
-- STOCK MOVEMENTS (audit trail for inventory changes)
-- ---------------------------------------------------------
CREATE TABLE stock_movements (
    movement_id INT AUTO_INCREMENT PRIMARY KEY,
    inventory_id INT NOT NULL,
    movement_type ENUM('receipt', 'adjustment', 'dispense') NOT NULL,
    quantity_change INT NOT NULL,   -- positive for receipt, negative for dispense
    reason VARCHAR(255),
    performed_by INT,
    performed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (inventory_id) REFERENCES inventory(inventory_id) ON DELETE CASCADE,
    FOREIGN KEY (performed_by) REFERENCES users(user_id) ON DELETE SET NULL
);

-- ---------------------------------------------------------
-- PRESCRIPTIONS
-- ---------------------------------------------------------
CREATE TABLE prescriptions (
    prescription_id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    prescriber_name VARCHAR(100),          -- name of prescribing doctor (external)
    prescription_date DATE NOT NULL,
    status ENUM('pending', 'partially_dispensed', 'dispensed', 'cancelled') NOT NULL DEFAULT 'pending',
    notes TEXT,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(patient_id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE SET NULL
);

-- ---------------------------------------------------------
-- PRESCRIPTION ITEMS (medicines within a prescription)
-- ---------------------------------------------------------
CREATE TABLE prescription_items (
    item_id INT AUTO_INCREMENT PRIMARY KEY,
    prescription_id INT NOT NULL,
    medicine_id INT NOT NULL,
    dosage_instructions VARCHAR(255) NOT NULL,  -- e.g. "1 tablet twice daily for 5 days"
    quantity_prescribed INT NOT NULL,
    quantity_dispensed INT NOT NULL DEFAULT 0,
    FOREIGN KEY (prescription_id) REFERENCES prescriptions(prescription_id) ON DELETE CASCADE,
    FOREIGN KEY (medicine_id) REFERENCES medicines(medicine_id) ON DELETE CASCADE
);

-- ---------------------------------------------------------
-- DISPENSING TRANSACTIONS
-- ---------------------------------------------------------
CREATE TABLE dispensing (
    dispense_id INT AUTO_INCREMENT PRIMARY KEY,
    prescription_item_id INT NOT NULL,
    quantity_dispensed INT NOT NULL,
    dispensed_by INT,
    dispensed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (prescription_item_id) REFERENCES prescription_items(item_id) ON DELETE CASCADE,
    FOREIGN KEY (dispensed_by) REFERENCES users(user_id) ON DELETE SET NULL
);

-- ---------------------------------------------------------
-- AUDIT LOG (general user action trail)
-- ---------------------------------------------------------
CREATE TABLE audit_log (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(255) NOT NULL,
    details TEXT,
    performed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
);


-- =========================================================
-- DEMO DATA
-- Passwords are bcrypt-hashed with PHP's password_hash() and are all
-- verifiable with password_verify(). Change every one of these after
-- first login on a real deployment.
-- =========================================================

-- ---------------------------------------------------------
-- Users (5): 1 super admin, 1 admin, 3 pharmacists (one disabled)
-- ---------------------------------------------------------
INSERT INTO users (user_id, full_name, username, password, role, status, created_at) VALUES
(1, 'System Administrator', 'admin',       '$2y$10$KeBFoE/PzZjUXxEvj6YTo.1UWcetEEkIiMToQvDa1iutr2IYEqC.S', 'admin',       'active',   DATE_SUB(NOW(), INTERVAL 90 DAY)),
-- password: super123
(2, 'Adaobi Chukwu',       'superadmin',  '$2b$12$iE6SH0LQK59xBbrTivqKredGNkpJaFCl482XrGDwpliixG2vwCZaS', 'super_admin', 'active',   DATE_SUB(NOW(), INTERVAL 90 DAY)),
-- password: pharm123 (used for all three pharmacist accounts below)
(3, 'Moshood Yusuf',        'yusuf',     '$2b$12$L0lXueC3CUsDijisjE1zOOWCP/sR00GzGwNSPXieoXaY4ODFYIJ26', 'pharmacist',  'active',   DATE_SUB(NOW(), INTERVAL 60 DAY)),
(4, 'Lekan Ope',        'ope',      '$2b$12$L0lXueC3CUsDijisjE1zOOWCP/sR00GzGwNSPXieoXaY4ODFYIJ26', 'pharmacist',  'active',   DATE_SUB(NOW(), INTERVAL 45 DAY)),
(5, 'David Micheal',     'Micheal',  '$2b$12$L0lXueC3CUsDijisjE1zOOWCP/sR00GzGwNSPXieoXaY4ODFYIJ26', 'pharmacist',  'disabled', DATE_SUB(NOW(), INTERVAL 30 DAY));
-- NOTE: all demo passwords for other devs viewing my source code to look thorugh the website.
--   admin       / admin123
--   superadmin  / super123
--   jtanaka, ssingh, dkoranteng / pharm123


--Patients (10)

INSERT INTO patients (patient_id, full_name, date_of_birth, gender, phone, address, allergies_notes, created_by, created_at) VALUES
(1,  'Ade Bello',        '1985-03-14', 'male',   '0803 555 0142', '14 Allen Avenue, Ikeja, Lagos',        'Penicillin - causes rash',        3, DATE_SUB(NOW(), INTERVAL 28 DAY)),
(2,  'Chinwe Okafor',    '1990-07-22', 'female', '0805 555 0298', '22 Adeola Odeku St, Victoria Island, Lagos', NULL,                        4, DATE_SUB(NOW(), INTERVAL 26 DAY)),
(3,  'Ibrahim Musa',     '1978-11-02', 'male',   '0810 555 0167', '5 Ahmadu Bello Way, Kano',              'Sulfa drugs',                     3, DATE_SUB(NOW(), INTERVAL 24 DAY)),
(4,  'Grace Adeyemi',    '1995-01-30', 'female', '0703 555 0341', '10 Opebi Road, Ikeja, Lagos',           NULL,                              4, DATE_SUB(NOW(), INTERVAL 20 DAY)),
(5,  'Tunde Bakare',     '1966-05-18', 'male',   '0802 555 0456', '3 Ring Road, Ibadan',                   'No known allergies',              3, DATE_SUB(NOW(), INTERVAL 18 DAY)),
(6,  'Amaka Nwosu',      '2001-09-09', 'female', '0906 555 0512', '18 Marina Street, Lagos Island, Lagos', 'Ibuprofen - stomach upset',        4, DATE_SUB(NOW(), INTERVAL 15 DAY)),
(7,  'Emeka Obi',        '1988-12-25', 'male',   '0813 555 0621', '7 Aba Road, Port Harcourt',             NULL,                              3, DATE_SUB(NOW(), INTERVAL 12 DAY)),
(8,  'Fatima Sule',      '1992-04-11', 'female', '0708 555 0733', '2 Zaria Road, Kaduna',                  NULL,                              4, DATE_SUB(NOW(), INTERVAL 9 DAY)),
(9,  'Ngozi Eze',        '1975-08-07', 'female', '0816 555 0845', '9 Aggrey Road, Port Harcourt',          'Latex sensitivity',               3, DATE_SUB(NOW(), INTERVAL 6 DAY)),
(10, 'Segun Afolabi',    '2010-02-19', 'male',   '0901 555 0958', '12 Bodija Estate, Ibadan',              NULL,                              4, DATE_SUB(NOW(), INTERVAL 2 DAY));

--Medicines (12)
INSERT INTO medicines (medicine_id, name, formulation, strength, unit, category) VALUES
(1,  'Paracetamol',                   'Tablet',    '500mg',      'tablet', 'Analgesic'),
(2,  'Amoxicillin',                   'Capsule',   '500mg',      'capsule','Antibiotic'),
(3,  'Artemether/Lumefantrine',       'Tablet',    '20/120mg',   'tablet', 'Antimalarial'),
(4,  'Metformin',                     'Tablet',    '500mg',      'tablet', 'Antidiabetic'),
(5,  'Amlodipine',                    'Tablet',    '5mg',        'tablet', 'Antihypertensive'),
(6,  'Omeprazole',                    'Capsule',   '20mg',       'capsule','Gastrointestinal'),
(7,  'Cetirizine',                    'Tablet',    '10mg',       'tablet', 'Antihistamine'),
(8,  'Ibuprofen',                     'Tablet',    '400mg',      'tablet', 'Analgesic'),
(9,  'Ciprofloxacin',                 'Tablet',    '500mg',      'tablet', 'Antibiotic'),
(10, 'Salbutamol Inhaler',            'Inhaler',   '100mcg/dose','inhaler','Respiratory'),
(11, 'Vitamin C',                     'Tablet',    '1000mg',     'tablet', 'Supplement'),
(12, 'Oral Rehydration Salts (ORS)',  'Sachet',    'Standard',   'sachet', 'Rehydration');

-- ---------------------------------------------------------
-- Inventory (14 batches across the 12 medicines)
-- Quantities below are CURRENT stock, i.e. after the dispense/adjustment
-- movements recorded further down. Expiry dates are relative to today so
-- the dashboard's low-stock / expiring-soon alerts always demo correctly.
-- ---------------------------------------------------------
INSERT INTO inventory (inventory_id, medicine_id, batch_number, quantity_on_hand, low_stock_threshold, expiry_date) VALUES
(1,  1,  'PCM-2401', 850, 100, DATE_ADD(CURDATE(), INTERVAL 400 DAY)),
(2,  1,  'PCM-2402', 40,  100, DATE_ADD(CURDATE(), INTERVAL 20  DAY)),  -- low stock + expiring soon
(3,  2,  'AMX-1187', 220, 50,  DATE_ADD(CURDATE(), INTERVAL 300 DAY)),
(4,  3,  'ALU-0552', 15,  30,  DATE_ADD(CURDATE(), INTERVAL 45  DAY)),  -- low stock + expiring soon
(5,  4,  'MET-3321', 500, 80,  DATE_ADD(CURDATE(), INTERVAL 500 DAY)),
(6,  5,  'AML-2209', 55,  60,  DATE_ADD(CURDATE(), INTERVAL 365 DAY)),  -- low stock
(7,  6,  'OMP-4410', 180, 40,  DATE_ADD(CURDATE(), INTERVAL 250 DAY)),
(8,  7,  'CTZ-7765', 300, 50,  DATE_ADD(CURDATE(), INTERVAL 600 DAY)),
(9,  8,  'IBU-9081', 8,   100, DATE_ADD(CURDATE(), INTERVAL 180 DAY)),  -- low stock (damaged batch, see adjustment)
(10, 9,  'CIP-3345', 90,  40,  DATE_ADD(CURDATE(), INTERVAL 50  DAY)),  -- expiring soon
(11, 10, 'SAL-1123', 25,  20,  DATE_ADD(CURDATE(), INTERVAL 280 DAY)),
(12, 11, 'VTC-6654', 400, 60,  DATE_ADD(CURDATE(), INTERVAL 700 DAY)),
(13, 12, 'ORS-2290', 12,  50,  DATE_ADD(CURDATE(), INTERVAL 10  DAY)),  -- low stock + expiring very soon
(14, 2,  'AMX-1245', 5,   50,  DATE_ADD(CURDATE(), INTERVAL 90  DAY)); -- low stock (bulk transfer, see adjustment)

--Stock movements: initial receipts for every batch, plus the
--adjustments/dispenses that bring a few batches down to their
--current low-stock quantities above.

INSERT INTO stock_movements (inventory_id, movement_type, quantity_change, reason, performed_by, performed_at) VALUES
(1,  'receipt', 870, 'Initial stock receipt', 1, DATE_SUB(NOW(), INTERVAL 35 DAY)),
(2,  'receipt', 40,  'Initial stock receipt', 3, DATE_SUB(NOW(), INTERVAL 30 DAY)),
(3,  'receipt', 241, 'Initial stock receipt', 1, DATE_SUB(NOW(), INTERVAL 32 DAY)),
(4,  'receipt', 27,  'Initial stock receipt', 3, DATE_SUB(NOW(), INTERVAL 28 DAY)),
(5,  'receipt', 500, 'Initial stock receipt', 1, DATE_SUB(NOW(), INTERVAL 33 DAY)),
(6,  'receipt', 55,  'Initial stock receipt', 4, DATE_SUB(NOW(), INTERVAL 29 DAY)),
(7,  'receipt', 180, 'Initial stock receipt', 1, DATE_SUB(NOW(), INTERVAL 31 DAY)),
(8,  'receipt', 310, 'Initial stock receipt', 4, DATE_SUB(NOW(), INTERVAL 27 DAY)),
(9,  'receipt', 108, 'Initial stock receipt', 1, DATE_SUB(NOW(), INTERVAL 34 DAY)),
(10, 'receipt', 104, 'Initial stock receipt', 3, DATE_SUB(NOW(), INTERVAL 26 DAY)),
(11, 'receipt', 25,  'Initial stock receipt', 4, DATE_SUB(NOW(), INTERVAL 24 DAY)),
(12, 'receipt', 400, 'Initial stock receipt', 1, DATE_SUB(NOW(), INTERVAL 22 DAY)),
(13, 'receipt', 16,  'Initial stock receipt', 3, DATE_SUB(NOW(), INTERVAL 20 DAY)),
(14, 'receipt', 105, 'Initial stock receipt', 4, DATE_SUB(NOW(), INTERVAL 18 DAY)),
-- Write-off / transfer adjustments that explain today's low stock
(9,  'adjustment', -100, 'Water damage during storage - batch written off', 2, DATE_SUB(NOW(), INTERVAL 15 DAY)),
(14, 'adjustment', -100, 'Bulk transfer to overflow clinic annex',          1, DATE_SUB(NOW(), INTERVAL 10 DAY)),
-- Dispense deductions (mirrors the dispensing transactions below)
(1,  'dispense', -20, 'Dispensed for prescription #1', 3, DATE_SUB(NOW(), INTERVAL 9 DAY)),
(3,  'dispense', -21, 'Dispensed for prescription #2', 4, DATE_SUB(NOW(), INTERVAL 8 DAY)),
(4,  'dispense', -12, 'Dispensed for prescription #3', 3, DATE_SUB(NOW(), INTERVAL 6 DAY)),
(8,  'dispense', -10, 'Dispensed for prescription #5', 4, DATE_SUB(NOW(), INTERVAL 4 DAY)),
(10, 'dispense', -14, 'Dispensed for prescription #7', 3, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(13, 'dispense', -4,  'Dispensed for prescription #9', 4, DATE_SUB(NOW(), INTERVAL 1 DAY));


INSERT INTO prescriptions (prescription_id, patient_id, prescriber_name, prescription_date, status, notes, created_by, created_at) VALUES
(1,  1,  'Dr. Adaeze Nwankwo', DATE_SUB(CURDATE(), INTERVAL 10 DAY), 'dispensed',            NULL,                                              3, DATE_SUB(NOW(), INTERVAL 10 DAY)),
(2,  2,  'Dr. Femi Alabi',     DATE_SUB(CURDATE(), INTERVAL 8  DAY), 'dispensed',            NULL,                                              4, DATE_SUB(NOW(), INTERVAL 8  DAY)),
(3,  3,  'Dr. Ngozi Uche',     DATE_SUB(CURDATE(), INTERVAL 6  DAY), 'partially_dispensed',  'Patient to return for remaining doses',           3, DATE_SUB(NOW(), INTERVAL 6  DAY)),
(4,  4,  'Dr. Adaeze Nwankwo', DATE_SUB(CURDATE(), INTERVAL 5  DAY), 'pending',              NULL,                                              4, DATE_SUB(NOW(), INTERVAL 5  DAY)),
(5,  5,  'Dr. Bello Hassan',   DATE_SUB(CURDATE(), INTERVAL 4  DAY), 'dispensed',            NULL,                                              3, DATE_SUB(NOW(), INTERVAL 4  DAY)),
(6,  6,  'Dr. Femi Alabi',     DATE_SUB(CURDATE(), INTERVAL 3  DAY), 'cancelled',            'Patient reported ibuprofen allergy - cancelled',  4, DATE_SUB(NOW(), INTERVAL 3  DAY)),
(7,  7,  'Dr. Ngozi Uche',     DATE_SUB(CURDATE(), INTERVAL 2  DAY), 'dispensed',            NULL,                                              3, DATE_SUB(NOW(), INTERVAL 2  DAY)),
(8,  8,  'Dr. Adaeze Nwankwo', DATE_SUB(CURDATE(), INTERVAL 2  DAY), 'pending',              NULL,                                              4, DATE_SUB(NOW(), INTERVAL 2  DAY)),
(9,  9,  'Dr. Bello Hassan',   DATE_SUB(CURDATE(), INTERVAL 1  DAY), 'partially_dispensed',  'Remainder to be collected once restocked',        3, DATE_SUB(NOW(), INTERVAL 1  DAY)),
(10, 10, 'Dr. Femi Alabi',     CURDATE(),                            'pending',              NULL,                                              4, NOW());


INSERT INTO prescription_items (item_id, prescription_id, medicine_id, dosage_instructions, quantity_prescribed, quantity_dispensed) VALUES
(1,  1,  1,  '1 tablet 3 times daily for 5 days',        20, 20),
(2,  2,  2,  '1 capsule 3 times daily for 7 days',       21, 21),
(3,  3,  3,  '2 tablets twice daily for 3 days',         24, 12),
(4,  4,  4,  '1 tablet twice daily',                     60, 0),
(5,  4,  5,  '1 tablet once daily in the morning',       30, 0),
(6,  5,  7,  '1 tablet once daily for 10 days',          10, 10),
(7,  6,  8,  '1 tablet 3 times daily for 5 days (cancelled)', 20, 0),
(8,  7,  9,  '1 tablet twice daily for 7 days',          14, 14),
(9,  8,  10, '2 puffs as needed for wheezing',            1, 0),
(10, 8,  11, '1 tablet once daily for 30 days',          30, 0),
(11, 9,  12, '1 sachet after every loose stool',         10, 4),
(12, 10, 1,  '1 tablet twice daily for 5 days',          10, 0),
(13, 10, 6,  '1 capsule once daily before breakfast',    14, 0);


INSERT INTO dispensing (dispense_id, prescription_item_id, quantity_dispensed, dispensed_by, dispensed_at) VALUES
(1, 1,  20, 3, DATE_SUB(NOW(), INTERVAL 9 DAY)),
(2, 2,  21, 4, DATE_SUB(NOW(), INTERVAL 8 DAY)),
(3, 3,  12, 3, DATE_SUB(NOW(), INTERVAL 6 DAY)),
(4, 6,  10, 4, DATE_SUB(NOW(), INTERVAL 4 DAY)),
(5, 8,  14, 3, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(6, 11, 4,  4, DATE_SUB(NOW(), INTERVAL 1 DAY));


INSERT INTO audit_log (user_id, action, details, performed_at) VALUES
(1, 'login',            'User logged in',                                          DATE_SUB(NOW(), INTERVAL 35 DAY)),
(1, 'stock_received',   'Medicine ID: 1, Qty: 870',                                DATE_SUB(NOW(), INTERVAL 35 DAY)),
(1, 'stock_received',   'Medicine ID: 8, Qty: 108',                                DATE_SUB(NOW(), INTERVAL 34 DAY)),
(3, 'login',             'User logged in',                                         DATE_SUB(NOW(), INTERVAL 30 DAY)),
(3, 'stock_received',   'Medicine ID: 1, Qty: 40',                                 DATE_SUB(NOW(), INTERVAL 30 DAY)),
(2, 'user_created',     'New user: dkoranteng (pharmacist)',                       DATE_SUB(NOW(), INTERVAL 30 DAY)),
(2, 'stock_adjusted',   'Inventory ID: 9, Change: -100, Reason: Water damage during storage - batch written off', DATE_SUB(NOW(), INTERVAL 15 DAY)),
(1, 'stock_adjusted',   'Inventory ID: 14, Change: -100, Reason: Bulk transfer to overflow clinic annex',         DATE_SUB(NOW(), INTERVAL 10 DAY)),
(3, 'login',             'User logged in',                                         DATE_SUB(NOW(), INTERVAL 10 DAY)),
(3, 'medicine_dispensed','Prescription item ID: 1, Qty: 20',                       DATE_SUB(NOW(), INTERVAL 9 DAY)),
(4, 'login',             'User logged in',                                         DATE_SUB(NOW(), INTERVAL 8 DAY)),
(4, 'medicine_dispensed','Prescription item ID: 2, Qty: 21',                       DATE_SUB(NOW(), INTERVAL 8 DAY)),
(3, 'medicine_dispensed','Prescription item ID: 3, Qty: 12',                       DATE_SUB(NOW(), INTERVAL 6 DAY)),
(4, 'medicine_dispensed','Prescription item ID: 6, Qty: 10',                       DATE_SUB(NOW(), INTERVAL 4 DAY)),
(4, 'user_disabled',    'Toggled status for user ID: 5',                           DATE_SUB(NOW(), INTERVAL 3 DAY)),
(3, 'medicine_dispensed','Prescription item ID: 8, Qty: 14',                       DATE_SUB(NOW(), INTERVAL 2 DAY)),
(4, 'medicine_dispensed','Prescription item ID: 11, Qty: 4',                       DATE_SUB(NOW(), INTERVAL 1 DAY)),
(2, 'login',             'User logged in',                                         DATE_SUB(NOW(), INTERVAL 1 DAY));
