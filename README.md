# Sales & Distribution (SD) Management System

## Introduction
The **Sales & Distribution (SD) Management System** is a comprehensive, web-based enterprise application inspired by the core functionalities of SAP SD. It is designed to manage the complete sales cycle, starting from customer inquiries and quotations, moving through sales orders, deliveries, and invoicing, and finally tracking payments and returns. The system acts as a centralized platform to streamline order-to-cash workflows, improve customer relationship management, and provide real-time insights into sales performance.

## Screenshot
![SD System Dashboard](assets/dashboard_screenshot.png)
*(Please place a screenshot of the dashboard in the `assets/` folder and name it `dashboard_screenshot.png`)*

## Features
- **Role-Based Access Control**: Secure login with roles (Admin, Manager, Assistant Manager).
- **Master Data Management**: Centralized management of Customers and Products/Materials (including image handling and multi-currency pricing support).
- **Inquiry & Lead Tracking**: Track and resolve pre-sales customer inquiries efficiently.
- **Sales Order Processing**: End-to-end sales order creation, tax calculations, and status tracking (Draft -> Delivered).
- **Delivery Management**: Outbound delivery scheduling, tracking numbers, and fulfillment tracking.
- **Billing & Invoicing**: Automated invoice generation from sales orders, including credit/debit notes.
- **Accounts Receivable**: Payment tracking and outstanding balance calculations.
- **Returns & Complaints**: Dedicated module to handle merchandise returns, customer complaints, and associated actions (Refund, Repair, Replacement).
- **Real-Time Dashboard**: Comprehensive analytics, recent activity feeds, and performance metrics.

## Tech Stack
- **Frontend**: HTML5, CSS3 (Vanilla & Custom Styling), JavaScript, Bootstrap 5.3, Bootstrap Icons
- **Backend**: PHP (8.x+) with PDO for secure database interactions
- **Database**: MySQL 5.7+ / MariaDB
- **Server Environment**: Apache / XAMPP

## How to Use
1. **Prerequisites**: Ensure you have XAMPP, WAMP, or any other LAMP/WAMP stack installed.
2. **Setup Database**:
   - Open PHPMyAdmin and create a database named `sd_management`.
   - Import the `database.sql` file provided in the root directory. This single file contains all necessary table structures and sample data to get you started.
3. **Configure Connection**:
   - Check `config/db.php` and verify the `$host`, `$dbname`, `$user`, and `$pass` match your local environment.
4. **Run the Application**:
   - Start the Apache and MySQL modules in your XAMPP Control Panel.
   - Navigate to `http://localhost/sd_system` in your web browser.
5. **Login**:
   - The login page is pre-filled with demo credentials (`admin@example.com` / `password`).
   - You can also log in as a Manager (`manager@example.com`) or Assistant Manager (`assistant@example.com`) with the same password (`password`).

## File/Folder Project Structure
```text
sd_system/
├── assets/                  # Static assets (images, icons, global CSS/JS)
├── config/                  # Configuration files
│   └── db.php               # Database connection settings (PDO)
├── customers/               # Customer master data management
├── delivery/                # Outbound deliveries and shipment tracking
├── includes/                # Reusable UI components (header, sidebar, footer)
├── inquiries/               # Customer inquiries and pre-sales leads
├── inventory/               # Stock and material management views
├── invoices/                # Billing and invoice generation module
├── orders/                  # Sales order processing (creation, views, updates)
├── payments/                # Accounts receivable and payment tracking
├── products/                # Product master data and catalog
├── reports/                 # System reports and analytics generators
├── returns/                 # Returns, complaints, and refunds management
├── uploads/                 # Uploaded media (e.g., product images)
├── database.sql             # Unified SQL schema and seed data
├── dashboard.php            # Main dashboard overview
├── index.php                # Entry point (redirects to login)
├── login.php                # User authentication and login form
├── logout.php               # Session destruction script
└── README.md                # Project documentation
```

## Future Integrations
- **Email Notifications**: Integration with SMTP/SendGrid to send automated order confirmations and invoices directly to customers.
- **PDF Export**: Implement DOMPDF or TCPDF to allow users to download Sales Orders and Invoices as PDF documents.
- **Payment Gateway**: Connect Stripe or PayPal APIs to process real-time credit card payments for outstanding invoices.
- **Advanced Inventory/MRP**: Automated low-stock alerts, procurement integration, and multi-warehouse support.
- **API Endpoints**: Develop RESTful APIs for seamless integration with third-party CRM or ERP tools.
