# People Helping Hands Foundation (PHHF) – Web Platform

Official repository for the PHHF dynamic website and management system (PHP + MySQL).

---

## 1. What to Install (One-Time Setup)
1. **XAMPP** (PHP 8.2 or higher)
2. **Git** (for GitHub)
3. **VS Code** (recommended code editor)
4. **MySQL Server** (v9.7.4) *(Optional if you use XAMPP's built-in MySQL/MariaDB)*
5. **MySQL Workbench** (v26.10.0.1) *(Optional if you prefer phpMyAdmin)*

---

## 2. First-Time Project Setup (Step-by-Step)

### Step A: Download the Project
1. Open your XAMPP folder: `C:\xampp\htdocs\`
2. Open a terminal/command prompt there and run:
```bash
git clone https://github.com/phhf-webapp/phhf-website.git
cd phhf-website
```
3. Switch to **your own team's branch** (replace `team-d` with your team):
```bash
git checkout team-d
```

### Step B: Set Up the Database
1. Open **XAMPP Control Panel** and start **Apache** and **MySQL**.
   *(If you use standalone MySQL Workbench, start only Apache in XAMPP.)*
2. Open **phpMyAdmin** (`http://localhost/phpmyadmin`) or **MySQL Workbench**.
3. Import and run **`database/schema.sql`** first.
4. Import and run **`database/seed.sql`** second (creates a test Admin login: `admin@phhfindia.org` / password: `password`).

### Step C: Connect PHP to Your Database
1. Go to the `config/` folder.
2. Copy `db.example.php` and rename the copy to **`db.php`**.
3. Open `config/db.php` and enter your local MySQL password (usually blank `""` in XAMPP).

### Step D: Test It
Open your browser and go to: `http://localhost/phhf-website/`

---

## 3. Daily Git Workflow
Before you start coding every day, get the latest updates:
```bash
git pull origin main
```

When you finish a feature, push it to **your team's branch**:
```bash
git add .
git commit -m "Short description of what you built"
git push origin team-d
```
Then go to GitHub and open a **Pull Request (PR)** so your Team Leader can review and merge it into `main`.

---

## 4. Team Folders (Work ONLY Inside Your Folder)
* **Shared Layout (`includes/`):** Contains `header.php` and `footer.php`. **Team A (Website Design)** will write the final HTML/Bootstrap navbar and footer code inside these two files. All other teams must include these same files in their pages so the entire website shares one consistent design.

* **Team A (Website Design):** `modules/home/`
* **Team B (Foundation Fundraising):** `modules/campaigns/`
* **Team C (Donations & Individual Fundraisers):** `modules/donations/`
* **Team D (Beneficiaries & Free Needs):** `modules/beneficiaries/`
* **Team E (Foundation ID Cards):** `modules/id_cards/`
* **Team F (Social Welfare Activities):** `modules/activities/`
* **Team G (Admin, Database, Volunteers, Integration):** `modules/admin/`

---

## 5. Database Tables Guide (Which Table Does What)

| Table Name | Main Team | What It Stores |
| :--- | :--- | :--- |
| `users` | Team G | All login accounts (Admin, Staff, Donor, Beneficiary, Volunteer) & hashed passwords. |
| `audit_logs` | Team G | History of important Admin actions (who changed what, when, and IP address). |
| `banners` | Team A / G | Home page sliding banners (image, title, link, order). |
| `website_pages` | Team G / A | Admin-editable pages (About Us, Vision/Mission, Privacy Policy, Terms, Refund Policy). |
| `news_announcements` | Team G / A | Latest NGO updates, notices, and upcoming camps. |
| `contact_enquiries` | Team A / G | Messages submitted through the Contact Us form. |
| `gallery_media` | Team F / G | Approved activity/project photos and videos for the public Gallery page. |
| `system_settings` | Team G / A | Global site info (logo, phone, email, social media links, opening balance). |
| `projects` | Team B / F | Long-term NGO projects that group multiple activities and donations. |
| `campaigns` | Team B / C | Foundation campaigns (Team B) and Individual fundraiser requests (Team C). |
| `campaign_updates` | Team B / C | Progress posts, photos, and fund utilisation updates on campaign pages. |
| `donations` | Team C | Online/offline donations, payment verification status, receipt numbers, donor history. |
| `beneficiary_applications` | Team D | Free Needs registrations, Application IDs, guardian consent, status, private docs. |
| `beneficiary_categories` | Team D | Multi-select categories for each applicant (Student, Widow, Senior Citizen, etc.). |
| `assistance_records` | Team D / F | Logs exact help provided to a beneficiary and links it to an activity. |
| `id_cards` | Team E | Foundation ID card applications, approval status, PDF card details, and QR token. |
| `activity_categories` | Team F | Food, Book, Ration, and any new categories added by Admin. |
| `activities` | Team F | Food/Book/Ration distribution logs, planned vs. distributed counts, reports. |
| `expenses` | Team F / G | Central expense ledger linked to projects/activities with approval status. |
| `volunteers` | Team G | Volunteer applications, skills, areas of interest, and approval status. |
| `volunteer_assignments` | Team G / F | Assigns approved volunteers to activities and tracks attendance. |
| `advertisements` | Team G | Central Ad/Slider banners (image, link, sliding speed, start/end dates). |
| `ad_locations` | Team G | Controls which pages each advertisement appears on without re-uploading. |

---

## 6. Strict Rules (DOs and DON'Ts)

### DO:
* Always use **PDO prepared statements** for every SQL query.
* Always use **relative paths** for links and images (e.g., `../../assets/logo.png`).
* Always include the shared `includes/header.php` and `includes/footer.php` so everyone uses the same Bootstrap version.
* Test your forms locally and check that data actually saves in MySQL before pushing.

### DO NOT:
* **NEVER** push directly to `main` (it is locked).
* **NEVER** edit files inside another team's folder.
* **NEVER** upload or commit `config/db.php` (it is ignored by Git so your password doesn't break other people's laptops).
* **NEVER** change, rename, or delete columns in `database/schema.sql` on your own. If you need a new column, message the Database Lead (Team G).
* **NEVER** hardcode `http://localhost/...` in your code—it will break when we deploy to live hosting.

---

## 7. Login & Protecting Admin/Staff Pages

**DO NOT** create your own login page or invent your own `$_SESSION` variables. Use the shared authentication system already built in `config/auth.php`.

* **Test Login URL:** `http://localhost/phhf-website/modules/admin/login.php`
* **Test Admin Account:** `admin@phhfindia.org` / Password: `password`

### How to Protect Any Admin or Staff Page
Add these two lines at the very top of your PHP file:
```php
require_once __DIR__ . '/../../config/auth.php';
require_role(['super_admin', 'admin', 'staff']);
```
*(If a page is only for logged-in users of any role, use `require_login();` instead.)*

### How to Log Important Admin Actions
After approving, rejecting, or updating a record, log it in one line:
```php
log_audit($pdo, 'approved_beneficiary', 'beneficiary_applications', $applicationId, 'Approved by admin');
```

---

## 8. File & Image Upload Rules

* **Public Images** (banners, campaigns, gallery, ID photos, ads): Save inside `assets/uploads/`.
* **Private Documents** (beneficiary proofs, Aadhaar/income docs): Save inside `storage/private_docs/`.
* **Note:** Both folders are ignored by Git so your local test uploads won't cause merge conflicts for other teammates.