# Projectworlds Multi-School ERP

Welcome to the **Projectworlds Multi-School ERP**! This robust, multi-tenant enterprise resource planning system is designed to seamlessly manage operations across multiple schools, staff, students, and parents from a centralized platform.

## 🚀 Key Features

* **Multi-School Management:** Manage multiple school branches from a single super-admin dashboard.
* **Student & Parent Portals:** Dedicated dashboards for students and parents to track academics, fees, and attendance.
* **Fee Collection & Finance:** Comprehensive fee management, including rapid tally-style collection, discount handling, and wallet balances.
* **Academic & Exam Management:** Full lifecycle management of sessions, classes, sections, exams, and report cards.
* **Human Resources & Staff:** Manage staff records, payroll, leaves, and roles.
* **Communication:** Built-in Notice Board, SMS, Email, and WhatsApp communication logs.

## 🛠 Tech Stack

* **Backend:** Laravel 12, PHP 8.3+, strict_types=1
* **Frontend:** AdminLTE 3.x + Blade templates (Admin Panel)
* **API / Mobile:** Laravel Sanctum token-based authentication (Flutter mobile API)

## 📌 Development Guidelines

To ensure code quality and consistency, please adhere to the following project rules:
1. **Strict Types:** Use `strict_types=1` in PHP.
2. **Form Requests:** Always use `$request->validated()` instead of `$request->all()`.
3. **No Placeholders:** Write actual implementation; avoid `TODO` comments or `dd()` dumps in production code.
4. **API Responses:** Token-based auth only. Always return JSON from API routes.

## 📈 Version Tracking & Changelog

Keeping this README updated alongside your Git commits helps track project evolution efficiently over the long term. Document major new features, architectural changes, or deployment instructions here so the entire team stays aligned.

---
*Built with ❤️ by the Projectworlds Team.*
