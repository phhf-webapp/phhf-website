CREATE DATABASE IF NOT EXISTS phhf_management_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE phhf_management_db;

-- 1. USERS, ROLES & SECURITY (Team G)

CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(150) UNIQUE NULL,
    phone VARCHAR(20) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('super_admin', 'admin', 'staff', 'donor', 'beneficiary', 'volunteer') NOT NULL DEFAULT 'donor',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    last_login_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE audit_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NULL,
    action VARCHAR(100) NOT NULL,
    target_table VARCHAR(60) NOT NULL,
    target_id BIGINT UNSIGNED NOT NULL,
    details TEXT NULL,
    ip_address VARCHAR(45) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_audit_target (target_table, target_id)
) ENGINE=InnoDB;


-- 2. WEBSITE CONTENT, BANNERS, ADS & SETTINGS (Team A & G)

CREATE TABLE banners (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    subtitle VARCHAR(255) NULL,
    image_path VARCHAR(255) NOT NULL,
    button_text VARCHAR(60) NULL,
    button_url VARCHAR(255) NULL,
    display_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE website_pages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    page_slug VARCHAR(100) NOT NULL UNIQUE,
    title VARCHAR(200) NOT NULL,
    content LONGTEXT NOT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE system_settings (
    setting_key VARCHAR(100) PRIMARY KEY,
    setting_value TEXT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE advertisements (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    description VARCHAR(255) NULL,
    image_path VARCHAR(255) NOT NULL,
    destination_url VARCHAR(255) NULL,
    display_order INT NOT NULL DEFAULT 0,
    slide_speed_ms INT NOT NULL DEFAULT 3000,
    start_date DATE NULL,
    end_date DATE NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE ad_locations (
    ad_id BIGINT UNSIGNED NOT NULL,
    page_slug VARCHAR(80) NOT NULL,
    PRIMARY KEY (ad_id, page_slug),
    FOREIGN KEY (ad_id) REFERENCES advertisements(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE news_announcements (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    short_desc VARCHAR(300) NULL,
    content TEXT NOT NULL,
    image_path VARCHAR(255) NULL,
    publish_date DATE NOT NULL,
    is_published TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE contact_enquiries (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(150) NULL,
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('new', 'replied', 'closed') NOT NULL DEFAULT 'new',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;


-- 3. PROJECTS, CROWDFUNDING & DONATIONS (Team B & Team C)

CREATE TABLE projects (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    project_code VARCHAR(30) NOT NULL UNIQUE,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    location VARCHAR(150) NULL,
    budget_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    start_date DATE NOT NULL,
    end_date DATE NULL,
    cover_image VARCHAR(255) NULL,
    status ENUM('planning', 'active', 'on_hold', 'completed', 'cancelled') NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE campaigns (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    campaign_code VARCHAR(30) NOT NULL UNIQUE,
    project_id BIGINT UNSIGNED NULL,
    created_by BIGINT UNSIGNED NULL,
    campaign_type ENUM('foundation', 'individual') NOT NULL,
    category VARCHAR(100) NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    beneficiary_name VARCHAR(150) NULL,
    beneficiary_relation VARCHAR(100) NULL,
    location VARCHAR(150) NULL,
    target_amount DECIMAL(12,2) NOT NULL,
    raised_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    cover_image VARCHAR(255) NULL,
    video_url VARCHAR(255) NULL,
    supporting_docs_path VARCHAR(255) NULL,
    start_date DATE NOT NULL,
    end_date DATE NULL,
    status ENUM('pending', 'approved', 'rejected', 'completed', 'closed') NOT NULL DEFAULT 'pending',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_campaign_status (status, campaign_type)
) ENGINE=InnoDB;

CREATE TABLE campaign_updates (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    campaign_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(200) NOT NULL,
    update_text TEXT NOT NULL,
    media_path VARCHAR(255) NULL,
    amount_utilized DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE donations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    transaction_ref VARCHAR(100) NOT NULL UNIQUE,
    gateway_payment_id VARCHAR(100) UNIQUE NULL,
    receipt_number VARCHAR(50) UNIQUE NULL,
    campaign_id BIGINT UNSIGNED NULL,
    project_id BIGINT UNSIGNED NULL,
    donor_user_id BIGINT UNSIGNED NULL,
    donor_name VARCHAR(150) NOT NULL,
    donor_email VARCHAR(150) NOT NULL,
    donor_phone VARCHAR(20) NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    payment_mode ENUM('online', 'offline_cash', 'offline_upi', 'bank_transfer') NOT NULL DEFAULT 'online',
    message TEXT NULL,
    is_anonymous TINYINT(1) NOT NULL DEFAULT 0,
    payment_status ENUM('pending', 'success', 'failed', 'refunded') NOT NULL DEFAULT 'pending',
    verified_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE SET NULL,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL,
    FOREIGN KEY (donor_user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_donation_status (payment_status, campaign_id)
) ENGINE=InnoDB;


-- 4. FREE NEEDS & BENEFICIARIES (Team D)

CREATE TABLE beneficiary_applications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_code VARCHAR(30) NOT NULL UNIQUE,
    user_id BIGINT UNSIGNED NULL,
    assigned_staff_id BIGINT UNSIGNED NULL,
    full_name VARCHAR(150) NOT NULL,
    gender ENUM('female', 'male', 'other', 'prefer_not_to_say') NOT NULL,
    dob DATE NOT NULL,
    guardian_name VARCHAR(150) NULL,
    guardian_phone VARCHAR(20) NULL,
    guardian_consent TINYINT(1) NOT NULL DEFAULT 0,
    address TEXT NOT NULL,
    area VARCHAR(100) NOT NULL,
    city VARCHAR(100) NOT NULL,
    state VARCHAR(100) NOT NULL,
    pincode VARCHAR(15) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    alt_phone VARCHAR(20) NULL,
    email VARCHAR(150) NULL,
    qualification VARCHAR(100) NULL,
    employment_status ENUM('job', 'jobless', 'business', 'student', 'retired', 'other') NOT NULL,
    occupation VARCHAR(150) NULL,
    monthly_income DECIMAL(10,2) NULL,
    family_members TINYINT UNSIGNED NULL,
    assistance_type VARCHAR(150) NOT NULL,
    need_description TEXT NOT NULL,
    supporting_doc_path VARCHAR(255) NULL,
    consent_given TINYINT(1) NOT NULL DEFAULT 1,
    status ENUM('new', 'under_verification', 'documents_required', 'approved', 'rejected', 'assistance_provided', 'on_hold', 'closed') NOT NULL DEFAULT 'new',
    admin_remarks TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (assigned_staff_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_ben_status (status),
    INDEX idx_ben_phone (phone)
) ENGINE=InnoDB;

CREATE TABLE beneficiary_categories (
    application_id BIGINT UNSIGNED NOT NULL,
    category_name ENUM('student', 'senior_citizen', 'disability', 'widow', 'divorced', 'separated', 'single', 'other') NOT NULL,
    PRIMARY KEY (application_id, category_name),
    FOREIGN KEY (application_id) REFERENCES beneficiary_applications(id) ON DELETE CASCADE
) ENGINE=InnoDB;


-- 5. FOUNDATION ID CARDS (Team E)

CREATE TABLE id_cards (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    foundation_id_no VARCHAR(30) UNIQUE NULL,
    qr_token CHAR(36) NOT NULL UNIQUE,
    user_id BIGINT UNSIGNED NULL,
    full_name VARCHAR(150) NOT NULL,
    dob DATE NOT NULL,
    marital_status ENUM('single', 'married', 'divorced', 'separated', 'widowed', 'other') NOT NULL,
    address TEXT NOT NULL,
    phone VARCHAR(20) NOT NULL,
    alt_phone VARCHAR(20) NULL,
    email VARCHAR(150) NULL,
    qualification VARCHAR(100) NULL,
    employment_status ENUM('job', 'jobless', 'business', 'student', 'retired', 'other') NOT NULL,
    occupation VARCHAR(150) NULL,
    photo_path VARCHAR(255) NOT NULL,
    signature_path VARCHAR(255) NULL,
    id_doc_path VARCHAR(255) NULL,
    show_photo_publicly TINYINT(1) NOT NULL DEFAULT 1,
    card_status ENUM('pending', 'active', 'rejected', 'suspended', 'deactivated') NOT NULL DEFAULT 'pending',
    issued_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;


-- 6. SOCIAL WELFARE ACTIVITIES, GALLERY & EXPENSES (Team F)

CREATE TABLE activity_categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(100) NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL UNIQUE,
    description TEXT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE activities (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    activity_code VARCHAR(30) NOT NULL UNIQUE,
    category_id INT UNSIGNED NOT NULL,
    project_id BIGINT UNSIGNED NULL,
    programme_name VARCHAR(200) NOT NULL,
    activity_date DATE NOT NULL,
    location VARCHAR(200) NOT NULL,
    planned_units INT UNSIGNED NOT NULL DEFAULT 0,
    distributed_units INT UNSIGNED NOT NULL DEFAULT 0,
    beneficiaries_count INT UNSIGNED NOT NULL DEFAULT 0,
    details_json JSON NULL,
    report_summary TEXT NULL,
    cover_photo VARCHAR(255) NULL,
    status ENUM('draft', 'upcoming', 'ongoing', 'completed', 'cancelled') NOT NULL DEFAULT 'upcoming',
    is_published TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES activity_categories(id),
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE gallery_media (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    media_type ENUM('photo', 'video') NOT NULL DEFAULT 'photo',
    file_path VARCHAR(255) NOT NULL,
    category_id INT UNSIGNED NULL,
    project_id BIGINT UNSIGNED NULL,
    activity_id BIGINT UNSIGNED NULL,
    is_approved TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES activity_categories(id) ON DELETE SET NULL,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL,
    FOREIGN KEY (activity_id) REFERENCES activities(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE assistance_records (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL,
    activity_id BIGINT UNSIGNED NULL,
    assistance_details TEXT NOT NULL,
    provided_date DATE NOT NULL,
    recorded_by BIGINT UNSIGNED NULL,
    FOREIGN KEY (application_id) REFERENCES beneficiary_applications(id) ON DELETE CASCADE,
    FOREIGN KEY (activity_id) REFERENCES activities(id) ON DELETE SET NULL,
    FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE expenses (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    expense_code VARCHAR(30) NOT NULL UNIQUE,
    project_id BIGINT UNSIGNED NULL,
    activity_id BIGINT UNSIGNED NULL,
    category VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    expense_date DATE NOT NULL,
    paid_to VARCHAR(150) NOT NULL,
    bill_path VARCHAR(255) NULL,
    entered_by BIGINT UNSIGNED NULL,
    approved_by BIGINT UNSIGNED NULL,
    approval_status ENUM('pending', 'approved', 'rejected', 'paid') NOT NULL DEFAULT 'pending',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL,
    FOREIGN KEY (activity_id) REFERENCES activities(id) ON DELETE SET NULL,
    FOREIGN KEY (entered_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;


-- 7. VOLUNTEERS (Team G)

CREATE TABLE volunteers (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    volunteer_code VARCHAR(30) UNIQUE NULL,
    user_id BIGINT UNSIGNED NULL,
    full_name VARCHAR(150) NOT NULL,
    dob DATE NOT NULL,
    gender ENUM('female', 'male', 'other') NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(150) NOT NULL,
    address TEXT NOT NULL,
    skills TEXT NULL,
    interest_area VARCHAR(150) NOT NULL,
    availability VARCHAR(100) NULL,
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE volunteer_assignments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    volunteer_id BIGINT UNSIGNED NOT NULL,
    activity_id BIGINT UNSIGNED NOT NULL,
    attendance_status ENUM('assigned', 'present', 'absent') NOT NULL DEFAULT 'assigned',
    remarks VARCHAR(255) NULL,
    FOREIGN KEY (volunteer_id) REFERENCES volunteers(id) ON DELETE CASCADE,
    FOREIGN KEY (activity_id) REFERENCES activities(id) ON DELETE CASCADE
) ENGINE=InnoDB;