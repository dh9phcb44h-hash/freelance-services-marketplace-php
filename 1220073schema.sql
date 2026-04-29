-- Use the database
USE baselhub_final;

-- users: clients + freelancers
CREATE TABLE IF NOT EXISTS users (
  user_id VARCHAR(10) PRIMARY KEY,              -- 10-digit id (string)
  first_name VARCHAR(50) NOT NULL,
  last_name VARCHAR(50) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,               -- hashed password
  phone VARCHAR(10) NOT NULL,
  country VARCHAR(50) NOT NULL,
  city VARCHAR(50) NOT NULL,
  role ENUM('Client', 'Freelancer') NOT NULL,
  status ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active',
  profile_photo VARCHAR(255) NULL,
  registration_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- services: offered by freelancers
CREATE TABLE IF NOT EXISTS services (
  service_id VARCHAR(10) PRIMARY KEY,           -- 10-digit id (string)
  freelancer_id VARCHAR(10) NOT NULL,
  title VARCHAR(200) NOT NULL,
  category VARCHAR(100) NOT NULL,
  subcategory VARCHAR(100) NOT NULL,
  description TEXT NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  delivery_time INT NOT NULL,                   -- days
  revisions_included INT NOT NULL,              -- 999 = unlimited
  image_1 VARCHAR(255) NOT NULL,
  image_2 VARCHAR(255) NULL,
  image_3 VARCHAR(255) NULL,
  status ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active',
  featured_status ENUM('Yes', 'No') NOT NULL DEFAULT 'No',
  created_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

  CONSTRAINT fk_services_freelancer
    FOREIGN KEY (freelancer_id) REFERENCES users(user_id)
    ON DELETE CASCADE
) ENGINE=InnoDB;

-- orders: one service = one order
CREATE TABLE IF NOT EXISTS orders (
  order_id VARCHAR(10) PRIMARY KEY,
  client_id VARCHAR(10) NOT NULL,
  freelancer_id VARCHAR(10) NOT NULL,
  service_id VARCHAR(10) NOT NULL,

  service_title VARCHAR(200) NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  delivery_time INT NOT NULL,
  revisions_included INT NOT NULL,

  requirements TEXT NOT NULL,
  deliverable_notes TEXT NULL,

  status ENUM('Pending','In Progress','Delivered','Completed','Revision Requested','Cancelled')
    NOT NULL DEFAULT 'Pending',

  payment_method VARCHAR(50) NOT NULL,
  order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  expected_delivery DATE NOT NULL,
  completion_date TIMESTAMP NULL,

  CONSTRAINT fk_orders_client
    FOREIGN KEY (client_id) REFERENCES users(user_id) ON DELETE CASCADE,

  CONSTRAINT fk_orders_freelancer
    FOREIGN KEY (freelancer_id) REFERENCES users(user_id) ON DELETE CASCADE,

  CONSTRAINT fk_orders_service
    FOREIGN KEY (service_id) REFERENCES services(service_id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- revision_requests: track revisions on an order
CREATE TABLE IF NOT EXISTS revision_requests (
  revision_id INT AUTO_INCREMENT PRIMARY KEY,
  order_id VARCHAR(10) NOT NULL,

  revision_notes TEXT NOT NULL,
  revision_file VARCHAR(255) NULL,

  request_status ENUM('Pending','Accepted','Rejected') NOT NULL DEFAULT 'Pending',
  request_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  response_date TIMESTAMP NULL,
  freelancer_response TEXT NULL,

  CONSTRAINT fk_revisions_order
    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- file_attachments: multiple files per order
CREATE TABLE IF NOT EXISTS file_attachments (
  file_id INT AUTO_INCREMENT PRIMARY KEY,
  order_id VARCHAR(10) NOT NULL,

  file_path VARCHAR(255) NOT NULL,
  original_filename VARCHAR(255) NOT NULL,
  file_size INT NOT NULL,
  file_type ENUM('requirement','deliverable','revision') NOT NULL,
  upload_timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

  CONSTRAINT fk_files_order
    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE freelancer_profiles (
  freelancer_id VARCHAR(10) PRIMARY KEY,
  bio TEXT NOT NULL,
  rating DECIMAL(2,1) DEFAULT 0.0,
  skills TEXT,
  FOREIGN KEY (freelancer_id) REFERENCES users(user_id)
);
