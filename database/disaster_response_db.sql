-- Smart Disaster Response and Alert Management System
-- Database Schema with Dummy Data
-- Version: 1.0

-- Drop database if exists and create new one
DROP DATABASE IF EXISTS disaster_response_db;
CREATE DATABASE disaster_response_db;
USE disaster_response_db;

-- =====================================================
-- TABLE: users (Admin users)
-- =====================================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    role ENUM('super_admin', 'admin', 'operator', 'client') DEFAULT 'operator',
    phone VARCHAR(20),
    avatar VARCHAR(255) DEFAULT 'default.png',
    status ENUM('active', 'inactive') DEFAULT 'active',
    last_login DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =====================================================
-- TABLE: disaster_types
-- =====================================================
CREATE TABLE disaster_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    severity_levels JSON,
    icon VARCHAR(50),
    color VARCHAR(20),
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =====================================================
-- TABLE: zones (Geographic zones/regions)
-- =====================================================
CREATE TABLE zones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    division VARCHAR(50),
    district VARCHAR(50),
    upazila VARCHAR(50),
    latitude DECIMAL(10, 8) NOT NULL,
    longitude DECIMAL(11, 8) NOT NULL,
    radius_km DECIMAL(5, 2) DEFAULT 10.00,
    population INT,
    risk_level ENUM('low', 'moderate', 'high', 'critical') DEFAULT 'moderate',
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =====================================================
-- TABLE: sensors
-- =====================================================
CREATE TABLE sensors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sensor_code VARCHAR(50) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    type ENUM('water_level', 'rainfall', 'seismic', 'temperature', 'humidity', 'wind_speed') NOT NULL,
    zone_id INT,
    latitude DECIMAL(10, 8) NOT NULL,
    longitude DECIMAL(11, 8) NOT NULL,
    installation_date DATE,
    last_maintenance DATE,
    battery_level INT DEFAULT 100,
    status ENUM('online', 'offline', 'maintenance', 'error') DEFAULT 'online',
    threshold_warning DECIMAL(10, 2),
    threshold_danger DECIMAL(10, 2),
    threshold_critical DECIMAL(10, 2),
    unit VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (zone_id) REFERENCES zones(id) ON DELETE SET NULL
);

-- =====================================================
-- TABLE: sensor_readings (Real-time sensor data)
-- =====================================================
CREATE TABLE sensor_readings (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    sensor_id INT NOT NULL,
    value DECIMAL(10, 2) NOT NULL,
    unit VARCHAR(20),
    quality ENUM('good', 'moderate', 'poor') DEFAULT 'good',
    recorded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sensor_id) REFERENCES sensors(id) ON DELETE CASCADE,
    INDEX idx_sensor_time (sensor_id, recorded_at)
);

-- =====================================================
-- TABLE: alerts
-- =====================================================
CREATE TABLE alerts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    alert_code VARCHAR(50) NOT NULL UNIQUE,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    disaster_type_id INT,
    zone_id INT,
    severity ENUM('advisory', 'watch', 'warning', 'emergency') NOT NULL,
    status ENUM('active', 'expired', 'cancelled', 'resolved') DEFAULT 'active',
    source ENUM('sensor', 'manual', 'external', 'ai_prediction') DEFAULT 'manual',
    affected_population INT,
    instructions TEXT,
    issued_by INT,
    issued_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at DATETIME,
    resolved_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (disaster_type_id) REFERENCES disaster_types(id) ON DELETE SET NULL,
    FOREIGN KEY (zone_id) REFERENCES zones(id) ON DELETE SET NULL,
    FOREIGN KEY (issued_by) REFERENCES users(id) ON DELETE SET NULL
);

-- =====================================================
-- TABLE: alert_notifications (Track sent notifications)
-- =====================================================
CREATE TABLE alert_notifications (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    alert_id INT NOT NULL,
    channel ENUM('sms', 'email', 'push', 'siren', 'broadcast') NOT NULL,
    recipients_count INT DEFAULT 0,
    status ENUM('pending', 'sent', 'failed', 'partial') DEFAULT 'pending',
    sent_at DATETIME,
    response_data JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (alert_id) REFERENCES alerts(id) ON DELETE CASCADE
);

