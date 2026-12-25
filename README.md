# WashNGo - Student Laundry Booking System

A web-based laundry booking system for Kolej Kediaman Lestari, UTeM (client: MonstaWash). Students check machine availability, book time slots and upload DuitNow payment receipts. The Laundry Manager manages machines, verifies payments and generates PDF usage reports.

Course: DITU3934 System Development Workshop | Group: B2-8

## Tech Stack
- PHP, MySQL, HTML, CSS, JavaScript
- XAMPP (Apache + MySQL) for local deployment

## Setup (XAMPP)
1. Install XAMPP and start Apache and MySQL from the XAMPP Control Panel.
2. Clone this repository into the htdocs folder:
   ```
   cd C:\xampp\htdocs
   git clone https://github.com/milazzati-jaemin/washngo-booking-system.git
   ```
3. Open http://localhost/washngo-booking-system/ in Google Chrome.

## Database Import
1. Open http://localhost/phpmyadmin
2. Click New and create a database named to_be_updated
3. Select the database, click Import, choose to_be_updated, then click Import.
4. Check the connection settings in to_be_updated (default XAMPP user: root, empty password).

## Git Workflow
- main: stable release (PR review required before merging)
- develop: integration branch
- feature/module-name: one branch per module, merged into develop through a Pull Request

| Branch | Module |
|---|---|
| feature/db-schema-3nf | 3NF MySQL DDL and seed script |
| feature/auth-rbac | Authentication and RBAC session middleware |
| feature/student-booking-ui | Mobile booking and receipt UI |
| feature/manager-ops-pdf | Manager operations and PDF report module |

## Team Roles (RACI)
R = Responsible, A = Accountable, C = Consulted, I = Informed

| Area | Fatin (PM) | Norhasyifah | Izzah | Kamilah |
|---|---|---|---|---|
| Database schema | A | C | R | C |
| Auth and RBAC | A | C | R | C |
| Student booking UI | A | R | C | C |
| Manager and PDF report | A | C | C | R |

## Team Members
- Nur Fatin Naqibah binti Mohd Khairulanuar (Project Manager)
- Norhasyifah binti Mohd Nizam (Lead Systems Analyst and UI/UX Designer)
- Nurul Izzah binti Lokman (Full-Stack / Database Engineer)
- Kamilah Nuruzzati binti Mohd Azmi (QA and DevOps Engineer)

Supervisor: Ts. Hjh Azlianor Abdul Aziz
