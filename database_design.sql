-- تصميم قاعدة بيانات تطبيق صحراوي
-- Database Design for Sahrawi Transportation App

-- إنشاء قاعدة البيانات
CREATE DATABASE IF NOT EXISTS sahrawi_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sahrawi_db;

-- جدول المستخدمين (Users Table)
-- متطلب PDF رقم 9: زر تسجيل الدخول/الخروج للمستخدمين والسائقين
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    user_type ENUM('customer', 'driver', 'admin') NOT NULL DEFAULT 'customer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE
);

-- جدول المحافظات الأردنية (Jordanian Governorates)
CREATE TABLE governorates (
    governorate_id INT AUTO_INCREMENT PRIMARY KEY,
    name_ar VARCHAR(50) NOT NULL,
    name_en VARCHAR(50) NOT NULL
);

-- إدراج المحافظات الأردنية
INSERT INTO governorates (name_ar, name_en) VALUES
('عمان', 'Amman'),
('إربد', 'Irbid'),
('الزرقاء', 'Zarqa'),
('البلقاء', 'Balqa'),
('مادبا', 'Madaba'),
('الكرك', 'Karak'),
('الطفيلة', 'Tafilah'),
('معان', 'Ma\'an'),
('العقبة', 'Aqaba'),
('جرش', 'Jerash'),
('عجلون', 'Ajloun'),
('المفرق', 'Mafraq');

-- جدول السيارات (Cars Table)
-- متطلب PDF رقم 3: اختيار السيارة والمقعد
CREATE TABLE cars (
    car_id INT AUTO_INCREMENT PRIMARY KEY,
    driver_id INT NOT NULL,
    car_model VARCHAR(50) NOT NULL,
    car_year YEAR,
    license_plate VARCHAR(20) UNIQUE NOT NULL,
    total_seats INT NOT NULL DEFAULT 4,
    color VARCHAR(30),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (driver_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- جدول الرحلات (Trips Table)
-- متطلب PDF رقم 6: قاعدة بيانات تحتوي على بيانات الرحلات والسائقين والعملاء
CREATE TABLE trips (
    trip_id INT AUTO_INCREMENT PRIMARY KEY,
    car_id INT NOT NULL,
    driver_id INT NOT NULL,
    from_governorate_id INT NOT NULL,
    to_governorate_id INT NOT NULL,
    departure_date DATE NOT NULL,
    departure_time TIME NOT NULL,
    arrival_time TIME,
    price_per_seat DECIMAL(10,2) NOT NULL,
    available_seats INT NOT NULL,
    trip_status ENUM('scheduled', 'in_progress', 'completed', 'cancelled') DEFAULT 'scheduled',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (car_id) REFERENCES cars(car_id) ON DELETE CASCADE,
    FOREIGN KEY (driver_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (from_governorate_id) REFERENCES governorates(governorate_id),
    FOREIGN KEY (to_governorate_id) REFERENCES governorates(governorate_id)
);

-- جدول الحجوزات (Bookings Table)
-- متطلب PDF رقم 3: اختيار المقعد (المقاعد)
CREATE TABLE bookings (
    booking_id INT AUTO_INCREMENT PRIMARY KEY,
    trip_id INT NOT NULL,
    customer_id INT NOT NULL,
    seat_number INT NOT NULL,
    booking_status ENUM('confirmed', 'cancelled', 'completed') DEFAULT 'confirmed',
    pickup_location VARCHAR(200),
    dropoff_location VARCHAR(200),
    booking_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    total_price DECIMAL(10,2) NOT NULL,
    payment_status ENUM('pending', 'paid', 'refunded') DEFAULT 'pending',
    notes TEXT,
    FOREIGN KEY (trip_id) REFERENCES trips(trip_id) ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES users(user_id) ON DELETE CASCADE,
    UNIQUE KEY unique_trip_seat (trip_id, seat_number)
);

-- جدول الجلسات (Sessions Table)
-- متطلب PDF رقم 16: استخدام مصفوفة الجلسة للحفاظ على معرفة المستخدم
CREATE TABLE user_sessions (
    session_id VARCHAR(128) PRIMARY KEY,
    user_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- إنشاء فهارس لتحسين الأداء
CREATE INDEX idx_trips_departure_date ON trips(departure_date);
CREATE INDEX idx_trips_from_to ON trips(from_governorate_id, to_governorate_id);
CREATE INDEX idx_bookings_customer ON bookings(customer_id);
CREATE INDEX idx_bookings_trip ON bookings(trip_id);
CREATE INDEX idx_cars_driver ON cars(driver_id);

-- إدراج بيانات تجريبية للمسؤول
INSERT INTO users (username, email, password_hash, full_name, user_type) VALUES
('admin', 'admin@sahrawi.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'مسؤول النظام', 'admin');

-- إدراج بيانات تجريبية للسائقين
INSERT INTO users (username, email, password_hash, full_name, phone, user_type) VALUES
('driver1', 'driver1@sahrawi.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'أحمد محمد', '0791234567', 'driver'),
('driver2', 'driver2@sahrawi.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'محمد علي', '0792345678', 'driver');

-- إدراج بيانات تجريبية للعملاء
INSERT INTO users (username, email, password_hash, full_name, phone, user_type) VALUES
('customer1', 'customer1@sahrawi.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'سارة أحمد', '0793456789', 'customer'),
('customer2', 'customer2@sahrawi.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'عمر خالد', '0794567890', 'customer');

-- إدراج بيانات تجريبية للسيارات
INSERT INTO cars (driver_id, car_model, car_year, license_plate, total_seats, color) VALUES
(2, 'تويوتا كامري', 2020, 'أ ب ج 123', 4, 'أبيض'),
(3, 'هيونداي إلنترا', 2019, 'د هـ و 456', 4, 'أسود');

-- إدراج بيانات تجريبية للرحلات
INSERT INTO trips (car_id, driver_id, from_governorate_id, to_governorate_id, departure_date, departure_time, arrival_time, price_per_seat, available_seats) VALUES
(1, 2, 1, 2, '2025-01-10', '08:00:00', '10:30:00', 15.00, 3),
(2, 3, 2, 1, '2025-01-10', '14:00:00', '16:30:00', 15.00, 4),
(1, 2, 1, 7, '2025-01-11', '09:00:00', '12:00:00', 25.00, 4),
(2, 3, 7, 1, '2025-01-11', '15:00:00', '18:00:00', 25.00, 4),
(1, 2, 1, 9, '2025-01-12', '07:00:00', '13:00:00', 45.00, 4),
(2, 3, 9, 1, '2025-01-12', '16:00:00', '22:00:00', 45.00, 4);

