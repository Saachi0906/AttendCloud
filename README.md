# AttendCloud

### Smart Attendance Management System

![PHP](https://img.shields.io/badge/PHP-Backend-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-Database-4479A1?logo=mysql&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-Frontend-F7DF1E?logo=javascript&logoColor=black)
![AWS](https://img.shields.io/badge/AWS-Proposed_Architecture-FF9900)

## Overview

AttendCloud is a full-stack attendance management application designed for educational institutions. It simplifies student attendance tracking, administrative operations, reporting and institutional communication through a centralized web-based platform.

Originally conceptualized as a cloud computing internship assignment, the project was rebuilt as a functional portfolio application demonstrating full-stack development, relational database management and cloud architecture design.

## Features

### Administrator Portal

- Interactive dashboard with real-time database-driven statistics.
- Student registration and profile management.
- Student account activation and deactivation.
- Manual attendance recording and modification.
- Virtual RFID card assignment and attendance simulation.
- Department-wise attendance analysis.
- Individual student attendance reports.
- Custom date-range filtering.
- CSV report generation and export.
- Low-attendance alert generation.
- Individual and bulk student announcements.
- Configurable attendance thresholds and timings.
- Working-day and holiday calendar management.

### Student Portal

- Personalized attendance dashboard.
- Daily check-in and check-out.
- Attendance percentage tracking.
- Historical attendance records.
- Month-wise and status-based filtering.
- Academic profile information.
- Digital RFID card.
- Attendance warnings and institutional announcements.
- Read/unread notification management.

### Security

- Role-based access control.
- Session-based authentication.
- Password hashing.
- PDO prepared statements.
- CSRF protection.
- Server-side input validation.
- User-specific data access restrictions.
- CSV formula injection protection.

## Technology Stack

| Component | Technology |
|---|---|
| Frontend | HTML5, CSS3, JavaScript |
| Backend | PHP |
| Database | MySQL |
| Database Connectivity | PDO |
| Data Visualization | Chart.js |
| Icons | Lucide |
| Authentication | PHP Sessions |
| Version Control | Git and GitHub |
| Cloud Architecture | AWS (Proposed) |

## System Architecture

The application follows a three-tier architecture.

```mermaid
flowchart TD
    A[Administrator] --> C[Web Interface]
    B[Student] --> C
    C --> D[PHP Application]
    D --> E[Authentication and Authorization]
    D --> F[Attendance Management]
    D --> G[Reports and Analytics]
    D --> H[Notification Service]
    E --> I[(MySQL Database)]
    F --> I
    G --> I
    H --> I
```

## Database Design

The relational database consists of six primary tables:

| Table | Purpose |
|---|---|
| users | Administrator and student accounts |
| attendance | Daily attendance records |
| rfid_cards | Virtual RFID card assignments |
| working_days | Working days and holidays |
| notifications | Alerts and announcements |
| settings | Application configuration |

```mermaid
erDiagram
    USERS ||--o{ ATTENDANCE : records
    USERS ||--o| RFID_CARDS : owns
    USERS ||--o{ NOTIFICATIONS : receives
    USERS {
        int id PK
        string name
        string email
        string password_hash
        string role
        string roll_number
        string department
        int semester
        boolean is_active
    }
    ATTENDANCE {
        int id PK
        int user_id FK
        date attendance_date
        datetime check_in_time
        datetime check_out_time
        string status
        string method
    }
    RFID_CARDS {
        int id PK
        int user_id FK
        string card_number
        boolean is_active
    }
    NOTIFICATIONS {
        int id PK
        int user_id FK
        string title
        text message
        string type
        boolean is_read
    }
    WORKING_DAYS {
        int id PK
        date working_date
        boolean is_working_day
        string description
    }
    SETTINGS {
        int id PK
        string setting_key
        string setting_value
    }
```

## Proposed AWS Cloud Architecture

AttendCloud was designed with potential cloud migration in mind, incorporating Infrastructure as a Service (IaaS) and Platform as a Service (PaaS) concepts.

| AWS Service | Proposed Responsibility |
|---|---|
| Amazon EC2 | Virtual server hosting using IaaS |
| AWS Elastic Beanstalk | Managed application hosting using PaaS |
| Amazon RDS | Managed relational database |
| Amazon S3 | File storage and exported reports |
| Amazon SNS | External attendance notifications |
| Amazon CloudWatch | Application monitoring and logging |
| AWS IAM | Cloud access and permission management |

```mermaid
flowchart TD
    U[Administrators and Students] --> A{Hosting Approach}
    A --> B[Amazon EC2 - IaaS]
    A --> C[Elastic Beanstalk - PaaS]
    B --> D[(Amazon RDS)]
    C --> D
    B --> E[Amazon S3]
    C --> E
    B --> F[Amazon SNS]
    C --> F
    B --> G[CloudWatch]
    C --> G
    H[AWS IAM] -. Access Management .-> B
    H -. Access Management .-> C
```

**Deployment status:** The current application runs locally. AWS services represent a proposed deployment architecture and are not provisioned or connected to the current implementation.

## Project Structure

```text
AttendCloud/
├── admin/
├── student/
├── api/
├── assets/
│   ├── css/
│   ├── js/
│   └── images/
├── config/
│   ├── database.php
│   └── local.example.php
├── database/
│   ├── schema.sql
│   ├── seed.sql
│   ├── seed.php
│   └── generate-notifications.php
├── includes/
├── docs/
├── index.php
├── login.php
├── logout.php
├── .gitignore
└── README.md
```

## Local Installation

### Prerequisites

- PHP 8.1 or newer with PDO MySQL support
- MySQL 8
- Git
- Web browser
- Internet connection for CDN-hosted charts and icons

### 1. Clone the repository

```bash
git clone https://github.com/YOUR_USERNAME/AttendCloud.git
cd AttendCloud
```

### 2. Create the database

```sql
CREATE DATABASE attendcloud
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;
```

Create a local MySQL user with access to the attendcloud database.

### 3. Configure the database connection

```bash
cp config/local.example.php config/local.php
```

Update config/local.php with your local MySQL credentials.

### 4. Import the database schema

```bash
mysql -u YOUR_DATABASE_USERNAME -p attendcloud < database/schema.sql
```

### 5. Insert application settings

```bash
mysql -u YOUR_DATABASE_USERNAME -p attendcloud < database/seed.sql
```

### 6. Generate sample data

```bash
php database/seed.php
```

### 7. Start the application

```bash
php -S 127.0.0.1:8000
```

Open http://127.0.0.1:8000 in your browser.

## Demo Accounts

| Role | Email | Password |
|---|---|---|
| Administrator | admin@attendcloud.local | Admin@123 |
| Student | ananya@attendcloud.local | Student@123 |

These credentials are intended exclusively for local demonstration using fictional student data.

## Attendance Calculation

Attendance percentage is calculated using:

Attendance (%) = ((Present + Late) / (Present + Late + Absent)) × 100

Excused and unmarked days are excluded from the denominator. Administrators can finalize unmarked attendance through the attendance management module.

## Notification Service

Low-attendance alerts can be generated through the administrator portal or by running:

```bash
php database/generate-notifications.php
```

The notification service supports configurable attendance thresholds and weekly duplicate alert prevention. It can be integrated with a scheduler in a future deployment.

## Future Enhancements

- AWS cloud deployment.
- Physical RFID reader integration.
- Biometric attendance verification.
- Email and SMS notifications.
- Mobile application.
- Automated background scheduling.
- Multi-institution support.
- Predictive attendance analytics.

## Project Status

Functional local portfolio implementation.

- Administrator portal implemented.
- Student portal implemented.
- Attendance management implemented.
- RFID simulation implemented.
- Reports and analytics implemented.
- Notifications and settings implemented.
- AWS deployment proposed but not performed.

## Author

**Saachi Ghadge**

Developed as a full-stack portfolio project based on a cloud computing internship assignment.