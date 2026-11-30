
# 💃 DanceHub – Dance & Choreography Platform

DanceHub is a web-based dance and choreography platform developed as part of the PixelCluster multimedia platform.

The platform allows users to explore different dance styles, discover professional dance teachers, and book dance classes online. It also provides an administrative panel for managing teachers, dance styles, customer bookings, and contact messages.

---

## 🌟 Features

### 👥 User Features

- Browse different dance styles and categories.
- Explore individual dance style pages.
- Discover various traditional and modern dance forms.
- View professional dance teacher profiles.
- View teacher photographs, qualifications, and experience.
- Book dance classes online.
- Submit contact messages and enquiries.
- Access About Us, Help, Settings, and Troubleshooting pages.
- Responsive and user-friendly website design.

### 🔐 Admin Features

- Secure administrator login and logout.
- Manage dance teachers.
- Add and update teacher information.
- Upload teacher photographs.
- Assign multiple dance styles to teachers.
- Manage available dance styles.
- View customer bookings.
- Update booking statuses.
- View and manage customer messages.
- Protected administrative pages.

---

## 💃 Dance Styles

DanceHub includes individual pages for the following dance styles:

- Ballroom Dance
- K-Pop Dance
- Contemporary Dance
- Bollywood Dance
- Hip-Hop Dance
- Low Country Dance
- Tap Dance
- Kandyan Dance
- Modern Dance
- Sabaragamuwa Dance
- Salsa Dance
- Sri Lankan Traditional Dance

---

## 🛠️ Technologies Used

| Technology | Purpose |
|---|---|
| HTML5 | Website structure |
| CSS3 | Styling and responsive design |
| JavaScript | Client-side interactions |
| PHP | Server-side development |
| MySQL | Database management |
| XAMPP | Local development environment |
| phpMyAdmin | Database administration |

---

## 🎨 Design

DanceHub features a creative and modern design with:

- Midnight Plum and Royal Purple colour theme.
- Lavender and Rose accent colours.
- Modern navigation and layouts.
- Creative teacher profile cards.
- Attractive buttons and interactive elements.
- Responsive page layouts.
- Consistent styling across the website.

---

## 📁 Project Structure

```text
Pixelcluster - DanceHub/
│
├── index.html
├── about.html
├── help.html
├── settings.html
├── troubleshoot.html
├── contact.html
│
├── Dance-choreography.php
├── Dance-Details.php
│
├── Ballroom.html
├── K-pop-dance.html
├── Contemporary.html
├── Bollywood-dance.html
├── Hip-Hop.html
├── Low-country-dance.html
├── Tap-Dance.html
├── Kandyan-Dance.html
├── Modern-dance.html
├── Sabaragamuwa-dance.html
├── Salsa-dance.html
├── Srilankan-traditional-dance.html
│
├── Teachers.php
├── Booking.php
├── save_booking.php
├── send_message.php
│
├── AdminLogin.php
├── AdminLogout.php
├── ManageTeachers.php
├── ManageDanceStyles.php
├── ViewBookings.php
├── ManageMessages.php
│
├── db_connect.php
├── Style.css
│
├── DanceImages/
│   └── Dance style photographs
│
├── TeacherImages/
│   └── Teacher photographs
│
├── database/
│   └── dancehub_db.sql
│
└── README.md
```

---

## 🗄️ Database

DanceHub uses MySQL as its database management system.

**Database Name:** `dancehub_db`

The database stores information related to:

- Dance teachers.
- Dance styles.
- Teacher and dance style assignments.
- Customer bookings.
- Contact messages.
- Administrator accounts.

The database export file is included in:

`database/dancehub_db.sql`

### Database Setup

Follow these steps to import the database:

1. Install and open XAMPP.
2. Start Apache and MySQL.
3. Open phpMyAdmin at `http://localhost/phpmyadmin/`.
4. Create a database named `dancehub_db`.
5. Select the newly created database.
6. Click the Import tab.
7. Choose `database/dancehub_db.sql`.
8. Click Import.

The database tables will be created from the SQL file.

---

## ⚙️ Installation and Setup

Follow these steps to run DanceHub on your local computer.

### 1. Install XAMPP

Download and install XAMPP:

https://www.apachefriends.org/

### 2. Download the Project

Clone the GitHub repository or download the project as a ZIP file.

Place the extracted project folder inside:

`C:\xampp\htdocs\`

### 3. Start XAMPP

Open XAMPP Control Panel and start:

- Apache
- MySQL

### 4. Create the Database

1. Open phpMyAdmin.
2. Create a database named `dancehub_db`.
3. Import the SQL file from the `database` folder.

### 5. Configure Database Connection

Open `db_connect.php` and configure the database connection according to your local MySQL settings.

Example:

```php
<?php

$host = "localhost";
$username = "root";
$password = "";
$database = "dancehub_db";

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

?>
```

### 6. Run the Website

Open your browser and visit:

`http://localhost/Pixelcluster%20-%20DanceHub/`

---

## 🔒 Security

Security features implemented in the project include:

- Administrator session authentication.
- Password hashing.
- CSRF protection on supported forms.
- Server-side form validation.
- Protected administrative pages.
- Image upload validation.

---

## 🚀 Future Improvements

Possible future enhancements include:

- Online payment integration.
- Email booking confirmations.
- Student registration and user accounts.
- Dance class reviews and ratings.
- Advanced class scheduling.
- Administrative analytics and reports.

---

## 👩‍💻 Developer

**Developer:** Parami Sandarenu

**Project Name:** DanceHub – Dance & Choreography Platform

**Main Platform:** PixelCluster Multimedia Platform

---

## 📄 License

This project was developed for educational and portfolio purposes.
