CREATE TABLE members (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    is_staff BOOLEAN NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE products (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    category VARCHAR(24) NOT NULL,
    tax_class VARCHAR(12) NOT NULL,
    base_price INT UNSIGNED NOT NULL,
    stock INT UNSIGNED NOT NULL,
    chilled BOOLEAN NOT NULL DEFAULT 0,
    description VARCHAR(500) NOT NULL,
    photo VARCHAR(16) NOT NULL,
    revision INT UNSIGNED NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE orders (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    member_id INT UNSIGNED NOT NULL,
    checkout_key CHAR(32) NOT NULL UNIQUE,
    payment_reference CHAR(29) NOT NULL UNIQUE,
    ordered_at DATETIME NOT NULL,
    address VARCHAR(200) NOT NULL,
    delivery_date DATE NULL,
    note VARCHAR(500) NOT NULL,
    subtotal BIGINT UNSIGNED NOT NULL,
    shipping INT UNSIGNED NOT NULL,
    gift_fee INT UNSIGNED NOT NULL DEFAULT 0,
    discount INT UNSIGNED NOT NULL DEFAULT 0,
    coupon_code VARCHAR(20) NULL,
    chilled_fee INT UNSIGNED NOT NULL DEFAULT 0,
    status VARCHAR(20) NOT NULL DEFAULT '受付済み',
    INDEX (member_id, id),
    FOREIGN KEY (member_id) REFERENCES members(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE order_items (
    order_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    name VARCHAR(100) NOT NULL,
    unit_price INT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    PRIMARY KEY (order_id, product_id),
    FOREIGN KEY (order_id) REFERENCES orders(id),
    FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
