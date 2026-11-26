-- ============================================================
--  TechNoVa / Neon Tech Store — ma'lumotlar bazasi
--  phpMyAdmin: "apple-store" bazasini tanlang → Import → shu faylni yuklang.
--  (Baza bo'lmasa, quyidagi qator uni o'zi yaratadi.)
-- ============================================================
CREATE DATABASE IF NOT EXISTS `apple-store` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `apple-store`;

SET NAMES utf8mb4;
DROP TABLE IF EXISTS order_items, orders, bundles, products, users, settings;

CREATE TABLE users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(80)  NOT NULL,
  email         VARCHAR(120) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('user','admin') NOT NULL DEFAULT 'user',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE settings (
  k VARCHAR(50) PRIMARY KEY,
  v VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE products (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(150) NOT NULL,
  category    ENUM('laptops','phones','tablets','audio','accessories') NOT NULL,
  price       DECIMAL(10,2) NOT NULL,
  discount    TINYINT UNSIGNED NOT NULL DEFAULT 0,      -- foiz; faqat aksiya faol vaqtida amal qiladi
  image       VARCHAR(120) NOT NULL,
  short_desc  VARCHAR(255) NOT NULL DEFAULT '',
  description TEXT NOT NULL,
  specs       TEXT NOT NULL,                             -- "CPU: M3 Max | RAM: 36 GB | SSD: 1 TB"
  badges      VARCHAR(120) NOT NULL DEFAULT '',          -- "Gaming, OLED, New, Top"
  tags        VARCHAR(80)  NOT NULL DEFAULT '',          -- tavsiya bloki uchun: study, game, work
  stock       INT UNSIGNED NOT NULL DEFAULT 0,           -- 0 = "Buyurtma asosida"
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_cat (category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE bundles (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title            VARCHAR(120) NOT NULL,
  product_a        INT UNSIGNED NOT NULL,
  product_b        INT UNSIGNED NOT NULL,
  discount_percent TINYINT UNSIGNED NOT NULL DEFAULT 5,
  FOREIGN KEY (product_a) REFERENCES products(id) ON DELETE CASCADE,
  FOREIGN KEY (product_b) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE orders (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id       INT UNSIGNED NULL,
  customer_name VARCHAR(100) NOT NULL,
  phone         VARCHAR(20)  NOT NULL,
  address       VARCHAR(255) NOT NULL DEFAULT '',
  note          VARCHAR(500) NOT NULL DEFAULT '',
  total         DECIMAL(10,2) NOT NULL,
  type          ENUM('cart','quick') NOT NULL DEFAULT 'cart',
  status        ENUM('new','processing','done','cancelled') NOT NULL DEFAULT 'new',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE order_items (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id     INT UNSIGNED NOT NULL,
  product_name VARCHAR(200) NOT NULL,                    -- nom va narx buyurtma paytidagidek saqlanadi
  unit_price   DECIMAL(10,2) NOT NULL,
  qty          INT UNSIGNED NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Boshlang'ich ma'lumotlar ----------
-- Admin: admin@technova.uz / Admin123!   (kirgach parolni almashtiring!)
INSERT INTO users (name, email, password_hash, role) VALUES
('Admin', 'admin@technova.uz', '$2y$10$ThXhKZGzFWLIijvXmx/eceQ.gqsSzpIUcjGnO0okICBVbdU9bCusS', 'admin');

-- Aksiya taymeri: import paytidan boshlab 3 kun
INSERT INTO settings (k, v) VALUES ('promo_end', DATE_FORMAT(DATE_ADD(NOW(), INTERVAL 3 DAY), '%Y-%m-%d %H:%i:%s'));

INSERT INTO products (id, name, category, price, discount, image, short_desc, description, specs, badges, tags, stock, created_at) VALUES
(1, 'MacBook Pro 16" M3 Max', 'laptops', 2499, 0, 'macbook.jpg',
 'Professional noutbuk: Liquid Retina XDR displey.',
 'Apple Silicon M3 Max, 36GB RAM, 1TB SSD, Liquid Retina XDR displey bilan professional noutbuk.',
 'CPU: Apple M3 Max | RAM: 36 GB | SSD: 1 TB | Displey: 16" Liquid Retina XDR', 'New, Retina', 'work,study', 8, '2026-11-12 10:00:00'),
(2, 'iPhone 15 Pro Max 256GB', 'phones', 1199, 10, 'iphone.jpg',
 'Titan korpus, A17 Pro chip va 48MP kamera.',
 'Aerokosmik titan korpus, A17 Pro super chip, 48MP periskop kamera hamda Action Button tugmasi.',
 'Chip: A17 Pro | Xotira: 256 GB | Kamera: 48 MP | Korpus: Titan', 'Top, OLED', 'work,study,game', 3, '2026-11-05 10:00:00'),
(3, 'Sony WH-1000XM5 Wireless', 'audio', 349, 0, 'headphones.jpg',
 'Faol shovqin bekor qilish va 30 soatlik quvvat.',
 'Eng ilg''or faol shovqin bekor qiluvchi (ANC) texnologiyasi, Hi-Res Audio va 30 soatlik akkumulyator.',
 'Turi: Simsiz, ANC | Batareya: 30 soat | Audio: Hi-Res', 'ANC', 'study,work', 15, '2026-10-20 10:00:00'),
(4, 'Apple Watch Ultra 2 (Titan)', 'accessories', 799, 0, 'watch.jpg',
 '3000 nit displey, 100 m suv chidamliligi, GPS.',
 '3000 nit eng yorqin displey, suvga 100 metr sho''ng''ish chidamliligi, GPS va 72 soat quvvat.',
 'Korpus: Titan 49 mm | Displey: 3000 nit | Quvvat: 72 soat | Suv: 100 m', 'New', 'work', 7, '2026-11-18 10:00:00'),
(5, 'iPad Pro 12.9" M2 Wi-Fi', 'tablets', 1099, 15, 'ipad.jpg',
 'Dizaynerlar va rassomlar uchun M2 planshet.',
 'Liquid Retina XDR displey, Apple M2 protsessori, dizaynerlar va rassomlar uchun mukammal vosita.',
 'Chip: Apple M2 | Displey: 12.9" Liquid Retina XDR | Aloqa: Wi-Fi', 'Retina', 'study,work', 6, '2026-10-28 10:00:00'),
(6, 'AirPods Pro (2-avlod, Type-C)', 'audio', 249, 0, 'airpods.jpg',
 'H2 chip, ikki baravar kuchli shovqin bostirish.',
 'Apple H2 chip, 2 barobar kuchli shovqinni bostirish, fazoviy ovoz (Spatial Audio) va MagSafe keys.',
 'Chip: Apple H2 | Ovoz: Spatial Audio | Keys: MagSafe, USB-C', 'New', 'study,work', 2, '2026-11-02 10:00:00'),
(7, 'HP Victus Noutbuk', 'laptops', 1999, 15, 'hp-victus.jpg',
 'Gaming noutbuk: Ryzen 9, RTX 3080.',
 'High-performance gaming laptop with AMD Ryzen 9 processor, 32GB RAM, 1TB SSD, and RTX 3080 GPU.',
 'CPU: AMD Ryzen 9 | RAM: 32 GB | SSD: 1 TB | GPU: RTX 3080', 'Gaming, Top', 'game', 12, '2026-11-08 10:00:00'),
(8, 'Asus TUF Gaming A15', 'laptops', 1999, 0, 'asus-tuf-a15.jpg',
 'Chidamli gaming noutbuk: Ryzen 9, RTX 3080.',
 'High-performance gaming laptop with AMD Ryzen 9 processor, 32GB RAM, 1TB SSD, and RTX 3080 GPU.',
 'CPU: AMD Ryzen 9 | RAM: 32 GB | SSD: 1 TB | GPU: RTX 3080', 'Gaming', 'game,study', 4, '2026-11-15 10:00:00'),
(9, 'Asus ROG Strix G15', 'laptops', 5999, 0, 'asus-rog-strix-g15.jpg',
 'Flagman gaming noutbuk: Ryzen 9, RTX 3080.',
 'High-performance gaming laptop with AMD Ryzen 9 processor, 32GB RAM, 1TB SSD, and RTX 3080 GPU.',
 'CPU: AMD Ryzen 9 | RAM: 32 GB | SSD: 1 TB | GPU: RTX 3080', 'Gaming, New', 'game', 0, '2026-11-20 10:00:00');

INSERT INTO bundles (title, product_a, product_b, discount_percent) VALUES
('MacBook + AirPods', 1, 6, 10),
('Gaming noutbuk + Quloqchin', 8, 3, 8),
('iPhone + Apple Watch', 2, 4, 7);
