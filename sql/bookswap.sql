-- Создание базы данных
CREATE DATABASE IF NOT EXISTS bookswap CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bookswap;

-- Таблица пользователей
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(255) NOT NULL UNIQUE,
    phone VARCHAR(20) NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role_id INT DEFAULT 1,
    rating DECIMAL(3,2) DEFAULT 0,
    reviews_count INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_active TINYINT(1) DEFAULT 1,
    is_deleted TINYINT(1) DEFAULT 0
);

-- Таблица книг
CREATE TABLE books (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    author VARCHAR(255) NOT NULL,
    isbn VARCHAR(17) NULL,
    description TEXT NULL,
    cover_image VARCHAR(512) NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_deleted TINYINT(1) DEFAULT 0,
    INDEX idx_title_author (title, author)
);

-- Таблица книг пользователей
CREATE TABLE user_books (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    book_id INT NOT NULL,
    condition_notes VARCHAR(100) NULL,
    exchange_type ENUM('rent','swap','both') NOT NULL DEFAULT 'both',
    is_available TINYINT(1) DEFAULT 1,
    max_rent_days INT DEFAULT 28,
    added_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_deleted TINYINT(1) DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
    INDEX idx_user_books (user_id, is_available)
);

-- Таблица статусов обмена
CREATE TABLE exchange_statuses (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL UNIQUE
);

INSERT INTO exchange_statuses (name) VALUES 
('pending'), ('confirmed'), ('in_progress'), ('completed'), ('cancelled');

-- Таблица обменов
CREATE TABLE exchanges (
    id INT PRIMARY KEY AUTO_INCREMENT,
    owner_book_id INT NOT NULL,
    requester_id INT NOT NULL,
    swap_book_id INT NULL,
    status_id INT NOT NULL DEFAULT 1,
    rent_days INT NULL,
    requester_comment TEXT NULL,
    requested_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    confirmed_at DATETIME NULL,
    completed_at DATETIME NULL,
    cancelled_at DATETIME NULL,
    return_date DATE NULL,
    FOREIGN KEY (owner_book_id) REFERENCES user_books(id) ON DELETE CASCADE,
    FOREIGN KEY (requester_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (swap_book_id) REFERENCES user_books(id) ON DELETE SET NULL,
    FOREIGN KEY (status_id) REFERENCES exchange_statuses(id),
    INDEX idx_exchanges_status (status_id),
    INDEX idx_exchanges_dates (requested_at, return_date)
);

-- Таблица избранного
CREATE TABLE favorites (
    user_id INT NOT NULL,
    book_id INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, book_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE
);

-- Таблица уведомлений
CREATE TABLE notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    type VARCHAR(50) NOT NULL,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    link VARCHAR(255) NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_notifications_user (user_id, is_read, created_at)
);

-- Тестовые данные
INSERT INTO users (email, full_name, password_hash, role_id) VALUES 
('user@test.com', 'Тестовый Пользователь', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1),
('admin@test.com', 'Администратор', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2);

INSERT INTO books (title, author, isbn, description) VALUES 
('Мастер и Маргарита', 'Михаил Булгаков', '978-5-17-059803-5', 'Роман русского писателя Михаила Афанасьевича Булгакова'),
('1984', 'Джордж Оруэлл', '978-5-04-088649-7', 'Роман-антиутопия Джорджа Оруэлла'),
('Война и мир', 'Лев Толстой', '978-5-04-088650-3', 'Роман-эпопея Льва Толстого'),
('Преступление и наказание', 'Федор Достоевский', '978-5-04-088651-0', 'Роман Федора Достоевского'),
('Анна Каренина', 'Лев Толстой', '978-5-04-088652-7', 'Роман Льва Толстого');

INSERT INTO user_books (user_id, book_id, condition_notes, exchange_type, is_available) VALUES 
(1, 1, 'Отличное', 'both', 1),
(1, 2, 'Хорошее', 'rent', 1),
(2, 3, 'Отличное', 'swap', 1),
(2, 4, 'Среднее', 'both', 1),
(1, 5, 'Отличное', 'both', 1);