-- =====================================================
-- TABLE: emergency_contacts
-- =====================================================
CREATE TABLE emergency_contacts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    organization VARCHAR(100),
    designation VARCHAR(100),
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(100),
    zone_id INT,
    contact_type ENUM('first_responder', 'medical', 'government', 'volunteer', 'other') DEFAULT 'other',
    priority INT DEFAULT 5,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (zone_id) REFERENCES zones(id) ON DELETE SET NULL
);

-- =====================================================
-- TABLE: activity_logs
-- =====================================================
CREATE TABLE activity_logs (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    module VARCHAR(50),
    description TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- =====================================================
-- TABLE: system_settings
-- =====================================================
CREATE TABLE system_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT,
    setting_type ENUM('string', 'number', 'boolean', 'json') DEFAULT 'string',
    description VARCHAR(255),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =====================================================
-- INSERT DUMMY DATA
-- =====================================================

-- Users (password is 'password123' hashed with password_hash)
INSERT INTO users (username, password, full_name, email, role, phone, status) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin@disaster.gov.bd', 'super_admin', '+880-1700-000001', 'active'),
('operator1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Md. Rahim Uddin', 'rahim@disaster.gov.bd', 'operator', '+880-1700-000002', 'active'),
('operator2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Fatima Begum', 'fatima@disaster.gov.bd', 'operator', '+880-1700-000003', 'active'),
('zoneadmin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Karim Hassan', 'karim@disaster.gov.bd', 'admin', '+880-1700-000004', 'active'),
('client', '$2y$10$E9e.z5d2B2Ue8bJzK9A8deJ.uJg3eN/wG0e.6sW2tJ/4KzJ8i3JjK', 'Client User', 'client@example.com', 'client', '+880-1700-000005', 'active');


-- Disaster Types
INSERT INTO disaster_types (name, description, icon, color, status) VALUES
('Flood', 'River flooding, flash floods, and coastal flooding events', 'fa-water', '#3498db', 'active'),
('Cyclone', 'Tropical cyclones and severe storms', 'fa-wind', '#9b59b6', 'active'),
('Earthquake', 'Seismic activities and ground tremors', 'fa-house-crack', '#e74c3c', 'active'),
('Landslide', 'Land movements and mudslides', 'fa-mountain', '#795548', 'active'),
('Drought', 'Prolonged water shortage events', 'fa-sun', '#f39c12', 'active'),
('River Erosion', 'Bank erosion along major rivers', 'fa-water', '#1abc9c', 'active');

-- Zones (Bangladesh Districts)
INSERT INTO zones (name, division, district, upazila, latitude, longitude, radius_km, population, risk_level) VALUES
('Dhaka Central', 'Dhaka', 'Dhaka', 'Dhaka Sadar', 23.8103, 90.4125, 15.00, 2500000, 'moderate'),
('Sylhet Flood Zone', 'Sylhet', 'Sylhet', 'Sylhet Sadar', 24.8949, 91.8687, 20.00, 800000, 'high'),
('Cox\'s Bazar Coastal', 'Chittagong', 'Cox\'s Bazar', 'Cox\'s Bazar Sadar', 21.4272, 92.0058, 25.00, 500000, 'critical'),
('Rangpur Northern', 'Rangpur', 'Rangpur', 'Rangpur Sadar', 25.7439, 89.2752, 18.00, 600000, 'moderate'),
('Khulna Delta', 'Khulna', 'Khulna', 'Khulna Sadar', 22.8456, 89.5403, 22.00, 700000, 'high'),
('Rajshahi Western', 'Rajshahi', 'Rajshahi', 'Rajshahi Sadar', 24.3745, 88.6042, 16.00, 550000, 'low'),
('Barisal Riverine', 'Barisal', 'Barisal', 'Barisal Sadar', 22.7010, 90.3535, 20.00, 450000, 'high'),
('Chattogram Hill', 'Chittagong', 'Chattogram', 'Chattogram Sadar', 22.3569, 91.7832, 18.00, 900000, 'moderate'),
('Sunamganj Haor', 'Sylhet', 'Sunamganj', 'Sunamganj Sadar', 25.0658, 91.3950, 25.00, 350000, 'critical'),
('Kurigram Flood Plain', 'Rangpur', 'Kurigram', 'Kurigram Sadar', 25.8054, 89.6364, 22.00, 400000, 'critical');

-- Sensors
INSERT INTO sensors (sensor_code, name, type, zone_id, latitude, longitude, installation_date, battery_level, status, threshold_warning, threshold_danger, threshold_critical, unit) VALUES
('WL-SYL-001', 'Sylhet River Gauge 1', 'water_level', 2, 24.8998, 91.8720, '2024-01-15', 85, 'online', 3.50, 5.00, 6.50, 'meters'),
('WL-SYL-002', 'Sylhet River Gauge 2', 'water_level', 2, 24.8850, 91.8650, '2024-01-15', 92, 'online', 3.50, 5.00, 6.50, 'meters'),
('RF-SYL-001', 'Sylhet Rain Station 1', 'rainfall', 2, 24.9020, 91.8800, '2024-02-01', 78, 'online', 50.00, 100.00, 200.00, 'mm/hr'),
('WL-COX-001', 'Cox\'s Bazar Tide Gauge', 'water_level', 3, 21.4350, 92.0100, '2024-01-20', 90, 'online', 2.00, 3.50, 5.00, 'meters'),
('WS-COX-001', 'Cox\'s Bazar Wind Station', 'wind_speed', 3, 21.4280, 92.0050, '2024-01-20', 88, 'online', 60.00, 90.00, 120.00, 'km/hr'),
('SM-CHT-001', 'Chattogram Seismic Monitor', 'seismic', 8, 22.3600, 91.7850, '2023-11-01', 95, 'online', 3.00, 5.00, 7.00, 'magnitude'),
('WL-KHU-001', 'Khulna River Level 1', 'water_level', 5, 22.8500, 89.5450, '2024-02-10', 82, 'online', 2.50, 4.00, 5.50, 'meters'),
('RF-KHU-001', 'Khulna Rain Gauge', 'rainfall', 5, 22.8420, 89.5380, '2024-02-10', 75, 'online', 40.00, 80.00, 150.00, 'mm/hr'),
('WL-SUN-001', 'Sunamganj Haor Level 1', 'water_level', 9, 25.0700, 91.4000, '2024-03-01', 88, 'online', 4.00, 6.00, 8.00, 'meters'),
('WL-SUN-002', 'Sunamganj Haor Level 2', 'water_level', 9, 25.0600, 91.3900, '2024-03-01', 91, 'online', 4.00, 6.00, 8.00, 'meters'),
('RF-SUN-001', 'Sunamganj Rain Station', 'rainfall', 9, 25.0680, 91.3980, '2024-03-05', 80, 'online', 60.00, 120.00, 200.00, 'mm/hr'),
('WL-KUR-001', 'Kurigram River Gauge', 'water_level', 10, 25.8100, 89.6400, '2024-02-20', 85, 'online', 5.00, 7.00, 9.00, 'meters'),
('TH-DHK-001', 'Dhaka Weather Station', 'temperature', 1, 23.8150, 90.4180, '2023-12-01', 93, 'online', 35.00, 40.00, 45.00, '°C'),
('HM-DHK-001', 'Dhaka Humidity Sensor', 'humidity', 1, 23.8150, 90.4180, '2023-12-01', 89, 'online', 80.00, 90.00, 95.00, '%'),
('WL-BAR-001', 'Barisal River Monitor', 'water_level', 7, 22.7050, 90.3580, '2024-01-25', 77, 'online', 3.00, 4.50, 6.00, 'meters'),
('SM-SYL-001', 'Sylhet Seismic Station', 'seismic', 2, 24.9000, 91.8700, '2023-10-15', 96, 'online', 3.00, 5.00, 7.00, 'magnitude'),
('WS-DHK-001', 'Dhaka Wind Monitor', 'wind_speed', 1, 23.8100, 90.4100, '2024-01-01', 84, 'online', 40.00, 70.00, 100.00, 'km/hr'),
('RF-RNG-001', 'Rangpur Rain Gauge', 'rainfall', 4, 25.7480, 89.2800, '2024-02-15', 81, 'online', 45.00, 90.00, 160.00, 'mm/hr'),
('WL-RNG-001', 'Rangpur Flood Sensor', 'water_level', 4, 25.7450, 89.2780, '2024-02-15', 87, 'online', 3.00, 5.00, 7.00, 'meters'),
('SM-COX-001', 'Cox\'s Bazar Seismic', 'seismic', 3, 21.4300, 92.0080, '2023-09-01', 94, 'offline', 3.00, 5.00, 7.00, 'magnitude');

-- Sensor Readings (Last 24 hours of dummy data)
INSERT INTO sensor_readings (sensor_id, value, unit, quality, recorded_at) VALUES
-- Sylhet Water Level Sensor 1
(1, 2.85, 'meters', 'good', NOW() - INTERVAL 24 HOUR),
(1, 2.90, 'meters', 'good', NOW() - INTERVAL 22 HOUR),
(1, 3.10, 'meters', 'good', NOW() - INTERVAL 20 HOUR),
(1, 3.45, 'meters', 'good', NOW() - INTERVAL 18 HOUR),
(1, 3.80, 'meters', 'good', NOW() - INTERVAL 16 HOUR),
(1, 4.20, 'meters', 'moderate', NOW() - INTERVAL 14 HOUR),
(1, 4.55, 'meters', 'good', NOW() - INTERVAL 12 HOUR),
(1, 4.90, 'meters', 'good', NOW() - INTERVAL 10 HOUR),
(1, 5.25, 'meters', 'good', NOW() - INTERVAL 8 HOUR),
(1, 5.60, 'meters', 'good', NOW() - INTERVAL 6 HOUR),
(1, 5.85, 'meters', 'good', NOW() - INTERVAL 4 HOUR),
(1, 6.10, 'meters', 'good', NOW() - INTERVAL 2 HOUR),
(1, 6.35, 'meters', 'good', NOW()),
-- Sylhet Rainfall
(3, 15.5, 'mm/hr', 'good', NOW() - INTERVAL 24 HOUR),
(3, 22.0, 'mm/hr', 'good', NOW() - INTERVAL 20 HOUR),
(3, 45.5, 'mm/hr', 'good', NOW() - INTERVAL 16 HOUR),
(3, 78.0, 'mm/hr', 'moderate', NOW() - INTERVAL 12 HOUR),
(3, 95.5, 'mm/hr', 'good', NOW() - INTERVAL 8 HOUR),
(3, 120.0, 'mm/hr', 'good', NOW() - INTERVAL 4 HOUR),
(3, 85.0, 'mm/hr', 'good', NOW()),
-- Cox's Bazar Wind Speed
(5, 25.0, 'km/hr', 'good', NOW() - INTERVAL 24 HOUR),
(5, 35.0, 'km/hr', 'good', NOW() - INTERVAL 20 HOUR),
(5, 48.0, 'km/hr', 'good', NOW() - INTERVAL 16 HOUR),
(5, 62.0, 'km/hr', 'moderate', NOW() - INTERVAL 12 HOUR),
(5, 75.0, 'km/hr', 'good', NOW() - INTERVAL 8 HOUR),
(5, 55.0, 'km/hr', 'good', NOW() - INTERVAL 4 HOUR),
(5, 42.0, 'km/hr', 'good', NOW()),
-- Dhaka Temperature
(13, 28.5, '°C', 'good', NOW() - INTERVAL 24 HOUR),
(13, 29.0, '°C', 'good', NOW() - INTERVAL 20 HOUR),
(13, 31.5, '°C', 'good', NOW() - INTERVAL 16 HOUR),
(13, 34.0, '°C', 'good', NOW() - INTERVAL 12 HOUR),
(13, 35.5, '°C', 'moderate', NOW() - INTERVAL 8 HOUR),
(13, 33.0, '°C', 'good', NOW() - INTERVAL 4 HOUR),
(13, 30.5, '°C', 'good', NOW()),
-- Sunamganj Water Level
(9, 3.20, 'meters', 'good', NOW() - INTERVAL 24 HOUR),
(9, 3.50, 'meters', 'good', NOW() - INTERVAL 20 HOUR),
(9, 4.10, 'meters', 'good', NOW() - INTERVAL 16 HOUR),
(9, 4.80, 'meters', 'moderate', NOW() - INTERVAL 12 HOUR),
(9, 5.40, 'meters', 'good', NOW() - INTERVAL 8 HOUR),
(9, 6.20, 'meters', 'good', NOW() - INTERVAL 4 HOUR),
(9, 6.85, 'meters', 'good', NOW()),
-- Kurigram Water Level
(12, 4.10, 'meters', 'good', NOW() - INTERVAL 24 HOUR),
(12, 4.50, 'meters', 'good', NOW() - INTERVAL 18 HOUR),
(12, 5.20, 'meters', 'good', NOW() - INTERVAL 12 HOUR),
(12, 5.90, 'meters', 'moderate', NOW() - INTERVAL 6 HOUR),
(12, 6.40, 'meters', 'good', NOW());

-- Alerts
INSERT INTO alerts (alert_code, title, description, disaster_type_id, zone_id, severity, status, source, affected_population, instructions, issued_by, expires_at) VALUES
('ALT-2024-001', 'Flash Flood Warning - Sylhet Region', 'Water levels in the Surma River have exceeded danger levels. Flash flooding expected in low-lying areas of Sylhet city and surrounding villages.', 1, 2, 'warning', 'active', 'sensor', 250000, 'Move to higher ground immediately. Avoid river banks and low-lying areas. Keep emergency supplies ready. Follow local authority instructions.', 1, NOW() + INTERVAL 48 HOUR),
('ALT-2024-002', 'Cyclone Watch - Cox\'s Bazar', 'A depression in the Bay of Bengal may intensify into a cyclonic storm within the next 24 hours. Coastal areas advised to remain vigilant.', 2, 3, 'watch', 'active', 'external', 500000, 'Monitor weather updates regularly. Secure loose outdoor items. Prepare emergency kit. Know your nearest cyclone shelter location.', 1, NOW() + INTERVAL 72 HOUR),
('ALT-2024-003', 'Heavy Rainfall Advisory - Sunamganj Haor', 'Continuous heavy rainfall expected over the next 12 hours. Water levels in haor areas rising rapidly.', 1, 9, 'advisory', 'active', 'sensor', 150000, 'Avoid unnecessary travel. Keep boats secured. Monitor water levels. Prepare for possible evacuation.', 2, NOW() + INTERVAL 24 HOUR),
('ALT-2024-004', 'River Erosion Alert - Kurigram', 'Active erosion reported along the Brahmaputra riverbank near Chilmari. Several homesteads at immediate risk.', 6, 10, 'warning', 'active', 'manual', 50000, 'Affected residents should relocate belongings immediately. Contact local disaster management office for assistance. Avoid the affected riverbank area.', 1, NOW() + INTERVAL 168 HOUR),
('ALT-2024-005', 'Flood Emergency - Sylhet', 'Critical water levels reached. Immediate evacuation required for marked areas.', 1, 2, 'emergency', 'active', 'ai_prediction', 350000, 'EVACUATE IMMEDIATELY to designated shelters. Do not attempt to drive through flooded roads. Call 999 for emergency assistance.', 1, NOW() + INTERVAL 24 HOUR),
('ALT-2024-006', 'Heat Wave Advisory - Rajshahi', 'Temperatures expected to exceed 40°C over the next 3 days. Heat-related health risks elevated.', 5, 6, 'advisory', 'expired', 'external', 550000, 'Stay indoors during peak hours. Drink plenty of water. Check on elderly neighbors. Avoid strenuous outdoor activities.', 3, NOW() - INTERVAL 24 HOUR),
('ALT-2024-007', 'Moderate Earthquake Detected - Chattogram', 'A 4.2 magnitude earthquake detected near Chattogram. No immediate danger reported.', 3, 8, 'advisory', 'resolved', 'sensor', 900000, 'Remain calm. Check for structural damage. Be prepared for possible aftershocks.', 2, NOW() - INTERVAL 48 HOUR);

-- Alert Notifications
INSERT INTO alert_notifications (alert_id, channel, recipients_count, status, sent_at) VALUES
(1, 'sms', 15000, 'sent', NOW() - INTERVAL 2 HOUR),
(1, 'push', 8500, 'sent', NOW() - INTERVAL 2 HOUR),
(1, 'siren', 12, 'sent', NOW() - INTERVAL 2 HOUR),
(2, 'sms', 25000, 'sent', NOW() - INTERVAL 6 HOUR),
(2, 'broadcast', 1, 'sent', NOW() - INTERVAL 6 HOUR),
(3, 'sms', 8000, 'sent', NOW() - INTERVAL 4 HOUR),
(4, 'sms', 3500, 'sent', NOW() - INTERVAL 12 HOUR),
(5, 'sms', 45000, 'sent', NOW() - INTERVAL 1 HOUR),
(5, 'siren', 25, 'sent', NOW() - INTERVAL 1 HOUR),
(5, 'broadcast', 3, 'sent', NOW() - INTERVAL 1 HOUR);

-- Emergency Contacts
INSERT INTO emergency_contacts (name, organization, designation, phone, email, zone_id, contact_type, priority) VALUES
('Md. Abdul Karim', 'District Disaster Management Office', 'Deputy Director', '+880-1711-000001', 'karim.ddm@gov.bd', 2, 'government', 1),
('Dr. Fatima Rahman', 'Sylhet MAG Osmani Medical College', 'Emergency Head', '+880-1711-000002', 'fatima.dr@osmani.gov.bd', 2, 'medical', 2),
('Lt. Col. Rashid Ahmed', 'Bangladesh Army - 17 Infantry', 'Commanding Officer', '+880-1711-000003', 'rashid.army@bd.mil', 3, 'first_responder', 1),
('Sharmin Akter', 'Red Crescent Society', 'Regional Coordinator', '+880-1711-000004', 'sharmin@redcrescent.bd', 2, 'volunteer', 3),
('Eng. Habib Khan', 'BWDB - Sylhet', 'Executive Engineer', '+880-1711-000005', 'habib.bwdb@gov.bd', 2, 'government', 2),
('Dr. Nasir Uddin', 'Cox\'s Bazar District Hospital', 'Medical Superintendent', '+880-1711-000006', 'nasir.dr@coxhosp.gov.bd', 3, 'medical', 1),
('SP Mizanur Rahman', 'Bangladesh Police - Cox\'s Bazar', 'Superintendent of Police', '+880-1711-000007', 'mizan.sp@police.gov.bd', 3, 'first_responder', 1),
('Anwar Hossain', 'Fire Service & Civil Defense', 'Station Officer', '+880-1711-000008', 'anwar.fscd@gov.bd', 1, 'first_responder', 2),
('Rashida Begum', 'DDM Kurigram', 'Program Officer', '+880-1711-000009', 'rashida.ddm@gov.bd', 10, 'government', 1),
('Capt. Imran Ali', 'Coast Guard Bangladesh', 'Station Commander', '+880-1711-000010', 'imran.cg@navy.bd', 3, 'first_responder', 1);

-- System Settings
INSERT INTO system_settings (setting_key, setting_value, setting_type, description) VALUES
('site_name', 'Smart Disaster Response System', 'string', 'Name of the system'),
('site_tagline', 'Real-time Disaster Monitoring & Alert Management', 'string', 'System tagline'),
('alert_auto_expire_hours', '72', 'number', 'Hours after which alerts auto-expire'),
('sms_gateway_enabled', 'true', 'boolean', 'Enable SMS notifications'),
('emergency_contact_number', '999', 'string', 'National emergency contact number'),
('map_default_lat', '23.8103', 'string', 'Default map center latitude'),
('map_default_lng', '90.4125', 'string', 'Default map center longitude'),
('map_default_zoom', '7', 'number', 'Default map zoom level'),
('sensor_reading_interval', '300', 'number', 'Sensor reading interval in seconds'),
('maintenance_mode', 'false', 'boolean', 'System maintenance mode');

-- Activity Logs
INSERT INTO activity_logs (user_id, action, module, description, ip_address) VALUES
(1, 'LOGIN', 'auth', 'User logged in successfully', '192.168.1.100'),
(1, 'CREATE', 'alerts', 'Created new alert: ALT-2024-001', '192.168.1.100'),
(1, 'CREATE', 'alerts', 'Created new alert: ALT-2024-002', '192.168.1.100'),
(2, 'CREATE', 'alerts', 'Created new alert: ALT-2024-003', '192.168.1.101'),
(1, 'UPDATE', 'sensors', 'Updated sensor status: WL-SYL-001', '192.168.1.100'),
(3, 'CREATE', 'alerts', 'Created new alert: ALT-2024-006', '192.168.1.102'),
(2, 'RESOLVE', 'alerts', 'Resolved alert: ALT-2024-007', '192.168.1.101'),
(1, 'CREATE', 'alerts', 'Created new alert: ALT-2024-005', '192.168.1.100');

-- Create indexes for better performance
CREATE INDEX idx_alerts_status ON alerts(status);
CREATE INDEX idx_alerts_severity ON alerts(severity);
CREATE INDEX idx_sensors_status ON sensors(status);
CREATE INDEX idx_sensors_type ON sensors(type);
CREATE INDEX idx_zones_risk ON zones(risk_level);
