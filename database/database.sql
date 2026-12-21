-- Catering & Banquet Hall Booking System (MySQL 8.0.16+ / MariaDB 10.4+)
-- WARNING: re-importing drops these tables and resets all data.
CREATE DATABASE IF NOT EXISTS catering_banquet_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE catering_banquet_db;

DROP TABLE IF EXISTS contact_messages;
DROP TABLE IF EXISTS advance_payments;
DROP TABLE IF EXISTS event_checklists;
DROP TABLE IF EXISTS kitchen_prep_sheets;
DROP TABLE IF EXISTS tasting_sessions;
DROP TABLE IF EXISTS quotation_items;
DROP TABLE IF EXISTS quotations;
DROP TABLE IF EXISTS hall_availability;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS menu_items;
DROP TABLE IF EXISTS catering_menus;
DROP TABLE IF EXISTS hall_amenities;
DROP TABLE IF EXISTS hall_images;
DROP TABLE IF EXISTS banquet_halls;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  phone VARCHAR(15) NOT NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','caterer','client') NOT NULL DEFAULT 'client',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  INDEX idx_users_role (role),
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE banquet_halls (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL UNIQUE,
  description TEXT NOT NULL,
  capacity INT NOT NULL,
  rent DECIMAL(10,2) NOT NULL,
  location VARCHAR(150) NOT NULL,
  serves_veg TINYINT(1) NOT NULL DEFAULT 1,
  serves_nonveg TINYINT(1) NOT NULL DEFAULT 1,
  image VARCHAR(255) NULL,
  floor_plan VARCHAR(255) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  CHECK (capacity > 0),
  CHECK (rent >= 0),
  INDEX idx_hall_location (location),
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE hall_images (
  id INT AUTO_INCREMENT PRIMARY KEY,
  hall_id INT NOT NULL,
  path VARCHAR(255) NOT NULL,
  FOREIGN KEY (hall_id) REFERENCES banquet_halls(id) ON DELETE CASCADE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE hall_amenities (
  id INT AUTO_INCREMENT PRIMARY KEY,
  hall_id INT NOT NULL,
  name VARCHAR(80) NOT NULL,
  UNIQUE KEY uq_amenity (hall_id, name),
  FOREIGN KEY (hall_id) REFERENCES banquet_halls(id) ON DELETE CASCADE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE catering_menus (
  id INT AUTO_INCREMENT PRIMARY KEY,
  caterer_id INT NOT NULL,
  name VARCHAR(120) NOT NULL,
  description TEXT NOT NULL,
  menu_type ENUM('veg','nonveg') NOT NULL,
  price_per_plate DECIMAL(10,2) NOT NULL,
  image VARCHAR(255) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  CHECK (price_per_plate > 0),
  INDEX idx_menu_type_price (menu_type, price_per_plate),
  FOREIGN KEY (caterer_id) REFERENCES users(id),
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE menu_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  menu_id INT NOT NULL,
  name VARCHAR(100) NOT NULL,
  category ENUM('Welcome Drinks','Starters','Main Course','Desserts','Beverages','Other Items') NOT NULL,
  qty_per_guest DECIMAL(8,3) NOT NULL DEFAULT 1,
  unit VARCHAR(20) NOT NULL,
  CHECK (qty_per_guest > 0),
  FOREIGN KEY (menu_id) REFERENCES catering_menus(id) ON DELETE CASCADE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE bookings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  client_id INT NOT NULL,
  hall_id INT NOT NULL,
  menu_id INT NOT NULL,
  event_name VARCHAR(150) NOT NULL,
  event_type VARCHAR(40) NOT NULL,
  event_date DATE NOT NULL,
  shift ENUM('morning','evening') NOT NULL,
  guest_count INT NOT NULL,
  requirements TEXT NULL,
  contact_name VARCHAR(100) NOT NULL,
  contact_phone VARCHAR(15) NOT NULL,
  contact_email VARCHAR(150) NOT NULL,
  status ENUM('pending','approved','confirmed','completed','rejected','cancelled') NOT NULL DEFAULT 'pending',
  CHECK (guest_count > 0),
  INDEX idx_booking_slot (hall_id, event_date, shift),
  INDEX idx_booking_status (status),
  FOREIGN KEY (client_id) REFERENCES users(id),
  FOREIGN KEY (hall_id) REFERENCES banquet_halls(id),
  FOREIGN KEY (menu_id) REFERENCES catering_menus(id),
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE hall_availability (
  id INT AUTO_INCREMENT PRIMARY KEY,
  hall_id INT NOT NULL,
  event_date DATE NOT NULL,
  shift ENUM('morning','evening') NOT NULL,
  status ENUM('held','booked','locked') NOT NULL,
  booking_id INT NULL,
  note VARCHAR(200) NULL,
  UNIQUE KEY uq_slot (hall_id, event_date, shift),
  UNIQUE KEY uq_slot_booking (booking_id),
  FOREIGN KEY (hall_id) REFERENCES banquet_halls(id) ON DELETE CASCADE,
  FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE quotations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id INT NOT NULL UNIQUE,
  guest_count INT NOT NULL,
  price_per_plate DECIMAL(10,2) NOT NULL,
  catering_total DECIMAL(12,2) NOT NULL,
  hall_rent DECIMAL(10,2) NOT NULL,
  additional_total DECIMAL(12,2) NOT NULL DEFAULT 0,
  final_total DECIMAL(12,2) NOT NULL,
  notes VARCHAR(500) NULL,
  status ENUM('sent','approved','rejected') NOT NULL DEFAULT 'sent',
  CHECK (final_total >= 0),
  FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE quotation_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  quotation_id INT NOT NULL,
  description VARCHAR(150) NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  CHECK (amount >= 0),
  FOREIGN KEY (quotation_id) REFERENCES quotations(id) ON DELETE CASCADE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE tasting_sessions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  client_id INT NOT NULL,
  caterer_id INT NOT NULL,
  menu_id INT NOT NULL,
  preferred_date DATE NOT NULL,
  preferred_time TIME NOT NULL,
  attendees INT NOT NULL,
  notes VARCHAR(500) NULL,
  status ENUM('pending','approved','rejected','completed','cancelled') NOT NULL DEFAULT 'pending',
  CHECK (attendees BETWEEN 1 AND 10),
  INDEX idx_tasting_status (status),
  FOREIGN KEY (client_id) REFERENCES users(id),
  FOREIGN KEY (caterer_id) REFERENCES users(id),
  FOREIGN KEY (menu_id) REFERENCES catering_menus(id),
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE kitchen_prep_sheets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id INT NOT NULL,
  item_name VARCHAR(100) NOT NULL,
  category VARCHAR(40) NOT NULL,
  quantity DECIMAL(12,2) NOT NULL,
  unit VARCHAR(20) NOT NULL,
  status ENUM('pending','in_progress','completed') NOT NULL DEFAULT 'pending',
  FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE event_checklists (
  id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id INT NOT NULL,
  task VARCHAR(150) NOT NULL,
  status ENUM('pending','completed') NOT NULL DEFAULT 'pending',
  FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE advance_payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id INT NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  payment_date DATE NOT NULL,
  method VARCHAR(30) NOT NULL,
  transaction_ref VARCHAR(100) NULL UNIQUE,
  CHECK (amount > 0),
  FOREIGN KEY (booking_id) REFERENCES bookings(id),
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE contact_messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL,
  message VARCHAR(1000) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO users (id,name,email,phone,password,role) VALUES
(1,'Admin User','admin@example.com','9876500000','$2y$10$G5Tihq5oE3p4fRF.VqdRjuLbUByXnzt7zvU2df5abmqc7oxCuL2Fi','admin'),
(2,'Royal Feast Caterers','caterer@example.com','9876500001','$2y$10$G5Tihq5oE3p4fRF.VqdRjuLbUByXnzt7zvU2df5abmqc7oxCuL2Fi','caterer'),
(3,'Spice Route Kitchen','spice@example.com','9876500002','$2y$10$G5Tihq5oE3p4fRF.VqdRjuLbUByXnzt7zvU2df5abmqc7oxCuL2Fi','caterer'),
(4,'Green Leaf Catering','greenleaf@example.com','9876500003','$2y$10$G5Tihq5oE3p4fRF.VqdRjuLbUByXnzt7zvU2df5abmqc7oxCuL2Fi','caterer'),
(5,'Rahul Sharma','client@example.com','9876500004','$2y$10$G5Tihq5oE3p4fRF.VqdRjuLbUByXnzt7zvU2df5abmqc7oxCuL2Fi','client'),
(6,'Priya Verma','priya@example.com','9876500005','$2y$10$G5Tihq5oE3p4fRF.VqdRjuLbUByXnzt7zvU2df5abmqc7oxCuL2Fi','client'),
(7,'Amit Patel','amit@example.com','9876500006','$2y$10$G5Tihq5oE3p4fRF.VqdRjuLbUByXnzt7zvU2df5abmqc7oxCuL2Fi','client');

INSERT INTO banquet_halls (id,name,description,capacity,rent,location,serves_veg,serves_nonveg,image,floor_plan) VALUES
(1,'Royal Banquet Hall','A grand hall with chandeliers and a wide stage, ideal for weddings.',500,50000,'Vaishali Nagar, Jaipur',1,1,'assets/images/hall1.jpg','assets/images/floor1.png'),
(2,'Emerald Garden Palace','Open lawn joined to an indoor hall for large receptions.',800,85000,'Tonk Road, Jaipur',1,1,'assets/images/hall2.jpg','assets/images/floor2.png'),
(3,'Lotus Convention Hall','Quiet, well-equipped hall for corporate and family events.',300,35000,'C-Scheme, Jaipur',1,0,'assets/images/hall3.jpg','assets/images/floor1.png'),
(4,'Maharaja Mahal','Heritage-style interiors with royal decor.',1000,120000,'Amer Road, Jaipur',1,1,'assets/images/hall4.jpg','assets/images/floor2.png'),
(5,'Sunset Pavilion','Cosy pavilion for birthdays and engagements.',150,20000,'Malviya Nagar, Jaipur',1,1,'assets/images/hall5.jpg','assets/images/floor1.png'),
(6,'Pearl Celebration Hall','Modern hall with flexible seating.',400,45000,'Mansarovar, Jaipur',1,0,'assets/images/hall6.jpg','assets/images/floor2.png');

INSERT INTO hall_images (hall_id,path) VALUES
(1,'assets/images/hall2.jpg'),
(2,'assets/images/hall3.jpg'),
(3,'assets/images/hall4.jpg'),
(4,'assets/images/hall5.jpg'),
(5,'assets/images/hall6.jpg'),
(6,'assets/images/hall1.jpg'),
(1,'assets/images/hall3.jpg'),
(2,'assets/images/hall4.jpg'),
(3,'assets/images/hall5.jpg'),
(4,'assets/images/hall6.jpg'),
(5,'assets/images/hall1.jpg'),
(6,'assets/images/hall2.jpg');

INSERT INTO hall_amenities (hall_id,name) VALUES
(1,'Air Conditioning'),
(1,'Parking'),
(1,'Stage'),
(1,'Power Backup'),
(1,'Bridal Room'),
(1,'Lawn'),
(2,'Air Conditioning'),
(2,'Parking'),
(2,'Stage'),
(2,'Power Backup'),
(2,'Bridal Room'),
(2,'Lawn'),
(3,'Air Conditioning'),
(3,'Parking'),
(3,'Stage'),
(3,'Power Backup'),
(3,'Projector'),
(4,'Air Conditioning'),
(4,'Parking'),
(4,'Stage'),
(4,'Power Backup'),
(4,'Bridal Room'),
(4,'Lawn'),
(5,'Air Conditioning'),
(5,'Parking'),
(5,'Stage'),
(5,'Power Backup'),
(5,'Projector'),
(6,'Air Conditioning'),
(6,'Parking'),
(6,'Stage'),
(6,'Power Backup'),
(6,'Projector');

INSERT INTO catering_menus (id,caterer_id,name,description,menu_type,price_per_plate,image) VALUES
(1,2,'Royal Vegetarian Feast','Rich North Indian vegetarian spread.','veg',800,'assets/images/menu1.jpg'),
(2,2,'Grand Non-Veg Banquet','Kebabs, curries and biryani.','nonveg',1100,'assets/images/menu2.jpg'),
(3,3,'Spice Route Special','Coastal and Mughlai favourites.','nonveg',950,'assets/images/menu3.jpg'),
(4,3,'South Indian Delight','Traditional South Indian meal.','veg',550,'assets/images/menu4.jpg'),
(5,4,'Green Leaf Classic','Light, fresh and economical.','veg',450,'assets/images/menu5.jpg'),
(6,4,'Premium Jain Menu','No onion, no garlic preparations.','veg',700,'assets/images/menu6.jpg');

INSERT INTO menu_items (menu_id,name,category,qty_per_guest,unit) VALUES
(1,'Rose Sharbat','Welcome Drinks',0.2,'L'),
(1,'Paneer Tikka','Starters',4,'pcs'),
(1,'Dal Makhani','Main Course',0.25,'kg'),
(1,'Gulab Jamun','Desserts',2,'pcs'),
(1,'Masala Chai','Beverages',0.15,'L'),
(2,'Mint Cooler','Welcome Drinks',0.2,'L'),
(2,'Chicken Tikka','Starters',4,'pcs'),
(2,'Mutton Rogan Josh','Main Course',0.25,'kg'),
(2,'Kesar Phirni','Desserts',2,'pcs'),
(2,'Coffee','Beverages',0.15,'L'),
(3,'Kokum Sharbat','Welcome Drinks',0.2,'L'),
(3,'Fish Fry','Starters',4,'pcs'),
(3,'Chicken Biryani','Main Course',0.25,'kg'),
(3,'Shahi Tukda','Desserts',2,'pcs'),
(3,'Soft Drinks','Beverages',0.15,'L'),
(4,'Buttermilk','Welcome Drinks',0.2,'L'),
(4,'Medu Vada','Starters',4,'pcs'),
(4,'Sambar Rice','Main Course',0.25,'kg'),
(4,'Payasam','Desserts',2,'pcs'),
(4,'Filter Coffee','Beverages',0.15,'L'),
(5,'Lemonade','Welcome Drinks',0.2,'L'),
(5,'Veg Cutlet','Starters',4,'pcs'),
(5,'Veg Pulao','Main Course',0.25,'kg'),
(5,'Ice Cream','Desserts',2,'pcs'),
(5,'Tea','Beverages',0.15,'L'),
(6,'Thandai','Welcome Drinks',0.2,'L'),
(6,'Corn Kebab','Starters',4,'pcs'),
(6,'Jain Paneer Curry','Main Course',0.25,'kg'),
(6,'Moong Dal Halwa','Desserts',2,'pcs'),
(6,'Lassi','Beverages',0.15,'L'),
(1,'Roti and Naan','Other Items',3,'pcs'),
(2,'Roti and Naan','Other Items',3,'pcs'),
(3,'Roti and Naan','Other Items',3,'pcs'),
(5,'Roti and Naan','Other Items',3,'pcs'),
(6,'Roti and Naan','Other Items',3,'pcs');

INSERT INTO bookings (id,client_id,hall_id,menu_id,event_name,event_type,event_date,shift,guest_count,status,contact_name,contact_phone,contact_email) VALUES
(1,5,1,1,'Sharma Wedding','Wedding',DATE_ADD(CURDATE(), INTERVAL 30 DAY),'morning',250,'confirmed','Rahul Sharma','9876500004','client@example.com'),
(2,5,2,5,'Ring Ceremony','Engagement',DATE_ADD(CURDATE(), INTERVAL 45 DAY),'evening',120,'approved','Rahul Sharma','9876500004','client@example.com'),
(3,6,3,4,'Annual Meet','Corporate',DATE_ADD(CURDATE(), INTERVAL 20 DAY),'morning',200,'pending','Priya Verma','9876500005','priya@example.com'),
(4,7,4,2,'Silver Jubilee','Anniversary',DATE_SUB(CURDATE(), INTERVAL 20 DAY),'evening',300,'completed','Amit Patel','9876500006','amit@example.com'),
(5,6,1,1,'Birthday Bash','Birthday',DATE_ADD(CURDATE(), INTERVAL 25 DAY),'evening',100,'cancelled','Priya Verma','9876500005','priya@example.com'),
(6,7,5,3,'Family Reunion','Other',DATE_ADD(CURDATE(), INTERVAL 35 DAY),'morning',80,'rejected','Amit Patel','9876500006','amit@example.com');

INSERT INTO hall_availability (hall_id,event_date,shift,status,booking_id,note) VALUES
(1,DATE_ADD(CURDATE(), INTERVAL 30 DAY),'morning','booked',1,NULL),
(2,DATE_ADD(CURDATE(), INTERVAL 45 DAY),'evening','held',2,NULL),
(3,DATE_ADD(CURDATE(), INTERVAL 20 DAY),'morning','held',3,NULL),
(4,DATE_SUB(CURDATE(), INTERVAL 20 DAY),'evening','booked',4,NULL),
(1,DATE_ADD(CURDATE(), INTERVAL 15 DAY),'evening','locked',NULL,'Maintenance');

INSERT INTO quotations (id,booking_id,guest_count,price_per_plate,catering_total,hall_rent,additional_total,final_total,status) VALUES
(1,1,250,800,200000,50000,10000,260000,'approved'),
(2,2,120,450,54000,85000,5000,144000,'sent'),
(3,4,300,1100,330000,120000,25000,475000,'approved');

INSERT INTO quotation_items (quotation_id,description,amount) VALUES
(1,'Stage decoration',10000),
(2,'Sound system',5000),
(3,'Flower decoration',25000);

INSERT INTO advance_payments (booking_id,amount,payment_date,method,transaction_ref) VALUES
(1,100000,DATE_SUB(CURDATE(), INTERVAL 5 DAY),'UPI','UPI-DEMO-1001'),
(4,200000,DATE_SUB(CURDATE(), INTERVAL 40 DAY),'Bank Transfer','NEFT-DEMO-2001'),
(4,275000,DATE_SUB(CURDATE(), INTERVAL 22 DAY),'Cheque','CHQ-DEMO-3001');

INSERT INTO tasting_sessions (client_id,caterer_id,menu_id,preferred_date,preferred_time,attendees,notes,status) VALUES
(5,2,1,DATE_ADD(CURDATE(), INTERVAL 7 DAY),'13:00:00',3,'Less spicy please','pending'),
(6,3,3,DATE_ADD(CURDATE(), INTERVAL 10 DAY),'17:00:00',2,'','approved'),
(7,2,2,DATE_SUB(CURDATE(), INTERVAL 30 DAY),'12:00:00',4,'','completed');

INSERT INTO kitchen_prep_sheets (booking_id,item_name,category,quantity,unit) VALUES
(1,'Rose Sharbat','Welcome Drinks',50.0,'L'),
(1,'Paneer Tikka','Starters',1000,'pcs'),
(1,'Dal Makhani','Main Course',62.5,'kg'),
(1,'Gulab Jamun','Desserts',500,'pcs'),
(1,'Masala Chai','Beverages',37.5,'L'),
(1,'Roti and Naan','Other Items',750,'pcs'),
(4,'Mint Cooler','Welcome Drinks',60.0,'L'),
(4,'Chicken Tikka','Starters',1200,'pcs'),
(4,'Mutton Rogan Josh','Main Course',75.0,'kg'),
(4,'Kesar Phirni','Desserts',600,'pcs'),
(4,'Coffee','Beverages',45.0,'L'),
(4,'Roti and Naan','Other Items',900,'pcs');

INSERT INTO event_checklists (booking_id,task,status) VALUES
(1,'Ingredients arrangement','completed'),
(1,'Food preparation','pending'),
(1,'Staff arrangement','pending'),
(1,'Serving equipment','pending'),
(1,'Transportation','pending'),
(1,'Final kitchen preparation','pending'),
(4,'Ingredients arrangement','completed'),
(4,'Food preparation','completed'),
(4,'Staff arrangement','completed'),
(4,'Serving equipment','completed'),
(4,'Transportation','completed'),
(4,'Final kitchen preparation','completed');

