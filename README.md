 Sahibinden Clone — Classified Ads Platform
A full-stack classified ads web application built with PHP & MySQL, inspired by Sahibinden.com. Users can post, browse, and manage listings across multiple categories.

Features

 Listing Management — Create, edit, delete listings with photo upload
 Advanced Search — Filter by category, city, price range
 User Authentication — Register, login, profile management
 Admin Panel — Approve listings, manage users, manage categories
 Messaging System — Real-time chat between buyers and sellers
 Favorites — Save and manage favorite listings
Responsive Design — Mobile-friendly UI
 Category System — Main and sub-categories with icons


🛠️ Tech Stack

Backend: PHP 8.2, PDO
Database: MySQL / MariaDB
Frontend: HTML5, CSS3, JavaScript (Vanilla)
Server: Apache (XAMPP)
Icons: Font Awesome 6
Fonts: Google Fonts (Nunito, Inter)


 Installation
Requirements

XAMPP (PHP 8.0+, MySQL)

Steps
1. Clone the repository
bashgit clone https://github.com/yourusername/sahibinden-clone.git
cd sahibinden-clone
2. Move to htdocs
bashcp -r . /Applications/XAMPP/xamppfiles/htdocs/sahibinden
3. Create the database
Open phpMyAdmin → Create a new database called sahibinden-db → Import veritabani.sql
4. Configure the app
Rename includes/config.example.php to includes/config.php and update:
phpdefine('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'sahibinden-db');
define('SITE_URL', 'http://localhost/sahibinden');
5. Set upload permissions (Mac/Linux)
bashchmod -R 777 /Applications/XAMPP/xamppfiles/htdocs/sahibinden/uploads/
6. Open in browser
http://localhost/sahibinden

 Default Admin Account
FieldValueEmailadmin@ilansite.comPasswordpasswordAdmin Panel/admin/index.php

Change the default password before deploying to production.
