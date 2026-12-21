# BimodalSense — Real-Time Student Engagement Analytics Platform

BimodalSense (`face-chat-recognition`) is a Laravel 11 web application that monitors student engagement in real time by combining **in-browser facial expression recognition** with **bilingual (English & Bahasa Indonesia) negation-aware chat sentiment analysis** using a late-fusion scoring model.

Designed as a privacy-preserving companion dashboard alongside Zoom or Google Meet, BimodalSense processes webcam frames locally inside the student's browser—never storing or streaming raw video—while giving lecturers live per-student telemetry, targeted chat replies, and exportable analytics.

---

## Key Features

- **Role-Based Access Control (Spatie Laravel Permission):**
  - **Admin:** System-wide KPIs, user and role management (`/admin/users`) with search, role filters, and pagination, course/session administration, live monitoring, and full analytics.
  - **Lecturer:** Course and learning session CRUD (`/courses`) with keyword search and pagination, session lifecycle management (`scheduled`, `active`, `completed`), real-time student status monitor (`/live-monitor`), targeted student chat replies, and session analytics (`/analytics`).
  - **Student:** Role-tailored dashboard (`/dashboard`), live classroom participation (`/classroom`), local webcam emotion detection (`@vladmandic/face-api`), and real-time session chat with threaded replies.
- **Privacy-Preserving Edge Facial Recognition (`face-api.js`):**
  - Runs 100% locally in the student's browser using `TinyFaceDetector` (`inputSize: 320`, `scoreThreshold: 0.62`) and `FaceExpressionNet`.
  - Streams lightweight JSON emotion telemetry every 4 seconds and triggers an instant **Camera Off** status (`POST /classroom/sessions/{session}/camera-off` with `keepalive: true` plus an 8-second staleness fallback).
  - Includes lens-occlusion/darkness detection (`isLensBlocked`), minimum face bounding-box validation, and class-balanced emotion calibration across 7 classes (`happy`, `neutral`, `surprised`, `sad`, `angry`, `fear`, `disgust`).
- **Negation-Aware Bilingual Chat Sentiment (`ChatSentimentAnalyzer`):**
  - Classifies student messages into `positive`, `neutral`, or `negative` across English and Bahasa Indonesia, handling negation inversions such as *"I don't understand"*, *"kurang jelas"*, and *"not confused"*.
- **Late-Fusion Bimodal Scoring & Student-Only Telemetry:**
  - Combines facial expression score (50%) and chat sentiment score (50%) when both modalities are present, falling back to the available modality otherwise.
  - Engagement KPIs, Chart.js distributions, and disengagement alerts strictly aggregate `student` role logs; lecturer/admin replies are stored as unscored **Lecturer Reply** entries.
  - Both lecturers and students have a collapsible **Live Class Chat** drawer with 3-second polling and hover/click targeted replies (`reply_to_id`).
