-- ============================================================================
-- 1. Sample Users (10 records: user_id 1..10)
-- ============================================================================
INSERT INTO users (username, password_hash, full_name, email, phone_number, role, profile_photo) VALUES
('admin_willem', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Willem Tan', 'willem.admin@willemmart.my', '012-3456789', 'admin', 'admin_willem.jpg'),
('admin_siti',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Siti Nurhaliza', 'siti.admin@willemmart.my', '013-9876543', 'admin', 'admin_siti.jpg'),
('ahmad_k',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Ahmad Kamil', 'ahmad.kamil@example.com', '016-2233445', 'member', 'ahmad_k.jpg'),
('mei_ling',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Lim Mei Ling', 'meiling.lim@example.com', '017-5566778', 'member', 'mei_ling.jpg'),
('rajesh_n',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Rajesh Nair', 'rajesh.nair@example.com', '018-8899001', 'member', NULL),
('farah_z',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Farah Zulkifli', 'farah.z@example.com', '019-3344556', 'member', 'farah_z.jpg'),
('jason_lim',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Jason Lim', 'jason.lim@example.com', '011-23456789', 'member', NULL),
('nurul_h',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Nurul Huda', 'nurul.huda@example.com', '014-7788990', 'member', 'nurul_h.jpg'),
('daniel_c',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Daniel Chong', 'daniel.chong@example.com', '012-9988776', 'member', NULL),
('priya_m',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Priya Menon', 'priya.menon@example.com', '016-6655443', 'member', 'priya_m.jpg');

-- ============================================================================
-- 2. Sample Categories (10 records: category_id 1..10)
-- ============================================================================
INSERT INTO categories (category_name, category_description) VALUES
('Fresh Produce', 'Daily farm-fresh vegetables, leafy greens, and seasonal fruits.'),
('Dairy & Eggs', 'Fresh milk, farm eggs, yogurt, butter, and cheese.'),
('Rice & Grains', 'White rice, jasmine rice, basmati, oats, and whole grains.'),
('Beverages', 'Tea, coffee, bottled water, juices, and soft drinks.'),
('Bakery & Bread', 'Sandwich loaves, buns, wraps, and breakfast pastries.'),
('Meat & Poultry', 'Fresh chicken cuts, beef, mutton, and marinated meats.'),
('Seafood', 'Fresh fish fillets, prawns, squid, and frozen seafood.'),
('Pantry & Condiments', 'Cooking oil, soy sauce, spices, canned goods, and noodles.'),
('Snacks & Biscuits', 'Crackers, potato chips, nuts, chocolates, and cookies.'),
('Household & Cleaning', 'Dishwashing liquid, laundry detergent, tissues, and trash bags.');

-- ============================================================================
-- 3. Sample Products (10 records: product_id 1..10)
-- ============================================================================
INSERT INTO products (category_id, product_name, product_description, price, stock_quantity, product_image) VALUES
(1, 'Cameron Highland Broccoli 500g', 'Crisp highland broccoli florets packed fresh.', 5.80, 60, 'broccoli_500g.jpg'),
(1, ' Cavendish Bananas 1kg', 'Sweet ripe yellow bananas ideal for snacking or baking.', 4.90, 85, 'bananas_1kg.jpg'),
(2, 'Farm Fresh Grade A Eggs (10s)', 'Clean Grade A eggs sourced from local poultry farms.', 6.50, 120, 'eggs_10s.jpg'),
(2, 'Fresh Pasteurized Milk 1L', 'Chilled full-cream fresh milk for daily breakfast.', 7.40, 45, 'milk_1l.jpg'),
(3, ' fragrant Jasmine Rice 5kg', 'Aromatic long-grain white jasmine rice bag.', 26.90, 50, 'jasmine_rice_5kg.jpg'),
(4, 'Classic Teh Tarik Premix (15 sachets)', 'Rich Malaysian milk tea sachets for quick preparation.', 13.50, 75, 'teh_tarik_15s.jpg'),
(5, 'Soft White Sandwich Loaf 400g', 'Sliced soft white bread loaf for toast and sandwiches.', 3.20, 90, 'white_loaf_400g.jpg'),
(6, 'Fresh Chicken Drumsticks 1kg', 'Skin-on chicken drumsticks suitable for frying or stews.', 14.80, 40, 'chicken_drumsticks_1kg.jpg'),
(8, 'Pure Sunflower Cooking Oil 2L', 'Light golden cooking oil for everyday stir-frying.', 18.90, 55, 'sunflower_oil_2l.jpg'),
(10, 'Lemon Dishwashing Liquid 900ml', 'Grease-cutting dish soap with fresh lemon scent.', 6.90, 70, 'dish_soap_900ml.jpg');

INSERT INTO products (category_id, product_name, product_description, price, stock_quantity, product_image) VALUES
(1, 'Red Apple 1kg', 'Crisp and sweet fresh red apples packed in a 1kg bag.', 8.90, 65, 'red_apples_1kg.jpg'),
(1, 'Fresh Carrots 500g', 'Crunchy fresh orange carrots ideal for soups and stir-fries.', 3.80, 80, 'carrots_500g.jpg'),
(2, 'Greek Yogurt 500g', 'Thick and creamy plain Greek yogurt for healthy breakfasts.', 12.50, 35, 'greek_yogurt_500g.jpg'),
(2, 'Cheddar Cheese 200g', 'Rich sliced natural cheddar cheese for sandwiches and burgers.', 15.90, 40, 'cheddar_cheese_200g.jpg'),
(3, 'Brown Rice 2kg', 'Nutritious whole-grain brown rice rich in dietary fiber.', 18.50, 50, 'brown_rice_2kg.jpg'),
(4, 'Mineral Water 1.5L', 'Refreshing natural mineral water bottled for daily hydration.', 2.50, 150, 'mineral_water_1_5l.jpg'),
(9, 'Chocolate Cookies 300g', 'Crunchy cookies loaded with rich chocolate chips.', 9.90, 60, 'chocolate_cookies_300g.jpg'),
(7, 'Frozen Prawns 500g', 'Peeled and deveined frozen raw prawns ready for cooking.', 32.90, 25, 'frozen_prawns_500g.jpg'),
(6, 'Chicken Nuggets 500g', 'Crispy golden original-recipe chicken nuggets pack.', 16.90, 45, 'chicken_nuggets_500g.jpg'),
(10, 'Laundry Detergent 2kg', 'Concentrated floral-scent liquid detergent for deep cleaning.', 25.90, 30, 'laundry_detergent_2kg.jpg');

-- ============================================================================
-- 4. Sample Cart Items (10 records: cart_item_id 1..10)
-- ============================================================================
INSERT INTO cart_items (user_id, product_id, quantity) VALUES
(3, 1, 2),
(3, 3, 1),
(4, 5, 1),
(4, 6, 2),
(5, 2, 3),
(6, 7, 2),
(6, 8, 1),
(7, 4, 2),
(8, 9, 1),
(10, 10, 2);

-- ============================================================================
-- 5. Sample Orders (10 records: order_id 1..10)
-- ============================================================================
INSERT INTO orders (user_id, total_amount, order_status, shipping_address) VALUES
(3,  18.10, 'Delivered',  'No. 12, Jalan Kenari 4, Bandar Puchong Jaya, 47100 Puchong, Selangor'),
(4,  53.90, 'Delivered',  'No. 88, Lorong Setia 2, Taman Setia, 42700 Banting, Selangor'),
(5,  29.50, 'Completed',  'Block C-14-05, Residensi PV12, Jalan Genting Kelang, 53300 Kuala Lumpur'),
(6,  24.40, 'Processing', 'No. 25, Jalan SS15/4D, 47500 Subang Jaya, Selangor'),
(7,  41.70, 'Pending',    'No. 7, Persiaran Tropika, Taman Tropika, 43000 Kajang, Selangor'),
(8,  18.90, 'Delivered',  'No. 103, Jalan Meru 11, Klang, 41050 Selangor'),
(9,  33.40, 'Cancelled',  'No. 19, Jalan Ara SD 7/3, Bandar Sri Damansara, 52200 Kuala Lumpur'),
(10, 20.30, 'Processing', 'No. 54, Jalan Ecohill 1/2, Semenyih, 43500 Selangor'),
(3,  26.90, 'Completed',  'No. 12, Jalan Kenari 4, Bandar Puchong Jaya, 47100 Puchong, Selangor'),
(4,  13.80, 'Pending',    'No. 88, Lorong Setia 2, Taman Setia, 42700 Banting, Selangor');

-- ============================================================================
-- 6. Sample Order Items (10 records: order_item_id 1..10)
-- ============================================================================
INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES
(1,  1, 2, 5.80),
(1,  3, 1, 6.50),
(2,  5, 1, 26.90),
(2,  6, 2, 13.50),
(3,  2, 3, 4.90),
(4,  7, 2, 3.20),
(5,  4, 2, 7.40),
(6,  9, 1, 18.90),
(8, 10, 2, 6.90),
(9,  5, 1, 26.90);