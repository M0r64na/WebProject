-- Споделена схема за системата за групово закупуване на билети (single-tenant).
-- Таблиците тук се ползват от всички модули (Човек 1, 2, 3).

SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS billetgroup CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE billetgroup;

-- Маршрути / отсечки (управляват се от Човек 3, четат се от Човек 1 и 2)
CREATE TABLE IF NOT EXISTS routes (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    from_city   VARCHAR(80)   NOT NULL,
    to_city     VARCHAR(80)   NOT NULL,
    depart_time TIME          NOT NULL,
    price       DECIMAL(8,2)  NOT NULL,
    capacity    INT           NOT NULL DEFAULT 0,
    created_at  TIMESTAMP     DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Правила за отстъпки. Single-tenant => един ред (id=1).
CREATE TABLE IF NOT EXISTS discount_settings (
    id              INT PRIMARY KEY DEFAULT 1,
    student_pct     INT NOT NULL DEFAULT 50,
    senior_pct      INT NOT NULL DEFAULT 50,
    child_pct       INT NOT NULL DEFAULT 50,
    group_pct       INT NOT NULL DEFAULT 15,
    group_min_size  INT NOT NULL DEFAULT 5,
    CONSTRAINT single_row CHECK (id = 1)
) ENGINE=InnoDB;

-- Резервации (създават се от Човек 2, управляват се от Човек 3)
CREATE TABLE IF NOT EXISTS reservations (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    code        VARCHAR(16)   NOT NULL UNIQUE,
    route_id    INT           NOT NULL,
    status      ENUM('Чакаща','Потвърдена','Анулирана') NOT NULL DEFAULT 'Чакаща',
    total       DECIMAL(10,2) NOT NULL DEFAULT 0,
    created_at  TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (route_id) REFERENCES routes(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Пътници по резервация (за справка продажби по категория)
CREATE TABLE IF NOT EXISTS reservation_passengers (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    reservation_id  INT          NOT NULL,
    passenger_name  VARCHAR(120) NOT NULL,
    category        ENUM('Стандартен','Студент/Учащ','Пенсионер','Дете') NOT NULL,
    fare            DECIMAL(8,2) NOT NULL,
    FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Seed данни (за да може Човек 3 да работи самостоятелно) ----------

INSERT INTO discount_settings (id) VALUES (1)
ON DUPLICATE KEY UPDATE id = id;

INSERT INTO routes (from_city, to_city, depart_time, price, capacity) VALUES
    ('София', 'Пловдив', '07:00', 39.00, 58),
    ('София', 'Варна',   '09:30', 52.00, 6),
    ('София', 'Бургас',  '13:52', 45.00, 0),
    ('Пловдив', 'Бургас','16:10', 33.00, 40);

INSERT INTO reservations (code, route_id, status, total) VALUES
    ('BG-7K4Q2X', 1, 'Потвърдена', 97.50),
    ('BG-3HD9PM', 2, 'Чакаща',     221.00),
    ('BG-9XQ2LP', 1, 'Потвърдена', 78.00);

INSERT INTO reservation_passengers (reservation_id, passenger_name, category, fare) VALUES
    (1, 'Иван Петров',   'Стандартен',   39.00),
    (1, 'Мария Иванова', 'Студент/Учащ', 19.50),
    (1, 'Петър Колев',   'Стандартен',   39.00),
    (2, 'Георги Димитров','Стандартен',  52.00),
    (2, 'Анна Стоянова', 'Пенсионер',    26.00),
    (3, 'Елена Тодорова','Стандартен',   39.00),
    (3, 'Николай Георгиев','Стандартен', 39.00);
