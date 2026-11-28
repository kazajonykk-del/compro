-- ============================================================
--  TechNoVa — iPhone do'koni: ma'lumotlar bazasi
--  phpMyAdmin: "apple-store" bazasini tanlang -> Import -> shu faylni yuklang.
--  DIQQAT: eski jadvallar o'chirilib, qaytadan yaratiladi.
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
  series      ENUM('x','11','12','13','14','15','16','17','18') NOT NULL,   -- navbar bo'limi
  price       DECIMAL(10,2) NOT NULL,                  -- eng arzon xotira varianti narxi
  discount    TINYINT UNSIGNED NOT NULL DEFAULT 0,     -- foiz; faqat aksiya faol vaqtida amal qiladi
  image       VARCHAR(120) NOT NULL DEFAULT '',        -- asosiy rasm fayli (bo'sh = "rasm tez orada")
  gallery     VARCHAR(600) NOT NULL DEFAULT '',        -- qo'shimcha rasmlar, vergul bilan
  colors      VARCHAR(400) NOT NULL DEFAULT '',        -- "Silver:#e3e4e6|Space Gray:#535150"
  short_desc  VARCHAR(255) NOT NULL DEFAULT '',
  description TEXT NOT NULL,
  specs       TEXT NOT NULL,                           -- "Displey: ... | Protsessor: ... | ..."
  badges      VARCHAR(120) NOT NULL DEFAULT '',        -- "Pro, OLED, 5G"
  tags        VARCHAR(80)  NOT NULL DEFAULT '',        -- tavsiya bloki: study, game, work
  stock       INT UNSIGNED NOT NULL DEFAULT 0,         -- 0 = "Buyurtma asosida"
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_series (series)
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
  product_name VARCHAR(200) NOT NULL,
  unit_price   DECIMAL(10,2) NOT NULL,
  qty          INT UNSIGNED NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Admin: admin@technova.uz / Admin123!   (kirgach parolni almashtiring!)
INSERT INTO users (name, email, password_hash, role) VALUES
('Admin', 'admin@technova.uz', '$2y$10$ThXhKZGzFWLIijvXmx/eceQ.gqsSzpIUcjGnO0okICBVbdU9bCusS', 'admin');

-- Aksiya taymeri: import paytidan boshlab 3 kun
INSERT INTO settings (k, v) VALUES ('promo_end', DATE_FORMAT(DATE_ADD(NOW(), INTERVAL 3 DAY), '%Y-%m-%d %H:%i:%s'));

-- Narxlar — namunaviy (demo). Admin paneldan o'zgartiring.
INSERT INTO products (id, name, series, price, discount, image, gallery, colors, short_desc, description, specs, badges, tags, stock, created_at) VALUES
(1, 'iPhone X', 'x', 229, 0, 'iphone-x.jpg', 'iphone-x-2.jpg,iphone-x-3.jpg,iphone-x-4.jpg', 'Silver:#e3e4e6|Space Gray:#535150', 'Home tugmasisiz birinchi iPhone: Face ID va OLED ekran.', 'Apple 2017-yilda ko''rsatgan inqilobiy model: butun old tomonni egallagan OLED ekran, Face ID va ikkita kamera. A11 Bionic protsessori bugun ham kundalik vazifalar uchun yetarli.', 'Displey: 5.8" Super Retina OLED, 2436×1125 (458 ppi) | Protsessor: Apple A11 Bionic | RAM: 3 GB | Xotira: 64 / 256 GB | Asosiy kamera: Ikkita 12 MP (keng f/1.8 + tele f/2.4), OIS | Batareya: 2716 mAh | Old kamera: 7 MP TrueDepth, f/2.2 | Video (Apple): 13 soatgacha | Zaryadlash: Lightning; tezkor va simsiz (Qi) | Himoya: IP67 (suv va changdan) | Yorqinlik: 625 nit | Aloqa: 4G LTE, Wi-Fi 5, Bluetooth 5.0, NFC | Autentifikatsiya: Face ID | Korpus: Shisha va zanglamas po''lat | O''lchamlari: 143.6 × 70.9 × 7.7 mm | Og''irligi: 174 g | SIM: 1 × nano-SIM | Chiqqan yili: 2017 | Chiqqan iOS: iOS 11', 'OLED,Face ID', 'study', 5, '2026-10-01 10:00:00'),
(2, 'iPhone XS', 'x', 279, 0, '', '', 'Space Gray:#535150|Silver:#e3e4e6|Gold:#e8cfae', 'A12 Bionic, suvdan himoya IP68 va ikkita SIM imkoniyati.', 'X modelining takomillashgan varianti: tezroq A12 Bionic, yaxshilangan kamera (Smart HDR), IP68 himoya va eSIM yordamida ikki SIM bilan ishlash.', 'Displey: 5.8" Super Retina OLED, 2436×1125 (458 ppi) | Protsessor: Apple A12 Bionic | RAM: 4 GB | Xotira: 64 / 256 / 512 GB | Asosiy kamera: Ikkita 12 MP (keng f/1.8 + tele f/2.4), OIS, Smart HDR | Batareya: 2658 mAh | Old kamera: 7 MP TrueDepth, f/2.2 | Video (Apple): 14 soatgacha | Zaryadlash: Lightning; tezkor va simsiz (Qi) | Himoya: IP68 (2 m gacha, 30 daqiqa) | Yorqinlik: 625 nit | Aloqa: 4G LTE, Wi-Fi 5 (MIMO), Bluetooth 5.0, NFC | Autentifikatsiya: Face ID | Korpus: Shisha va zanglamas po''lat | O''lchamlari: 143.6 × 70.9 × 7.7 mm | Og''irligi: 177 g | SIM: nano-SIM + eSIM | Chiqqan yili: 2018 | Chiqqan iOS: iOS 12', 'OLED,Top', 'study,work', 3, '2026-10-02 10:00:00'),
(3, 'iPhone XS Max', 'x', 329, 10, '', '', 'Space Gray:#535150|Silver:#e3e4e6|Gold:#e8cfae', 'Eng katta 6.5" OLED ekran va uzoq ishlaydigan batareya.', 'XS bilan bir xil quvvat, lekin 6.5 dyuymli katta ekran va sig''imi kattaroq batareya bilan. Video, o''yin va ish uchun qulay.', 'Displey: 6.5" Super Retina OLED, 2688×1242 (458 ppi) | Protsessor: Apple A12 Bionic | RAM: 4 GB | Xotira: 64 / 256 / 512 GB | Asosiy kamera: Ikkita 12 MP (keng f/1.8 + tele f/2.4), OIS, Smart HDR | Batareya: 3174 mAh | Old kamera: 7 MP TrueDepth, f/2.2 | Video (Apple): 15 soatgacha | Zaryadlash: Lightning; tezkor va simsiz (Qi) | Himoya: IP68 (2 m gacha, 30 daqiqa) | Yorqinlik: 625 nit | Aloqa: 4G LTE, Wi-Fi 5 (MIMO), Bluetooth 5.0, NFC | Autentifikatsiya: Face ID | Korpus: Shisha va zanglamas po''lat | O''lchamlari: 157.5 × 77.4 × 7.7 mm | Og''irligi: 208 g | SIM: nano-SIM + eSIM | Chiqqan yili: 2018 | Chiqqan iOS: iOS 12', 'OLED,6.5"', 'work,game', 0, '2026-10-03 10:00:00'),
(4, 'iPhone 11', '11', 349, 0, 'iphone-11.jpg', 'iphone-11-2.jpg,iphone-11-3.jpg,iphone-11-4.jpg,iphone-11-5.jpg,iphone-11-6.jpg', 'Black:#1f2020|Green:#aee1cd|Yellow:#fae17d|Purple:#d1cddb|White:#f9f6ef|Red:#ba0c2e', 'A13 Bionic, ultra keng kamera va 6 ta quvnoq rang.', 'Ikkita kamera (keng va ultra keng), Night mode va A13 Bionic. Narx va imkoniyat nisbati bo''yicha eng ommabop modellardan biri.', 'Displey: 6.1" Liquid Retina LCD, 1792×828 (326 ppi) | Protsessor: Apple A13 Bionic | RAM: 4 GB | Xotira: 64 / 128 / 256 GB | Asosiy kamera: Ikkita 12 MP (keng f/1.8 + ultra keng f/2.4, 120°), Night mode | Batareya: 3110 mAh | Old kamera: 12 MP TrueDepth, f/2.2 | Video (Apple): 17 soatgacha | Zaryadlash: Lightning; tezkor (18 W) va simsiz (Qi) | Himoya: IP68 (2 m gacha, 30 daqiqa) | Yorqinlik: 625 nit | Aloqa: 4G LTE, Wi-Fi 6, Bluetooth 5.0, NFC | Autentifikatsiya: Face ID | Korpus: Alyuminiy va shisha | O''lchamlari: 150.9 × 75.7 × 8.3 mm | Og''irligi: 194 g | SIM: nano-SIM + eSIM | Chiqqan yili: 2019 | Chiqqan iOS: iOS 13', 'Top', 'study,work,game', 12, '2026-10-04 10:00:00'),
(5, 'iPhone 11 Pro', '11', 449, 0, 'iphone-11-pro.jpg', 'iphone-11-pro-2.jpg,iphone-11-pro-3.jpg,iphone-11-pro-4.jpg,iphone-11-pro-5.jpg', 'Space Gray:#535150|Silver:#ebebe3|Gold:#fad7bd|Midnight Green:#4e5851', 'Uch kamera, Super Retina XDR OLED va po''lat korpus.', 'Birinchi "Pro" iPhone: uchta 12 MP kamera (keng, ultra keng, tele), yorqin XDR ekran va zanglamas po''lat ramka.', 'Displey: 5.8" Super Retina XDR OLED, 2436×1125 (458 ppi) | Protsessor: Apple A13 Bionic | RAM: 4 GB | Xotira: 64 / 256 / 512 GB | Asosiy kamera: Uchta 12 MP (keng + ultra keng + tele 2×), OIS, Night mode | Batareya: 3046 mAh | Old kamera: 12 MP TrueDepth, f/2.2 | Video (Apple): 18 soatgacha | Zaryadlash: Lightning; 18 W adapter bilan, simsiz (Qi) | Himoya: IP68 (4 m gacha, 30 daqiqa) | Yorqinlik: 800 nit (HDR 1200 nit) | Aloqa: 4G LTE, Wi-Fi 6, Bluetooth 5.0, NFC | Autentifikatsiya: Face ID | Korpus: Zanglamas po''lat va matli shisha | O''lchamlari: 144.0 × 71.4 × 8.1 mm | Og''irligi: 188 g | SIM: nano-SIM + eSIM | Chiqqan yili: 2019 | Chiqqan iOS: iOS 13', 'Pro,OLED', 'work,game', 4, '2026-10-05 10:00:00'),
(6, 'iPhone 11 Pro Max', '11', 499, 0, '', '', 'Space Gray:#535150|Silver:#ebebe3|Gold:#fad7bd|Midnight Green:#4e5851', 'Pro imkoniyatlari 6.5" ekran va eng uzoq batareya bilan.', '11 Pro ning katta varianti: 6.5 dyuymli XDR ekran va 11 seriyadagi eng sig''imli batareya.', 'Displey: 6.5" Super Retina XDR OLED, 2688×1242 (458 ppi) | Protsessor: Apple A13 Bionic | RAM: 4 GB | Xotira: 64 / 256 / 512 GB | Asosiy kamera: Uchta 12 MP (keng + ultra keng + tele 2×), OIS, Night mode | Batareya: 3969 mAh | Old kamera: 12 MP TrueDepth, f/2.2 | Video (Apple): 20 soatgacha | Zaryadlash: Lightning; 18 W adapter bilan, simsiz (Qi) | Himoya: IP68 (4 m gacha, 30 daqiqa) | Yorqinlik: 800 nit (HDR 1200 nit) | Aloqa: 4G LTE, Wi-Fi 6, Bluetooth 5.0, NFC | Autentifikatsiya: Face ID | Korpus: Zanglamas po''lat va matli shisha | O''lchamlari: 158.0 × 77.8 × 8.1 mm | Og''irligi: 226 g | SIM: nano-SIM + eSIM | Chiqqan yili: 2019 | Chiqqan iOS: iOS 13', 'Pro,OLED', 'work,game', 2, '2026-10-06 10:00:00'),
(7, 'iPhone 12', '12', 399, 0, 'iphone-12.jpg', 'iphone-12-2.jpg,iphone-12-3.jpg,iphone-12-4.jpg,iphone-12-5.jpg,iphone-12-6.jpg', 'Black:#1f2020|White:#f9f6ef|Red:#bf0013|Green:#b6dcc6|Blue:#276ca3|Purple:#b8afe6', '5G, MagSafe, OLED ekran va yassi qirrali dizayn.', 'Yangi dizayn, OLED ekran, Ceramic Shield oynasi, 5G va MagSafe aksessuarlari bilan ishlash. A14 Bionic protsessori.', 'Displey: 6.1" Super Retina XDR OLED, 2532×1170 (460 ppi) | Protsessor: Apple A14 Bionic | RAM: 4 GB | Xotira: 64 / 128 / 256 GB | Asosiy kamera: Ikkita 12 MP (keng f/1.6 + ultra keng f/2.4), Night mode | Batareya: 2815 mAh | Old kamera: 12 MP TrueDepth, f/2.2 | Video (Apple): 17 soatgacha | Zaryadlash: Lightning; MagSafe 15 W, simsiz (Qi) | Himoya: IP68 (6 m gacha, 30 daqiqa) | Yorqinlik: 625 nit (HDR 1200 nit) | Aloqa: 5G, Wi-Fi 6, Bluetooth 5.0, NFC | Autentifikatsiya: Face ID | Korpus: Alyuminiy va Ceramic Shield | O''lchamlari: 146.7 × 71.5 × 7.4 mm | Og''irligi: 164 g | SIM: nano-SIM + eSIM | Chiqqan yili: 2020 | Chiqqan iOS: iOS 14', '5G,OLED', 'study,work,game', 8, '2026-10-07 10:00:00'),
(8, 'iPhone 12 Pro', '12', 549, 8, 'iphone-12-pro.jpg', 'iphone-12-pro-2.jpg,iphone-12-pro-3.jpg,iphone-12-pro-4.jpg,iphone-12-pro-5.jpg,iphone-12-pro-6.jpg', 'Graphite:#54524f|Silver:#e3e4e1|Gold:#fbd7a6|Pacific Blue:#2e596c', 'Uch kamera, LiDAR skaner va zanglamas po''lat ramka.', '12 ning Pro varianti: 6 GB RAM, tele kamera, LiDAR skaneri (qorong''ida tez fokus) va po''lat korpus.', 'Displey: 6.1" Super Retina XDR OLED, 2532×1170 (460 ppi) | Protsessor: Apple A14 Bionic | RAM: 6 GB | Xotira: 128 / 256 / 512 GB | Asosiy kamera: Uchta 12 MP (keng f/1.6 + ultra keng + tele 2×), LiDAR | Batareya: 2815 mAh | Old kamera: 12 MP TrueDepth, f/2.2 | Video (Apple): 17 soatgacha | Zaryadlash: Lightning; MagSafe 15 W, simsiz (Qi) | Himoya: IP68 (6 m gacha, 30 daqiqa) | Yorqinlik: 800 nit (HDR 1200 nit) | Aloqa: 5G, Wi-Fi 6, Bluetooth 5.0, NFC | Autentifikatsiya: Face ID | Korpus: Zanglamas po''lat va Ceramic Shield | O''lchamlari: 146.7 × 71.5 × 7.4 mm | Og''irligi: 189 g | SIM: nano-SIM + eSIM | Chiqqan yili: 2020 | Chiqqan iOS: iOS 14', 'Pro,5G', 'work,game', 6, '2026-10-08 10:00:00'),
(9, 'iPhone 12 Pro Max', '12', 649, 0, '', '', 'Graphite:#54524f|Silver:#e3e4e1|Gold:#fbd7a6|Pacific Blue:#2e596c', 'Eng katta 6.7" ekran va kuchaytirilgan asosiy kamera.', '12 seriyadagi flagman: 6.7 dyuymli ekran, kattaroq sensorli kamera (sensor-shift OIS) va uzoq ishlaydigan batareya.', 'Displey: 6.7" Super Retina XDR OLED, 2778×1284 (458 ppi) | Protsessor: Apple A14 Bionic | RAM: 6 GB | Xotira: 128 / 256 / 512 GB | Asosiy kamera: Uchta 12 MP (keng sensor-shift OIS + ultra keng + tele 2.5×), LiDAR | Batareya: 3687 mAh | Old kamera: 12 MP TrueDepth, f/2.2 | Video (Apple): 20 soatgacha | Zaryadlash: Lightning; MagSafe 15 W, simsiz (Qi) | Himoya: IP68 (6 m gacha, 30 daqiqa) | Yorqinlik: 800 nit (HDR 1200 nit) | Aloqa: 5G, Wi-Fi 6, Bluetooth 5.0, NFC | Autentifikatsiya: Face ID | Korpus: Zanglamas po''lat va Ceramic Shield | O''lchamlari: 160.8 × 78.1 × 7.4 mm | Og''irligi: 228 g | SIM: nano-SIM + eSIM | Chiqqan yili: 2020 | Chiqqan iOS: iOS 14', 'Pro,5G', 'work,game', 0, '2026-10-09 10:00:00');
