CREATE DATABASE santapin;
USE santapin;

CREATE TABLE users (
    user_id VARCHAR(10) PRIMARY KEY,
    nim VARCHAR(20) UNIQUE NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone_number VARCHAR(20) NULL
);

CREATE TABLE menus (
    menu_id VARCHAR(10) PRIMARY KEY,
    menu_name VARCHAR(100) NOT NULL,
    category VARCHAR(50) NOT NULL,
    description TEXT NULL,
    price INT NOT NULL,
    image_path VARCHAR(255) NULL,
    status_menu TINYINT(1) NOT NULL DEFAULT 1
);

CREATE TABLE ingredients (
    ingredient_id VARCHAR(10) PRIMARY KEY,
    ingredient_name VARCHAR(100) NOT NULL,
    unit VARCHAR(20) NOT NULL,
    cost_per_unit INT NOT NULL
);

CREATE TABLE menu_ingredients (
    menu_ingredient_id VARCHAR(10) PRIMARY KEY,
    menu_id VARCHAR(10) NOT NULL,
    ingredient_id VARCHAR(10) NOT NULL,
    quantity_needed DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (menu_id) REFERENCES menus(menu_id) ON DELETE CASCADE,
    FOREIGN KEY (ingredient_id) REFERENCES ingredients(ingredient_id) ON DELETE CASCADE
);

CREATE TABLE orders (
    order_id VARCHAR(10) PRIMARY KEY,
    user_id VARCHAR(10) NOT NULL,
    order_date DATE NOT NULL,
    total_price INT NOT NULL,
    status_order ENUM('menunggu', 'diproses', 'selesai', 'batal') NOT NULL DEFAULT 'menunggu',
    order_note TEXT NULL,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

CREATE TABLE order_details (
    orderdetail_id VARCHAR(10) PRIMARY KEY,
    order_id VARCHAR(10) NOT NULL,
    menu_id VARCHAR(10) NOT NULL,
    quantity INT NOT NULL,
    unit_price INT NOT NULL,
    unit_ingredient_cost INT NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (menu_id) REFERENCES menus(menu_id) ON DELETE RESTRICT
);


-- 1. INSERT DATA MASTER (MENU & BAHAN BAKU)

INSERT INTO menus (menu_id, menu_name, category, description, price, image_path, status_menu) VALUES
('M001', 'Nasi Goreng', 'Makanan', 'Nasi goreng berbumbu gurih dengan telur mata sapi, kerupuk renyah, jeruk limau, serta irisan tomat dan timun segar.', 20000, 'Nasgor.jpeg', 1),
('M002', 'Ayam Geprek', 'Makanan', 'Ayam goreng krispi yang digeprek dengan sambal bawang pedas, disajikan bersama nasi hangat bertabur bawang goreng, daun selada, serta irisan timun dan tomat segar.', 18000, 'Ayam geprek.jpeg', 1),
('M003', 'Mie kenyal berkuah gurih dengan topping ayam kecap manis-gurih, pangsit goreng renyah, sawi hijau, serta taburan daun bawang segar.', 'Makanan', 'Mie ayam original', 15000, 'Mie Ayam.jpeg', 1),
('M004', 'Seduhan daun teh pilihan dengan rasa manis yang pas, disajikan dingin bersama es batu melimpah untuk kesegaran maksimal.', 'Minuman', 'Teh manis dingin', 5000, 'Es Teh Manis.jpeg', 1),
('M005', 'Perasan jeruk alami dengan perpaduan rasa manis dan asam yang menyegarkan, disajikan dingin dengan es batu serta hiasan irisan jeruk segar', 'Minuman', 'Jeruk peras dingin', 7000, 'Es Jeruk.jpeg', 1);

INSERT INTO ingredients (ingredient_id, ingredient_name, unit, cost_per_unit) VALUES
('1001', 'Beras', 'gram', 15),
('1002', 'Telur', 'butir', 2500),
('1003', 'Ayam', 'gram', 40),
('1004', 'Minyak Goreng', 'ml', 20),
('1005', 'Cabai', 'gram', 50),
('1006', 'Teh', 'gram', 100),
('1007', 'Gula', 'gram', 18),
('1008', 'Air', 'ml', 1);

INSERT INTO menu_ingredients (menu_ingredient_id, menu_id, ingredient_id, quantity_needed) VALUES
('M0011', 'M001', '1001', 200),
('M0021', 'M001', '1002', 1),
('M0031', 'M001', '1004', 20),
('M0041', 'M002', '1001', 200),
('M0051', 'M002', '1003', 100),
('M0061', 'M002', '1005', 20),
('M0071', 'M003', '1002', 1),
('M0081', 'M003', '1003', 50),
('M0091', 'M004', '1006', 5),
('M0101', 'M004', '1007', 20),
('M0111', 'M004', '1008', 200);

-- 2. DENORMALISASI LAPORAN
-- a. menampilkan riwayat pemesanan mahasiswa
SELECT o.order_id, u.full_name, o.order_date, m.menu_name, od.quantity, od.unit_price,
       (od.quantity * od.unit_price) AS subtotal, o.status_order
FROM users u
JOIN orders o ON u.user_id = o.user_id
JOIN order_details od ON o.order_id = od.order_id
JOIN menus m ON od.menu_id = m.menu_id
ORDER BY o.order_id;

-- b. menampilkan biaya produksi dan keuntungan setiap menu
SELECT m.menu_id, m.menu_name, m.price AS harga_jual,
       SUM(mi.quantity_needed * i.cost_per_unit) AS total_biaya_bahan,
       m.price - SUM(mi.quantity_needed * i.cost_per_unit) AS estimasi_keuntungan
FROM menus m
JOIN menu_ingredients mi ON m.menu_id = mi.menu_id
JOIN ingredients i ON mi.ingredient_id = i.ingredient_id
GROUP BY m.menu_id, m.menu_name, m.price;

-- c. menampilkan total keuntungan berdasarkan pesanan
SELECT o.order_id, u.full_name, o.status_order,
       SUM(od.quantity * od.unit_price) AS total_penjualan,
       SUM(od.quantity * od.unit_ingredient_cost) AS total_modal,
       SUM(od.quantity * (od.unit_price - od.unit_ingredient_cost)) AS estimasi_keuntungan
FROM users u
JOIN orders o ON u.user_id = o.user_id
JOIN order_details od ON o.order_id = od.order_id
GROUP BY o.order_id, u.full_name, o.status_order;

-- d. menampilkan total penggunaan bahan baku
SELECT o.order_id, i.ingredient_name, i.unit,
       SUM(od.quantity * mi.quantity_needed) AS total_bahan_dibutuhkan,
       i.cost_per_unit,
       SUM(od.quantity * mi.quantity_needed * i.cost_per_unit) AS total_biaya_bahan
FROM orders o
JOIN order_details od ON o.order_id = od.order_id
JOIN menus m ON od.menu_id = m.menu_id
JOIN menu_ingredients mi ON m.menu_id = mi.menu_id
JOIN ingredients i ON mi.ingredient_id = i.ingredient_id
GROUP BY o.order_id, i.ingredient_id, i.ingredient_name, i.unit, i.cost_per_unit;
