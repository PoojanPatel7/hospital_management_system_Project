# PRODUCT.md — Bhooma Medicare Hospital & I.C.U (CarePulse OS)

## Platform
- Web application (Progressive Web App via `manifest.json` + `sw.js`, served on XAMPP Apache + PHP 8 + MariaDB/MySQL) covering desktop command stations (`1280px` to `1720px+`), tablets, and clinical/patient smartphones (`375px` to `430px`).

## Stack
- **Backend & Views:** PHP 8.2+ multi-page architecture (29 active user-facing `.php` pages + `includes/` shared components + `api/*.php` JSON endpoints + `auth.php` role-based access control).
- **Styling & UI:** Tailwind CSS (CDN), Font Awesome 6.4.0, shared design tokens & semantic component stylesheet, unified two-shell structure (`Public Portal Shell` + `CarePulse OS Shell`).
- **JavaScript & Visualization:** Vanilla ES6+, GSAP 3.12.5 (`gsap.matchMedia()` + reduced-motion wrapper), Chart.js (`dashboard.php`, `ai_training_dashboard.php`), `html2canvas` (CORS-safe base64 QR pass download), `js/face-api.min.js`, and refactored inline preloader (`js/data-loader.js` replacement).

## Users
1. **Patients & Guests (External Audience):** Walk-in and remote patients browsing `about.php`, booking appointments on `patient_book.php`, receiving/saving their zero-login QR pass (`patient_profile.php?token=...`), and inspecting allowed clinical records (`patient_file_view.php`). Primary channel: mobile browser / WhatsApp or clinic QR link.
2. **Hospital Staff & Clinicians (Internal Audience):** Receptionists (`index.php`, `queue.php`, `patients.php`), doctors (`dashboard.php`, `patient_profile.php`, `online_consult.php`, `doctor_slots.php`), nurses (`beds.php`), and super admins (`staff.php`, `staff_permissions.php`, `charges.php`, `backup.php`, `restore.php`, `ai_training_dashboard.php`, `ai_logs.php`). Primary channels: reception PC monitors (`1280px+`) and bedside/ward smartphones (`375px-430px`).

## Product Purpose
- Unify Bhooma Medicare Hospital & I.C.U's front-desk check-in, OPD queue triage, doctor consultation, inpatient ICU/ward bed observation, medical file archive, staff biometric attendance, and online patient appointment booking into one real-time, on-premises clinical operating system.

## Positioning
- Unlike generic template HMS portals or cloud-locked clinics, CarePulse OS operates on-premises inside the hospital intranet with real-time MariaDB BLOB record integrity, lifetime UUID patient QR passes, touchless webcam attendance, optional local BHOOMA AI (`$isAiEnabled`), and strict separation between a calm patient booking surface and a zero-friction staff cockpit.

## Operating Context
- **Bright Daylight Front Desk & Waiting Lounge:** High ambient glare at reception desks (`images/Available.png`), patients checking phones outdoors or in hallways (`images/Waiting Lounge.png`).
- **24/7 Inpatient Wards & Night Nursing:** Low-light overnight ICU checks requiring calm legibility, optional dark ICU monitoring polarity on `beds.php`, and strict alarm color discipline.
- **Unstable / Low-Bandwidth Hospital Wi-Fi:** Inline section skeletons, non-blocking progress strips, offline cache resilience on patient QR passes, and stale-data preservation during polling failures.

## Capabilities and Constraints
- **Must Preserve:** All PHP routes, API contracts under `api/*.php`, form field IDs/names, MySQL/session RBAC (`auth.php` + 11 permission keys), `System Mode` toggle (`client` vs `college`), and `images/Logo.png` (including base64 embedding for `html2canvas`).
- **Preloader Mandate:** Replace the viewport-locking modal popup card in `js/data-loader.js` (`#carepulse-preloader-root`) with inline UI skeleton blocks + embedded `aria-live="polite"` status strips inside design containers showing real progress, slow-network warnings, offline indicators, and localized Retry/Reload recovery.
- **Responsive Mandate:** Full multi-column operational richness on desktop; uncluttered, thumb-zone mobile UI on phones hiding secondary analytics/filters behind progressive disclosure and converting multi-column tables into 1-tap triage cards.
- **No Unapproved Dependencies:** Keep the PHP + Tailwind + GSAP stack without npm build rewrites or Impeccable installation.

## Brand Commitments
- Keep `BHOOMA Medicare Hospital & I.C.U` (`BHOOMAA SANKUL`) and `images/Logo.png` always legible on high-contrast light header surfaces.
- Replace watermarked stock placeholders (`Confirm Registration Details.jpg`, `Patient Directory.jpg`) with real hospital photography (`Login.png`, `Available.png`, `Waiting Lounge.png`, `Consulting.png`, `Checked-In.png`) and crisp clinical UI craft.

## Evidence on Hand
- Repository codebase (29 active UI pages, 19 `includes/*.php`, `auth.php`, `db.php`, `manifest.json`, `sw.js`).
- Harvested media & color samples in `.bunshin/harvest/contact-sheet.png` and `.bunshin/harvest/sources.json` (revealing terracotta sandstone exterior `#d89681`, dark slate mullions `#3c3938`, reception lobby blues/greys, and black `Logo.png`).
- Benchmark research synthesis in `.bunshin/research/synthesis.md`.

## What Must Never Be Invented
- Never invent patient testimonials, star ratings, doctor biographies, fake certifications/NABH claims not backed by DB/settings, or arbitrary static staff/bed counts on `about.php` (source counts live from MariaDB or mark configurable).
- Never duplicate conflicting hardcoded helplines (`+91 98989 89898` vs `+91 98201 12345`) without centralizing them and flagging client verification in `.bunshin/harvest/missing.md`.
- Never fetch external placeholder avatars (`ui-avatars.com`); render deterministic initials fallbacks when `uploads/staff_avatars/` files are missing.

## Product Principles
1. **Never Trap Clinical Workflows Behind Loaders:** Keep headers, navigation, and healthy sections interactive during data syncs; show inline skeletons and live status messages in place.
2. **Respect Shift Urgency and Patient Calm:** Fast `120ms-180ms` tactile transitions for staff actions; steady `220ms-320ms` calm transitions for patient booking; zero decorative bouncing or fake ECG/orb clutter.
3. **Device-Appropriate Density:** Never shrink 8-column admin tables onto a `375px` phone screen; deliver 1-tap bedside/front-desk cards on mobile and full multi-pane telemetry on desktop.
4. **Data Integrity & Tabular Precision:** Enforce `tabular-nums` on every MRN, slot, timer, vital reading, and tariff so live updates never jitter.
5. **Semantic Restraint (IEC 60601-1-8):** Reserve saturated red strictly for clinical emergencies, allergies, and destructive errors; keep routine UI calm and high-contrast.

## Accessibility and Inclusion
- Minimum `4.5:1` contrast on body text, `3:1` on large headings and interactive borders.
- Minimum `44px x 44px` (`48px` on primary booking/triage actions) touch targets on mobile.
- Full keyboard navigation, visible `:focus-visible` rings, NHS-style top Error Summary anchors on validation failures, and strict `prefers-reduced-motion: reduce` fallbacks in both CSS and GSAP.
