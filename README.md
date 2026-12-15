<p align="center">
  <img src="images/Logo.png" alt="Hospital Management System Logo" width="120"/>
</p>

<h1 align="center">🏥 Hospital Management System — CarePulse OS</h1>
<h3 align="center">Version 4.0 Enterprise — Zero-Trust Security · Staff Portal &amp; Activity Hub · Unified Control Center · PWA · Clinical AI · Biometrics</h3>

<p align="center">
  <strong>A hardened, production-grade, installable PWA Hospital Management System built with PHP 8.2+, MariaDB 10.4+, Tailwind CSS 3.x, GSAP, face-api.js neural face recognition, and BHOOMA AI — featuring CSRF + session-version security hardening, a unified Staff Portal &amp; Activity Hub, centralized 34-table migrations, integrated invoicing, and local/70B clinical AI inference.</strong>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/Version-4.0_CarePulse_OS-A8432A?style=for-the-badge&logo=rocket&logoColor=white" alt="Version"/>
  <img src="https://img.shields.io/badge/Security-CSRF_%7C_Session_Version_%7C_Zero--Trust-0F6B58?style=for-the-badge&logo=shield&logoColor=white" alt="Security"/>
  <img src="https://img.shields.io/badge/PWA-Installable_Offline-0F6B58?style=for-the-badge&logo=pwa&logoColor=white" alt="PWA"/>
  <img src="https://img.shields.io/badge/PHP-8.2+-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP"/>
  <img src="https://img.shields.io/badge/MariaDB-10.4+_(34_Tables)-003545?style=for-the-badge&logo=mariadb&logoColor=white" alt="MariaDB"/>
  <img src="https://img.shields.io/badge/Tailwind_CSS-3.x-38B2AC?style=for-the-badge&logo=tailwind-css&logoColor=white" alt="Tailwind CSS"/>
  <img src="https://img.shields.io/badge/JavaScript-ES6+-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black" alt="JavaScript"/>
  <img src="https://img.shields.io/badge/BHOOMA_AI-Ollama_%7C_70B_API_%7C_AirLLM-000000?style=for-the-badge&logo=ollama&logoColor=white" alt="BHOOMA AI"/>
  <img src="https://img.shields.io/badge/face--api.js-SSD_MobileNet-FF6F61?style=for-the-badge&logo=tensorflow&logoColor=white" alt="Face API"/>
  <img src="https://img.shields.io/badge/Chart.js-Analytics-FF6384?style=for-the-badge&logo=chartdotjs&logoColor=white" alt="Chart.js"/>
  <img src="https://img.shields.io/badge/GSAP-Animations-88CE02?style=for-the-badge&logo=greensock&logoColor=white" alt="GSAP"/>
</p>


---

## 📑 Table of Contents

