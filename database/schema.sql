-- WiFi CCTV Advanced Database Schema
-- Pure PHP System

-- Create database if not exists
CREATE DATABASE IF NOT EXISTS wifi_cctv_advanced;
USE wifi_cctv_advanced;

-- Create user_profiles table
CREATE TABLE IF NOT EXISTS user_profiles (
    id VARCHAR(36) PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'super_admin', 'user') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Create equipment table
CREATE TABLE IF NOT EXISTS equipment (
    id VARCHAR(36) PRIMARY KEY,
    location VARCHAR(255) NOT NULL,
    type ENUM('Access Point', 'CCTV', 'Switch', 'Phone', 'Access Door', 'Other') NOT NULL,
    custom_type_name VARCHAR(255) NULL,
    block VARCHAR(100),
    level VARCHAR(100),
    ip_address VARCHAR(45),
    mac_address VARCHAR(17),
    serial_number VARCHAR(100),
    model VARCHAR(100),
    uplink_port VARCHAR(100),
    switch_name VARCHAR(100),
    switch_ip VARCHAR(45),
    picture_url TEXT,
    created_by VARCHAR(36),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES user_profiles(id) ON DELETE SET NULL
);

-- Create equipment_remarks table (fixed structure)
CREATE TABLE IF NOT EXISTS equipment_remarks (
    id VARCHAR(36) PRIMARY KEY,
    equipment_id VARCHAR(36) NOT NULL,
    user_id VARCHAR(36) NOT NULL,
    remark TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES user_profiles(id) ON DELETE CASCADE
);

-- Create indexes for performance
CREATE INDEX idx_equipment_location ON equipment(location);
CREATE INDEX idx_equipment_type ON equipment(type);
CREATE INDEX idx_equipment_block ON equipment(block);
CREATE INDEX idx_equipment_level ON equipment(level);
CREATE INDEX idx_equipment_created_at ON equipment(created_at);
CREATE INDEX idx_equipment_created_by ON equipment(created_by);

CREATE INDEX idx_equipment_remarks_equipment_id ON equipment_remarks(equipment_id);
CREATE INDEX idx_equipment_remarks_user_id ON equipment_remarks(user_id);
CREATE INDEX idx_equipment_remarks_created_at ON equipment_remarks(created_at);

-- Insert default admin user (password: admin123)
-- Using a fixed ID that matches PHP's uniqid() format
INSERT INTO user_profiles (id, name, email, password_hash, role) 
VALUES ('admin_user_001', 'Admin User', 'admin@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin')
ON DUPLICATE KEY UPDATE id=id;
