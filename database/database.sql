-- Database Design for Car Sales Website
-- Based on the website structure and features

-- Create database
CREATE DATABASE IF NOT EXISTS tnd_auto;
USE tnd_auto;

-- Users table for authentication and profiles
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    role ENUM('user', 'admin') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Categories for cars (sedan, SUV, truck, etc.)
CREATE TABLE categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Cars table for vehicle listings
CREATE TABLE cars (
    id INT PRIMARY KEY AUTO_INCREMENT,
    brand VARCHAR(50) NOT NULL,
    model VARCHAR(50) NOT NULL,
    year INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    description TEXT,
    image VARCHAR(255),
    stock_quantity INT DEFAULT 0,
    category_id INT,
    featured BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Orders table for purchases
CREATE TABLE orders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending',
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    shipping_address TEXT,
    payment_method VARCHAR(50),
    notes TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Order items (for multiple cars per order)
CREATE TABLE order_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    car_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    price DECIMAL(10,2) NOT NULL, -- Price at time of order
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (car_id) REFERENCES cars(id) ON DELETE CASCADE
);

-- News/Announcements table
CREATE TABLE news (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    image VARCHAR(255),
    published_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    author_id INT,
    status ENUM('draft', 'published') DEFAULT 'published',
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Quote requests table (for quote-request.html)
CREATE TABLE quotes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    car_id INT,
    name VARCHAR(100),
    email VARCHAR(100),
    phone VARCHAR(20),
    message TEXT,
    status ENUM('pending', 'responded', 'closed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    responded_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (car_id) REFERENCES cars(id) ON DELETE SET NULL
);

-- Contact inquiries table (for contact.html)
CREATE TABLE contacts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    subject VARCHAR(255),
    message TEXT NOT NULL,
    status ENUM('new', 'read', 'responded') DEFAULT 'new',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Indexes for better performance
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_username ON users(username);
CREATE INDEX idx_cars_brand ON cars(brand);
CREATE INDEX idx_cars_category ON cars(category_id);
CREATE INDEX idx_cars_featured ON cars(featured);
CREATE INDEX idx_orders_user ON orders(user_id);
CREATE INDEX idx_orders_status ON orders(status);
CREATE INDEX idx_order_items_order ON order_items(order_id);
CREATE INDEX idx_news_published ON news(published_date);
CREATE INDEX idx_quotes_status ON quotes(status);
CREATE INDEX idx_contacts_status ON contacts(status);

-- Insert some sample data
INSERT INTO categories (name, description) VALUES
('Sedan', 'Comfortable family cars'),
('SUV', 'Sport Utility Vehicles'),
('Truck', 'Pickup trucks'),
('Sports Car', 'High-performance vehicles'),
('Electric', 'Electric and hybrid vehicles'),
('Hatchback', 'Compact and efficient cars'),
('Coupe', 'Stylish two-door vehicles'),
('Convertible', 'Open-top cars for enjoyable drives'),
('Wagon', 'Versatile family vehicles'),
('Luxury', 'Premium and high-end automobiles');

INSERT INTO users (username, email, password, full_name, phone, address, role) VALUES
('admin', 'admin@carsales.com', '$2y$10$hashedpassword', 'Administrator', '0123456789', '123 Admin Street, City, Country', 'admin'),
('user1', 'user1@example.com', '$2y$10$hashedpassword', 'John Doe', '0987654321', '456 User Ave, City, Country', 'user'),
('user2', 'user2@example.com', '$2y$10$hashedpassword', 'Jane Smith', '0111111111', '789 Customer Blvd, City, Country', 'user'),
('user3', 'user3@example.com', '$2y$10$hashedpassword', 'Bob Johnson', '0222222222', '101 Client Rd, City, Country', 'user'),
('user4', 'user4@example.com', '$2y$10$hashedpassword', 'Alice Brown', '0333333333', '202 Buyer St, City, Country', 'user'),
('user5', 'user5@example.com', '$2y$10$hashedpassword', 'Charlie Wilson', '0444444444', '303 Shopper Ln, City, Country', 'user');

INSERT INTO cars (brand, model, year, price, description, image, stock_quantity, category_id, featured) VALUES
('Toyota', 'Camry', 2023, 25000.00, 'Reliable and fuel-efficient sedan perfect for daily commuting.', 'Assers/Image/toyota-camry.jpg', 10, 1, TRUE),
('Honda', 'CR-V', 2023, 28000.00, 'Popular SUV with excellent safety ratings and spacious interior.', 'Assers/Image/honda-crv.jpg', 8, 2, TRUE),
('Ford', 'F-150', 2023, 35000.00, 'Powerful truck built for work and adventure.', 'Assers/Image/ford-f150.jpg', 5, 3, FALSE),
('Tesla', 'Model 3', 2023, 45000.00, 'Electric sedan with cutting-edge technology and zero emissions.', 'Assers/Image/tesla-model3.jpg', 3, 5, TRUE),
('BMW', '3 Series', 2023, 41000.00, 'Luxury sedan combining performance and comfort.', 'Assers/Image/bmw-3series.jpg', 6, 1, FALSE),
('Mercedes-Benz', 'GLE', 2023, 55000.00, 'Premium SUV with advanced features and elegant design.', 'Assers/Image/mercedes-gle.jpg', 4, 2, TRUE),
('Chevrolet', 'Silverado', 2023, 38000.00, 'Versatile pickup truck for all your hauling needs.', 'Assers/Image/chevrolet-silverado.jpg', 7, 3, FALSE),
('Porsche', '911', 2023, 120000.00, 'Iconic sports car delivering unmatched performance.', 'Assers/Image/porsche-911.jpg', 2, 4, TRUE),
('Nissan', 'Leaf', 2023, 32000.00, 'Affordable electric car for eco-conscious drivers.', 'Assers/Image/nissan-leaf.jpg', 9, 5, FALSE),
('Audi', 'A4', 2023, 42000.00, 'Luxury sedan with sophisticated technology.', 'Assers/Image/audi-a4.jpg', 5, 1, FALSE),
('Jeep', 'Grand Cherokee', 2023, 38000.00, 'Rugged SUV ready for any terrain.', 'Assers/Image/jeep-grand-cherokee.jpg', 6, 2, TRUE),
('Ram', '1500', 2023, 40000.00, 'Heavy-duty truck with impressive towing capacity.', 'Assers/Image/ram-1500.jpg', 4, 3, FALSE),
('Ferrari', '488', 2023, 330000.00, 'Exotic supercar for the ultimate driving experience.', 'Assers/Image/ferrari-488.jpg', 1, 4, TRUE),
('Hyundai', 'Ioniq 5', 2023, 43000.00, 'Modern electric crossover with innovative design.', 'Assers/Image/hyundai-ioniq5.jpg', 7, 5, FALSE),
('Volkswagen', 'Golf', 2023, 24000.00, 'Compact hatchback known for reliability and fun driving.', 'Assers/Image/volkswagen-golf.jpg', 12, 6, TRUE),
('Mazda', 'MX-5 Miata', 2023, 28000.00, 'Classic convertible roadster for pure driving pleasure.', 'Assers/Image/mazda-mx5.jpg', 3, 8, TRUE),
('Subaru', 'Outback', 2023, 29000.00, 'Versatile wagon with all-wheel drive capability.', 'Assers/Image/subaru-outback.jpg', 8, 9, FALSE),
('Lexus', 'LS', 2023, 60000.00, 'Flagship luxury sedan with unparalleled comfort.', 'Assers/Image/lexus-ls.jpg', 2, 10, TRUE);

INSERT INTO orders (user_id, total_amount, status, shipping_address, payment_method, notes) VALUES
(2, 25000.00, 'delivered', '456 User Ave, City, Country', 'Credit Card', 'Delivered successfully'),
(3, 28000.00, 'shipped', '789 Customer Blvd, City, Country', 'Bank Transfer', 'In transit'),
(4, 41000.00, 'processing', '101 Client Rd, City, Country', 'Cash on Delivery', 'Processing order'),
(5, 55000.00, 'confirmed', '202 Buyer St, City, Country', 'Credit Card', 'Confirmed and ready for shipping'),
(6, 120000.00, 'pending', '303 Shopper Ln, City, Country', 'Bank Transfer', 'Awaiting payment confirmation');

INSERT INTO order_items (order_id, car_id, quantity, price) VALUES
(1, 1, 1, 25000.00),
(2, 2, 1, 28000.00),
(3, 5, 1, 41000.00),
(4, 6, 1, 55000.00),
(5, 8, 1, 120000.00);

INSERT INTO news (title, content, image, author_id, status) VALUES
('New Toyota Camry Arrives', 'We are excited to announce the arrival of the all-new Toyota Camry 2023. This reliable sedan offers improved fuel efficiency and advanced safety features.', 'Assers/Image/news-camry.jpg', 1, 'published'),
('Electric Vehicles on the Rise', 'The demand for electric vehicles continues to grow. Check out our latest Tesla Model 3 and Nissan Leaf models now available in stock.', 'Assers/Image/news-electric.jpg', 1, 'published'),
('SUV Safety Features', 'Modern SUVs come equipped with the latest safety technologies. Learn about the Honda CR-V and Jeep Grand Cherokee safety features.', 'Assers/Image/news-suv-safety.jpg', 1, 'published'),
('Luxury Car Maintenance Tips', 'Keep your luxury vehicle in top condition with these maintenance tips for BMW, Mercedes-Benz, and Audi models.', 'Assers/Image/news-luxury-tips.jpg', 1, 'published'),
('Truck Buying Guide', 'Considering a pickup truck? Our guide covers the Ford F-150, Chevrolet Silverado, and Ram 1500 options.', 'Assers/Image/news-truck-guide.jpg', 1, 'published');

INSERT INTO quotes (user_id, car_id, name, email, phone, message, status) VALUES
(NULL, 4, 'Mike Johnson', 'mike@example.com', '0555555555', 'Interested in the Tesla Model 3. Can you provide more details on battery life and charging options?', 'pending'),
(2, 6, 'John Doe', 'user1@example.com', '0987654321', 'I would like a quote for the Mercedes-Benz GLE. What financing options are available?', 'responded'),
(NULL, 8, 'Sarah Davis', 'sarah@example.com', '0666666666', 'Considering the Porsche 911. Please send me pricing and availability information.', 'pending'),
(4, 10, 'Bob Johnson', 'user3@example.com', '0222222222', 'Need a quote for the Audi A4. Any current promotions or discounts?', 'responded'),
(NULL, 16, 'Emma Wilson', 'emma@example.com', '0777777777', 'Interested in the Mazda MX-5 Miata. Can you arrange a test drive?', 'pending');

INSERT INTO contacts (name, email, phone, subject, message, status) VALUES
('David Lee', 'david@example.com', '0888888888', 'General Inquiry', 'I have questions about your car warranty policies. Please contact me.', 'new'),
('Lisa Chen', 'lisa@example.com', '0999999999', 'Service Request', 'Need to schedule maintenance for my Toyota Camry. What services do you offer?', 'read'),
('Robert Taylor', 'robert@example.com', '0101010101', 'Feedback', 'Great experience purchasing from your dealership. The Honda CR-V exceeded my expectations!', 'responded'),
('Maria Garcia', 'maria@example.com', '0111111111', 'Complaint', 'There was an issue with my recent order delivery. Please look into this.', 'new'),
('James Wilson', 'james@example.com', '0121212121', 'Partnership Inquiry', 'Interested in potential business partnership opportunities with your dealership.', 'read');