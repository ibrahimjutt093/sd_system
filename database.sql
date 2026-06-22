-- ============================================================
-- Sales & Distribution Management System - Database Schema
-- ============================================================

CREATE DATABASE IF NOT EXISTS sd_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sd_management;

-- 1. USERS
CREATE TABLE IF NOT EXISTS users (
    user_id     INT AUTO_INCREMENT PRIMARY KEY,
    username    VARCHAR(50) UNIQUE NOT NULL,
    email       VARCHAR(120) UNIQUE NOT NULL,
    password    VARCHAR(255) NOT NULL,
    full_name   VARCHAR(100) NOT NULL,
    role        ENUM('Admin', 'Manager', 'Assistant Manager') DEFAULT 'Assistant Manager',
    status      ENUM('Active','Inactive') DEFAULT 'Active',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. CUSTOMERS
CREATE TABLE IF NOT EXISTS customers (
    customer_id     INT AUTO_INCREMENT PRIMARY KEY,
    customer_code   VARCHAR(20) UNIQUE NOT NULL,
    company_name    VARCHAR(150) NOT NULL,
    contact_person  VARCHAR(100),
    email           VARCHAR(120),
    phone           VARCHAR(30),
    address         TEXT,
    city            VARCHAR(80),
    state           VARCHAR(80),
    country         VARCHAR(80) DEFAULT 'USA',
    postal_code     VARCHAR(20),
    credit_limit    DECIMAL(15,2) DEFAULT 0.00,
    status          ENUM('Active','Inactive') DEFAULT 'Active',
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 3. PRODUCTS
CREATE TABLE IF NOT EXISTS products (
    product_id      INT AUTO_INCREMENT PRIMARY KEY,
    product_code    VARCHAR(30) UNIQUE NOT NULL,
    product_name    VARCHAR(200) NOT NULL,
    description     TEXT,
    category        VARCHAR(100),
    unit_price      DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    cost_price      DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    stock_qty       DECIMAL(15,3) NOT NULL DEFAULT 0.000,
    unit_of_measure VARCHAR(20) DEFAULT 'EA',
    tax_rate        DECIMAL(5,2) DEFAULT 0.00,
    image_path      VARCHAR(255) NULL,
    status          ENUM('Active','Inactive','Discontinued') DEFAULT 'Active',
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 4. SALES ORDERS
CREATE TABLE IF NOT EXISTS sales_orders (
    order_id        INT AUTO_INCREMENT PRIMARY KEY,
    order_number    VARCHAR(30) UNIQUE NOT NULL,
    customer_id     INT NOT NULL,
    order_date      DATE NOT NULL,
    delivery_date   DATE,
    shipping_address TEXT,
    subtotal        DECIMAL(15,2) DEFAULT 0.00,
    tax_amount      DECIMAL(15,2) DEFAULT 0.00,
    discount_amount DECIMAL(15,2) DEFAULT 0.00,
    total_amount    DECIMAL(15,2) DEFAULT 0.00,
    status          ENUM('Draft','Confirmed','Processing','Shipped','Delivered','Cancelled') DEFAULT 'Draft',
    notes           TEXT,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(customer_id) ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 5. ORDER ITEMS
CREATE TABLE IF NOT EXISTS order_items (
    item_id         INT AUTO_INCREMENT PRIMARY KEY,
    order_id        INT NOT NULL,
    product_id      INT NOT NULL,
    quantity        DECIMAL(15,3) NOT NULL,
    unit_price      DECIMAL(15,2) NOT NULL,
    tax_rate        DECIMAL(5,2) DEFAULT 0.00,
    tax_amount      DECIMAL(15,2) DEFAULT 0.00,
    discount_pct    DECIMAL(5,2) DEFAULT 0.00,
    line_total      DECIMAL(15,2) NOT NULL,
    FOREIGN KEY (order_id)   REFERENCES sales_orders(order_id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 6. DELIVERIES
CREATE TABLE IF NOT EXISTS deliveries (
    delivery_id         INT AUTO_INCREMENT PRIMARY KEY,
    delivery_number     VARCHAR(30) UNIQUE NOT NULL,
    order_id            INT NOT NULL,
    delivery_date       DATE,
    carrier             VARCHAR(100),
    tracking_number     VARCHAR(100),
    shipping_address    TEXT,
    status              ENUM('Pending','Packed','Shipped','In Transit','Delivered','Failed') DEFAULT 'Pending',
    notes               TEXT,
    created_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES sales_orders(order_id) ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 7. INVOICES
CREATE TABLE IF NOT EXISTS invoices (
    invoice_id      INT AUTO_INCREMENT PRIMARY KEY,
    invoice_number  VARCHAR(30) UNIQUE NOT NULL,
    order_id        INT NOT NULL,
    customer_id     INT NOT NULL,
    invoice_date    DATE NOT NULL,
    due_date        DATE,
    subtotal        DECIMAL(15,2) DEFAULT 0.00,
    tax_amount      DECIMAL(15,2) DEFAULT 0.00,
    discount_amount DECIMAL(15,2) DEFAULT 0.00,
    total_amount    DECIMAL(15,2) DEFAULT 0.00,
    paid_amount     DECIMAL(15,2) DEFAULT 0.00,
    payment_status  ENUM('Unpaid','Partial','Paid','Overdue') DEFAULT 'Unpaid',
    invoice_type    ENUM('Invoice','Credit Note','Debit Note') DEFAULT 'Invoice',
    notes           TEXT,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id)    REFERENCES sales_orders(order_id) ON UPDATE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES customers(customer_id) ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 8. PAYMENTS
CREATE TABLE IF NOT EXISTS payments (
    payment_id      INT AUTO_INCREMENT PRIMARY KEY,
    payment_code    VARCHAR(30) UNIQUE NOT NULL,
    payment_date    DATE NOT NULL,
    customer_id     INT NOT NULL,
    amount          DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    payment_method  ENUM('Cash', 'Bank Transfer', 'Credit Card', 'Check', 'Other') DEFAULT 'Bank Transfer',
    notes           TEXT,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(customer_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 9. INQUIRIES
CREATE TABLE IF NOT EXISTS inquiries (
    inquiry_id     INT AUTO_INCREMENT PRIMARY KEY,
    inquiry_code   VARCHAR(30) UNIQUE NOT NULL,
    inquiry_date   DATE NOT NULL,
    customer_id    INT NULL,
    customer_name  VARCHAR(150),
    subject        VARCHAR(200) NOT NULL,
    message        TEXT,
    status         ENUM('New', 'In Progress', 'Resolved', 'Closed') DEFAULT 'New',
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(customer_id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 10. RETURNS & COMPLAINTS
CREATE TABLE IF NOT EXISTS returns_complaints (
    case_id           INT AUTO_INCREMENT PRIMARY KEY,
    case_number       VARCHAR(30) UNIQUE NOT NULL,
    order_id          INT NOT NULL,
    customer_id       INT NOT NULL,
    case_date         DATE NOT NULL,
    case_type         ENUM('Return','Complaint','Refusal') NOT NULL,
    reason            VARCHAR(255),
    status            ENUM('Open','Under Review','Resolved','Closed') DEFAULT 'Open',
    action_taken      ENUM('Refund','Replacement','Repair','None','Credit Note') DEFAULT 'None',
    notes             TEXT,
    created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id)    REFERENCES sales_orders(order_id) ON UPDATE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES customers(customer_id) ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 11. RETURN ITEMS
CREATE TABLE IF NOT EXISTS return_items (
    return_line_id    INT AUTO_INCREMENT PRIMARY KEY,
    case_id           INT NOT NULL,
    order_item_id     INT NOT NULL,
    product_id        INT NOT NULL,
    quantity_returned DECIMAL(15,3) NOT NULL,
    condition_notes   VARCHAR(255),
    FOREIGN KEY (case_id)       REFERENCES returns_complaints(case_id) ON DELETE CASCADE,
    FOREIGN KEY (order_item_id) REFERENCES order_items(item_id),
    FOREIGN KEY (product_id)    REFERENCES products(product_id)
) ENGINE=InnoDB;

-- ============================================================
-- SAMPLE DATA
-- ============================================================

INSERT IGNORE INTO users (username, email, password, full_name, role) VALUES
('admin', 'admin@example.com', '$2y$10$tZkS0.Y/Z/Xy/dD5mB.cM..l7h2hP8FwQp/G4E9vGkR4B3R1D6RkC', 'System Admin', 'Admin'),
('manager', 'manager@example.com', '$2y$10$tZkS0.Y/Z/Xy/dD5mB.cM..l7h2hP8FwQp/G4E9vGkR4B3R1D6RkC', 'Branch Manager', 'Manager'),
('assistant', 'assistant@example.com', '$2y$10$tZkS0.Y/Z/Xy/dD5mB.cM..l7h2hP8FwQp/G4E9vGkR4B3R1D6RkC', 'Assistant Manager', 'Assistant Manager');

INSERT IGNORE INTO customers (customer_code, company_name, contact_person, email, phone, address, city, state, country, postal_code, credit_limit) VALUES
('CUST-001', 'Acme Corporation',       'John Smith',   'john@acme.com',        '+1-555-0101', '100 Main St',       'New York',    'NY', 'USA', '10001', 50000.00),
('CUST-002', 'TechWorld Inc',          'Sarah Johnson','sarah@techworld.com',   '+1-555-0102', '200 Tech Ave',      'San Francisco','CA','USA', '94102', 75000.00),
('CUST-003', 'Global Supplies Ltd',    'Mike Brown',   'mike@globalsupplies.com','+1-555-0103','300 Supply Rd',    'Chicago',     'IL', 'USA', '60601', 30000.00),
('CUST-004', 'Bright Future Co',       'Emma Davis',   'emma@brightfuture.com', '+1-555-0104', '400 Future Blvd',   'Houston',     'TX', 'USA', '77001', 20000.00),
('CUST-005', 'Pacific Traders',        'David Lee',    'david@pacifictraders.com','+1-555-0105','500 Pacific Way',  'Seattle',     'WA', 'USA', '98101', 60000.00),
('CUST-101', 'Alpha Industries', 'Alice Doe', 'alice@alpha.com', '111-222-3333', '123 Alpha St', 'New York', 'NY', 'USA', '10001', 50000.00),
('CUST-102', 'Beta Solutions', 'Bob Smith', 'bob@beta.com', '222-333-4444', '456 Beta Ave', 'Los Angeles', 'CA', 'USA', '90001', 75000.00),
('CUST-103', 'Gamma Corp', 'Charlie Brown', 'charlie@gamma.com', '333-444-5555', '789 Gamma Rd', 'Chicago', 'IL', 'USA', '60601', 30000.00),
('CUST-104', 'Delta Logistics', 'Diana Prince', 'diana@delta.com', '444-555-6666', '321 Delta Blvd', 'Houston', 'TX', 'USA', '77001', 25000.00),
('CUST-105', 'Epsilon Tech', 'Ethan Hunt', 'ethan@epsilon.com', '555-666-7777', '654 Epsilon Dr', 'Seattle', 'WA', 'USA', '98101', 100000.00);

INSERT IGNORE INTO products (product_code, product_name, description, category, unit_price, stock_qty, unit_of_measure, tax_rate) VALUES
('PROD-001', 'Industrial Pump A100',   'Heavy-duty industrial pump',       'Machinery',    1250.00, 45.000, 'EA', 8.00),
('PROD-002', 'Steel Pipe 2"x10ft',     'Galvanized steel pipe',            'Materials',      35.50, 500.000,'EA', 5.00),
('PROD-003', 'Control Valve CV-200',   'Automated control valve',          'Parts',         480.00, 120.000,'EA', 8.00),
('PROD-004', 'Pressure Gauge PG-50',   'Analog pressure gauge 0-50 PSI',   'Instruments',    65.00, 300.000,'EA', 5.00),
('PROD-005', 'Flow Meter FM-100',      'Digital flow meter',               'Instruments',   920.00,  80.000,'EA', 8.00),
('PROD-006', 'Safety Valve SV-10',     'Spring-loaded safety valve',       'Parts',         195.00, 200.000,'EA', 5.00),
('PROD-007', 'Hydraulic Hose 1/2"',   'Flexible hydraulic hose per meter', 'Materials',      12.75, 1000.000,'MT',5.00),
('PROD-008', 'Electric Motor 5HP',     '3-phase electric motor',           'Machinery',    2100.00,  30.000,'EA', 8.00);

INSERT IGNORE INTO sales_orders (order_id, order_number, customer_id, order_date, delivery_date, shipping_address, subtotal, tax_amount, total_amount, status) VALUES
(1, 'SO-2024-001', 1, '2024-01-10', '2024-01-20', '100 Main St, New York, NY 10001', 3875.00, 310.00, 4185.00, 'Delivered'),
(2, 'SO-2024-002', 2, '2024-01-15', '2024-01-25', '200 Tech Ave, San Francisco, CA 94102', 9200.00, 736.00, 9936.00, 'Shipped'),
(3, 'SO-2024-003', 3, '2024-02-01', '2024-02-10', '300 Supply Rd, Chicago, IL 60601', 1625.00, 81.25, 1706.25, 'Confirmed'),
(4, 'SO-2024-004', 1, '2024-02-05', '2024-02-15', '100 Main St, New York, NY 10001', 5250.00, 420.00, 5670.00, 'Processing'),
(5, 'SO-2024-005', 4, '2024-02-10', '2024-02-20', '400 Future Blvd, Houston, TX 77001', 780.00, 39.00, 819.00, 'Draft');

INSERT IGNORE INTO order_items (order_id, product_id, quantity, unit_price, tax_rate, tax_amount, line_total) VALUES
(1, 1, 2.000, 1250.00, 8.00, 200.00, 2700.00),
(1, 4, 5.000, 65.00, 5.00, 16.25, 341.25),
(1, 6, 5.000, 195.00, 5.00, 48.75, 1023.75),
(2, 8, 4.000, 2100.00, 8.00, 672.00, 9072.00),
(2, 5, 1.000, 920.00, 8.00, 73.60, 993.60),
(3, 2, 20.000, 35.50, 5.00, 35.50, 745.50),
(3, 7, 50.000, 12.75, 5.00, 31.88, 669.38),
(4, 1, 4.000, 1250.00, 8.00, 400.00, 5400.00),
(5, 3, 1.000, 480.00, 8.00, 38.40, 518.40),
(5, 4, 3.000, 65.00, 5.00, 9.75, 204.75),
(5, 6, 1.000, 195.00, 5.00, 9.75, 204.75);

INSERT IGNORE INTO deliveries (delivery_number, order_id, delivery_date, carrier, tracking_number, shipping_address, status) VALUES
('DEL-2024-001', 1, '2024-01-20', 'FedEx', 'FX123456789', '100 Main St, New York, NY 10001', 'Delivered'),
('DEL-2024-002', 2, '2024-01-25', 'UPS',   'UPS987654321','200 Tech Ave, San Francisco, CA 94102', 'In Transit');

INSERT IGNORE INTO invoices (invoice_number, order_id, customer_id, invoice_date, due_date, subtotal, tax_amount, total_amount, paid_amount, payment_status) VALUES
('INV-2024-001', 1, 1, '2024-01-20', '2024-02-20', 3875.00, 310.00, 4185.00, 4185.00, 'Paid'),
('INV-2024-002', 2, 2, '2024-01-25', '2024-02-25', 9200.00, 736.00, 9936.00, 5000.00, 'Partial'),
('INV-2024-003', 3, 3, '2024-02-10', '2024-03-10', 1625.00, 81.25, 1706.25, 0.00,    'Unpaid');

INSERT IGNORE INTO payments (payment_code, payment_date, customer_id, amount, payment_method) VALUES 
('PAY-1001', '2024-02-01', 1, 1500.00, 'Bank Transfer'),
('PAY-1002', '2024-02-05', 2, 850.50, 'Check'),
('PAY-1003', '2024-02-06', 1, 500.00, 'Credit Card');

INSERT IGNORE INTO inquiries (inquiry_code, inquiry_date, customer_id, customer_name, subject, message, status) VALUES 
('INQ-0001', '2024-02-01', 1, NULL, 'Pricing for Industrial Pump A100', 'Hello, I would like to know the bulk pricing for purchasing 10 units of the Industrial Pump A100. Also, how long does the warranty last?', 'New'),
('INQ-0002', '2024-02-02', NULL, 'John Doe Manufacturing', 'Electric Motor 5HP Specifications', 'Can you provide the detailed working manual and technical specifications for the 3-phase electric motor? Specifically interested in the RPM.', 'In Progress'),
('INQ-0003', '2024-02-03', 2, NULL, 'Flow Meter FM-100 Availability', 'Is the digital flow meter currently in stock? We need it shipped to San Francisco by next week. What is the latest price?', 'Resolved'),
('INQ-0004', '2024-02-04', NULL, 'Rapid Builders LLC', 'Inquiry on Steel Pipes', 'We are looking for galvanized steel pipes 2"x10ft. Do you offer discounts if we order more than 200 units?', 'New'),
('INQ-0005', '2024-02-05', 3, NULL, 'Safety Valve sv-10 Installation', 'We encountered an issue during the installation of the safety valves. Do you provide technical support or a working demonstration video?', 'Closed');

INSERT IGNORE INTO returns_complaints (case_number, order_id, customer_id, case_date, case_type, reason, status) VALUES 
('RET-2024-001', 1, 1, '2024-02-10', 'Return', 'Damaged during shipping', 'Open'),
('REF-2024-001', 2, 2, '2024-02-11', 'Refusal', 'Wrong item delivered', 'Under Review');
