CREATE TABLE roki_grades_terms (
 id int unsigned NOT NULL AUTO_INCREMENT,
 school_year smallint unsigned NOT NULL,
 semester tinyint unsigned NOT NULL,
 pass_score decimal(5,2) NOT NULL DEFAULT 60.00,
 decimals tinyint unsigned NOT NULL DEFAULT 0,
 is_current tinyint unsigned NOT NULL DEFAULT 0,
 locked tinyint unsigned NOT NULL DEFAULT 0,
 final_published tinyint unsigned NOT NULL DEFAULT 0,
 level varchar(10) NOT NULL DEFAULT 'junior',
 rank_homeroom varchar(5) NOT NULL DEFAULT 'own',
 rank_family varchar(30) NOT NULL DEFAULT 'band',
 rank_absent tinyint unsigned NOT NULL DEFAULT 0,
 rank_makeup tinyint unsigned NOT NULL DEFAULT 0,
 notice text NULL,
 PRIMARY KEY (id),
 UNIQUE KEY year_semester (school_year,semester)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE roki_grades_components (
 id int unsigned NOT NULL AUTO_INCREMENT,
 term_id int unsigned NOT NULL,
 name varchar(40) NOT NULL,
 weight decimal(5,2) NOT NULL,
 sort smallint unsigned NOT NULL DEFAULT 0,
 published tinyint unsigned NOT NULL DEFAULT 0,
 is_exam tinyint unsigned NOT NULL DEFAULT 0,
 PRIMARY KEY (id),
 UNIQUE KEY term_name (term_id,name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE roki_grades_periods (
 id int unsigned NOT NULL AUTO_INCREMENT,
 term_id int unsigned NOT NULL,
 no tinyint unsigned NOT NULL,
 grade tinyint unsigned NOT NULL DEFAULT 0,
 entry_from int unsigned NOT NULL DEFAULT 0,
 entry_to int unsigned NOT NULL DEFAULT 0,
 view_from int unsigned NOT NULL DEFAULT 0,
 view_to int unsigned NOT NULL DEFAULT 0,
 locked tinyint unsigned NOT NULL DEFAULT 0,
 locked_at int unsigned NOT NULL DEFAULT 0,
 published tinyint unsigned NOT NULL DEFAULT 0,
 published_at int unsigned NOT NULL DEFAULT 0,
 final_hidden tinyint unsigned NOT NULL DEFAULT 0,
 PRIMARY KEY (id),
 UNIQUE KEY term_no_grade (term_id,no,grade)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE roki_grades_classes (
 id int unsigned NOT NULL AUTO_INCREMENT,
 term_id int unsigned NOT NULL,
 grade tinyint unsigned NOT NULL,
 name varchar(40) NOT NULL,
 homeroom_uid int unsigned NOT NULL DEFAULT 0,
 homeroom_name varchar(60) NOT NULL DEFAULT '',
 homeroom_key char(64) NOT NULL DEFAULT '',
 PRIMARY KEY (id),
 UNIQUE KEY term_name (term_id,name),
 KEY homeroom (homeroom_uid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE roki_grades_students (
 id int unsigned NOT NULL AUTO_INCREMENT,
 student_no varchar(30) NOT NULL,
 name varchar(60) NOT NULL,
 uid int unsigned NULL DEFAULT NULL,
 auto_bind tinyint unsigned NOT NULL DEFAULT 1,
 openid varchar(20) NULL DEFAULT NULL,
 name_key char(64) NOT NULL DEFAULT '',
 PRIMARY KEY (id),
 UNIQUE KEY openid (openid),
 UNIQUE KEY student_no (student_no),
 UNIQUE KEY uid (uid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE roki_grades_enrollments (
 id int unsigned NOT NULL AUTO_INCREMENT,
 term_id int unsigned NOT NULL,
 class_id int unsigned NOT NULL,
 student_id int unsigned NOT NULL,
 seat_no smallint unsigned NOT NULL,
 active tinyint unsigned NOT NULL DEFAULT 1,
 PRIMARY KEY (id),
 UNIQUE KEY term_student (term_id,student_id),
 KEY class_seat (class_id,seat_no),
 KEY student (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE roki_grades_subjects (
 id int unsigned NOT NULL AUTO_INCREMENT,
 name varchar(40) NOT NULL,
 PRIMARY KEY (id),
 UNIQUE KEY name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE roki_grades_term_subjects (
 id int unsigned NOT NULL AUTO_INCREMENT,
 term_id int unsigned NOT NULL,
 grade tinyint unsigned NOT NULL,
 subject_id int unsigned NOT NULL,
 title varchar(40) NOT NULL DEFAULT '',
 is_exam tinyint unsigned NOT NULL DEFAULT 0,
 written tinyint unsigned NOT NULL DEFAULT 50,
 exam_weight decimal(4,2) NOT NULL DEFAULT 1.00,
 city_weight decimal(4,2) NOT NULL DEFAULT 1.00,
 merge_name varchar(20) NOT NULL DEFAULT '',
 PRIMARY KEY (id),
 UNIQUE KEY term_subject (term_id,grade,subject_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE roki_grades_courses (
 id int unsigned NOT NULL AUTO_INCREMENT,
 term_id int unsigned NOT NULL,
 class_id int unsigned NOT NULL,
 subject_id int unsigned NOT NULL,
 domain varchar(40) NOT NULL,
 periods decimal(4,2) NOT NULL,
 teacher_uid int unsigned NOT NULL DEFAULT 0,
 teacher_name varchar(60) NOT NULL DEFAULT '',
 teacher_key char(64) NOT NULL DEFAULT '',
 city_weight decimal(4,2) NULL,
 PRIMARY KEY (id),
 UNIQUE KEY class_subject (class_id,subject_id),
 KEY teacher (teacher_uid,term_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE roki_grades_scores (
 id int unsigned NOT NULL AUTO_INCREMENT,
 component_id int unsigned NOT NULL,
 subject_id int unsigned NOT NULL,
 student_id int unsigned NOT NULL,
 score decimal(5,2) NULL DEFAULT NULL,
 mark varchar(10) NOT NULL DEFAULT '',
 part tinyint unsigned NOT NULL DEFAULT 0,
 updated_uid int unsigned NOT NULL,
 updated_at int unsigned NOT NULL,
 PRIMARY KEY (id),
 UNIQUE KEY cell (component_id,subject_id,student_id,part),
 KEY student (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE roki_grades_makeups (
 id int unsigned NOT NULL AUTO_INCREMENT,
 term_id int unsigned NOT NULL,
 student_id int unsigned NOT NULL,
 domain varchar(40) NOT NULL,
 score decimal(5,2) NOT NULL,
 updated_uid int unsigned NOT NULL,
 updated_at int unsigned NOT NULL,
 PRIMARY KEY (id),
 UNIQUE KEY term_student_domain (term_id,student_id,domain)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE roki_grades_guardians (
 id int unsigned NOT NULL AUTO_INCREMENT,
 uid int unsigned NOT NULL,
 student_id int unsigned NOT NULL,
 relation varchar(20) NOT NULL,
 created_at int unsigned NOT NULL,
 PRIMARY KEY (id),
 UNIQUE KEY uid_student (uid,student_id),
 KEY student (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE roki_grades_codes (
 id int unsigned NOT NULL AUTO_INCREMENT,
 student_id int unsigned NOT NULL,
 kind varchar(10) NOT NULL,
 code_hash char(64) NOT NULL,
 uses_left tinyint unsigned NOT NULL,
 expires_at int unsigned NOT NULL,
 PRIMARY KEY (id),
 UNIQUE KEY student_kind (student_id,kind),
 UNIQUE KEY code_hash (code_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE roki_grades_attempts (
 id int unsigned NOT NULL AUTO_INCREMENT,
 uid int unsigned NOT NULL,
 created_at int unsigned NOT NULL,
 PRIMARY KEY (id),
 KEY uid_time (uid,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE roki_grades_audit (
 id int unsigned NOT NULL AUTO_INCREMENT,
 uid int unsigned NOT NULL,
 parent_id int unsigned NOT NULL DEFAULT 0,
 action varchar(30) NOT NULL,
 detail varchar(500) NOT NULL,
 created_at int unsigned NOT NULL,
 PRIMARY KEY (id),
 KEY created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE roki_grades_pending (
 id int unsigned NOT NULL AUTO_INCREMENT,
 uid int unsigned NOT NULL,
 name varchar(60) NOT NULL,
 grade tinyint unsigned NOT NULL,
 class_no tinyint unsigned NOT NULL,
 reason varchar(10) NOT NULL,
 seen_at int unsigned NOT NULL,
 PRIMARY KEY (id),
 UNIQUE KEY uid (uid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE roki_grades_parents (
 id int unsigned NOT NULL AUTO_INCREMENT,
 account varchar(20) NOT NULL,
 pass_hash varchar(255) NOT NULL,
 must_change tinyint unsigned NOT NULL DEFAULT 0,
 temp_expires_at int unsigned NOT NULL DEFAULT 0,
 active tinyint unsigned NOT NULL DEFAULT 1,
 created_at int unsigned NOT NULL,
 last_login_at int unsigned NOT NULL DEFAULT 0,
 PRIMARY KEY (id),
 UNIQUE KEY account (account)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE roki_grades_parent_students (
 id int unsigned NOT NULL AUTO_INCREMENT,
 parent_id int unsigned NOT NULL,
 student_id int unsigned NOT NULL,
 relation varchar(20) NOT NULL,
 created_at int unsigned NOT NULL,
 PRIMARY KEY (id),
 UNIQUE KEY parent_student (parent_id,student_id),
 KEY student (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE roki_grades_parent_sessions (
 id int unsigned NOT NULL AUTO_INCREMENT,
 token_hash char(64) NOT NULL,
 parent_id int unsigned NOT NULL,
 created_at int unsigned NOT NULL,
 seen_at int unsigned NOT NULL,
 PRIMARY KEY (id),
 UNIQUE KEY token_hash (token_hash),
 KEY parent (parent_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE roki_grades_parent_attempts (
 id int unsigned NOT NULL AUTO_INCREMENT,
 subject char(64) NOT NULL,
 created_at int unsigned NOT NULL,
 PRIMARY KEY (id),
 KEY subject_id (subject,id),
 KEY created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE roki_grades_teachers (
 id int unsigned NOT NULL AUTO_INCREMENT,
 account varchar(60) NOT NULL,
 name varchar(60) NOT NULL,
 name_key char(64) NOT NULL DEFAULT '',
 PRIMARY KEY (id),
 UNIQUE KEY account (account)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
