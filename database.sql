CREATE DATABASE IF NOT EXISTS erp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE erp;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    username VARCHAR(60) NOT NULL UNIQUE,
    email VARCHAR(120) NULL,
    phone VARCHAR(40) NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin','owner','graphics_design','front_desk','cut','sublimation_printing','heat_press','sewing') NOT NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS designs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code_number VARCHAR(60) NOT NULL UNIQUE,
    best_for ENUM('coach','players','goal_keeper','martial_art','church') NOT NULL,
    dominating_color ENUM('blue','red','yellow','white','black','purple','green') NOT NULL,
    secondary_color ENUM('blue','red','yellow','white','black','purple','green') NULL,
    image_path VARCHAR(255) NOT NULL,
    description TEXT NULL,
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_designs_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS orders (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    team VARCHAR(150) NOT NULL,
    personname VARCHAR(150) NOT NULL,
    customertype VARCHAR(80) NOT NULL,
    quality VARCHAR(80) NOT NULL,
    ordertype VARCHAR(100) NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    necktype VARCHAR(100) NULL,
    phone VARCHAR(40) NULL,
    optionalphone VARCHAR(40) NULL,
    description TEXT NULL,
    sponsorname VARCHAR(150) NULL,
    deliverydate DATE NULL,
    prepayment DECIMAL(12,2) NOT NULL DEFAULT 0,
    outstanding DECIMAL(12,2) NOT NULL DEFAULT 0,
    coach INT UNSIGNED NOT NULL DEFAULT 0,
    design_id INT UNSIGNED NULL,
    goal_keeper_design_id INT UNSIGNED NULL,
    coach_design_id INT UNSIGNED NULL,
    martial_art_design_id INT UNSIGNED NULL,
    church_design_id INT UNSIGNED NULL,
    status ENUM('new','in_progress','cut','done','payed','shipped','cancelled') NOT NULL DEFAULT 'new',
    registered_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    shipped_at DATETIME NULL,
    CONSTRAINT fk_orders_design FOREIGN KEY (design_id) REFERENCES designs(id) ON DELETE SET NULL,
    CONSTRAINT fk_orders_goal_keeper_design FOREIGN KEY (goal_keeper_design_id) REFERENCES designs(id) ON DELETE SET NULL,
    CONSTRAINT fk_orders_coach_design FOREIGN KEY (coach_design_id) REFERENCES designs(id) ON DELETE SET NULL,
    CONSTRAINT fk_orders_martial_art_design FOREIGN KEY (martial_art_design_id) REFERENCES designs(id) ON DELETE SET NULL,
    CONSTRAINT fk_orders_church_design FOREIGN KEY (church_design_id) REFERENCES designs(id) ON DELETE SET NULL,
    CONSTRAINT fk_orders_user FOREIGN KEY (registered_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS order_images (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_order_images_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS order_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    serial_no INT UNSIGNED NOT NULL,
    back_text VARCHAR(150) NULL,
    jersey_number VARCHAR(30) NULL,
    size VARCHAR(30) NULL,
    wearer_type ENUM('coach','players','goal_keeper') NULL,
    remark VARCHAR(255) NULL,
    sublimation_remark VARCHAR(255) NULL,
    print_status ENUM('pending','printed','remark','noted') NOT NULL DEFAULT 'pending',
    heat_press_remark VARCHAR(255) NULL,
    heat_press_status ENUM('pending','done','remark','noted') NOT NULL DEFAULT 'pending',
    heat_press_done_at DATETIME NULL,
    sewing_remark VARCHAR(255) NULL,
    sewing_status ENUM('pending','done','remark','noted') NOT NULL DEFAULT 'pending',
    sewing_done_at DATETIME NULL,
    sewing_remark_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    UNIQUE KEY uq_order_items_row (order_id, serial_no)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS activity_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    action VARCHAR(120) NOT NULL,
    entity_type VARCHAR(80) NULL,
    entity_id INT UNSIGNED NULL,
    details TEXT NULL,
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_activity_logs_created_at (created_at),
    INDEX idx_activity_logs_action (action),
    INDEX idx_activity_logs_user (user_id),
    CONSTRAINT fk_activity_logs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS order_update_notifications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    target_role VARCHAR(60) NOT NULL,
    message VARCHAR(255) NOT NULL,
    read_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_order_update_notifications_role_read (target_role, read_at),
    INDEX idx_order_update_notifications_order (order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS staff_requests (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    requested_by INT UNSIGNED NOT NULL,
    request_type VARCHAR(80) NOT NULL,
    details TEXT NOT NULL,
    response TEXT NULL,
    responded_by INT UNSIGNED NULL,
    status ENUM('open','responded') NOT NULL DEFAULT 'open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    responded_at DATETIME NULL,
    INDEX idx_staff_requests_requested_by (requested_by),
    INDEX idx_staff_requests_status (status),
    CONSTRAINT fk_staff_requests_requested_by FOREIGN KEY (requested_by) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_staff_requests_responded_by FOREIGN KEY (responded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO users (full_name, username, password_hash, role) VALUES
('System Admin', 'admin', '$2y$10$tsbBmpnjD6YLjMKnjSvgq.eMmcpEVnuXefXsa.ls.k6ePwTQ6cycC', 'admin'),
('Garment Owner', 'owner', '$2y$10$1s7V0QxNzvQ9o1z4rBvgmeJVAbk2rE17l6TsHRzCt5teVKIdeDh8i', 'owner'),
('Graphics Designer', 'designer', '$2y$10$u1Ehx.3mRgEK9RdHsuIql.d13wkTkdmGC3I/QvY/xZuBsVs1IRGUi', 'graphics_design'),
('Front Desk', 'frontdesk', '$2y$10$zr54UoBWGf5zuYOZINRP.epWo.VwX20nYNtV16CnN5TFJk2EkOJaq', 'front_desk')
ON DUPLICATE KEY UPDATE
    full_name = VALUES(full_name),
    password_hash = VALUES(password_hash),
    role = VALUES(role),
    status = 'active';
