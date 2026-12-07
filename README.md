# BimodalSense — Real-Time Student Engagement Analytics Platform

BimodalSense (`face-chat-recognition`) is a Laravel 11 web application that monitors student engagement in real time by combining **in-browser facial expression recognition** with **bilingual (English & Bahasa Indonesia) negation-aware chat sentiment analysis** using a late-fusion scoring model.

Designed as a privacy-preserving companion dashboard alongside Zoom or Google Meet, BimodalSense processes webcam frames locally inside the student's browser—never storing or streaming raw video—while giving lecturers live per-student telemetry, targeted chat replies, and exportable analytics.

---

## Key Features

- **Role-Based Access Control (Spatie Permission):**
  - **Admin:** System-wide KPIs, user and role management (`/admin/users`), course/session administration, live monitoring, and full analytics.
  - **Lecturer:** Course and session lifecycle management (`scheduled`, `active`, `completed`), real-time student status monitor (`/live-monitor`), targeted student chat replies, and session analytics (`/analytics`).
  - **Student:** Role-tailored dashboard (`/dashboard`), live classroom participation (`/classroom`), local webcam emotion detection (`@vladmandic/face-api`), and real-time session chat.
- **Privacy-Preserving Edge Facial Recognition (`face-api.js`):**
  - Runs directly in the student's browser using `TinyFaceDetector` and `FaceExpressionNet`.
  - Includes lens-occlusion/darkness detection (`isLensBlocked`), minimum face bounding-box validation, and class-balanced emotion calibration across 7 classes (`happy`, `neutral`, `surprised`, `sad`, `angry`, `fear`, `disgust`).
- **Negation-Aware Bilingual Chat Sentiment (`ChatSentimentAnalyzer`):**
  - Classifies student messages into `positive`, `neutral`, or `negative` across English and Bahasa Indonesia, handling negation inversions such as *"I don't understand"*, *"kurang jelas"*, and *"not confused"*.
- **Student-Only Telemetry & Targeted Lecturer Replies:**
  - Engagement scores, Chart.js distributions, and disengagement alerts strictly filter to `student` accounts.
  - Lecturers can collapse/expand the live chat drawer and click any student message to post an unscored **Lecturer Reply** linked to that specific message.
- **Analytics & Reporting:**
  - Interactive Chart.js visualizations (emotion distribution, sentiment polarity, session-by-session comparison), UTF-8 BOM CSV export for Excel, and print-ready PDF layout.
- **Authenticated REST Ingestion API (`/api/sessions/{session}/...`):**
  - Protected via `X-API-KEY` header middleware (`VerifyIngestionApiKey`) for external Python/OpenCV clients (`python-client/`).

---

## Technology Stack

- **Backend:** PHP 8.3, Laravel 11, Spatie Laravel Permission
- **Database:** MySQL / MariaDB (XAMPP) & SQLite `:memory:` (PHPUnit)
- **Frontend:** Blade, Tailwind CSS, Alpine.js, Vite, Chart.js
- **Client AI:** TensorFlow.js (`@vladmandic/face-api@1.7.14`)
- **Local Environment:** Laravel Herd (`https://face-chat-recognition.test`) + XAMPP MySQL

---

## Local Installation & Setup

1. **Clone the repository and install dependencies:**
   ```bash
   git clone [https://github.com/](https://github.com/)<your-username>/face-chat-recognition.git
   cd face-chat-recognition
   composer install
   npm install