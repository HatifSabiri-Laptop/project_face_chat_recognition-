# Bimodal Learning Analytics Dashboard (`face-chat-recognition`)

A Laravel 11 web application for monitoring synchronous online learning engagement by combining **Facial Expression Recognition (CV)** and **Chat Sentiment Analysis (NLP)** into a unified **Bimodal Engagement Index**.

## Key Features

- **Role-Based Access Control (RBAC):** Powered by `spatie/laravel-permission` with three distinct roles (`admin`, `lecturer`, `student`).
- **Course & Learning Session CRUD:** Lecturers manage their own courses and sessions (`scheduled`, `active`, `completed`), while admins oversee all courses.
- **Bimodal Analytics Dashboard (`/analytics`):** Interactive Chart.js visualizations (Facial Expression Distribution, Chat Sentiment Breakdown, Session-by-Session Engagement Comparison), course/session filters, weighted Bimodal Engagement KPIs (50% facial + 50% chat), and Disengagement Alerts.
- **CSV & Print/PDF Reporting (`/analytics/export`):** Downloads filter-scoped, UTF-8 Excel-compatible CSV logs and supports print-ready PDF dashboard reports.
- **Admin User & Role Management (`/admin/users`):** Full user CRUD with search, role filtering, pagination, and self-lockout protection.
- **Student Live Classroom (`/classroom`):** Active session lobby, live class chat with real-time keyword sentiment classification, and facial expression check-ins.
- **REST Ingestion API (`/api/sessions/{session}/...`):** API-key protected JSON endpoints (`X-API-KEY`) allowing external Python OpenCV/PyTorch and NLP services to stream predictions directly into MySQL.

## Tech Stack

- **Backend:** PHP 8.3, Laravel 11, Laravel Breeze, Spatie Laravel Permission
- **Frontend:** Blade Templates, Tailwind CSS, Vite, Chart.js 4
- **Database:** MySQL / MariaDB (`utf8mb4_unicode_ci`)
- **Local Environment:** Laravel Herd & XAMPP MySQL
- **Workflow:** Gitflow (`main`, `develop`, `feature/*`, `release/*`) via SourceTree & GitHub

## Database Schema

- `users` — Authenticated accounts linked to Spatie roles (`admin`, `lecturer`, `student`)
- `courses` — Courses owned by a `lecturer_id`
- `learning_sessions` — Scheduled, active, or completed sessions belonging to a course
- `facial_expression_logs` — Emotion label (`happy`, `neutral`, `surprised`, `sad`, `angry`, `fear`, `disgust`), confidence (`0–1`), and timestamp
- `chat_sentiment_logs` — Message text, sentiment polarity (`positive`, `neutral`, `negative`), confidence (`0–1`), and timestamp

## Local Setup

1. **Clone the repository and install dependencies:**
   ```bash
   git clone <your-repo-url> face-chat-recognition
   cd face-chat-recognition
   composer install
   npm install