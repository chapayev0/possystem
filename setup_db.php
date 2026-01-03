<?php
// setup_db.php
require_once 'config/db_connect.php';

try {
    // 1. Users Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        role ENUM('admin', 'cashier') DEFAULT 'cashier',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // 2. Categories Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        slug VARCHAR(100) NOT NULL UNIQUE
    )");

    // 3. Products Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS products (
        id INT AUTO_INCREMENT PRIMARY KEY,
        category_id INT,
        name VARCHAR(100) NOT NULL,
        description TEXT,
        price DECIMAL(10, 2) NOT NULL,
        stock INT DEFAULT 0,
        image VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
    )");

    // 4. Orders Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        total_amount DECIMAL(10, 2) NOT NULL,
        payment_method VARCHAR(50),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id)
    )");

    // 5. Order Items Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS order_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT,
        product_id INT,
        quantity INT NOT NULL,
        price DECIMAL(10, 2) NOT NULL,
        FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES products(id)
    )");

    echo "Tables created successfully.<br>";

    // --- SEED DATA ---

    // Admin User
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
    $stmt->execute(['admin']);
    if ($stmt->fetchColumn() == 0) {
        $password = password_hash('password', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
        $stmt->execute(['admin', $password, 'admin']);
        echo "Admin user created (user: admin, pass: password).<br>";
    }

    // Categories
    $categories = [
        ['name' => 'Coffee', 'slug' => 'coffee'],
        ['name' => 'Tea', 'slug' => 'tea'],
        ['name' => 'Pastries', 'slug' => 'pastries'],
        ['name' => 'Sandwiches', 'slug' => 'sandwiches']
    ];

    $stmt = $pdo->prepare("INSERT IGNORE INTO categories (name, slug) VALUES (?, ?)");
    foreach ($categories as $cat) {
        $stmt->execute([$cat['name'], $cat['slug']]);
    }
    echo "Categories seeded.<br>";

    // Products (Mock Data)
    $products = [
        ['category' => 'coffee', 'name' => 'Espresso', 'price' => 2.50, 'image' => '☕'],
        ['category' => 'coffee', 'name' => 'Cappuccino', 'price' => 3.50, 'image' => '☕'],
        ['category' => 'coffee', 'name' => 'Latte', 'price' => 4.00, 'image' => '☕'],
        ['category' => 'tea', 'name' => 'Green Tea', 'price' => 3.00, 'image' => '🍵'],
        ['category' => 'tea', 'name' => 'Earl Grey', 'price' => 3.00, 'image' => '🍵'],
        ['category' => 'pastries', 'name' => 'Croissant', 'price' => 2.75, 'image' => '🥐'],
        ['category' => 'pastries', 'name' => 'Blueberry Muffin', 'price' => 3.25, 'image' => '🧁'],
        ['category' => 'sandwiches', 'name' => 'Ham & Cheese', 'price' => 5.50, 'image' => '🥪']
    ];

    $catStmt = $pdo->prepare("SELECT id FROM categories WHERE slug = ?");
    $prodStmt = $pdo->prepare("INSERT INTO products (category_id, name, price, stock, image) VALUES (?, ?, ?, ?, ?)");

    foreach ($products as $prod) {
        // Check if product exists to avoid dupes on re-run
        $check = $pdo->prepare("SELECT COUNT(*) FROM products WHERE name = ?");
        $check->execute([$prod['name']]);
        if ($check->fetchColumn() == 0) {
            $catStmt->execute([$prod['category']]);
            $catId = $catStmt->fetchColumn();
            $prodStmt->execute([$catId, $prod['name'], $prod['price'], 100, $prod['image']]);
        }
    }
    echo "Products seeded.<br>";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
