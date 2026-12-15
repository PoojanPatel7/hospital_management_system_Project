# 📚 Hospital Management System — Documentation Library Index

Welcome to the official technical and operational documentation library for the **Hospital Management System (Version 3.0 Enterprise)**.

---

## 📑 Core Documentation Directory

| Document | Focus & Target Audience | Key Modules Covered |
|---|---|---|
| [🏥 **Hospital Deployment Plan**](HOSPITAL_DEPLOYMENT_PLAN.md) | Hospital Boards, CTOs, IT Administrators | 10-week rollout schedule, LAN/Wi-Fi architecture, hardware sizing, 3-2-1 backup strategy, NABH/HIPAA compliance |
| [🛏️ **Bed Ward & Monitor Guide**](BED_WARD_MONITOR_GUIDE.md) | Ward Nurses, ICU In-Charge, Duty Doctors | Inpatient Bed Deck, Fullscreen Bedside Workstation, hourly vitals telemetry, machine monitor image capture, discharge archiving |
| [📸 **Face Attendance Kiosk Guide**](FACE_ATTENDANCE_KIOSK_GUIDE.md) | IT Engineers, HR Officers, Security Staff | Touchless AI biometric kiosk, SSD MobileNet neural network, face descriptor enrollment, anti-spoofing, voice announcements |
| [🤖 **AI BHOOMA Training Manual**](AI_BHOOMA_TRAINING_MANUAL.md) | AI Engineers, Data Scientists, Developers | On-premises LLM deployment, NVIDIA RTX 4060 GPU fine-tuning, ChatML 3M dataset generator, NL-to-SQL AST sanitizer |
| [📱 **Patient QR & Consultation Workflow**](PATIENT_QR_AND_CONSULTATION_WORKFLOW.md) | OPD Consultants, Receptionists, Triage Staff | Lifetime QR identity, guest vs staff view, LAN IP auto-resolver, 4-stage Kanban queue, prescription photo capture |
| [🔒 **Staff Permissions & Security Guide**](STAFF_PERMISSIONS_AND_SECURITY.md) | CISO, System Administrators, Compliance Officers | Zero-Trust RBAC matrix (`staff.php?tab=permissions`), 11+ capability keys, session version & CSRF guards, PIN-locked mode switcher, binary BLOB security, unified audit logs (`settings.php?tab=audit`) |
| [⚙️ **Unified Architecture, Settings & Billing (v3.1)**](../PRODUCT.md) | Administrators, Clinicians, Engineers | Canonical pages (`profile.php`, `settings.php`, `appointments.php`, `staff.php`), Waiting Lounge TV (`queue.php?view=tv`), Billing Invoices (`api/invoices.php`), Discharge Summary PDF, consolidated `api/biometric_attendance.php` & `api/consultation.php` |
| [🌐 **REST API Reference**](API_DOCUMENTATION.md) | Integration Engineers, Mobile App Developers | Full REST API reference covering 25+ endpoints with request/response schemas |

---

## 🎨 Enterprise Blueprint Posters & Visual Assets

The system repository includes high-resolution, print-ready visual posters:
- **Architecture Blueprint Poster (Dark):** `architecture_poster.html` / `hms_architecture_poster.jpg`
- **Architecture Blueprint Poster (Clean White):** `architecture_poster_white.html` / `hms_architecture_poster_white_updated.jpg`
- **24-Hour End-to-End Operational Workflow Poster:** `workflow_poster_white.html` / `hms_workflow_poster_vertical.jpg`

*All posters can be printed to PDF or plotted for hospital control room wall displays.*