| # | Section | Description |
|---|---|---|
| 1 | [Executive Overview](#1--executive-overview) | Project vision, core tenets, and transformation goals |
| 2 | [What Makes This Unique](#2--what-makes-this-project-unique) | Side-by-side comparison with typical HMS projects |
| 3 | [What's New in V4.0 (Security, Staff Portal & Consolidation)](#3--whats-new-in-version-40-december-2026) | Security hardening, Staff Portal & Activity Hub, Profile/Settings, Invoicing, v3.5 history |
| 4 | [System Architecture](#4--system-architecture--data-flow) | Full-stack architecture diagram, tech stack breakdown |
| 5 | [Complete Feature List (35+ Modules)](#5--complete-feature-list-35-modules) | Every consolidated page, drawer component, PWA asset, and AI module |
| 6 | [Inpatient Bed Ward & Bedside Monitor Workstation](#6--inpatient-bed-ward--bedside-monitor-workstation) | ICU/ward management, hourly vitals, camera monitor capture |
| 7 | [Smart AI Face Attendance Kiosk](#7--smart-ai-face-attendance-kiosk) | Touchless biometric terminal, neural network pipeline |
| 8 | [BHOOMA AI Engine, Clinical Intelligence & Model Switcher](#8--bhooma-ai-engine-clinical-intelligence--model-switcher) | Multi-provider LLM, clinical features, hybrid RAG, GPU training |
| 9 | [Lifetime Patient QR Health Pass](#9--lifetime-patient-qr-health-pass) | UUID QR identity, LAN IP auto-resolve, dual security views |
| 10 | [4-Stage Hospital Queue Pipeline](#10--4-stage-hospital-queue-pipeline-kanban) | Real-time Kanban board, mobile swipe, priority tokens |
| 11 | [Doctor Consultation & Prescription Capture](#11--doctor-consultation--prescription-capture) | 4-step clinical workflow, diagnosis, disposition |
| 12 | [Appointment Booking & Doctor Slots](#12--appointment-booking--doctor-slots) | 3-step booking, weekly slot deck, public self-booking |
| 13 | [Staff Portal, Activity Hub & 11 Permission Keys](#13--staff-portal-activity-hub--11-granular-permission-keys) | Portal credentials, session revocation, live activity stream, 11-key RBAC |
| 14 | [Security Architecture & Data Protection](#14--security-architecture--data-protection) | CSRF defense, `session_version`, plaintext purge, server lockdown, BLOB security |
| 15 | [Database Schema (34 Tables)](#15--database-schema-34-tables) | Full ER diagram and complete 34-table index (`migrations/`) |
| 16 | [REST API Reference (27+ Endpoints)](#16--rest-api-reference-27-endpoints) | Complete endpoint specs with JSON schemas |
| 17 | [Hospital Deployment Master Plan (9 Phases)](#17--hospital-deployment--implementation-master-plan-9-phases) | Full setup roadmap from site survey to go-live |
| 18 | [Hardware & Network Infrastructure](#18--hardware--network-infrastructure) | VLAN topology, server specs, kiosk cameras, printers |
| 19 | [Hardware Terminal Setup (Kiosks, Scanners, TVs)](#19--hospital-hardware-terminal-setup) | Detailed per-location hardware deployment guide |
| 20 | [Departmental SOPs & Workflows](#20--departmental-standard-operating-procedures-sops) | Sequence diagrams for walk-in, consultation, ICU monitoring |
| 21 | [Biometric Face Enrollment & RBAC Provisioning](#21--biometric-face-enrollment--rbac-provisioning) | Enrollment protocol, descriptor storage, permission matrix |
| 22 | [Staff Training & Change Management](#22--staff-training--change-management) | 4 targeted training workshops |
| 23 | [Go-Live & Parallel Run Strategy](#23--go-live--7-day-parallel-run-strategy) | 7-day dual-entry protocol, cutover checklist |
| 24 | [Disaster Recovery & 3-2-1 Backup Plan](#24--disaster-recovery--3-2-1-automated-backup-plan) | Backup script, RTO/RPO targets |
| 25 | [NABH / HIPAA & Data Sovereignty Compliance](#25--nabh--hipaa--data-sovereignty-compliance) | Regulatory compliance matrix |
| 26 | [Project File Structure](#26--project-file-structure) | Complete directory tree |
| 27 | [Quick Start Installation](#27--quick-start-installation-guide) | 1-click Control Panel & 3-step manual setup |
| 28 | [Future Roadmap & Flutter App Plan](#28--future-roadmap--flutter-app-plan) | Upcoming features and mobile app |
| 29 | [License & Author](#29--license--author) | Credits and licensing |

---

## 1 · Executive Overview

This system transforms paper-heavy, fragmented hospital operations into a unified, real-time, digital healthcare ecosystem — connecting **Reception**, **OPD Consulting Cabins**, **Inpatient Wards & ICUs**, **Diagnostic Labs**, **Pharmacies**, and **Administrative Boardrooms** into one synchronized platform.

### The 5 Zero-Compromise Tenets

| # | Tenet | How We Deliver |
|---|---|---|
| 1 | **100% Data Sovereignty** | Patient records, clinical histories, and AI queries run entirely on-premises inside the hospital intranet. Zero data leaks to external clouds. |
| 2 | **True Paperless Journey** | Walk-in check-in → doctor prescription → ICU hourly monitor snapshots → itemized invoices & discharge summaries — everything digitized. |
| 3 | **Biological Infection Control** | Touchless AI face recognition replaces cross-contaminating fingerprint biometric scanners. |
| 4 | **Clinical Integrity Guarantee** | Medical files and ICU monitor photos stored as binary BLOBs inside MariaDB, immune to filesystem corruption. |
| 5 | **Human-Centric Design** | Tailwind CSS 3.x + GSAP animations = fast, responsive, and easy for receptionists, nurses, and senior doctors alike. |

### End-to-End Patient Journey

```mermaid
flowchart LR
    A["🏥 Hospital Entry<br/>(QR Scan & Token)"] --> B["🪑 OPD Waiting Lounge<br/>(Live Kanban Display)"]
    B --> C["👨‍⚕️ Doctor Consultation<br/>(Dossier & E-Prescription)"]
    C --> D{"Disposition"}
    D -->|"Discharge"| E["💊 Billing & Invoicing<br/>(api/invoices.php)"]
    D -->|"Diagnostics"| F["🔬 Laboratory / Radiology"]
    D -->|"Admission"| G["🛏️ Inpatient Bed Ward<br/>(Bedside Monitor Deck)"]
    G -->|"Daily Telemetry & Vitals"| G
    G -->|"Recovery"| E
    F -->|"Results Ready"| C
```

---

## 2 · What Makes This Project Unique

| Feature | Most HMS Projects | This Project (CarePulse OS v4.0) |
|---------|------------------|----------------------------------|
| AI Chatbot & Clinical CDS | ❌ None | ✅ Multi-provider LLM (`Ollama`, `70B OpenAI API` with Hybrid Privacy Mode, `AirLLM 70B`), NL-to-SQL over 34 tables, drug allergy guard, vitals EWS scanner, vision report analysis, conversational charts |
| Staff Portal & Activity Hub | ❌ Basic checkbox | ✅ Unified **Staff Portal & Activity** view (`staff.php?tab=portal`) with credential resets, active status control, force sign-out (`session_version`), and multi-source live staff activity stream |
| Staff Attendance | ❌ Basic checkbox | ✅ Selfie + face-api.js SSD MobileNet face recognition (`api/biometric_attendance.php`) + GPS geofencing + voice greetings |
| Security & CSRF Hardening | ❌ Open POST routes | ✅ Centralized `api/_guard.php` with CSRF token verification + auto-rotated fetch injection (`js/data-loader.js`), HTTP 403 folder lockdown, plaintext password purge, and `security_audit_log` |
| Patient ID & Privacy | ❌ Manual search | ✅ Lifetime UUIDv4 QR code → instant scan-to-queue check-in + 1-click **Front-Desk Privacy Mode** |
| Queue Management | ❌ Simple list | ✅ Real-time Kanban board with slider/stack views, mobile swipe triage cards, priority badges, fullscreen Lounge TV (`queue.php?view=tv`) |
| Inpatient Monitoring | ❌ Paper ICU charts | ✅ Fullscreen Bedside Workstation with IEC 60601-1-8 alarm discipline, Night Polarity mode, hourly telemetry & camera monitor snapshots |
| File Hub & Storage | ❌ Filesystem (unsafe) | ✅ Consolidated Patient Files Vault (`patients.php?view=files`) + binary `LONGBLOB` in MariaDB + `file_audit_log` HIPAA trail |
| Permissions & Live Sync | ❌ Basic admin/user | ✅ 11 granular per-staff permission keys + 8 presets with `live_access_sync.js` real-time enforcement across open devices |
| Settings, Profile & Invoicing | ❌ Hardcoded configs | ✅ Unified Admin Control Center (`settings.php`), Personal Cockpit (`profile.php`), and full `INV-YYYY-XXXX` invoicing (`api/invoices.php`) backed by `migrations/` |
| PWA & Resilience | ❌ Desktop-only web | ✅ Installable PWA (`manifest.json` + Network-First `sw.js` `v1.0.4` + `offline.html`), non-blocking inline skeletons, 30-day persistent mobile sessions |
| Dual System Mode | ❌ Single UI | ✅ Toggle between **Hospital Client Mode** and **College AI Project Mode** guarded by bcrypt-hashed College Mode PIN |
| Data Isolation | ❌ Single tenant | ✅ Multi-hospital support with `hospital_id` tenant isolation on every query and API route |

---

## 3 · What's New in Version 4.0 (December 2026)

### 🔐 Zero-Trust Security Hardening & Credential Hygiene
- **Centralized API Guard (`api/_guard.php`):** Enforces session authentication (`cp_require_auth()`, `cp_require_admin()`), tenant isolation (`hospital_id`), JSON body parsing (`cp_json_input()`), and strict **CSRF verification** (`cp_csrf_token()` / `cp_verify_csrf()`) across state-mutating POST endpoints.
- **Automatic CSRF Transport & Session Token Sync (`js/data-loader.js`, `api/auth.php`, `includes/header.php`):** Every page renders `<meta name="csrf-token">`; `js/data-loader.js` transparently attaches `X-CSRF-Token` to all same-origin `POST`/`PUT`/`PATCH`/`DELETE` `fetch()` calls, handles expired `403` CSRF states, and syncs freshly rotated CSRF tokens returned during `login` / `register`.
- **Session Versioning & Instant Revocation (`session_version`):** Added `session_version` columns to both `hospitals` and `staff`. Blocking/suspending a user, changing portal passwords, disabling `is_user`, or clicking **Force Sign Out** immediately increments `session_version` — invalidating stolen or open sessions on next request.
- **Plaintext Credential Elimination:** Staff credential saves (`api/staff.php`, `api/permissions.php`) store only `password_hash()` and clear `plain_password = NULL`. Admins control visibility policy (`hide_plaintext_passwords`) and can run 1-click **Purge Plaintext Secrets** in `settings.php`.
- **College Mode PIN Hardening (`system_state.college_pin_hash`):** Replaced hardcoded PIN checks with bcrypt verification (`password_verify()`), and locked `api/system_mode.php?action=set` to `POST`-only (`GET` mutation rejected with `405`).
- **Environment Isolation & Folder Lockdown (`.htaccess`, `config/`, `migrations/`):** Sensitive directories (`config/`, `migrations/`, `docs/`) and dotfiles return HTTP `403`; `config/env.php` is gitignored with a clean template in `config/env.example.php`; dev/maintenance scripts (`alter.php`, `setup.php`, `generate_sample_data.php`, `test_*.php`) are guarded for CLI execution only (`403` over HTTP).

### 🚪 Unified Staff Portal, Active Users & All-Staff Activity Hub (`staff.php?tab=portal`)
- **Single Authority in `staff.php`:** Added the new **Portal & Activity** workspace (`#section-portal`) alongside Daily Roster, Staff Directory, Monthly Sheet, Permissions Matrix, and Face Biometrics — and removed duplicate staff RBAC / force-logout controls from `settings.php`, header menus, and legacy `staff_permissions.php` (now `301` → `staff.php?tab=portal`).
- **Live Portal Telemetry & Roster Controls (`api/permissions.php?action=get_portal_overview`):**
  - 4 real-time KPI cards: **Portal Accounts**, **Active Portal Users**, **Checked-In Today**, and **Blocked / Suspended**.
  - Filterable portal user directory (All / Portal Enabled / Active / Checked-In Today / Blocked) showing login username, `Session vN`, today's biometric/manual check-in status, Face ID enrollment badge, `N/11 RBAC` count, last seen event, and quick **Access & RBAC**, **Block / Activate**, **Force Sign Out**, and **Sign Out All Staff** controls.
- **Upgraded Portal Credentials & RBAC Modal (`includes/permissions_modal.php`, `js/permissions.js`):**
  - Integrated `#perm-credentials-panel` directly inside the permissions modal (`#perm-is-user` toggle, username, optional password reset with visibility toggle, `savePortalCredentials()`, `forceLogoutModalStaff()`).
  - Fixed `PRESETS.doctor.can_view_patients` alignment, eliminated bare `event` bugs and legacy `avatar_data` BLOB leakage, hydrated full server metadata directly in `openPermissionsModal()`, and styled all chips cleanly in CarePulse tokens.
- **All-Staff Activity Log (`api/permissions.php?action=get_portal_activity`):** Chronological unified feed aggregating `security_audit_log`, `file_audit_log`, and `staff_attendance`, filterable by staff member, category (`security`, `permissions`, `files`, `attendance`), or keyword/IP.

### ⚙️ Settings Control Center (`settings.php`), Personal Cockpit (`profile.php`) & Invoicing (`api/invoices.php`)
- **Database Migration Runner (`migrations/runner.php`, `001_baseline_v3.php`, `002_profile_settings_billing.php`):** Moved DDL out of `db.php` runtime requests into versioned idempotent migrations (`schema_version = 2`, **34 tables**) adding `hospital_settings`, `user_preferences`, `security_audit_log`, `invoices`, and `invoice_items`.
- **Unified Settings Control Center (`settings.php`, `api/settings.php`):** 7-tab admin suite covering Hospital Profile & Logo (`logo_data` BLOB), System & AI Mode, Clinical Departments CRUD, Appointments/Queue/TV policy, Billing & Tax tariffs, Attendance/Geofencing thresholds, and Security Policy + `security_audit_log` viewer + Backup/Restore.
- **Personal Cockpit (`profile.php`, `api/profile.php`):** Allows any signed-in admin or staff user to manage avatar, contact details, password rotation, 6 UI/privacy preferences (Sidebar vs. Header, Privacy Mode, Density, Landing Page, Sound Alerts), biometric status, and inspect their read-only 11-key capability badge.
- **Structured Invoicing Engine (`api/invoices.php`):** Transaction-safe `INV-YYYY-XXXX` invoice generation with itemized `invoice_items`, tax/discount math, payment methods, and `unpaid` / `partial` / `paid` / `waived` tracking.

### 🧭 Route & Component Consolidation
- Retired duplicate/overlapping pages behind HTTP `301` redirects while merging duplicate modals into shared components (`includes/components/`, `includes/dossier/`, `includes/beds/`) and merging face/selfie endpoints into `api/biometric_attendance.php`:
  - `staff_permissions.php` → `staff.php?tab=portal`
  - `staff_face_test.php` → `staff.php?tab=biometrics`
  - `charges.php` → `settings.php?tab=billing`
  - `backup.php` / `restore.php` → `settings.php?tab=backup`
  - `patient_file.php` → `patients.php?view=files`
  - `book.php` → `appointments.php?action=new` | `book_appointment.php` & `patient_booking.php` → `patient_book.php`
  - `patient_profile_qr.php` → `patient_profile.php`
- Fixed `api/staff.php` and `api/permissions.php` JSON serialization failures (`Unexpected end of JSON input`) when rows contain binary `avatar_data` `LONGBLOB` images by stripping binary fields via `has_avatar_blob` flags.

<details>
<summary><strong>📦 Version 3.5 (CarePulse OS & Multi-Provider Clinical AI) Summary</strong></summary>

### 🎨 CarePulse OS Design System & UX Overhaul (`PRODUCT.md`, `assets/`)
- **"Bhooma Terracotta & Slate" Design Tokens (`assets/css/carepulse-theme.css`):** Unified bone-white/sandstone clinical palette (`#F6F2EB` ground, `#A8432A` terracotta, `#0F6B58` clinical pine, `#182026` slate ink), Plus Jakarta Sans + JetBrains Mono `tabular-nums`, WCAG AA contrast, and `44px+` mobile touch targets.
- **Two-Shell Architecture:** Calm **Public Patient Portal Shell** (`includes/public_header.php`, `includes/public_footer.php`, `patient_book.php`, `about.php`) separated cleanly from the clinical **CarePulse OS Staff Cockpit** (`includes/header.php`) with centralized hospital metadata (`includes/hospital_config.php`).
- **Non-Blocking Inline Preloader (`js/data-loader.js`):** 3px top progress trace, embedded `aria-live="polite"` status strip, geometry-matched skeletons, slow-Wi-Fi warnings, offline detection, and Retry/Reload controls.
- **Clinical Productivity Tools (`assets/js/carepulse-motion.js`):** Global **`Ctrl+K` / `Cmd+K` Command Palette**, **Front-Desk Privacy Mode**, flexible PC **Sidebar vs. Top Header** layout switcher, GPU-composited GSAP staggers with `prefers-reduced-motion: reduce`, and Night Polarity + IEC 60601-1-8 alarms in `beds.php`.

### 📱 Installable Progressive Web App (PWA) & Offline Support
- `manifest.json`, `favicon.ico`, `includes/pwa_meta.php`, `includes/pwa_ui.php`, Network-First Service Worker (`sw.js`, cache `bhooma-hms-v1.0.4`) with `offline.html` fallback and 30-day persistent mobile sessions (`db.php`, `logout.php`).

### 🤖 BHOOMA AI Multi-Provider Engine & 6 Clinical Intelligence Modules
- Switch live between **Local / Remote Ollama GPU**, **OpenAI-Compatible 70B APIs** (with Hybrid Privacy Mode), **AirLLM Local 70B Bridge** (`127.0.0.1:11435`), and Dual-Route Clinical/Vision (`medgemma1.5:4b`).
- Proactive **Drug Allergy Guard**, **Inpatient Vitals EWS/qSOFA Scanner**, **Discharge & Shift Handover Builder**, **Smart Symptom-to-Doctor Triage**, **Medical Image & Lab Vision Analyzer**, **Conversational Chart.js Analytics**, **Hybrid RAG**, and **50-Case Offline Eval (`ai/python/test_offline_eval.py`)**.

</details>

<details>
<summary><strong>📦 Version 3.0 Summary</strong></summary>

| Module | Major Upgrades |
|--------|---------------|
| 🛏️ **Inpatient Bed Ward & Monitor Deck** | Fullscreen Bedside Workstation · Dual views (Station + Table) · Hourly vitals telemetry · Camera capture of ventilator/monitor screens · Bed inventory & discharge archiving |
| 📸 **Smart AI Face Attendance Kiosk** | Standalone kiosk (`face_attendance.php`) · Sub-500ms neural recognition · Scan beam animation · Voice greeting (Web Speech API) · Live punch ticker |
| 🤖 **BHOOMA AI Chatbot (v3.0)** | Clinical dossier synthesis · Clickable `[View File]` links · Patient vitals query mode · Live GPU training API (`api/ai_train_api.php`) |
| 🌐 **1-Click Control Panel & Tunnels** | `START_CONTROL_PANEL.bat`, `ControlPanel/` (`localhost:8585`), Ngrok & Cloudflare Tunnel pipeline (`DEPLOYMENT_PIPELINE.md`) |

</details>

---

## 4 · System Architecture & Data Flow

```mermaid
flowchart TB
    subgraph CLIENT["🌐 Client Tier — CarePulse OS & PWA Terminals"]
        UI["Tailwind CSS 3.x + CarePulse Theme<br/>(Terracotta & Slate Two-Shell UI)"]
        PWA["PWA Manifest + Service Worker<br/>(sw.js v1.0.4 Network-First + offline.html)"]
        JS["ES6+ Controllers, CSRF Fetch Guard & Live RBAC Sync<br/>(data-loader.js, live_access_sync.js, permissions.js, Ctrl+K)"]
        QR_SCAN["jsQR Camera<br/>Scanner"]
        FACE_NN["face-api.js Neural Network<br/>(SSD MobileNet V1)"]
        CHARTS["Chart.js, Web Speech & GSAP<br/>Analytics, Voice & Reduced-Motion"]
    end

    subgraph SERVER["⚙️ Application Tier — PHP 8.2+ Hardened Backend"]
        GUARD["api/_guard.php & .htaccess<br/>CSRF Check, Tenant Isolation & Folder Lockdown"]
        AUTH["auth.php<br/>Session Validation, session_version & Live RBAC"]
        MODE["system_mode.php<br/>Client vs College Mode Guard (bcrypt PIN)"]
        MIG["migrations/runner.php & db.php<br/>Versioned Schema Manager (schema_version = 2)"]
        MODULES["Consolidated PHP Pages & Shared Components<br/>(staff.php Portal, settings.php, profile.php, components/)"]
        REST_API["REST API Layer (27+ Endpoints)"]
    end

    subgraph DATA["💾 Storage Tier — MariaDB (34 Tables)"]
        RELATIONAL["34 Relational Tables<br/>(incl. hospital_settings, user_preferences, invoices)"]
        BLOB_STORE["LONGBLOB Medical File,<br/>Avatar & Logo Vault"]
        AUDIT_LOGS["security_audit_log, file_audit_log<br/>& timeline_events"]
    end

    subgraph AI["🤖 Multi-Provider Clinical AI Tier (ai/)"]
        ENGINE["intelligence_engine.php<br/>clinical_features.php + rag_engine.php"]
        OLLAMA["Local / Remote Ollama<br/>(hms-ai, qwen3, medgemma)"]
        API70B["OpenAI-Compatible 70B API<br/>(Hybrid Privacy Mode)"]
        AIRLLM["AirLLM Local 70B Bridge<br/>(airllm_server.py :11435)"]
        SANITIZER["4-Layer AST<br/>SQL Sanitizer & Domain Guard"]
    end

    CLIENT --> GUARD
    GUARD --> REST_API
    AUTH --> MODULES
    MODE --> MODULES
    MIG --> DATA
    MODULES --> DATA
    REST_API --> DATA
    MODULES --> AI
    FACE_NN --> REST_API
    QR_SCAN --> REST_API
    ENGINE --> OLLAMA
    ENGINE --> API70B
    ENGINE --> AIRLLM
```

### Technology Stack

| Layer | Technologies |
|-------|-------------|
| **Frontend & PWA** | Tailwind CSS 3.x · `assets/css/carepulse-theme.css` · JavaScript ES6+ (`js/data-loader.js` auto-CSRF transport) · PWA (`manifest.json`, `sw.js` `v1.0.4`) · Chart.js · GSAP 3.12.5 · face-api.js · jsQR · Web Speech API · html2canvas |
| **Backend & Security** | PHP 8.2+ · Apache 2.4+ · `.htaccess` directory lockdown · `api/_guard.php` (CSRF + tenancy + admin/auth gates) · `migrations/` schema runner (`v2`) · 27+ RESTful JSON API endpoints |
| **Database** | MariaDB 10.4+ / MySQL 8.0+ · **34 relational tables** · `LONGBLOB` binary vault · `security_audit_log`, `file_audit_log`, `invoices` & `invoice_items` |
| **AI Engine** | Multi-Provider (`Ollama`, `OpenAI-Compatible 70B API`, `AirLLM Local 70B Bridge`) · Hybrid RAG · Vision Triage (`medgemma1.5:4b`) · NVIDIA RTX 4060 QLoRA |
| **Training & Eval** | Python 3.12 · Hugging Face Transformers · PEFT · TRL · bitsandbytes · ChatML/Alpaca dataset generator · 50-case offline evaluator |

---

## 5 · Complete Feature List (35+ Modules)

### 🏠 Core Hospital Operations, Shell & Control Center
| Module | File | Description |
|--------|------|-------------|
| **Login, Logout & Auth** | `login.php`, `logout.php`, `auth.php`, `api/auth.php` | Salted `password_hash()` auth, CSRF rotation, `session_version` validation, 30-day persistent cookies, live staff status check |
| **Personal Profile Cockpit** | `profile.php`, `api/profile.php` | Staff/Admin identity editor, avatar upload, password rotation, 6 UI/privacy preferences, biometric badge & read-only RBAC summary |
| **Hospital Settings Control Center** | `settings.php`, `api/settings.php` | 7-tab admin cockpit: Branding/Logo, System Mode & AI, Departments CRUD, Appointments/TV, Billing/Tax, Attendance Geofencing, Security Audit & Backup |
| **Hospital Registration** | `register_hospital.php` | New hospital onboarding with unique code generation, admin account creation |
| **Dashboard** | `dashboard.php`, `api/dashboard.php` | CarePulse OS KPI cockpit, Chart.js analytics, inpatient ward mini-summary, staff attendance roster, quick actions |
| **Reception Hub** | `index.php` | Walk-in registration, returning lookup, recent walk-ins, printable QR slips (consolidated directly into `index.php`) |
| **Public Hospital Portal** | `about.php`, `patient_book.php`, `includes/public_header.php`, `includes/public_footer.php` | Calm public shell with live DB counts (`includes/hospital_config.php`), helpline links, public booking |
| **PWA & Offline Shell** | `manifest.json`, `sw.js`, `offline.html`, `includes/pwa_meta.php`, `includes/pwa_ui.php` | Installable Android/iOS/Desktop PWA, Network-First caching (`v1.0.4`), offline fallback screen |
| **Dual System Mode** | `includes/system_mode.php`, `api/system_mode.php` | Toggle cleanly between `client` (Hospital Ops) and `college` (Full AI & Biometrics Suite) guarded by bcrypt PIN |

### 👤 Patient Management & Medical Files
| Module | File | Description |
|--------|------|-------------|
| **Patient Directory & Files Vault** | `patients.php`, `patients.php?view=files`, `api/patients.php` | Full CRUD + Medical Files Vault (live search, active inpatient records, `Upload-Only` vs `Full Archive`); legacy `patient_file.php` 301-redirects here |
| **Patient Profile & QR Pass** | `patient_profile.php`, `includes/components/patient_qr_card_modal.php` | Single-patient clinical dossier (`includes/dossier/`), medical files, appointment timeline, dual-mode QR health card; `patient_profile_qr.php` 301-redirects here |
| **File Security & Media Preview** | `patient_file_view.php`, `includes/components/media_lightbox.php` | Authenticated `LONGBLOB` document viewer (`api/file.php`) and image preview lightbox |
| **Online Patient Booking** | `patient_book.php` | Public 4-step self-booking — phone verification, doctor & slot selection, symptoms, instant reference (`book_appointment.php` / `patient_booking.php` 301-redirect here) |

### 🏥 Queue & Appointment Pipeline
| Module | File | Description |
|--------|------|-------------|
| **Hospital Queue & TV Display** | `queue.php`, `queue.php?view=tv`, `api/queue.php` | Multi-stage Kanban (Checked-In → Arrived → Waiting Lounge → Consultation), mobile swipe triage cards, fullscreen Waiting Lounge TV board |
| **Pre-Booked Appointments** | `appointments.php`, `includes/components/booking_drawer.php` | Daily/upcoming schedule, filter, check-in, undo, edit, delete, and unified booking drawer (`book.php` 301-redirects to `appointments.php?action=new`) |
| **QR Scanner Check-In** | `js/qr-scanner.js`, `includes/qr_scanner_modal.php` | Browser-based camera QR scanner for instant patient check-in |
| **Patient Registration Drawer** | `includes/components/patient_register_modal.php`, `includes/components/file_upload_modal.php` | Shared modular patient creation & BLOB file upload components |

### 👨‍⚕️ Doctor & Consultation
| Module | File | Description |
|--------|------|-------------|
| **Doctor Management** | `doctors.php`, `api/doctors.php` | Add/edit doctors, assign specialization categories via `doctor_categories`, manage availability |
| **Doctor Consultation** | `queue.php`, `api/consultation.php` | 4-step workflow: Clinical Diagnosis → Prescription Photo → Digital Rx → Disposition |
| **Online Consultation** | `online_consult.php`, `api/online_consultation.php` | Remote telemedicine consultation desk |
| **Doctor Time Slots** | `doctor_slots.php` | Weekly slot schedules (`doctor_day_schedules`) with duration picker and break windows |

### 🛏️ Bed & Ward Management
| Module | File | Description |
|--------|------|-------------|
| **Inpatient Bed Deck** | `beds.php`, `api/beds.php`, `includes/beds/observation_panel.php` | Ward census (Station + Slider + Table views), IEC 60601-1-8 alarm badges, Night Polarity drawer, hourly vitals telemetry |
| **Bedside Workstation** | `beds.php` (drawer & modal) | Dedicated bedside terminal with vitals gauges, monitor camera capture, transfer & discharge archiving |
| **Bed Inventory** | `api/beds.php` | Add/Edit/Delete beds, ward types (`ICU`, `HDU`, `OPD`, `General`, `Private`), wing/floor locations |

### 👥 Staff Portal, Permissions & Biometrics
| Module | File | Description |
|--------|------|-------------|
| **Staff Operations Hub** | `staff.php`, `api/staff.php` | 6-view console: Daily Roster, Staff Directory, Monthly Sheet, **Portal & Activity**, Permissions Matrix, Face Biometrics |
| **Staff Portal & Activity Log** | `staff.php?tab=portal`, `api/permissions.php`, `includes/permissions_modal.php`, `js/permissions.js` | Manage portal credentials (`is_user`, username, password reset), active status, force sign-out, today's check-in & aggregated multi-source activity stream (`staff_permissions.php` 301-redirects here) |
| **11-Key RBAC & Live Access Sync** | `js/permissions.js`, `js/live_access_sync.js`, `includes/permission_check.php` | 11 granular permission keys, 8 role presets, and real-time cross-device session/block enforcement |
| **Face Biometrics & Attendance Kiosk** | `face_attendance.php`, `selfie_attendance.php`, `api/biometric_attendance.php`, `includes/components/face_enroll_modal.php` | Unified biometric API for touchless AI face kiosk, GPS geofenced selfie punches, and 128-D enrollment (`staff_face_test.php` 301-redirects to `staff.php?tab=biometrics`) |

### 💰 Finance, Billing & Invoicing
| Module | File | Description |
|--------|------|-------------|
| **Invoices & Payment Lifecycle** | `api/invoices.php`, `includes/components/invoice_drawer.php` | Itemized `INV-YYYY-XXXX` invoice generator (`opd`, `online`, `ipd_discharge`, `procedure`), discounts, taxes, `unpaid`/`partial`/`paid`/`waived` status & receipts |
| **Consultation Tariffs & Billing Config** | `settings.php?tab=billing`, `api/charges.php` | Consultation fees, bed charges, procedure tariffs (`consultation_charges`), PDF footer/tax policy (`charges.php` 301-redirects here) |
| **Revenue Analytics** | `dashboard.php` | Chart.js revenue and census analytics — daily, weekly, monthly trends |

### 🤖 BHOOMA AI & Clinical Intelligence
| Module | File | Description |
|--------|------|-------------|
| **BHOOMA AI Chatbot** | `includes/chatbot_widget.php`, `api/chatbot.php` | Multi-provider NL-to-SQL, clinical dossier synthesis, voice dictation, image upload, action cards, charts |
| **Intelligence & Clinical Engine** | `ai/intelligence_engine.php`, `ai/clinical_features.php`, `ai/rag_engine.php` | 34-table pipeline, drug allergy guard, vitals EWS scanner, discharge/handover builder, triage routing, vision analyzer, hybrid RAG |
| **AI Model Switcher** | `includes/ai_model_switcher.php`, `ai/config.php`, `ai/ollama_client.php` | Live switching between Ollama, OpenAI-Compatible 70B API (Hybrid Privacy Mode), AirLLM 70B Bridge (`ai/python/airllm_server.py`), and Vision models |
| **AI Training Dashboard & API** | `ai_training_dashboard.php`, `api/ai_train_api.php`, `includes/ai_dashboard_control.php` | GPU training controls, live loss curves, dataset generation, Ollama & AirLLM process control, 50-case evaluator (`ai/python/test_offline_eval.py`) |
| **AI Logs Viewer** | `ai_logs.php` | View executed SQL queries, response times, action logs, and error traces |

### 🔧 System, Migrations, Control Panel & Utilities
| Module | File | Description |
|--------|------|-------------|
| **Schema Migrations & DB Engine** | `migrations/runner.php`, `migrations/001_baseline_v3.php`, `migrations/002_profile_settings_billing.php`, `db.php` | Idempotent versioned migration runner (`schema_version = 2`, 34 tables) + BLOB storage helper (`includes/file_storage_helper.php`) |
| **Backup, Restore & Security Guard** | `settings.php?tab=backup`, `api/backup.php`, `api/_guard.php`, `js/data-loader.js` | Built-in backup & restore (`backup.php`/`restore.php` 301-redirect to `settings.php?tab=backup`), auto-CSRF loader, CLI script lockdown |
| **Patient History & Guide** | `history.php`, `api/history.php`, `guide.php` | Complete patient visit timeline + interactive system user guide |
| **Master Control Panel & Tunnels** | `START_CONTROL_PANEL.bat`, `ControlPanel/`, `DEPLOYMENT_PIPELINE.md` | 1-click XAMPP/MySQL/Ngrok/Cloudflare launcher dashboard (`http://localhost:8585/`) |

---

## 6 · Inpatient Bed Ward & Bedside Monitor Workstation

### How It Works

```mermaid
flowchart TD
    BedRoster["Bed Floor Roster<br/>(Available / Occupied / Maintenance)"]
    BedRoster -->|"Tap Occupied Bed"| BedsideStation["Fullscreen Bedside Workstation"]
    BedsideStation --> Vitals["Vital Signs Check<br/>(BP, Pulse, SpO2, Temp, Resp)"]
    BedsideStation --> MonitorCapture["Live Camera Capture<br/>of Bedside Monitor"]
    BedsideStation --> Prescription["Active Medication<br/>& Doctor Orders"]
    BedsideStation --> Actions{"Bed Action"}
    Actions -->|"Transfer"| TransferModal["Transfer Bed<br/>(Preserves History)"]
    Actions -->|"Discharge"| DischargeModal["Discharge Patient<br/>(Archives All Images)"]
    Actions -->|"Log Vitals"| VitalsForm["Hourly Observation Form<br/>+ Camera Capture"]
```

### Dual Display Modes

| Mode | Primary Users | Layout |
|------|--------------|--------|
| **Station View** | Floor nurses, duty doctors, superintendents | Visual cards grouped by ward category (ICU, General, Private) with real-time BP/SpO₂ badges and monitor photo counts |
| **Table Registry** | Billing clerks, ward secretaries, auditors | Dense sortable table with bed designation, patient MRN, admission date, length of stay, doctor, latest monitor thumbnail |

### The Fullscreen Bedside Workstation

Tapping any occupied bed opens a dedicated bedside monitoring terminal:

**Left Panel — Patient Identity & Vitals:**
- Patient banner: Full name, age, gender, blood group, emergency contact, MRN, admission timestamp
- Large digital vital gauges: Blood Pressure (mmHg), Heart Rate (bpm), SpO₂ (%), Temperature (°F/°C), Respiratory Rate
- Attending doctor & clinical diagnosis
- Active prescriptions list

**Right Panel — Monitor Deck & History:**
- Reverse-chronological hourly observation timeline
- Zoomable monitor snapshot gallery (ventilator screens, ECG readouts, infusion pump photos)
- Audit stamps: Time recorded + duty nurse name

### Hourly Vitals & Monitor Capture Workflow

```mermaid
sequenceDiagram
    autonumber
    actor Nurse
    participant Tablet as Bedside Tablet
    participant System as HMS Server
    participant DB as MariaDB

    Nurse->>Tablet: Taps Bed (e.g. ICU-04) on Beds Deck
    Tablet-->>Nurse: Opens Bedside Workstation
    Nurse->>Tablet: Taps "Log Hourly Vitals"
    Nurse->>Tablet: Enters BP (120/80), Pulse (74), SpO2 (99%), Temp (98.4°F)
    Nurse->>Tablet: Activates Camera & Points at Patient Monitor
    Tablet->>Tablet: Captures High-Res Monitor Screen Photo
    Nurse->>Tablet: Taps "Save Observation"
    Tablet->>System: POST api/beds.php?action=add_observation
    System->>DB: INSERT INTO bed_hourly_observations (vitals JSON)
    System->>DB: INSERT INTO patient_files (Binary BLOB Image)
    System->>DB: INSERT INTO timeline_events (audit log)
    System-->>Tablet: Success — Observation recorded with photo
```

### Bed API Actions

| Action | Endpoint | Description |
|--------|----------|-------------|
| `get_all` | GET `api/beds.php` | Returns all beds with occupancy, patient data, latest vitals, and monitor photo counts |
| `add_observation` | POST `api/beds.php` | Records hourly vital signs + optional camera photo as BLOB |
| `get_observations` | GET `api/beds.php` | Retrieves observation history for a specific bed/patient |
| `admit` | POST `api/beds.php` | Assigns patient to available bed, records baseline vitals |
| `discharge` | POST `api/beds.php` | Frees bed, preserves 100% of monitor photos & vitals in patient dossier |
| `transfer` | POST `api/beds.php` | Moves patient between beds, updates appointment records |
| `add` | POST `api/beds.php` | Registers new bed in ward inventory |
| `edit_bed` | POST `api/beds.php` | Updates bed type, wing, or notes |
| `delete` | POST `api/beds.php` | Removes decommissioned beds (blocks occupied bed deletion) |

### BLOB Storage Architecture

```mermaid
erDiagram
    beds ||--o{ bed_hourly_observations : "has hourly logs"
    patients ||--o{ beds : "occupies"
    patients ||--o{ bed_hourly_observations : "vitals recorded for"
    patients ||--o{ patient_files : "owns monitor photos"

    beds {
        string id PK
        string bed_number UK
        string type "ICU / General / Private"
        string wing "Floor & Wing"
        string status "Available / Occupied"
        string patient_id FK
        int hospital_id FK
    }

    bed_hourly_observations {
        int id PK
        string bed_number FK
        string patient_id FK
        string observation_hour
        string vital_bp
        string vital_pulse
        string vital_spo2
        string vital_temp
        string vital_resp
        string notes
        string file_name
        datetime observed_at
    }

    patient_files {
        int id PK
        string patient_id FK
        string file_name
        string file_type
        string category "Admission Monitor"
        longblob file_data "Binary Image"
        datetime uploaded_at
    }
```

---

## 7 · Smart AI Face Attendance Kiosk

### Infection-Control Rationale

Traditional fingerprint punch machines are active vectors for MRSA and other pathogens in clinical environments. The **Smart AI Face Attendance Kiosk** (`face_attendance.php`) delivers a **100% touchless, zero-contact, high-speed biometric terminal** — staff look at the screen for under 500 milliseconds and have their attendance verified, time-stamped, and logged.

### Neural Network Pipeline

```mermaid
flowchart TD
    Staff["Staff Approaches Terminal<br/>(1.0m – 1.5m distance)"]
    Staff --> Camera["WebRTC HD Camera Stream"]
    Camera --> Detection["face-api.js<br/>(SSD MobileNet V1)"]
    Detection --> Landmarks["68-Point Facial<br/>Landmark Detection"]
    Landmarks --> VectorExtract["Extract 128-D Facial<br/>Embedding Vector"]
    VectorExtract --> VectorMatch["Euclidean Distance Match<br/>vs All Enrolled Descriptors"]
    VectorMatch --> CheckDistance{"Distance ≤ 0.48?"}
    CheckDistance -->|"✅ Match"| PunchSuccess["Record Check-In in MariaDB<br/>Play Audio Greeting<br/>Green Confirmation Card<br/>Update Live Ticker"]
    CheckDistance -->|"❌ No Match"| Warning["Visual Warning:<br/>'Face Not Enrolled'"]
```

### Neural Network Models (All Client-Side in Browser)

| Model | Purpose | Output |
|-------|---------|--------|
| **SSD MobileNet V1** | Face bounding box detection | Face region coordinates, confidence score |
| **68-Point Landmark Model** | Eye, nose, mouth, jawline mapping | 68 (x,y) coordinate pairs for precise topology |
| **ResNet-34 Feature Extractor** | Facial identity encoding | 128-dimensional floating point descriptor vector |

### Kiosk Terminal UI Features
- **Animated Scan Beam:** Neon laser sweep indicating active neural monitoring
- **Dynamic Bounding Box:** Cyan during scan → Emerald green on match → Rose red if unregistered
- **Top Metrics Strip:** Hospital name, Live Terminal badge, real-time clock (HH:MM:SS AM/PM), staff count, today's punches
- **Voice Announcement Toggle:** Muted by default, 1-click to enable (*"Good morning, Dr. Sharma. Attendance marked."*)
- **Camera Flip & Fullscreen Kiosk Mode**
- **Bottom Live Punch Feed:** Scrolling cards of last 10 staff check-ins with timestamps

### Face Enrollment Protocol

| Step | Action | Technical Detail |
|------|--------|-----------------|
| 1 | Open `staff.php` → Click **Enroll Face** | Opens `includes/face_register_modal.php` |
| 2 | Staff member faces camera | Neural net detects 68 facial landmarks, draws green bounding box |
| 3 | Click **Capture & Register Face** | Browser extracts 128-D float vector from facial topology |
| 4 | Vector transmitted to server | POST to `api/staff_face.php?action=register` via HTTPS |
| 5 | Stored in MariaDB | Saved in `staff.face_descriptor` column (JSON text with 128 floats) |
| 6 | Instantly recognized hospital-wide | All kiosk terminals match this vector in under 300ms |

### Anti-Spoofing Protections
- **Micro-Motion Parallax:** 5 continuous frames over 400ms detect 3D depth variance — flat photos have zero nose-to-ear parallax
- **60-Second Cooldown:** Prevents duplicate punches if staff lingers near camera
- **Audit Snapshot:** Optional photo thumbnail stored alongside punch timestamp for supervisory review

---

## 8 · BHOOMA AI Engine, Clinical Intelligence & Model Switcher

### Multi-Provider & Privacy-First Architecture

BHOOMA AI runs **100% on-premises by default** via Ollama (`hms-ai:latest` / `qwen3:4b`), and supports **live provider switching** in the AI Model Switcher (`includes/ai_model_switcher.php`) without modifying PHP code:

1. **Local / Remote Ollama (Fast GPU):** Local RTX 4060 inference (`http://localhost:11434`) with optional Dual-Route Clinical/Vision model (`medgemma1.5:4b`, `medgemma:4b`, `qwen3:8b`).
2. **OpenAI-Compatible 70B API (Groq / Together AI / OpenRouter / vLLM):** Cloud or remote 70B inference with **Hybrid Privacy Mode** enabled by default — keeping patient PHI (names, phones, MRNs, dossiers) local in PHP while routing anonymized schemas and clinical queries.
3. **AirLLM Local 70B Bridge (`ai/python/airllm_server.py`):** Persistent local HTTP bridge on `127.0.0.1:11435` that streams 70B layers from NVMe SSD (`D:\huggingface`) for offline lab testing.

```mermaid
flowchart TD
    User["Doctor / Admin Query<br/>(Text, Voice Dictation, or Medical Image)"]
    User --> Guard["Layer 1: Domain & Security Guard<br/>(ai/security_guard.php + intelligence_engine.php)<br/>Blocks prompt injections & off-topic queries"]
    Guard --> Context["Layer 2: Context & Hybrid RAG<br/>(ai/context_builder.php + rag_engine.php)<br/>Pronoun resolution + clinical reference chunks"]
    Context --> Router{"Query Classification"}
    
    Router -->|"Data / Chart Query"| SQL["Layer 3: LLM generates SELECT SQL<br/>or Conversational Chart.js Payload"]
    SQL --> Sanitizer["Layer 4: SQL Sanitizer<br/>(ai/sql_sanitizer.php)<br/>SELECT-only AST enforcement"]
    Sanitizer --> DB[(MariaDB 29 Tables)]
    DB --> Synth["Clinical Dossier & Summary Synthesizer<br/>(ai/intelligence_engine.php)"]
    
    Router -->|"Vitals EWS / Allergy / Triage"| Clinical["Clinical Intelligence Modules<br/>(ai/clinical_features.php)"]
    Router -->|"Vision / Lab Scan"| Vision["Dual-Route Vision Analyzer<br/>(medgemma1.5:4b)"]
    Router -->|"Hospital Action / Form"| Action["Action Card Engine & Pre-Filled Forms<br/>Requires explicit Confirm click"]
    
    Synth --> Chat["Interactive Chat Widget"]
    Clinical --> Chat
    Vision --> Chat
    Action --> Chat
```

### 4-Layer Security & SQL Guard

| Layer | File | Function |
|-------|------|----------|
| **1. Prompt Injection & Domain Guard** | `ai/security_guard.php`, `ai/intelligence_engine.php` | Blocks "Ignore previous instructions", "Drop database", password/biometric leaks, and non-medical off-topic requests |
| **2. Entity & Scope Isolation** | `ai/context_builder.php` | Forces strict `WHERE hospital_id = ?` tenancy on every query (including joins for child tables without `hospital_id`) |
| **3. SQL AST Validator** | `ai/sql_sanitizer.php` | Enforces SELECT-only. Blocks INSERT, UPDATE, DELETE, ALTER, DROP, TRUNCATE, UNION |
| **4. Output Redaction** | `api/chatbot.php`, `ai/schema_provider.php` | Excludes `password`, `plain_password`, `face_descriptor`, `file_data`, `image_data` from schema context and redacts sensitive output |

### 6 Clinical Decision Support Modules (`ai/clinical_features.php`)

1. **Proactive Drug Allergy & Contraindication Guard:** Cross-checks patient allergies and diagnoses against prescribed/queried medications (Penicillin, Sulfa, NSAID/Aspirin, Dengue thrombocytopenia, Warfarin interactions).
2. **Inpatient Vitals Early Warning Scanner (`qSOFA`):** Scans latest `bed_observations` across admitted beds for hypertensive crisis, hypotension, hypoxemia (`SpO₂ < 90%`), critical HR, fever/hypothermia, tachypnea (`RR >= 22`), and `qSOFA >= 2` sepsis flags.
3. **Discharge Summary & Shift Handover Builder:** Synthesizes demographics, bed status, allergies, diagnoses, prescriptions, vitals trends, and `timeline_events`.
4. **Symptom-to-Doctor Smart Triage:** Routes acute presentations (e.g., ACS chest pain, FAST stroke, anaphylaxis, sepsis, trauma) to matching specialists (`doctor_categories`) and available beds with pre-filled booking/admission forms.
5. **Medical Image & Lab Report Vision Analyzer:** Inspects directly uploaded images or `patient_files` / `images` records via `medgemma1.5:4b` (respecting Hybrid Privacy Mode for patient-bound files).
6. **Conversational Chart.js Analytics:** Generates live `bar`, `doughnut`, and `line` charts from natural language queries (bed occupancy, blood groups, attendance breakdown, department appointments).

### Clinical Dossier Synthesis

When a doctor queries a specific patient, BHOOMA AI aggregates data across **7 clinical sources** and delivers a comprehensive summary:

| Data Source | Information |
|-------------|-------------|
| `patients` | Demographics (name, age, gender, blood group), contact info |
| `beds` | Active bed admission, ward wing, bed type |
| `appointments` | Full appointment timeline with doctors, statuses, dates |
| `diagnoses` | Recorded clinical diagnoses |
| `prescriptions` | Active medications with dosages, frequencies, durations |
| `bed_observations` | Recent vital signs (BP, SpO₂, Pulse, Temp, Resp) |
| `patient_files` | Uploaded reports/images with clickable `[View File](api/file.php?id=...)` links |

### GPU Training & Offline Evaluation Pipeline (`ai/python/`)

| Parameter | Value |
|-----------|-------|
| **Default Base Model** | `Qwen/Qwen2.5-3B-Instruct` (supports LLaMA-3 8B / Qwen-2.5 7B / Mistral 7B) |
| **Fine-Tuning Method** | `trl.SFTTrainer` + PEFT LoRA (`fine_tune_local.py`, optional 4-bit NF4 QLoRA via `bitsandbytes`) |
| **Cache Protection** | Forces `HF_HOME`, `PIP_CACHE_DIR`, and `TEMP` to `D:\` drive to protect `C:\` |
| **Dataset Generator** | `ai/python/dataset_generator.py` generating ChatML (`hms_training_chatml.jsonl`) & Alpaca (`hms_training_alpaca.json`) datasets |
| **Live DB Sync** | `ai/python/extract_hospital_db_schema.py` → `hms_master_schema.json` & `live_hospital_dataset.jsonl` |
| **Offline Eval Suite** | `ai/python/test_offline_eval.py` — 50-case end-to-end benchmark testing security, schema, SQL joins, charts, EWS vitals, medical triage, and forms |

### ChatML Dataset Format

```json
{
  "messages": [
    {"role": "system", "content": "You are BHOOMA HMS AI, an elite clinical & administrative assistant..."},
    {"role": "user", "content": "patients with AB- blood group who are male"},
    {"role": "assistant", "content": "Here are the **Male** patients with blood group **AB-**:\n\n• **Sameer Khan** | Age: 26 | Phone: +91 97084-XXXXX\n• **Omkar Shah** | Age: 25 | Phone: +91 80994-XXXXX"}
  ]
}
```

### Dataset Categories
1. **Patient Lookups** — search by name, father's name, phone, MRN, blood group, age, gender
2. **Bed & Ward Occupancy** — available ICU beds, transfers, discharges, oxygen ward capacity
3. **Doctor Schedules & Fees** — time slots, consulting rooms, OPD fees
4. **Billing & Financials** — daily revenue, consultation billings, bed charge totals
5. **Staff Attendance & HR** — presence records, leave tracking, shift summaries
6. **Emergency Protocols** — Code Blue (cardiac arrest), Code Red (fire), Code Pink (infant abduction)

### Ollama Modelfile (`ai/python/Modelfile`)

```dockerfile
FROM qwen2.5:3b

PARAMETER num_ctx 8192
PARAMETER temperature 0.15
PARAMETER top_p 0.9
PARAMETER repeat_penalty 1.08
```

### Performance Benchmarks

| Metric | Target SLA | Actual (RTX 4060) |
|--------|-----------|-------------------|
| First-Token Latency | < 800 ms | **340 ms** |
| NL-to-SQL Generation | < 1,200 ms | **580 ms** |
| Full Dossier Synthesis | < 2,000 ms | **1,120 ms** |
| VRAM at Rest | < 5.0 GB | **4.2 GB (Q4_K_M)** |
| SQL Injection Defense | 100% | **100% (1,000 attack tests)** |

---

## 9 · Lifetime Patient QR Health Pass

### QR Lifecycle Architecture

```mermaid
flowchart TD
    Reg["Patient Registration<br/>(Online or Walk-In)"] --> GenQR["System Generates<br/>Cryptographic UUIDv4 Token"]
    GenQR --> Store["Token Stored in<br/>patients.qr_token"]
    GenQR --> PrintCard["Thermal Slip / PVC Card Printed"]
    
    subgraph Scanning["Scanning Scenarios"]
        PatScan["📱 Patient Scans<br/>with Personal Phone"]
        DeskScan["🖥️ Receptionist Scans<br/>with USB 2D Scanner"]
        DocScan["👨‍⚕️ Doctor Scans<br/>on Ward Tablet"]
    end
    
    PrintCard --> Scanning
    
    PatScan --> Guest["🔒 Public Health Pass<br/>• Masked Phone (789•••••890)<br/>• Emergency Blood Card<br/>• Digital Prescriptions<br/>• Follow-Up Token"]
    
    DeskScan --> Desk["⚡ Instant Queue Check-In<br/>• Added to 4-Stage Pipeline<br/>• Assigned Token Number"]
    
    DocScan --> Staff["🩺 Full Clinical Workstation<br/>(Requires Auth Session)<br/>• Complete EHR Dossier<br/>• Bed Admission Controls<br/>• File Uploads & Imaging"]
```

### Automatic LAN IP Resolution

When the server runs on `localhost`, QR codes would fail on mobile devices. The HMS auto-resolves the server's real LAN IP:

```php
// patient_profile_qr.php — Intelligent LAN IP Auto-Resolver
if (in_array($hostOnly, ['localhost', '127.0.0.1'])) {
    $lanIp = gethostbyname(gethostname());
    if ($lanIp !== '127.0.0.1' && filter_var($lanIp, FILTER_VALIDATE_IP)) {
        $doctorHost = $lanIp . $portSuffix; // e.g., 192.168.1.50:80
    }
}
```

### WhatsApp & Telegram Rich Preview

```html
<meta property="og:title" content="🏥 Patient Health Record: Raj Patel (CP-2026-005)" />
<meta property="og:description" content="CarePulse Hospital — Tap to view verified clinical profile" />
<meta property="og:image" content="https://api.qrserver.com/v1/create-qr-code/?size=500x500&data=..." />
```

---

## 10 · 4-Stage Hospital Queue Pipeline (Kanban)

```
┌──────────────────┐    ┌──────────────────┐    ┌──────────────────┐    ┌──────────────────┐
│  STAGE 1:        │    │  STAGE 2:        │    │  STAGE 3:        │    │  STAGE 4:        │
│  ✅ Checked-In   │───>│  🏃 Arrived      │───>│  🪑 Waiting      │───>│  👨‍⚕️ In Doctor    │
│  (Desk Check-In) │    │  (Vitals Triage) │    │  Lounge (Called)  │    │  Consultation    │
└──────────────────┘    └──────────────────┘    └──────────────────┘    └──────────────────┘
```

### Features
- **Drag-and-Drop / 1-Tap Progression** — Move patients across stages instantly
- **Slider & Stack Views** — Multi-column desktop + touch-friendly mobile swipe cards
- **Priority Badges:** 🔴 Emergency (floats to top) · 🟡 Senior Citizen · 🔵 Normal
- **Department & Doctor Filters** — Filter by Cardiology, Orthopaedics, Paediatrics, or individual cabin
- **Patient Search** — Live autocomplete search across the entire queue
- **Waiting Lounge TV Display** — Auto-refreshing, high-contrast board for 55"+ Smart TVs

---

## 11 · Doctor Consultation & Prescription Capture

### 4-Step Consultation Modal

```mermaid
sequenceDiagram
    autonumber
    actor Doctor
    actor Patient
    participant System as HMS Server

    Doctor->>System: Calls Next Token from Waiting Lounge
    System->>System: Moves Patient to Stage 4 (Consultation)
    Patient->>Doctor: Enters Consultation Cabin
    Doctor->>System: Opens Patient Dossier & Medical History
    
    rect rgb(240, 245, 255)
    Note over Doctor,System: Step 1: Clinical Diagnosis
    Doctor->>System: Records Diagnosis (with ICD-10 autocomplete suggestions)
    end
    
    rect rgb(255, 245, 240)
    Note over Doctor,System: Step 2: Prescription Photo
    Doctor->>System: Captures photo of handwritten prescription via webcam
    System->>System: Saves photo as Binary BLOB in MariaDB
    end
    
    rect rgb(240, 255, 240)
    Note over Doctor,System: Step 3: Digital Rx (Optional)
    Doctor->>System: Enters Medicine Name, Dosage, Frequency, Duration
    end
    
    rect rgb(255, 255, 240)
    Note over Doctor,System: Step 4: Disposition
    Doctor->>System: Selects Disposition
    end
    
    alt Discharge Home
        System->>System: Generates Digital Prescription
    else Send to Lab / Radiology
        System->>System: Routes Patient for Tests
        Note right of System: Patient returns to queue<br/>when results are uploaded
    else Admit to Inpatient Bed
        System->>System: Opens Quick-Admit Bed Allocation
    end
```

---

## 12 · Appointment Booking & Doctor Slots

### 3-Step Booking Flow (`book.php`)
1. **Select Doctor** — Custom designed dropdown with specialization, fee, avatar preview, and doctor count badge
2. **Pick Date & Time Slot** — Dynamic slot matrix pulled from `doctor_slots.php` schedules showing availability
3. **Assign Patient** — Patient search/create, enter symptoms, set priority, confirm booking

### Doctor Slots Deck (`doctor_slots.php`)
- Per-doctor weekly schedule with daily working hours
- Slot duration configuration (15 min / 20 min / 30 min)
- Visual unsaved changes indicator badge
- Link to view all appointments for the selected doctor

### Public Patient Self-Booking
- `patient_book.php` — Public page (no login required) for patients to browse doctors, view slot availability, and book appointments from home
- 1-click **Share Patient Link** button for receptionists to copy the public URL

---

## 13 · Staff Portal, Activity Hub & 11 Granular Permission Keys

All staff account management, credentials, active status enforcement, RBAC matrix editing, and cross-module activity monitoring are unified inside **`staff.php`** (`Portal & Activity` tab + `Permissions Matrix` tab + `Face Biometrics` tab). Legacy standalone `staff_permissions.php` permanently `301`-redirects to `staff.php?tab=portal`.

### Staff Portal Architecture (`staff.php?tab=portal` & `api/permissions.php`)

```mermaid
flowchart LR
    ADMIN["👩‍💼 Admin opens<br/>staff.php?tab=portal"] --> OVERVIEW["get_portal_overview<br/>KPI Strip + Active Roster + Today Check-In"]
    ADMIN --> MODAL["#modal-staff-permissions<br/>Credentials, Session vN & 11-Key Matrix"]
    MODAL -->|"update_credentials / force_logout_staff"| SV["Bump session_version<br/>Clear plain_password = NULL"]
    MODAL -->|"set_permissions / quick_preset"| RBAC["Update staff_permissions<br/>& account_status"]
    SV --> SYNC["js/live_access_sync.js & auth.php<br/>Immediate Session Invalidation"]
    RBAC --> SYNC
    ADMIN --> FEED["All-Staff Activity Log<br/>(get_portal_activity)"]
    SEC["security_audit_log"] --> FEED
    FILES["file_audit_log"] --> FEED
    ATT["staff_attendance"] --> FEED
```

- **Portal KPI Summary & Live Filtering:** Displays **Portal Accounts**, **Active Portal Users**, **Checked-In Today**, and **Blocked / Suspended**, with quick filter chips (`All Staff`, `Portal Enabled`, `Active Only`, `Checked-In Today`, `Blocked / Suspended`), search by name/@username/code/department, and mobile-responsive cards.
- **Credential & Session Control Panel (`includes/permissions_modal.php`, `js/permissions.js`):** Enable/disable portal login (`is_user`), edit username (enforcing hospital + staff uniqueness), rotate password (clearing plaintext secret), view live `Session vN`, trigger **Force Sign Out** per user or **Sign Out All Staff** across the hospital.
- **All-Staff Portal & Operational Activity Stream (`get_portal_activity`):** Merges `security_audit_log`, `file_audit_log`, and `staff_attendance` into one chronological stream filterable by staff member, category (`security`, `permissions`, `files`, `attendance`), or keyword/IP.

### The 11 Capability Keys (`staff_permissions`)

| Permission Key | Display Name | Controls |
|---|---|---|
| `can_upload` | Upload Files | Upload prescriptions, lab scans, and clinical photos |
| `can_view_files` | View Medical Files | Browse `patients.php?view=files`, `history.php`, and `patient_file_view.php` |
| `can_edit_files` | Edit File Metadata | Update file titles, categories, highlights, and clinical tags |
| `can_delete_files` | Delete Medical Files | Remove uploaded clinical records from patient dossier |
| `can_view_patients` | View Patients | Browse directories, search demographics, view health passes |
| `can_edit_patients` | Edit / Create Patients | Register new patients, edit addresses, update contacts |
| `can_manage_appointments` | Manage Appointments | Schedule, check-in, update, or cancel appointments |
| `can_assign_tokens` | Assign Queue Tokens | Assign OPD queue tokens and advance patient stages |
| `can_generate_qr` | Generate QR Cards | Generate and print lifetime Patient QR health cards |
| `can_download_pdf` | Download Clinical PDFs | Export dossiers, invoices, prescriptions, and summary PDFs |
| `can_consult_online` | Online Telemedicine | Conduct remote consultations in `online_consult.php` |

### 8 Role Presets & Live Sync (`js/live_access_sync.js`)
- Supported quick role presets across frontend and backend (`api/permissions.php`, `js/permissions.js`): `full_access` (`11/11`), `doctor` (`can_view_patients`, `can_upload`, `can_view_files`, `can_edit_files`, `can_delete_files`, `can_download_pdf`, `can_consult_online`), `reception`, `lab_tech`, `upload_view`, `view_only`, `upload_only`, and `blocked` (`0/11` + `account_status = 'Blocked'`).
- `js/live_access_sync.js` polls `api/auth.php?action=check_access_status` across open devices so role updates, `Upload-Only` restrictions, or account blocks/suspensions enforce immediately without waiting for manual page reload.

---

## 14 · Security Architecture & Data Protection

### Zero-Trust & Multi-Tenant Access Control (`api/_guard.php`, `auth.php`)
- **Centralized Guard Middleware (`api/_guard.php`):** Provides `cp_require_auth()`, `cp_require_admin()`, `cp_require_permission()`, `cp_current_hospital_id()`, and `cp_json_input()`. Every protected API route rejects unauthenticated calls with HTTP `401`.
- **Tenant Isolation:** Every query scopes strictly to `WHERE hospital_id = ?` (staff from Hospital A can never view or mutate Hospital B records).
- **Live Permission & Status Enforcement:** Staff capabilities validate against `staff_permissions` and live `account_status` (`Active`, `Suspended`, `Blocked`) on every page load and API action.

### Global CSRF Defense & Automatic Transport (`js/data-loader.js`)
- All pages emit a per-session 256-bit CSRF token (`cp_csrf_token()`) via `<meta name="csrf-token">`.
- All state-mutating `POST`/`PUT`/`PATCH`/`DELETE` API calls pass through `cp_verify_csrf()` using timing-safe `hash_equals()`, returning HTTP `403` when missing or stale.
- `js/data-loader.js` automatically injects `X-CSRF-Token` on same-origin `fetch()` calls, updates active tokens after login/registration (`api/auth.php` session regeneration), and surfaces clean retry guidance on expiry.

### Password Hygiene & Session Version Revocation
- **Salted Cryptographic Hashing:** All account passwords (`hospitals`, `staff`) and the College Mode elevation PIN (`system_state.college_pin_hash`) use `password_hash()` / `password_verify()`.
- **Plaintext Elimination & Audit Control:** Updating passwords in `api/staff.php` or `api/permissions.php` sets `plain_password = NULL`. Admins can enforce `hide_plaintext_passwords` and run 1-click **Purge Plaintext Secrets** in `settings.php`.
- **`session_version` Instant Sign-Out:** Both `hospitals` and `staff` track an integer `session_version`. Changing credentials, disabling `is_user`, setting `Suspended`/`Blocked`, or clicking **Force Sign Out** increments `session_version`, terminating active sessions across browsers immediately.

### Server Lockdown & Environment Isolation (`.htaccess`, `config/`, `migrations/`)
- `.htaccess` returns **HTTP 403 Forbidden** for direct web requests to `config/`, `migrations/`, `docs/`, `.env`, `.git*`, and package lockfiles.
- Database credentials live in `config/env.php` (excluded via `.gitignore`), paired with a clean `config/env.example.php` template.
- Maintenance, setup, and evaluation scripts (`alter.php`, `setup.php`, `generate_sample_data.php`, `test_*.php`) block web requests with **HTTP 403 CLI-only** guards.

### Binary BLOB Vault, SQL Defense & Audit Trails
- **SQL Injection Defense:** 100% of queries use `mysqli_prepare()` parameterized bindings; AI-generated SQL passes AST analysis (`ai/sql_sanitizer.php`) blocking write statements, `UNION`, and credential/biometric columns.
- **BLOB Vault & Sanitization:** Medical files (`patient_files`, `images`), hospital logos (`logo_data`), and staff avatars (`avatar_data`) are stored inside MariaDB and streamed safely via `api/file.php`. Binary BLOBs are stripped from JSON list payloads (`has_avatar_blob` flag) to prevent JSON truncation errors.
- **Multi-Source Audit Logging:** Configuration changes, logins, RBAC edits, invoice actions, and file accesses are recorded chronologically in `security_audit_log`, `file_audit_log`, and `timeline_events`.

### Session Cookie Hardening (`db.php`, `auth.php`)
- `HttpOnly` & `SameSite=Lax` session cookies (with automatic `Secure` flag over HTTPS/Cloudflare tunnels) and 30-day persistent PWA session support.

---

## 15 · Database Schema (34 Tables)

```mermaid
erDiagram
    hospitals ||--o{ patients : "registers"
    hospitals ||--o{ doctors : "employs"
    hospitals ||--o{ staff : "employs"
    hospitals ||--o{ beds : "maintains"
    hospitals ||--o{ hospital_settings : "configures"
    hospitals ||--o{ invoices : "bills"
    hospitals ||--o{ security_audit_log : "audits"

    patients ||--o{ appointments : "books"
    patients ||--o{ beds : "occupies"
    patients ||--o{ bed_observations : "has vitals"
    patients ||--o{ patient_files : "owns files"
    patients ||--o{ timeline_events : "has history"
    patients ||--o{ invoices : "billed for"

    invoices ||--o{ invoice_items : "contains"
    doctors ||--o{ appointments : "conducts"
    doctors ||--o{ doctor_categories : "belongs to"
    departments ||--o{ doctor_categories : "groups"
    doctors ||--o{ doctor_day_schedules : "schedules"
    doctors ||--o{ doctor_slots : "slots"

    staff ||--o{ staff_attendance : "punches"
    staff ||--o{ staff_permissions : "holds RBAC"

    appointments ||--o{ timeline_events : "generates"
    appointments ||--o{ diagnoses : "records"
    appointments ||--o{ prescriptions : "issues"
```

### Complete 34-Table Index (`hospital_db` · Managed by `migrations/runner.php` → `v2`)

| Domain | Tables |
|--------|--------|
| **Multi-Tenant & Patient Vault (6)** | `hospitals` (`logo_data`, `session_version`), `patients` (MRN + UUID `qr_token`), `patient_files` (`LONGBLOB`), `images` (`LONGBLOB` clinical scans), `file_audit_log`, `timeline_events` |
| **Clinicians & Scheduling (5)** | `departments`, `doctors`, `doctor_categories` (M:N specialty bridge), `doctor_day_schedules`, `doctor_slots` |
| **OPD, Telemedicine & Billing (7)** | `appointments` (6-stage queue + `consultation_channel`), `diagnoses`, `prescriptions`, `online_consultations`, `consultation_charges`, `invoices` (`INV-YYYY-XXXX`), `invoice_items` |
| **Inpatient Beds & Telemetry (3)** | `beds` (`ICU`, `OPD`, `General`, `Private`, `Semi-Private`), `bed_observations` (BP, Pulse, SpO₂, Temp, Resp), `bed_observation_images` |
| **Workforce, Config, Audit & State (8)** | `staff` (`128-D face_descriptor`, `avatar_data`, `session_version`), `staff_attendance` (GPS + selfie/face), `staff_permissions`, `hospital_geofence`, `hospital_settings`, `user_preferences`, `security_audit_log`, `system_state` (`schema_version`, `college_pin_hash`, `system_mode`) |
| **BHOOMA AI Audit & Config (5)** | `ai_conversations`, `ai_chat_messages`, `ai_pending_actions`, `ai_action_log`, `ai_config` (`provider`, `model_name`, `medical_model`, `api_key`, `hybrid_privacy_mode`) |

---

## 16 · REST API Reference (27+ Endpoints)

> All state-mutating `POST` requests enforce CSRF validation via `api/_guard.php` (`X-CSRF-Token` header, automatically sent by `js/data-loader.js`).

### Staff Portal, RBAC & Activity API — `api/permissions.php`

| Action | Method | Description |
|--------|--------|-------------|
| `get_portal_overview` / `get_all_staff_permissions` | `GET` | Returns summary KPIs (`portal_enabled`, `portal_active`, `portal_blocked`, `checked_in_today`) + BLOB-safe staff portal rows with RBAC counts, today's attendance, and latest activity |
| `get_portal_activity` | `GET` | Aggregated chronological stream from `security_audit_log`, `file_audit_log`, and `staff_attendance` filterable by `staff_id`, `source`, `q`, `limit` |
| `get_permissions` | `GET` | Fetch single staff member's 11 permission keys + resolved avatar/department/credentials/session status |
| `update_credentials` | `POST` | Toggle `is_user`, update unique username, hash/rotate password (`plain_password = NULL`), bump & return `session_version` |
| `set_permissions` / `quick_preset` | `POST` | Save custom 11-key matrix or apply 1 of 8 role presets (`full_access`, `doctor`, `reception`, `lab_tech`, `upload_view`, `view_only`, `upload_only`, `blocked`) |
| `toggle_status` | `POST` | Switch `account_status` (`Active`, `Suspended`, `Blocked`) and revoke active sessions |
| `force_logout_staff` / `force_logout_all_staff` | `POST` | Increment `session_version` for one staff account or all staff accounts in the hospital |

### Unified Settings, Profile & Invoicing APIs (`api/settings.php`, `api/profile.php`, `api/invoices.php`)

| Endpoint | Actions | Description |
|----------|---------|-------------|
| `api/settings.php` | `get_all_settings`, `save_hospital_profile`, `save_group_settings`, `save_department`, `delete_department`, `get_audit_logs`, `purge_plaintext_passwords` | Admin Control Center configuration, logo upload, departments CRUD, plaintext purge, and security/file audit logs |
| `api/profile.php` | `get_profile`, `update_profile`, `change_password`, `upload_avatar`, `save_preferences` | Personal cockpit for both Hospital Admins and Staff accounts (`user_preferences` + avatar BLOB/file update + session-safe password rotation) |
| `api/invoices.php` | `list`, `get`, `create_custom`, `record_payment` | Auto-numbered (`INV-YYYY-XXXX`) itemized invoices, tax/discount math, payment settlement, and `security_audit_log` trail |

### Bed Management API — `api/beds.php`

**GET** `?action=get_all` — Returns all beds with occupancy, vitals, and monitor counts
```json
{
  "status": "success",
  "summary": {"total": 45, "occupied": 28, "available": 17, "occupancy_rate": 62.2},
  "beds": [
    {
      "bed_number": "ICU-01", "type": "ICU", "status": "Occupied",
      "patient_name": "Dev Patel", "vital_bp": "124/82", "vital_spo2": "98%",
      "total_observations": 14, "latest_monitor_image": "api/file.php?id=30"
    }
  ]
}
```

**POST** `action=add_observation` — Record hourly vitals + monitor photo
```json
{
  "action": "add_observation",
  "bed_number": "ICU-01",
  "vital_bp": "120/80", "vital_pulse": "72", "vital_spo2": "99%",
  "vital_temp": "98.4 F", "vital_resp": "16",
  "notes": "Patient stable on room air.",
  "monitor_image": "[Base64 or Multipart File]"
}
```

### Unified Biometric Face & Selfie API — `api/biometric_attendance.php` *(replaces `staff_face.php` / `attendance_selfie.php`)*

**GET** `?action=get_all_staff` / `?action=get_registered_faces` — Returns BLOB-safe enrollment status & 128-D descriptors for kiosk & lab terminals.
**POST** `action=register_face` / `action=delete_face` / `action=auto_punch_attendance` / `action=mark_selfie_punch` — Manages 128-D enrollment, duplicate detection, GPS geofence verification, and timed check-in/out punches.

### AI Chatbot API — `api/chatbot.php`

**POST** — Natural language query, clinical dossier synthesis, chart generation, & vision image analysis
```json
{"message": "show me full profile of Raj Patel", "history": []}
```
→ Returns: structured clinical markdown, intent classification, SQL executed, chart payload (optional), pre-filled form/action card, and data table

### QR Code API — `api/qr.php`

| Action | Method | Description |
|--------|--------|-------------|
| `lookup` | GET | Lookup patient by QR token — returns patient JSON |
| `image` | GET | Stream high-res QR code PNG/SVG for offline printing |
| `generate` | GET | Generate and assign new QR token to patient |

### AI Engine & Training API — `api/ai_train_api.php`

| Action | Method | Description |
|--------|--------|-------------|
| `status` | GET | Training status, GPU telemetry, active provider health |
| `get_ai_config` / `save_ai_config` | GET/POST | Load or save active AI provider (`ollama`, `openai_api`, `airllm`), primary & medical/vision models, Hybrid Privacy Mode |
| `list_available_models` / `test_provider_connection` | GET/POST | Inspect local Ollama models and verify endpoint connectivity/latency |
| `start_ollama` / `stop_ollama` / `start_airllm` / `stop_airllm` | POST | Start or stop local Ollama daemon or AirLLM 70B bridge (`127.0.0.1:11435`) |
| `start_training` / `generate_dataset` / `train_live_db` | POST | Trigger GPU LoRA fine-tuning, ChatML dataset generation, or live DB sync |
| `analyze_patient_file` / `scan_vitals_risk` | GET/POST | Run dual-route vision analysis or inpatient EWS/qSOFA risk scan |

### Core Operational Endpoints (`api/`)

| Endpoint | Actions |
|----------|---------|
| `api/auth.php` | CSRF-protected login (with fresh CSRF token rotation), hospital onboarding, logout, session check, `check_access_status` / `ping` |
| `api/system_mode.php` | `get` (`GET`), `set` / `toggle` (`POST`-only, verified via `college_pin_hash`) between `client` and `college` modes |
| `api/patients.php` | Patient search, registration, profile updates |
| `api/doctors.php` | Doctor profiles & department category assignments |
| `api/staff.php` | Staff CRUD (BLOB-safe `has_avatar_blob`), role-based permission seeding, hashed password saves (`plain_password = NULL`), attendance roster |
| `api/dashboard.php` | Real-time counters, revenue, bed occupancy |
| `api/charges.php` | Consultation charges, tariffs, itemized billing |
| `api/file.php`, `api/files.php` | Binary BLOB upload, medical file hub search, hospital logo & staff avatar streaming |
| `api/history.php` | Patient visit timeline events |
| `api/queue.php`, `api/booking.php`, `api/consultation.php` | Queue stages, Waiting Lounge TV board, token assignment, appointment booking, doctor consultation |
| `api/online_consultation.php`, `api/backup.php`, `api/pdf.php` | Telemedicine, hospital backups, dynamic branding clinical PDF data |

---

## 17 · Hospital Deployment & Implementation Master Plan (9 Phases)

```mermaid
flowchart TD
    P1["Phase 1: Facility Sizing<br/>& Isolated LAN Network"] --> P2["Phase 2: Central Server<br/>& GPU AI Setup"]
    P2 --> P3["Phase 3: Hardware Terminals<br/>(Kiosks, Scanners, TVs)"]
    P3 --> P4["Phase 4: Master Data<br/>Ingestion & Configuration"]
    P4 --> P5["Phase 5: Biometric Face<br/>Enrollment & RBAC Setup"]
    P5 --> P6["Phase 6: Departmental SOPs<br/>& Staff Training"]
    P6 --> P7["Phase 7: Go-Live<br/>& 7-Day Parallel Run"]
    P7 --> P8["Phase 8: 3-2-1 Automated<br/>Backup & Disaster Recovery"]
    P8 --> P9["Phase 9: Continuous Audit<br/>NABH / HIPAA Compliance"]
```

### Hospital Tier Sizing

| Tier | Beds | Daily OPD | Servers | Workstations |
|------|------|-----------|---------|-------------|
| **Tier 1 (Clinic)** | 10–30 | 50–150 patients | 1 Unified Server (i7 / RTX 4060, 32GB) | 3 PCs + 1 Kiosk |
| **Tier 2 (General Hospital)** | 31–150 | 150–600 patients | 1 App/DB Server + 1 AI Worker | 12 PCs + 2 Kiosks + 4 Ward Tablets |
| **Tier 3 (Multi-Specialty)** | 151–500+ | 600–2,500 patients | MariaDB Cluster + 2 App Nodes + AI Server | 35+ PCs + 4 Kiosks + 20 Bedside Tablets |

---

## 18 · Hardware & Network Infrastructure

### VLAN Network Topology

```mermaid
graph TD
    subgraph Core["Hospital LAN (Core Gigabit Switch)"]
        Server["Central HMS Server<br/>(Apache + MariaDB + Ollama)"]
        Router["Managed Router / Firewall<br/>(VLAN Segmentation)"]
    end

    subgraph V10["VLAN 10: Admin & Billing"]
        AdminPC["Admin PC"]
        BillingPC["Billing Counters (2x)"]
    end

    subgraph V20["VLAN 20: OPD & Consultation"]
        ReceptionPC["Reception QR Station"]
        Doc1["Doctor Room 101"]
        Doc2["Doctor Room 102"]
        Doc3["Doctor Room 103"]
        LoungeTV["Waiting Lounge Smart TV"]
    end

    subgraph V30["VLAN 30: Wards & ICU"]
        NurseStation["Nurse Station"]
        WardTab1["ICU Bedside Tablet"]
        WardTab2["General Ward Tablet"]
    end

    subgraph V40["VLAN 40: Biometrics"]
        Kiosk1["Main Entrance AI Face Kiosk"]
        Kiosk2["Emergency Entry AI Face Kiosk"]
    end

    Server --- Router
    Router --- V10
    Router --- V20
    Router --- V30
    Router --- V40
```

### Central Server Specifications (Tier 2: 50–150 Beds)

| Component | Specification |
|-----------|--------------|
| **CPU** | Intel Core i7-14700 / AMD Ryzen 9 7900X (12+ Cores, 24 Threads) |
| **RAM** | 64 GB DDR5 5600MHz ECC |
| **Storage** | 2 × 1TB NVMe PCIe 4.0 SSD (RAID 1) + 4TB Enterprise HDD for backups |
| **GPU** | NVIDIA GeForce RTX 4060 8GB / RTX 4070 12GB |
| **Network** | Dual 2.5 Gbps Ethernet Ports |
| **Power** | 850W 80+ Gold PSU + Online UPS (2 KVA, 60 min battery) |
| **OS** | Ubuntu Server 22.04 LTS or Windows Server 2022 |

### PHP Configuration (`php.ini`)

```ini
max_execution_time = 300
max_input_time = 300
memory_limit = 512M
post_max_size = 64M
upload_max_filesize = 50M
max_file_uploads = 20
date.timezone = "Asia/Kolkata"
```

### MariaDB Optimization (`my.ini`)

```ini
[mysqld]
max_allowed_packet = 128M
innodb_buffer_pool_size = 8G
innodb_log_file_size = 512M
innodb_flush_log_at_trx_commit = 2
max_connections = 500
```

---

## 19 · Hospital Hardware Terminal Setup

### Reception QR Terminal
- **Scanner:** Zebra DS9308 / Honeywell Genesis 7580g 2D Omnidirectional (continuous auto-scan mode, reads from phone screens)
- **Printer:** EPSON TM-T82 80mm thermal receipt printer for token slips with QR codes
- **Display:** Dual monitor setup — one for receptionist, one outward-facing for patient token preview
- **Optional:** Zebra ZC300 PVC card printer for durable lifetime Patient QR Cards

### Waiting Lounge Live Display
- 55" or 65" 4K Smart TV mounted in the patient waiting lounge
- Connected Mini-PC / Android TV Stick pointing to `http://hms.hospital.local/queue.php?display=lounge`
- Auto-refreshes every 5 seconds with audible chime alerts for token transitions

### Doctor Consulting Room
- Desktop PC or All-in-One with 1080p display
- Document webcam for capturing photos of physical paper prescriptions

### Face Attendance Kiosk
- 15.6" or 21.5" All-in-One Touchscreen PC mounted at 1.45m height at staff entrance
- 1080p 60fps wide-angle USB camera with Wide Dynamic Range (WDR)
- Open `face_attendance.php` in fullscreen kiosk mode

### Inpatient Bedside Carts
- Ruggedized 10.1" tablets (IP54 rated) on mobile medical carts
- 13MP rear autofocus camera with flashlight for monitor photo capture

---

## 20 · Departmental Standard Operating Procedures (SOPs)

### SOP 01: Patient Walk-In & Check-In

```mermaid
sequenceDiagram
    autonumber
    actor Patient
    actor Receptionist
    participant System as HMS Server
    participant Printer as Thermal Printer

    Patient->>Receptionist: Arrives at Desk
    alt Existing Patient (Has QR)
        Patient->>Receptionist: Shows QR Code (Mobile / Card)
        Receptionist->>System: Scans QR with USB Scanner
        System-->>Receptionist: Instantly loads Patient Dossier
        Receptionist->>System: Selects Doctor & Assigns Token
    else New Patient
        Receptionist->>System: Enters Name, Phone, Age, Blood Group
        System->>System: Generates Lifetime UUID & QR Token
        System->>Printer: Sends 80mm Print Command
        Printer-->>Patient: Prints Token Slip with QR Code
    end
    System->>System: Patient added to Stage 1 (Checked In)
```

### SOP 02: Doctor OPD Consultation & Disposition

```mermaid
sequenceDiagram
    autonumber
    actor Doctor
    actor Patient
    participant System as HMS Server

    Doctor->>System: Calls Next Token from Waiting Lounge
    System->>System: Moves Patient Stage 3 → Stage 4
    Patient->>Doctor: Enters Consultation Cabin
    Doctor->>System: Opens Patient Dossier & History
    Doctor->>System: Records Diagnosis & Medications
    opt Physical Paper Letterhead
        Doctor->>System: Snaps photo of prescription via webcam
    end
    Doctor->>System: Selects Disposition
    alt Discharge
        System->>System: Generates Digital Prescription PDF
    else Admit to Bed
        System->>System: Triggers Quick-Admit Workflow
        System->>System: Allocates Bed in ICU / General Ward
    end
    System->>System: Removes Patient from Active Queue
```

### SOP 03: Inpatient Hourly Observation & Monitor Capture

```mermaid
sequenceDiagram
    autonumber
    actor Nurse
    participant Tablet as Bedside Tablet
    participant System as HMS Server

    Nurse->>Tablet: Taps Bed (e.g. ICU-04) on Beds Deck
    Tablet-->>Nurse: Opens Bedside Workstation
    Nurse->>Tablet: Taps "Log Hourly Vitals"
    Nurse->>Tablet: Enters BP, Pulse, SpO2, Temp
    Nurse->>Tablet: Activates Camera → Points at Patient Monitor
    Tablet->>Tablet: Captures High-Res Monitor Screen
    Nurse->>Tablet: Taps "Save Observation"
    Tablet->>System: Uploads vitals JSON + Image Binary BLOB
    System->>System: Stores BLOB in patient_files + Creates Timeline Event
```

---

## 21 · Biometric Face Enrollment & RBAC Provisioning

### Enrollment Flow

```
[ Staff Admin (staff.php) ]
         │  Click "Enroll Face"
         ▼
[ Face Enrollment Modal ]
         │  Align face in center oval guide
         ▼
[ Neural Net detects 68 landmarks → Green bounding box ]
         │  Click "Capture & Register Face"
         ▼
[ Browser extracts 128-D float vector ]
         │  POST to api/staff_face.php?action=register
         ▼
[ Vector saved in staff.face_descriptor in MariaDB ]
         │
         ▼
[ Staff instantly recognized at ALL kiosk terminals (<300ms) ]
```

### Best Practices for Enrollment
- Direct camera look with neutral expression
- Remove heavy dark-tinted glasses (normal prescription glasses OK)
- Even front-facing lighting without heavy shadows
- Takes under 30 seconds per staff member

---

## 22 · Staff Training & Change Management

### 4 Targeted Workshops

| Workshop | Audience | Duration | Topics |
|----------|----------|----------|--------|
| **A: Front Desk** | Receptionists, Help Desk | 3 Hours | QR scanner operations, walk-in registration, thermal slip printing, online booking lookups, token priorities |
| **B: Doctors** | Consulting Physicians | 2 Hours | Daily slot schedules, 4-stage queue, patient dossier review, electronic diagnosis, prescription photo capture, clinical disposition |
| **C: Nurses & ICU** | Ward Nurses, ICU Staff | 3 Hours | Bedside Workstation navigation, hourly vitals entry, camera monitor capture, bed transfers, patient discharge with archiving |
| **D: IT & Admin** | Systems Admins, Management | 4 Hours | Server maintenance, MariaDB backups, staff permissions, face kiosk calibration, revenue analytics, BHOOMA AI fine-tuning |

---

## 23 · Go-Live & 7-Day Parallel Run Strategy

### The 7-Day Protocol

| Day | Morning Shift | Evening Shift | Nightly Audit |
|-----|--------------|---------------|---------------|
| **1–4** | Paper registers + mirror entries into HMS | Paper registers + mirror entries into HMS | Reconcile patient count, fees, bed occupancy |
| **5–6** | HMS primary, paper as backup log | HMS primary, paper as backup log | Resolve final discrepancies |
| **7** | **Full paperless cutover** | **Full paperless cutover** | Official go-live declaration |

### Cutover Checklist
- [ ] All staff face biometrics registered and tested at entry kiosks
- [ ] All doctors confirmed weekly slot schedules
- [ ] Thermal paper rolls stocked (20+ rolls per desk)
- [ ] Waiting lounge TV running live queue display
- [ ] Central server RAID 1 storage verified healthy
- [ ] Online UPS tested on battery load for 45 minutes
- [ ] Automated database backup cron tested
- [ ] Official declaration signed by Medical Superintendent

---

## 24 · Disaster Recovery & 3-2-1 Automated Backup Plan

### The 3-2-1 Rule
- **3 Copies:** Live database + on-site NAS backup + encrypted off-site cold storage
- **2 Media Types:** NVMe SSD (Production) + Enterprise HDD/NAS (Backup)
- **1 Off-Site Copy:** Automated nightly encrypted sync

### Automated Daily Backup Script (PowerShell)

```powershell
# HMS Daily Automated Database & BLOB Backup
$Date = Get-Date -Format "yyyy-MM-dd_HHmm"
$BackupDir = "D:\HMS_Backups"
$DumpFile = "$BackupDir\hospital_db_$Date.sql"
$ZipFile = "$BackupDir\hospital_db_$Date.zip"
$Mysqldump = "D:\xampp\mysql\bin\mysqldump.exe"

if (!(Test-Path $BackupDir)) { New-Item -ItemType Directory -Path $BackupDir | Out-Null }

# Full dump including BLOB tables
& $Mysqldump --user=root --password="" --host=127.0.0.1 --single-transaction --routines --triggers --hex-blob hospital_db > $DumpFile

# Compress and rotate
Compress-Archive -Path $DumpFile -DestinationPath $ZipFile -CompressionLevel Optimal
Remove-Item $DumpFile -Force
Get-ChildItem $BackupDir -Filter "*.zip" | Where-Object { $_.LastWriteTime -lt (Get-Date).AddDays(-30) } | Remove-Item -Force
```
*Schedule in Windows Task Scheduler to run daily at 01:00 AM.*

### Recovery Targets
- **RPO (Max Acceptable Data Loss):** < 15 minutes (via binary transaction logs)
- **RTO (Max Downtime to Full Restore):** < 30 minutes

---

## 25 · NABH / HIPAA & Data Sovereignty Compliance

| Compliance Pillar | HMS Architectural Guardrail |
|---|---|
| **Patient Privacy** | Guest QR scans show masked phone numbers (`789•••••890`). Deep clinical data requires authenticated staff credentials. |
| **Audit Trails** | Every observation, prescription, bed transfer, and discharge creates an immutable `timeline_events` entry with timestamp, staff ID, and description. |
| **EHR Storage** | Medical files stored as binary BLOBs with integrity checksums — immune to file deletion or disk tampering. |
| **Role-Based Access** | 11+ granular capability keys prevent unauthorized viewing of financials, prescriptions, or patient records. |
| **Data Sovereignty** | 100% of data — including AI LLM queries — runs entirely inside the hospital's local network. Zero external cloud dependency. |

---

## 26 · Project File Structure

```
Hospital Management System/
├── 📄 .htaccess                    ← Directory Lockdown (HTTP 403 on config/migrations/docs & dotfiles)
├── 📄 PRODUCT.md                   ← CarePulse OS Design & Engineering Spec
├── 📄 DEPLOYMENT_PIPELINE.md       ← Ngrok & Cloudflare Enterprise Tunnel Guide
├── 📄 START_CONTROL_PANEL.bat      ← 1-Click Master Control Panel Launcher
├── 📄 manifest.json, sw.js (v1.0.4), offline.html, favicon.ico  ← Installable PWA Shell
├── 📄 index.php, login.php, logout.php, register_hospital.php, dashboard.php, about.php
├── 📄 profile.php, settings.php     ← Personal Cockpit & 7-Tab Admin Control Center
├── 📄 patients.php, patient_profile.php, patient_book.php, patient_file_view.php, history.php
├── 📄 queue.php, appointments.php, doctor_slots.php, doctors.php, beds.php
├── 📄 staff.php                    ← 6-View Staff, Portal & Activity, RBAC & Biometrics Hub
├── 📄 face_attendance.php, selfie_attendance.php, online_consult.php
├── 📄 ai_logs.php, ai_training_dashboard.php, guide.php, db.php, auth.php
├── 📄 staff_permissions.php, staff_face_test.php, charges.php, backup.php, restore.php  ← 301 Redirects
├── 📄 book.php, book_appointment.php, patient_booking.php, patient_file.php, patient_profile_qr.php
│
├── config/                       ← Environment Config (HTTP 403 locked)
│   ├── .htaccess
│   ├── env.example.php           ← Safe VCS template (copy to gitignored env.php)
│   └── env.php                   ← Local/production credentials (gitignored)
│
├── migrations/                   ← Versioned Schema Migrations (HTTP 403 locked, v2 / 34 tables)
│   ├── .htaccess
│   ├── runner.php
│   ├── 001_baseline_v3.php
│   └── 002_profile_settings_billing.php
│
├── assets/                       ← CarePulse OS Theme & Motion Engine
│   ├── css/carepulse-theme.css
│   └── js/carepulse-motion.js
│
├── ControlPanel/                 ← Local Control Panel Server & UI (localhost:8585)
│   ├── LAUNCH.bat, index.html, server.ps1
│
├── api/                          ← Hardened REST API Layer (27 endpoints + _guard.php)
│   ├── _guard.php                ← Centralized CSRF, Session, Tenant & Role Guard
│   ├── auth.php, system_mode.php, profile.php, settings.php, permissions.php
│   ├── patients.php, doctors.php, staff.php, biometric_attendance.php, attendance_selfie.php
│   ├── beds.php, chatbot.php, qr.php, queue.php, dashboard.php
│   ├── charges.php, invoices.php, file.php, files.php, history.php
│   └── ai_train_api.php, booking.php, consultation.php, online_consultation.php, backup.php, pdf.php
│
├── includes/                     ← Reusable PHP Components & Drawers
│   ├── header.php, footer.php, public_header.php, public_footer.php
│   ├── hospital_config.php, system_mode.php, pwa_meta.php, pwa_ui.php
│   ├── file_storage_helper.php, permission_check.php, permissions_modal.php
│   ├── chatbot_widget.php, ai_dashboard_control.php, ai_model_switcher.php
│   ├── confirm_modal.php, qr_scanner_modal.php, logout_modal.php
│   ├── beds/observation_panel.php
│   ├── dossier/summary_pdf_trigger.php
│   └── components/               ← Modular UI Drawers (booking, face_enroll, file_upload, invoice, lightbox, qr_card, patient_register)
│
├── js/                           ← Client-Side JavaScript Modules
│   ├── data-loader.js            ← Inline skeletons & automatic X-CSRF-Token fetch injector
│   ├── live_access_sync.js       ← Cross-device live RBAC & session status sync
│   ├── permissions.js            ← Portal credentials, session revocation & 11-key matrix
│   ├── face-api.min.js, selfie-attendance.js, qr-scanner.js
│   └── file-upload.js, file-viewer.js, pdf-generator.js, html2canvas.min.js
│
├── ai/                           ← Multi-Provider AI Engine & Clinical CDS
│   ├── config.php, ollama_client.php, intelligence_engine.php
│   ├── clinical_features.php, rag_engine.php, action_engine.php
│   ├── context_builder.php, prompt_templates.php
│   ├── schema_provider.php, security_guard.php
│   ├── sql_sanitizer.php, system_knowledge.php
│   └── python/                   ← GPU Training, AirLLM Bridge & Eval Scripts
│       ├── airllm_server.py, dataset_generator.py, fine_tune_local.py
│       ├── fine_tune_hms.py, train_hms_quick.py, extract_hospital_db_schema.py
│       ├── test_offline_eval.py, Modelfile
│       ├── hms_training_chatml.jsonl, hms_training_alpaca.json
│       ├── live_hospital_dataset.jsonl, hms_master_schema.json
│
├── docs/                         ← Enterprise Documentation Suite (HTTP 403 web-locked)
│   ├── HOSPITAL_DEPLOYMENT_PLAN.md
│   ├── BED_WARD_MONITOR_GUIDE.md
│   ├── FACE_ATTENDANCE_KIOSK_GUIDE.md
│   ├── AI_BHOOMA_TRAINING_MANUAL.md
│   ├── PATIENT_QR_AND_CONSULTATION_WORKFLOW.md
│   ├── STAFF_PERMISSIONS_AND_SECURITY.md
│   ├── API_DOCUMENTATION.md
│   └── INDEX.md
│
├── images/ (+ images/icons/), UI images/, models/  ← Assets, PWA Icons & Neural Models
├── architecture_poster.html      ← Dark Architecture Blueprint (Print-Ready)
├── architecture_poster_white.html← White Architecture Blueprint (Print-Ready)
├── workflow_poster_white.html    ← 24-Hour Operational Workflow Poster
└── hms_*.jpg                     ← Pre-Rendered Poster JPEGs
```

---

## 27 · Quick Start Installation Guide

### Prerequisites
- **Web Server:** Apache 2.4+ (XAMPP recommended on Windows)
- **PHP:** 8.2+ with extensions: `mysqli`, `curl`, `gd`, `mbstring`, `openssl`, `fileinfo`
- **Database:** MariaDB 10.4+ or MySQL 8.0+
- **AI (Optional):** Ollama + NVIDIA GPU (RTX 4060 or higher), or OpenAI-compatible 70B API key, or AirLLM local bridge

### 1-Click Client Master Control Panel & Worldwide Tunnel
For on-premises deployment to any client PC without configuring XAMPP manually:
1. Double-click `START_CONTROL_PANEL.bat` at the root of the project.
2. The browser automatically opens the **Master Control Panel** (`http://localhost:8585/`).
3. Click **"START ALL ENGINES"** to automatically launch MySQL, Apache, and the worldwide secure tunnel.
4. For detailed guides on the **Live Ngrok Tunnel** and the **Future Cloudflare Enterprise Tunnel** on `portal.bhoomaahospital.com`, see:
   👉 **[DEPLOYMENT_PIPELINE.md](DEPLOYMENT_PIPELINE.md)**

### 3-Step Setup (Manual Method)

**Step 1 — Clone Repository & Configure Environment:**
```bash
git clone https://github.com/PoojanPatel7/hospital_management_system_Project.git
# Move to: D:\xampp\htdocs\Hospital Management System
# Copy config/env.example.php -> config/env.php and fill local/production DB credentials
```

**Step 2 — Start Services:**
- Launch XAMPP Control Panel → Start **Apache** and **MySQL**

**Step 3 — Open in Browser:**
- Navigate to: `http://localhost/Hospital%20Management%20System/`
- `migrations/runner.php` auto-detects the database, applies migrations (`schema_version = 2`), creates all **34 tables**, hashes the default College Mode PIN, and loads the login page!
- Toggle between **Hospital Client Mode** and **College AI Project Mode** inside the header or `settings.php` (`api/system_mode.php`).

### Optional: Deploy & Evaluate BHOOMA AI
```powershell
# Install Ollama from https://ollama.ai
ollama --version
nvidia-smi   # Verify GPU

# Build custom local model
cd "d:\xampp\htdocs\Hospital Management System\ai\python"
ollama create hms-ai -f Modelfile

# Verify Ollama tags
curl http://localhost:11434/api/tags

# Run 50-case offline AI benchmark (optional)
D:\ai_env\Scripts\python.exe test_offline_eval.py
```

---

## 28 · Future Roadmap & Flutter App Plan

| Feature | Status | Description |
|---------|--------|-------------|
| 📱 **Flutter Mobile App** | Planned | Cross-platform mobile app for doctors, nurses, and patients with push notifications |
| 🔬 **Lab & Radiology Module** | Planned | Complete laboratory test ordering, result entry, and DICOM imaging viewer |
| 💊 **Pharmacy Dispensation** | Planned | Automated prescription → pharmacy queue with inventory tracking |
| 📋 **Discharge Summary PDF** | Planned | Auto-generated clinical discharge summaries with doctor signature |
| 🌍 **Multi-Language Support** | Planned | Hindi, Gujarati, Tamil, and Telugu UI localization |
| 🔄 **Real-Time WebSocket Queue** | Planned | WebSocket-based live queue updates replacing AJAX polling |
| 📊 **Department-Level Analytics** | Planned | Per-department revenue, patient volume, and efficiency dashboards |

---

## 29 · License & Author

- **Software License:** MIT License — Free for commercial and non-commercial hospital deployments.
- **Lead Developer:** [Poojan Patel](https://github.com/PoojanPatel7)
- **Built for:** BHOOMA Medicare Hospital & Modern Healthcare Facilities Worldwide.

---

<p align="center">
  <img src="hms_workflow_poster_vertical.jpg" alt="HMS 24-Hour Operational Workflow" width="80%"/>
</p>

<p align="center">
  <strong>🏥 Hospital Management System v4.0 (CarePulse OS) — Designed to Save Lives, Not Just Data.</strong>
</p>
