# EduSpace LMS - Multi-Tenant University Learning Management System

A **Multi-Tenant** University Learning Management System monorepo built for higher education institutions. The platform enforces strict tenant isolation at the database layer with **PostgreSQL 16 Row-Level Security (FORCE RLS)**, centralizes authentication via **Keycloak SSO + 2FA TOTP**, offloads file storage directly to **Cloudflare R2**, delivers real-time notifications and class group chat over **Laravel Reverb**, optimizes semester-wide batch timetabling with **Google OR-Tools CP-SAT**, and provides a role-scoped **Gemini AI Assistant**.

---

## Table of Contents

- [Live Demo and API Documentation](#live-demo-and-api-documentation)
- [Portal Screenshots](#portal-screenshots)
- [System Architecture](#system-architecture)
- [Core Features by Role](#core-features-by-role)
- [Monorepo Structure](#monorepo-structure)
- [Tech Stack](#tech-stack)
- [Local Development Setup](#local-development-setup)
- [Testing and CI/CD](#testing-and-cicd)

---

## Live Demo and API Documentation

| Component | URL | Description |
|---|---|---|
| Student Portal | https://lms-fe-r8v.pages.dev/HUIT/student | Weekly schedule, grades, course registration, QR check-in, class group chat, AI Assistant |
| Lecturer Portal | https://lms-fe-r8v.pages.dev/HUIT/lecturer | Teaching schedule, rotating QR attendance, gradebook locking, R2 materials, class chat, AI Assistant |
| School Admin Portal | https://lms-fe-r8v.pages.dev/HUIT/admin | Academic catalogs, class creation, batch timetable solver, reports, broadcast notifications, AI Assistant |
| Swagger / OpenAPI UI | https://lms-dev-api.duckdns.org/swagger#/ | Interactive documentation for all `/api/v1/*` endpoints |
| Backend REST API | https://lms-dev-api.duckdns.org/api/v1 | Laravel 13 API Gateway |
| Keycloak SSO | https://auth-dev-api.duckdns.org | Centralized OIDC / JWT identity provider |
| CP-SAT Timetable Solver | https://taibro--lms-solver.modal.run | Automated timetable solver hosted on Modal |

*(The demo environment uses `HUIT` as the sample institution code. You can switch tenant portals using the URL pattern `/{schoolCode}/{student|lecturer|admin}`.)*

### Demo Accounts (School: `HUIT`)

| Role | Portal URL | Email | Login Code | Password |
|---|---|---|---|---|
| School Admin | https://lms-fe-r8v.pages.dev/HUIT/admin | `admin@huit.edu.vn` | - | `Password@123` |
| Lecturer | https://lms-fe-r8v.pages.dev/HUIT/lecturer | `nguyenvana@huit.edu.vn` | `GV001` | `Password@123` |
| Student | https://lms-fe-r8v.pages.dev/HUIT/student | `ntai8448@gmail.com` | `2001230773` | `Password@123` |

---

## Portal Screenshots

### 1. School Admin Portal

School Admin login page (supporting Keycloak SSO and 2FA TOTP):

![School Admin Login](docs/screenshots/admin-login.jpg)

Course class management, batch scheduling trigger, and School Admin AI Assistant:

![Course Class Management - School Admin](docs/screenshots/admin-classes.jpg)

---

### 2. Lecturer E-Office Portal

Lecturer login page:

![Lecturer Login](docs/screenshots/lecturer-login.jpg)

Weekly teaching schedule, assigned class selector, and Lecturer AI Assistant:

![Weekly Teaching Schedule - Lecturer](docs/screenshots/lecturer-schedule.jpg)

---

### 3. Student Portal

Student login page:

![Student Login](docs/screenshots/student-login.jpg)

Student dashboard (academic summary, upcoming session, reminders, quick actions, and Student AI Assistant):

![Student Dashboard](docs/screenshots/student-dashboard.jpg)

---

## System Architecture

```mermaid
flowchart LR
    Web["Web Portal - lms-fe (React 19 + Vite)"] -->|"HTTPS REST + Bearer/Cookie"| API["Backend API - lms-be (Laravel 13 + PHP 8.4)"]
    Mobile["Mobile App - lms-native (Expo React Native)"] -->|"HTTPS REST + Bearer"| API
    Web <-->|"WSS WebSocket"| Reverb["Laravel Reverb Server"]

    API -->|"Force RLS Multi-Tenant"| PG["PostgreSQL 16"]
    API -->|"Slot Locking, QR Token, Cache"| Redis["Redis"]
    API -->|"JWT JWKS + Admin API"| KC["Keycloak SSO"]
    API -->|"Presigned URLs + MIME Check"| R2["Cloudflare R2 Storage"]
    API -->|"Async Jobs + Webhook"| Solver["Timetable Solver - lms-solver (OR-Tools CP-SAT)"]
    API -->|"Function Calling Tools"| Gemini["Google Gemini API"]
    API -->|"Push Notifications"| Expo["Expo Push Service"]
```

---

## Core Features by Role

### School Admin
- Infrastructure and catalog management: campus branches, rooms, departments, academic years, and semesters.
- Course catalog, user account management (activate/suspend), lecturer/student directories, and enrollment monitoring.
- Automated single-class creation powered by **Weighted Min-Load Greedy** lecturer assignment and conflict-free room/slot allocation.
- **Batch Timetable Scheduling**: dispatches semester scheduling jobs to Google OR-Tools CP-SAT (`lms-solver`), tracks job progress, allows draft inspection and manual editing, and publishes schedules with automated user notifications.
- Class gradebook inspection, session attendance tracking, and school-wide broadcast notifications.
- **School Admin AI Assistant**: read-only Gemini Function Calling queries for school overview metrics, class capacity, batch solver jobs, and pending teaching-hour declarations.

### Lecturer
- Teaching statistics overview, weekly teaching timetable, and semester progress schedule.
- Scoped strictly to classes where the lecturer is the primary instructor or co-teacher.
- **Rotating Dynamic QR Attendance**: generates HMAC-signed rotating QR tokens (with configurable rotation interval, late threshold, and optional GPS geofencing) plus manual/bulk attendance marking.
- Component grading (attendance, midterm, final), automated total score calculation, and gradebook locking.
- Direct R2 class material uploads, teaching-hour declarations with R2 evidence attachments, salary sheets, and student evaluation analytics.
- Real-time class group chat with R2 file attachments and a **Lecturer AI Assistant**.

### Student (Web and Mobile App)
- Academic overview (GPA, earned credits, academic rank), weekly schedule, semester progress schedule, and upcoming class reminders.
- **Online Course Registration** with Redis + PostgreSQL concurrency protection, timetable conflict checks, credit limits, and automated **Waitlist** promotion.
- **QR Attendance Check-In**: native camera QR scanning in `lms-native` (built with `expo-camera` and persistent device fingerprinting) plus web QR token check-in.
- Detailed gradebooks, conduct scores, scholarship eligibility, academic achievements, curriculum progress tracking, and end-of-term lecturer evaluations.
- R2 course material downloads, contact info updates, R2 profile avatar uploads, real-time class group chat, and live WebSocket / Expo Push notifications.
- **Student AI Assistant**: role-locked Gemini Function Calling assistant to query the authenticated student's own schedule, grades, attendance summary, and notifications.

---

## Monorepo Structure

```text
learning-management-system/
├── lms-be/                 # Backend API (Laravel 13, PHP 8.4, PostgreSQL 16 RLS, Reverb, Swagger)
│   ├── app/                # Controllers, DTOs, Services, Actions, Jobs, Events, Models, Repositories
│   ├── database/           # SQL schema, FORCE RLS policies, Migrations, Seeders
│   ├── deploy/             # Ansible playbook & Jinja2 env template for Oracle Cloud
│   ├── docker/             # Nginx & PHP-FPM Docker configuration
│   ├── routes/             # Versioned API v1 routes & Reverb broadcasting channels
│   └── tests/              # Pest feature & unit tests (Auth, Scheduling, Registration, QR, Chat, AI)
├── lms-fe/                 # Frontend Web Portals (React 19, Vite 8, Tailwind CSS)
│   └── src/
│       ├── StudentPages/   # Student Web Portal
│       ├── LecturerPages/  # Lecturer E-Office Web Portal
│       ├── SchoolAdmin/    # School Admin Web Portal
│       ├── SaaSAdminSystem/# SaaS Admin Portal
│       ├── components/     # ClassChatWorkspace, AiChatbotWidget, ChangePasswordPanel, NotificationDropdown
│       ├── hooks/          # useClassChat, useNotifications
│       └── config/         # Multi-mode Cookie/Bearer auth & HTTP interceptors
├── lms-native/             # Mobile Application (Expo SDK 58, React Native 0.88, TypeScript)
│   └── src/
│       ├── api/            # HTTP client, studentApi, chatApi, authApi
│       ├── navigation/     # RootNavigator & Tab navigators
│       └── screens/        # Dashboard, Schedule, QR Camera Attendance, Course Registration, Chat, Materials
├── lms-solver/             # Automated Timetable Solver (Python 3.11+, FastAPI, Google OR-Tools CP-SAT, Modal)
├── docs/screenshots/       # Portal screenshots referenced by this README
└── .github/workflows/      # CI/CD pipelines (Backend, Frontend, Mobile, Solver)
```

---

## Tech Stack

| Layer | Language / Framework | Key Tools and Services |
|---|---|---|
| Backend (`lms-be`) | PHP 8.4, Laravel 13 | PostgreSQL 16 (FORCE RLS), Redis, Keycloak JWT/JWKS, Laravel Reverb, L5-Swagger, Pest 5, PHPStan/Larastan |
| Frontend Web (`lms-fe`) | JavaScript, React 19, Vite 8 | Tailwind CSS, Axios, Lucide React, Laravel Echo / Pusher JS, ESLint, Vitest |
| Mobile App (`lms-native`) | TypeScript, React Native 0.88, Expo SDK 58 | React Navigation 7, AsyncStorage, expo-camera, expo-notifications, ESLint, Jest |
| Timetable Solver (`lms-solver`) | Python 3.11+, FastAPI | Google OR-Tools CP-SAT, Pydantic, HTTPX, Modal.com, Pytest |
| Infrastructure and Storage | Docker, Ansible, Nginx | Cloudflare R2 (Presigned Upload/Download), Cloudflare Pages, Oracle Cloud, GitHub Actions |

---

## Local Development Setup

### 1. Backend (`lms-be`)

Prerequisites: PHP >= 8.3, Composer, PostgreSQL 16, Redis.

```bash
cd lms-be
composer install
cp .env.example .env
php artisan key:generate
# Configure DB_*, REDIS_*, KEYCLOAK_*, R2_*, SOLVER_*, GEMINI_API_KEY in .env
php artisan migrate
php artisan l5-swagger:generate
php artisan serve
```

Run queue workers and WebSocket server in separate terminals:

```bash
php artisan queue:work --queue=default,notifications,timetables
php artisan reverb:start
```

### 2. Frontend Web (`lms-fe`)

Prerequisites: Node.js >= 20.

```bash
cd lms-fe
npm install
cp .env.example .env
# Set VITE_API_BASE_URL=http://localhost:8000 (or your API domain)
npm run dev
```

### 3. Mobile App (`lms-native`)

```bash
cd lms-native
npm install
cp .env.example .env
# Set EXPO_PUBLIC_API_BASE_URL=https://lms-dev-api.duckdns.org (or your API URL)
npx expo start --clear
```

*(When running on public Wi-Fi networks with client isolation, use `npx expo start --tunnel --clear` or `adb reverse tcp:8081 tcp:8081`.)*

### 4. Timetable Solver (`lms-solver`)

```bash
cd lms-solver
uv sync
uv run uvicorn modal_app:web_app --reload --port 8081
```

---

## Testing and CI/CD

### Local Verification Commands

```bash
# Backend: Pest tests + PHPStan
cd lms-be && php artisan test && ./vendor/bin/phpstan analyse

# Frontend Web: ESLint + Vitest + Production Build
cd lms-fe && npm run lint && npm test && npm run build

# Mobile App: ESLint + TypeScript + Jest
cd lms-native && npm run lint && npm run typecheck && npm test

# Solver: Pytest
cd lms-solver && uv run pytest
```

### GitHub Actions Workflows (`.github/workflows`)

- `ci-backend.yml`, `ci-frontend.yml`, `ci-mobile.yml`: automated CI checks on push/PR targeting `main`.
- `backend-build-and-push.yml` -> `backend-deploy.yml`: builds the `linux/arm64` backend Docker image to GHCR and deploys via Ansible to Oracle Cloud.
- `frontend-deploy.yml`: builds the Vite bundle and deploys automatically to Cloudflare Pages.
- `solver-deploy.yml`: deploys `lms-solver` to Modal.com.
- `mobile-build.yml`: builds Android APK artifacts from the Expo project.
