
CREATE DATABASE IF NOT EXISTS gymflow CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gymflow;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS password_resets, notifications, attendance, waitlist, bookings,
  class_sessions, class_templates, rooms, receipts, payments, freeze_requests,
  subscriptions, membership_plans, trainers, members, users;
SET FOREIGN_KEY_CHECKS = 1;


CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','trainer','member','reception') NOT NULL DEFAULT 'member',
  failed_logins TINYINT UNSIGNED NOT NULL DEFAULT 0,
  locked_until DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE members (
  user_id INT UNSIGNED PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  phone VARCHAR(30) NULL,
  emergency_contact VARCHAR(200) NULL,
  credits INT UNSIGNED NOT NULL DEFAULT 0,
  status ENUM('active','expiring','frozen','expired','cancelled') NOT NULL DEFAULT 'active',
  joined_at DATE NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE trainers (
  user_id INT UNSIGNED PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  specialty VARCHAR(120) NULL,
  bio TEXT NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE password_resets (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;


CREATE TABLE membership_plans (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(40) NOT NULL UNIQUE,
  name VARCHAR(60) NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  duration_days INT UNSIGNED NOT NULL DEFAULT 30,
  tagline VARCHAR(255) NULL,
  perks TEXT NULL COMMENT 'one perk per line',
  is_popular TINYINT(1) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE subscriptions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  member_id INT UNSIGNED NOT NULL,
  plan_id INT UNSIGNED NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  status ENUM('active','expiring','frozen','expired','cancelled') NOT NULL DEFAULT 'active',
  FOREIGN KEY (member_id) REFERENCES members(user_id) ON DELETE CASCADE,
  FOREIGN KEY (plan_id) REFERENCES membership_plans(id),
  INDEX (member_id, status)
) ENGINE=InnoDB;

CREATE TABLE freeze_requests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  member_id INT UNSIGNED NOT NULL,
  subscription_id INT UNSIGNED NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  reason VARCHAR(500) NULL,
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  admin_notes VARCHAR(500) NULL,
  submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (member_id) REFERENCES members(user_id) ON DELETE CASCADE,
  FOREIGN KEY (subscription_id) REFERENCES subscriptions(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE payments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  subscription_id INT UNSIGNED NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  method ENUM('card','reception','cash','transfer') NOT NULL DEFAULT 'card',
  status ENUM('pending','paid','refunded','failed') NOT NULL DEFAULT 'paid',
  confirmed_by VARCHAR(60) NULL,
  paid_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (subscription_id) REFERENCES subscriptions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE receipts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  payment_id INT UNSIGNED NOT NULL UNIQUE,
  receipt_no VARCHAR(30) NOT NULL UNIQUE,
  issued_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Classes ----------
CREATE TABLE rooms (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  capacity INT UNSIGNED NOT NULL
) ENGINE=InnoDB;

CREATE TABLE class_templates (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(100) NOT NULL,
  trainer_id INT UNSIGNED NOT NULL,
  room_id INT UNSIGNED NOT NULL,
  weekday TINYINT UNSIGNED NOT NULL COMMENT '1=Mon ... 7=Sun',
  start_time TIME NOT NULL,
  end_time TIME NOT NULL,
  capacity INT UNSIGNED NOT NULL,
  credit_cost INT UNSIGNED NOT NULL DEFAULT 1,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (trainer_id) REFERENCES trainers(user_id),
  FOREIGN KEY (room_id) REFERENCES rooms(id),
  INDEX (trainer_id, weekday, start_time),
  INDEX (room_id, weekday, start_time)
) ENGINE=InnoDB;

CREATE TABLE class_sessions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  template_id INT UNSIGNED NOT NULL,
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NOT NULL,
  status ENUM('scheduled','cancelled','completed') NOT NULL DEFAULT 'scheduled',
  FOREIGN KEY (template_id) REFERENCES class_templates(id) ON DELETE CASCADE,
  UNIQUE KEY uq_template_start (template_id, starts_at)
) ENGINE=InnoDB;

CREATE TABLE bookings (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  member_id INT UNSIGNED NOT NULL,
  session_id INT UNSIGNED NOT NULL,
  status ENUM('confirmed','cancelled','attended','no_show') NOT NULL DEFAULT 'confirmed',
  credits_used INT UNSIGNED NOT NULL DEFAULT 1,
  booked_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (member_id) REFERENCES members(user_id) ON DELETE CASCADE,
  FOREIGN KEY (session_id) REFERENCES class_sessions(id) ON DELETE CASCADE,
  UNIQUE KEY uq_member_session (member_id, session_id)
) ENGINE=InnoDB;

CREATE TABLE waitlist (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  member_id INT UNSIGNED NOT NULL,
  session_id INT UNSIGNED NOT NULL,
  joined_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (member_id) REFERENCES members(user_id) ON DELETE CASCADE,
  FOREIGN KEY (session_id) REFERENCES class_sessions(id) ON DELETE CASCADE,
  UNIQUE KEY uq_wait (member_id, session_id)
) ENGINE=InnoDB;

CREATE TABLE attendance (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id INT UNSIGNED NOT NULL UNIQUE,
  status ENUM('present','absent','late') NOT NULL,
  marked_by INT UNSIGNED NULL,
  marked_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
  FOREIGN KEY (marked_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE notifications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  type ENUM('ok','info','warn') NOT NULL DEFAULT 'info',
  channel VARCHAR(20) NOT NULL DEFAULT 'in_app',
  body VARCHAR(500) NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;


INSERT INTO users (id,email,password_hash,role) VALUES
(1,'admin@gmail.com','$2y$10$.QpU3b5pPczhjmf78oEijescgj7uw5MD9VQi1rAHQE46CvRWZ5PhS','admin'),
(2,'trainer@gmail.com','$2y$10$ejFAssF/Lt5Ag/N2fY72lO/dzHryAQFg3WNCzHTsi8iwYJ0lsbmTa','trainer'),
(3,'member@gmail.com','$2y$10$IYiFKuNRWDcuJUtBRfcJFeNcz9wHK51G.H5tM0ebKt/nRJ64dQmf2','member'),
(4,'maya@gmail.com','$2y$10$UDzLYgpBtRBjU4WyBzfDUuN2XxsiRlO.s5lvmnMVR5.YpMQNfk2EG','member'),
(5,'omar@gmail.com','$2y$10$UDzLYgpBtRBjU4WyBzfDUuN2XxsiRlO.s5lvmnMVR5.YpMQNfk2EG','member'),
(6,'lina@gmail.com','$2y$10$UDzLYgpBtRBjU4WyBzfDUuN2XxsiRlO.s5lvmnMVR5.YpMQNfk2EG','member'),
(7,'jordan@gmail.com','$2y$10$UDzLYgpBtRBjU4WyBzfDUuN2XxsiRlO.s5lvmnMVR5.YpMQNfk2EG','trainer'),
(8,'alex@gmail.com','$2y$10$UDzLYgpBtRBjU4WyBzfDUuN2XxsiRlO.s5lvmnMVR5.YpMQNfk2EG','trainer');

INSERT INTO members (user_id,full_name,phone,emergency_contact,credits,status,joined_at) VALUES
(3,'Demo Member','+1 (555) 019-2834','Sarah Member — +1 (555) 019-2835',8,'active','2025-08-12'),
(4,'Maya Hassan','+1 (555) 234-5678','Nour Hassan — +1 (555) 234-5679',6,'active','2025-08-12'),
(5,'Omar Khalil','+1 (555) 345-6789','Kareem Khalil — +1 (555) 345-6780',4,'expiring','2025-01-03'),
(6,'Lina Farouk','+1 (555) 456-7890','Tarek Farouk — +1 (555) 456-7891',12,'frozen','2024-11-20');

INSERT INTO trainers (user_id,full_name,specialty,bio,status) VALUES
(2,'Sam Rivera','HIIT & Conditioning','Certified master trainer specializing in metabolic conditioning and athletic performance.','active'),
(7,'Jordan Lee','Power Yoga & Mobility','Former gymnast focused on functional flexibility, posture correction, and flow.','active'),
(8,'Alex Chen','Strength & Hypertrophy','Olympic lifting specialist dedicated to progressive barbell training and technique.','active');

INSERT INTO membership_plans (id,slug,name,price,duration_days,tagline,perks,is_popular) VALUES
(1,'basic','Basic',49.00,30,'Essential access for self-driven fitness enthusiasts.',
'Access to gym floor during standard operating hours\nFull access to cardio & essential strength equipment\nPersonalized member dashboard & check-in QR\nMembership & digital attendance tracking\nStandard locker room & shower facilities',0),
(2,'premium','Premium',79.00,30,'Our most popular all-inclusive fitness experience.',
'All Basic plan benefits included\nUnlimited group fitness classes (HIIT, Yoga, Strength)\nSeamless online class reservation & waitlist priority\nFitness progress tracking & attendance streak analytics\nPriority 7-day advance booking window\nComplimentary sauna & thermal recovery suite access',1),
(3,'elite','Elite',119.00,30,'The ultimate VIP tier with dedicated personal coaching.',
'All Premium plan benefits included\n2 One-on-one Personal Training sessions per month\nVIP priority booking & guaranteed waitlist bump\n1 Free monthly guest workout pass\nPersonalized nutrition consultation & goal blueprint\nPremium locker suite service & towel amenities',0);

INSERT INTO subscriptions (id,member_id,plan_id,start_date,end_date,status) VALUES
(1,3,2,'2025-08-12','2026-08-12','active'),
(2,4,2,'2025-08-12','2026-08-12','active'),
(3,5,1,'2025-01-03','2025-10-25','expiring'),
(4,6,3,'2024-11-20','2026-03-01','frozen');

INSERT INTO freeze_requests (id,member_id,subscription_id,start_date,end_date,reason,status,admin_notes,submitted_at) VALUES
(1,6,4,'2026-03-01','2026-04-01','Physical therapy recovery following knee surgery','approved','Medical certificate verified by management.','2026-10-18 10:15:00'),
(2,5,3,'2026-11-15','2026-12-15','Overseas business travel for 4 weeks','pending','','2026-10-21 16:40:00');

INSERT INTO payments (id,subscription_id,amount,method,status,confirmed_by,paid_at) VALUES
(1,1,79.00,'card','paid','Online Gateway','2025-08-12 10:00:00'),
(2,2,79.00,'card','paid','Online Gateway','2025-08-12 11:30:00'),
(3,3,49.00,'reception','paid','Reception Desk','2025-01-03 14:15:00');

INSERT INTO receipts (id,payment_id,receipt_no) VALUES
(1,1,'rec_1001'),(2,2,'rec_1002'),(3,3,'rec_1003');

INSERT INTO rooms (id,name,capacity) VALUES
(1,'Studio A (HIIT)',20),(2,'Studio B (Yoga)',12),(3,'Main Strength Floor',40);

INSERT INTO class_templates (id,title,trainer_id,room_id,weekday,start_time,end_time,capacity,credit_cost) VALUES
(101,'Morning HIIT',2,1,1,'07:00','08:00',20,1),
(102,'Power Yoga',7,2,1,'18:00','19:00',12,1),
(103,'Strength Basics',8,3,3,'17:00','18:30',15,2),
(104,'Evening HIIT',2,1,5,'19:00','20:00',20,1);


INSERT INTO class_sessions (id,template_id,starts_at,ends_at) VALUES
(1,101,'2026-12-14 07:00:00','2026-12-14 08:00:00'),
(2,102,'2026-12-14 18:00:00','2026-12-14 19:00:00'),
(3,103,'2026-12-16 17:00:00','2026-12-16 18:30:00'),
(4,104,'2026-12-18 19:00:00','2026-12-18 20:00:00');

INSERT INTO bookings (id,member_id,session_id,status,credits_used,booked_at) VALUES
(1001,3,1,'confirmed',1,'2026-10-20 09:00:00'),
(1002,3,3,'confirmed',2,'2026-10-21 11:30:00');

INSERT INTO notifications (user_id,type,body,created_at) VALUES
(3,'ok','Booking confirmed: Morning HIIT (Mon 07:00).',NOW() - INTERVAL 1 DAY),
(3,'info','Your Premium plan is active and in good standing.',NOW() - INTERVAL 2 DAY),
(3,'warn','New evening class schedules released for next month.',NOW() - INTERVAL 3 DAY);

