USE phhf_management_db;

-- Default Super Admin (Email: admin@phhfindia.org | Password: password)
INSERT IGNORE INTO users (id, full_name, email, phone, password_hash, role)
VALUES (1, 'Super Admin', 'admin@phhfindia.org', '9999999999', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'super_admin');

-- Default Activity Categories
INSERT IGNORE INTO activity_categories (slug, name) VALUES
('food-distribution', 'Food Distribution'),
('book-distribution', 'Book Distribution'),
('ration-distribution', 'Ration Distribution'),
('documentation-assistance', 'Documentation Assistance'),
('medical-support', 'Medical Support & Health Awareness'),
('education-support', 'Education Support'),
('women-empowerment', 'Women Empowerment'),
('senior-citizen-support', 'Senior Citizen Support'),
('community-welfare', 'Community Welfare & Awareness');

-- Default Editable Pages
INSERT IGNORE INTO website_pages (page_slug, title, content) VALUES
('about-us', 'About Us', 'People Helping Hands Foundation is dedicated to community welfare, health awareness, and social support.'),
('privacy-policy', 'Privacy Policy', 'Your personal information is kept strictly confidential.'),
('terms-conditions', 'Terms & Conditions', 'Terms governing donations, assistance requests, and platform usage.');

-- Default System Settings
INSERT IGNORE INTO system_settings (setting_key, setting_value) VALUES
('site_name', 'People Helping Hands Foundation'),
('contact_email', 'info@phhfindia.org'),
('contact_phone', '+91-0000000000'),
('opening_balance', '0.00');