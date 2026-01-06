# Library Management System

Hey there! This is a simple library management system I built for managing books and student records. It's pretty straightforward but gets the job done.

## What it does

Basically two main parts - one for admins and one for students.

**Admin side:**
- Add new books to the system
- Edit or remove books
- Manage student accounts
- See who borrowed what
- Export records if needed

**Student side:**
- Browse available books
- Reserve books you want
- Return books when done
- Check your borrowed books history

## Setup

You'll need XAMPP (or any local server with PHP and MySQL).

1. Clone/download this to your htdocs folder
2. Import the `import.sql` file into phpMyAdmin to setup the database
3. Update database credentials in `includes/db.php` if needed
4. Open `http://localhost/library-system` in your browser

That's it!

## Tech Stack

- PHP (backend stuff)
- MySQL (database)
- HTML/CSS/JavaScript (frontend)
- Bootstrap (for styling, makes things look decent)

## Database

The import.sql file has everything you need. It creates the tables and adds some sample data so you can test things right away.

## Notes

- Make sure Apache and MySQL are running in XAMPP
- Admin login credentials:
  - Email: admin@gmail.com
  - Password: admin123
- The system is meant for local use, so security isn't production-level

## Future improvements

Maybe I'll add:
- Email notifications when books are due
- Better search functionality
- Book cover images
- Fine calculation for late returns

Feel free to use this for your own projects or modify it however you want!

---

*Built with PHP & MySQL*
