CREATE DATABASE IF NOT EXISTS cantinho_animais
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE cantinho_animais;

CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  phone VARCHAR(30) NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('customer','admin') NOT NULL DEFAULT 'customer',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categories (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(120) NOT NULL,
  description VARCHAR(255) NULL,
  icon VARCHAR(40) NOT NULL DEFAULT 'paw',
  active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_categories_slug (slug),
  KEY idx_categories_active_order (active, sort_order)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS products (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  category_id BIGINT UNSIGNED NULL,
  name VARCHAR(180) NOT NULL,
  slug VARCHAR(200) NOT NULL,
  short_description VARCHAR(255) NULL,
  description TEXT NULL,
  price DECIMAL(10,2) NULL,
  promo_price DECIMAL(10,2) NULL,
  stock INT NULL,
  image_path VARCHAR(500) NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  featured TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_products_slug (slug),
  KEY idx_products_active_featured (active, featured),
  KEY idx_products_category (category_id),
  CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS banners (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  title VARCHAR(180) NOT NULL,
  description VARCHAR(500) NULL,
  image_path VARCHAR(500) NULL,
  image_url VARCHAR(500) NULL,
  alt_text VARCHAR(180) NULL,
  button_text VARCHAR(80) NULL,
  button_url VARCHAR(500) NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_banners_active_order (active, sort_order)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS settings (
  setting_key VARCHAR(100) NOT NULL,
  setting_value TEXT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (setting_key)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS orders (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  public_token CHAR(32) NOT NULL,
  user_id BIGINT UNSIGNED NULL,
  customer_name VARCHAR(120) NOT NULL,
  customer_email VARCHAR(190) NULL,
  customer_phone VARCHAR(30) NOT NULL,
  delivery_method ENUM('delivery','pickup') NOT NULL,
  delivery_address VARCHAR(255) NULL,
  delivery_neighborhood VARCHAR(120) NULL,
  delivery_notes VARCHAR(500) NULL,
  subtotal DECIMAL(10,2) NULL,
  delivery_fee DECIMAL(10,2) NULL,
  total DECIMAL(10,2) NULL,
  status ENUM('pending','confirmed','preparing','ready','out_for_delivery','completed','cancelled') NOT NULL DEFAULT 'pending',
  stock_reserved TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_orders_public_token (public_token),
  KEY idx_orders_user_date (user_id, created_at),
  KEY idx_orders_status_date (status, created_at),
  CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NULL,
  product_name VARCHAR(180) NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  unit_price DECIMAL(10,2) NULL,
  line_total DECIMAL(10,2) NULL,
  PRIMARY KEY (id),
  KEY idx_order_items_order (order_id),
  CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT IGNORE INTO categories (name, slug, description, icon, sort_order) VALUES
('Rações', 'racoes', 'Alimentação para diferentes fases e necessidades.', 'food', 1),
('Medicamentos', 'medicamentos', 'Cuidados para a saúde do seu pet.', 'health', 2),
('Acessórios', 'acessorios', 'Itens para o dia a dia e os passeios.', 'collar', 3),
('Brinquedos', 'brinquedos', 'Diversão e estímulo para cães e gatos.', 'toy', 4),
('Higiene e beleza', 'higiene-e-beleza', 'Produtos para a rotina de cuidado.', 'sparkle', 5),
('Camas e conforto', 'camas-e-conforto', 'Um cantinho confortável para descansar.', 'bed', 6);

INSERT IGNORE INTO settings (setting_key, setting_value) VALUES
('store_name', 'Cantinho dos Animais'),
('store_subtitle', 'Casa de Ração · Bazar Agro Pet'),
('address', 'Estr. Latino Melo Palmital, 9 - Rio da Areia, Saquarema - RJ, 28990-000'),
('whatsapp', '5522999409967'),
('instagram', 'https://www.instagram.com/cantinhodosanimaisaqua/'),
('google_rating', '4.8'),
('google_review_count', '99'),
('business_hours', ''),
('delivery_areas', 'Saquarema e Bacaxá'),
('delivery_threshold', '50'),
('delivery_fee', ''),
('closed_days', 'Domingos e feriados não realizamos entregas'),
('service_store', '1'),
('service_pickup', '1'),
('service_delivery', '1'),
('hero_title', 'Alimento, saúde e diversão para o seu pet!'),
('hero_description', 'Rações, medicamentos, acessórios e muito mais para o bem-estar do seu melhor amigo.'),
('hero_image', 'https://images.unsplash.com/photo-1552053831-71594a27632d?auto=format&fit=crop&w=1800&q=85'),
('top_notice', 'Entrega grátis em Saquarema e Bacaxá em compras acima de R$ 50');

INSERT INTO banners (title, description, image_url, alt_text, button_text, button_url, active, sort_order)
SELECT 'Alimento, saúde e diversão para o seu pet!', 'Rações, medicamentos, acessórios e muito mais para o bem-estar do seu melhor amigo.', 'https://images.unsplash.com/photo-1552053831-71594a27632d?auto=format&fit=crop&w=1800&q=85', 'Cachorro em um ambiente natural', 'Comprar agora', 'produtos.php', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM banners);
