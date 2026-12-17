-- OrbiBot database. Import in phpMyAdmin (Import tab) or run: mysql -u root < orbibot.sql
CREATE DATABASE IF NOT EXISTS orbibot_db DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE orbibot_db;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  account_id VARCHAR(12) NULL UNIQUE,
  full_name VARCHAR(120) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  phone VARCHAR(30) NULL,
  password_hash VARCHAR(255) NOT NULL,
  referral_code VARCHAR(12) NOT NULL UNIQUE,
  referred_by INT UNSIGNED NULL,
  role ENUM('user','support','finance','superadmin') NOT NULL DEFAULT 'user',
  status ENUM('active','suspended') NOT NULL DEFAULT 'active',
  email_verified TINYINT(1) NOT NULL DEFAULT 0,
  verify_token_hash CHAR(64) NULL,
  failed_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  locked_until DATETIME NULL,
  last_login DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_role (role), INDEX idx_status (status),
  CONSTRAINT fk_users_ref FOREIGN KEY (referred_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS wallets (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL UNIQUE,
  balance DECIMAL(14,2) NOT NULL DEFAULT 0.00,        -- real ledger balance (deposits/withdrawals)
  demo_balance DECIMAL(14,2) NOT NULL DEFAULT 0.00,   -- SIMULATED rewards, never withdrawable
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT chk_balance CHECK (balance >= 0),
  CONSTRAINT fk_wallet_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS transactions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  reference_no VARCHAR(30) NOT NULL UNIQUE,
  type ENUM('deposit','withdrawal','bot_activation','adjustment') NOT NULL,
  direction ENUM('credit','debit') NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  fee DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  balance_after DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  status ENUM('Pending','Approved','Rejected','Completed') NOT NULL DEFAULT 'Pending',
  description VARCHAR(255) NULL,
  related_id INT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_tx_user (user_id, created_at), INDEX idx_tx_status (status), INDEX idx_tx_type (type),
  CONSTRAINT fk_tx_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS bot_packages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  description VARCHAR(255) NULL,
  price DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  duration_days INT UNSIGNED NULL,
  demo_daily_reward DECIMAL(14,2) NOT NULL DEFAULT 0.00,  -- SIMULATED reward per day
  icon VARCHAR(40) NOT NULL DEFAULT 'fa-robot',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS bot_activations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  package_id INT UNSIGNED NOT NULL,
  price_paid DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  status ENUM('Active','Inactive','Expired') NOT NULL DEFAULT 'Active',
  activated_at DATETIME NOT NULL,
  expires_at DATETIME NULL,
  last_accrual_at DATETIME NOT NULL,
  total_demo_earned DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_act_user (user_id, status),
  CONSTRAINT fk_act_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_act_pkg FOREIGN KEY (package_id) REFERENCES bot_packages(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS bot_activity_log (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  activation_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  event VARCHAR(40) NOT NULL,
  note VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_bal_user (user_id, created_at),
  CONSTRAINT fk_bal_act FOREIGN KEY (activation_id) REFERENCES bot_activations(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS earnings (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  activation_id INT UNSIGNED NULL,
  source ENUM('bot','referral') NOT NULL DEFAULT 'bot',
  amount DECIMAL(14,2) NOT NULL,
  is_simulated TINYINT(1) NOT NULL DEFAULT 1,
  note VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_earn_user (user_id, created_at),
  CONSTRAINT fk_earn_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS referrals (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  referrer_id INT UNSIGNED NOT NULL,
  referred_id INT UNSIGNED NOT NULL UNIQUE,
  reward_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  status ENUM('Pending','Rewarded') NOT NULL DEFAULT 'Pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  rewarded_at DATETIME NULL,
  INDEX idx_ref_referrer (referrer_id),
  CONSTRAINT fk_ref_a FOREIGN KEY (referrer_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_ref_b FOREIGN KEY (referred_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS deposit_requests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  transaction_id INT UNSIGNED NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  method VARCHAR(40) NOT NULL,
  payment_reference VARCHAR(60) NOT NULL,
  note VARCHAR(255) NULL,
  status ENUM('Pending','Approved','Rejected','Completed') NOT NULL DEFAULT 'Pending',
  admin_id INT UNSIGNED NULL,
  admin_note VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  processed_at DATETIME NULL,
  UNIQUE KEY uq_dep_ref (user_id, payment_reference),
  INDEX idx_dep_status (status),
  CONSTRAINT fk_dep_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_dep_tx FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS withdrawal_requests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  transaction_id INT UNSIGNED NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  fee DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  net_amount DECIMAL(14,2) NOT NULL,
  method VARCHAR(40) NOT NULL,
  account_name VARCHAR(120) NOT NULL,
  account_number VARCHAR(60) NOT NULL,
  status ENUM('Pending','Approved','Rejected','Completed') NOT NULL DEFAULT 'Pending',
  admin_id INT UNSIGNED NULL,
  admin_note VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  processed_at DATETIME NULL,
  INDEX idx_wd_status (status),
  CONSTRAINT fk_wd_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_wd_tx FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  title VARCHAR(120) NOT NULL,
  message VARCHAR(500) NOT NULL,
  type ENUM('info','success','warning','danger') NOT NULL DEFAULT 'info',
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_notif_user (user_id, is_read),
  CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS admin_logs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  admin_id INT UNSIGNED NULL,
  action VARCHAR(60) NOT NULL,
  details VARCHAR(500) NULL,
  ip VARCHAR(45) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_alog_admin (admin_id),
  CONSTRAINT fk_alog_admin FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS user_activity (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  action VARCHAR(60) NOT NULL,
  details VARCHAR(255) NULL,
  ip VARCHAR(45) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_ua_user (user_id, created_at),
  CONSTRAINT fk_ua_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS password_resets (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  used TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_pr_user (user_id),
  CONSTRAINT fk_pr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS system_settings (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  setting_key VARCHAR(60) NOT NULL UNIQUE,
  setting_value TEXT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------- Seed data ----------
INSERT IGNORE INTO system_settings (setting_key, setting_value) VALUES
('currency_symbol','₱'),
('min_deposit','100'),
('min_withdrawal','500'),
('withdrawal_fee_percent','2'),
('referral_reward','50'),
('demo_accrual_minutes','60'),
('show_demo_links','1'),
('deposit_instructions','Send your payment to the account shown by the administrator, then submit the payment reference number here. Deposits are credited only after an administrator approves them.'),
('withdrawal_rules','Withdrawals require a verified account and administrator approval. The withdrawal fee is deducted from the requested amount. Only your real wallet balance can be withdrawn; simulated demo credits cannot.');

-- Staff account:  admin@orbibot.local / Admin@12345   (change after first login!)
-- Demo user:      demo@orbibot.local  / Demo@12345
INSERT IGNORE INTO users (id, account_id, full_name, email, password_hash, referral_code, role, email_verified) VALUES
(1,'ADMIN01','System Administrator','admin@orbibot.local','$2y$10$K5Xj5NdJIV3BLWdcjGfmZOGUUaIunn7UAegT2dR7RXoeziLCMoMU6','ADMIN001','superadmin',1),
(2,'OB000002','Demo User','demo@orbibot.local','$2y$10$VITf8FFKTbdFISdBjfjmCem3v7ic2unFN/yIhuh5pfE6qkjHun68y','DEMO0002','user',1);
INSERT IGNORE INTO wallets (user_id, balance, demo_balance) VALUES (2, 1000.00, 0.00);
INSERT IGNORE INTO transactions (id,user_id,reference_no,type,direction,amount,balance_after,status,description)
VALUES (1,2,'DEP-SEED-0001','deposit','credit',1000.00,1000.00,'Completed','Starting demo deposit');

INSERT INTO bot_packages (id,name,description,price,duration_days,demo_daily_reward,icon,sort_order) VALUES
(1,'Free Trial Bot','Try the platform at no cost. Simulated rewards only.',0.00,7,2.00,'fa-seedling',1),
(2,'Starter Bot','A simple bot for learning how activations work.',500.00,30,5.00,'fa-robot',2),
(3,'Growth Bot','Longer duration with a higher simulated reward rate.',1500.00,60,15.00,'fa-rocket',3),
(4,'Pro Bot','Premium demo package with the highest simulated rate.',3000.00,90,32.00,'fa-bolt',4)
ON DUPLICATE KEY UPDATE name=VALUES(name);