- **Server-Side Form Request Validation & Business Rule Guards:**
  - Dedicated Laravel `FormRequest` classes enforce server-side validation and authorization across main operations (`StoreCourseRequest`, `UpdateCourseRequest`, `StoreLearningSessionRequest`, `UpdateLearningSessionRequest`, `StoreUserRequest`, `UpdateUserRequest`, and `Auth\LoginRequest`).
  - Enforces unique course codes and user emails (ignoring the current record on update), valid session date ranges (`ended_at >= started_at`), and safe-deletion guards (blocks deleting courses with active sessions, active learning sessions, or an admin's own account/role).
- **Analytics & Reporting (`/analytics`):**
  - Interactive Chart.js visualizations (7-class emotion distribution, sentiment polarity, session comparison), filtered UTF-8 BOM CSV export for Excel (`/analytics/export`), and print-ready PDF styling.
- **Authenticated REST Ingestion API (`/api/sessions/{session}/...`):**
  - Protected via `X-API-KEY` header middleware (`VerifyIngestionApiKey`) for external Python/OpenCV clients (`python-client/`).

---

## Technology Stack

- **Backend:** PHP 8.3, Laravel 11, Laravel Breeze, Spatie Laravel Permission
- **Database:** MySQL / MariaDB (XAMPP) & in-memory SQLite (PHPUnit)
- **Frontend:** Laravel Blade, Tailwind CSS, Alpine.js, Vite, Chart.js
- **Client AI:** TensorFlow.js (`@vladmandic/face-api@1.7.14`)
- **Local Environment & Workflow:** Laravel Herd (`https://face-chat-recognition.test`), XAMPP MySQL, SourceTree (Gitflow Workflow), GitHub

---

## Local Installation & Setup

### Prerequisites
- PHP 8.3+, Composer, Node.js & npm
- Laravel Herd (or `php artisan serve`)
- MySQL / MariaDB (via XAMPP)

### Setup Steps

1. **Clone the repository and install dependencies:**
   ```bash
   git clone https://github.com/HatifSabiri-Laptop/project_face_chat_recognition-.git face-chat-recognition
  cd face-chat-recognition
   composer install
   npm install
   ```

2. **Create and configure `.env`:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Start MySQL in XAMPP, create a database named `face_chat_recognition`, and configure your `.env` values:
   ```env
  APP_URL=https://face-chat-recognition.test

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=face_chat_recognition
   DB_USERNAME=root
   DB_PASSWORD=
   DB_COLLATION=utf8mb4_unicode_ci

   INGESTION_API_KEY=your-secret-api-key
   ```

3. **Run migrations and database seeders (roles, demo users, sample courses & sessions):**
   ```bash
   php artisan migrate --seed
   ```

4. **Build frontend assets:**
   ```bash
   npm run build
   ```
   *(Or run `npm run dev` during active development.)*

5. **Run the application:**
   - **Laravel Herd:** Visit `https://face-chat-recognition.test` (recommended for HTTPS webcam access).
   - **Built-in server:** Run `php artisan serve` and open `http://127.0.0.1:8000`.

---

## Demo Accounts

All seeded demo accounts use the password `password`:

| Role | Email | Password | Main Access |
| :--- | :--- | :--- | :--- |
| **Admin** | `admin@example.com` | `password` | `/dashboard`, `/admin/users`, `/courses`, `/live-monitor`, `/analytics` |
| **Lecturer** | `lecturer@example.com` | `password` | `/dashboard`, `/courses`, `/live-monitor`, `/analytics` |
| **Student** | `student@example.com` | `password` | `/dashboard`, `/classroom/sessions/{session}` |

---

## External Ingestion API

External telemetry clients (including the companion script in `python-client/`) can submit predictions using the `X-API-KEY` header matching `INGESTION_API_KEY` in `.env`:

- `POST /api/sessions/{session}/facial-expressions`
- `POST /api/sessions/{session}/chat-messages`

---

## Automated Testing

The test suite runs against an isolated in-memory SQLite database configured in `phpunit.xml` and includes **36 passing PHPUnit tests** covering `ChatSentimentAnalyzerTest`, `RoleAccessControlTest`, `BimodalTelemetryTest`, and Breeze authentication tests:

```bash
php artisan optimize:clear
php artisan test
```

---

## Gitflow Workflow

Development is managed with **SourceTree** using the Gitflow branching model:
- `main` — stable, tagged release versions (`1.0.0`, `v1.1.0`, `v1.2.0`)
- `develop` — active feature integration branch
- `feature/*` — isolated feature development merged into `develop` (`--no-ff`)
- `release/*` — release preparation branches merged into `main` and `develop`

---

## Documentation & Demo Video

- **Backlog:** `backlog_Sabiri_Richard_UAS Web.docx`
- **Functional Testing Report:** `dokumen_pengujian_fungsional_2.docx`
- **UAS Demo Video:** https://drive.google.com/drive/folders/1fIEEBZeKSnl5WjIonLy4dBd0s4TJGnOV?usp=sharing
- **Team Members:** Mohammad Hatif Sabiri (`K3523045`), Richard Gilbert (`K3523064`)