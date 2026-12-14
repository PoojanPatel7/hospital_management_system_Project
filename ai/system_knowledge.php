<?php
// ai/system_knowledge.php
// Master Clinical, Medical, Operational & Complete 29-Table Database Knowledge Base

/**
 * Complete, exact specification of all 29 tables, columns, and relational foreign keys.
 */
function getHospitalDatabaseArchitecture() {
    return <<<'DBARCH'
=== BHOOMA HOSPITAL DATABASE ARCHITECTURE (ALL 29 TABLES & RELATIONSHIPS) ===

A. MULTI-TENANT ROOT & PATIENT VAULT:
1. hospitals (`id` [PK int], `name`, `username`, `password`, `created_at`)
   - Root multi-tenant parent. All operational tables isolate records via `hospital_id -> hospitals.id`.
2. patients (`id` [PK varchar 'CP-YYYY-XXX'], `name`, `surname`, `father_name`, `phone`, `demographics`, `gender`, `blood_group`, `age`, `emergency_contact_name`, `emergency_contact_phone`, `hospital_id` [FK->hospitals.id], `qr_token`, `qr_generated_at`, `created_at`)
   - UI calls `id` "MRN" / "Patient ID".
   - Links: 1:N -> `appointments`, `timeline_events`, `patient_files`, `images`, `bed_observations`, `online_consultations`, `file_audit_log`; 1:1 -> `beds.patient_id`.
3. patient_files (`id` [PK int], `patient_id` [FK->patients.id], `appointment_id` [FK->appointments.id], `title`, `file_path`, `record_date`, `file_data` [longblob], `file_name`, `mime_type`, `file_size`, `description`, `category`, `highlight`, `tags`, `uploaded_by_id` [FK->staff.id], `uploaded_by_name`, `thumbnail_path`, `created_at`)
   - Served via `api/file.php?id={id}`. Note: NO `hospital_id` column; isolate via `JOIN patients p ON pf.patient_id = p.id WHERE p.hospital_id = ?`.
4. images (`id` [PK int], `patient_id` [FK->patients.id], `appointment_id` [FK->appointments.id], `image_name`, `image_path`, `thumbnail_path`, `image_type`, `type`, `file_size`, `source`, `image_data` [longblob], `patient_file_id` [FK->patient_files.id], `uploaded_by_id` [FK->staff.id], `uploaded_by_name`, `created_at`)
   - Dedicated consultation & prescription visual scan table linked to `patients`, `appointments`, and `patient_files`. Note: NO `hospital_id`; isolate via `patients`.
5. file_audit_log (`id` [PK int], `hospital_id` [FK->hospitals.id], `patient_id` [FK->patients.id], `file_id` [FK->patient_files.id], `action` ENUM('upload','view','edit','delete','download'), `staff_id` [FK->staff.id], `staff_name`, `details`, `ip_address`, `created_at`)
   - Regulatory audit trail for every medical file interaction.
6. timeline_events (`id` [PK int], `appointment_id` [FK->appointments.id], `patient_id` [FK->patients.id], `event_time`, `event_description`, `created_at`)
   - Immutable clinical milestone log. Note: NO `hospital_id`; isolate via `patients` or `appointments`.

B. CLINICAL SPECIALISTS, DEPARTMENTS & SCHEDULING:
7. departments (`id` [PK varchar e.g. 'Cardiology'], `name`, `icon`, `hospital_id` [FK->hospitals.id])
8. doctors (`id` [PK varchar 'doc-...'], `name`, `department_id` [nullable legacy FK->departments.id], `experience`, `degree`, `phone`, `hospital_id` [FK->hospitals.id])
   - IMPORTANT: `doctors` does NOT have `created_at`, `specialty`, or `department` columns!
   - Primary specialty link is M:N via `doctor_categories` (and fallback `doctors.department_id`).
9. doctor_categories (`doctor_id` [PK/FK->doctors.id], `department_id` [PK/FK->departments.id])
   - Many-to-Many junction linking doctors to one or more departments/specialties.
10. doctor_day_schedules (`id` [PK int], `doctor_id` [FK->doctors.id], `day_of_week`, `is_available`, `start_time`, `end_time`, `duration_minutes`, `break_start`, `break_end`, `custom_slots`, `created_at`, `updated_at`)
11. doctor_slots (`id` [PK int], `doctor_id` [FK->doctors.id], `time_slot`)

C. OPD QUEUE, CONSULTATIONS, DIAGNOSES, PRESCRIPTIONS & TARIFFS:
12. appointments (`id` [PK int -> 'APP-XXXX'], `patient_id` [FK->patients.id], `doctor_id` [FK->doctors.id], `type`, `date` [DATE - NEVER appointment_date], `slot`, `symptoms`, `allergies`, `status`, `stage` [0=Pre-Booked,1=Checked-In,2=Available/Triage,3=Waiting,4=In Consultation,5=Completed/Admitted/Discharged], `bed_number` [FK->beds.bed_number], `doctor_notes`, `hospital_id` [FK->hospitals.id], `booking_type`, `booking_ref`, `token_number`, `token_assigned_at`, `token_assigned_by`, `created_at`)
13. diagnoses (`id` [PK int], `appointment_id` [FK->appointments.id], `description`)
    - Note: NO `hospital_id`; isolate via `JOIN appointments a ON dg.appointment_id = a.id`.
14. prescriptions (`id` [PK int], `appointment_id` [FK->appointments.id], `medicine_name`, `dosage`, `frequency`, `duration`, `instructions`)
    - Note: NO `hospital_id`; isolate via `JOIN appointments a ON pr.appointment_id = a.id`.
15. online_consultations (`id` [PK int], `hospital_id` [FK->hospitals.id], `patient_id` [FK->patients.id], `doctor_id` [doctors.id or staff.staff_code], `appointment_id` [FK->appointments.id], `status` ENUM('initiated','in_progress','completed','cancelled'), `diagnosis`, `prescription_notes`, `doctor_notes`, `consultation_fee`, `fee_status` ENUM('pending','paid','waived'), `started_at`, `completed_at`)
16. consultation_charges (`id` [PK int], `hospital_id` [FK->hospitals.id], `charge_type`, `charge_name`, `amount`, `is_active`, `created_at`, `updated_at`)
    - Official hospital tariff/fee schedule (NO `invoices` or `billing` table exists!).

D. INPATIENT BEDS, ICU TELEMETRY & VITALS:
17. beds (`id` [PK varchar], `bed_number` [UNIQUE varchar], `type` ['ICU','OPD','General','Private','Semi-Private'], `wing`, `status` ['Available','Occupied'], `patient_id` [FK->patients.id], `hospital_id` [FK->hospitals.id])
18. bed_observations (`id` [PK int], `hospital_id` [FK->hospitals.id], `bed_number` [FK->beds.bed_number], `patient_id` [FK->patients.id], `appointment_id` [FK->appointments.id], `observed_at`, `observation_hour`, `vital_pulse`, `vital_bp`, `vital_spo2`, `vital_temp`, `vital_resp`, `notes`, `recorded_by_id` [FK->staff.id], `recorded_by_name`, `created_at`)
19. bed_observation_images (`id` [PK int], `observation_id` [FK->bed_observations.id], `bed_number`, `patient_id` [FK->patients.id], `appointment_id`, `title`, `image_path`, `thumbnail_path`, `mime_type`, `file_size`, `captured_at`, `patient_file_id` [FK->patient_files.id], `created_at`)

E. WORKFORCE, BIOMETRIC ATTENDANCE, PERMISSIONS & SYSTEM CONFIG:
20. staff (`id` [PK int], `hospital_id` [FK->hospitals.id], `staff_code`, `first_name`, `last_name`, `email`, `phone`, `role`, `department`, `gender`, `date_of_birth`, `joining_date`, `shift`, `status`, `qualification`, `salary`, `blood_group`, `emergency_contact`, `address`, `is_user`, `username`, `password`, `plain_password`, `account_status`, `avatar`, `face_descriptor`, `created_at`)
    - IMPORTANT: `staff` has `first_name` and `last_name` (no `name` column) and NEVER stores attendance!
21. staff_attendance (`id` [PK int], `hospital_id` [FK->hospitals.id], `staff_id` [FK->staff.id], `date`, `status` ENUM('Present','Absent','Late','Half Day','On Leave'), `check_in_time`, `check_out_time`, `working_hours`, `notes`, `marked_by`, `selfie_verified`, `location_verified`, `check_in_lat`, `check_in_lng`, `check_in_method`, `face_confidence`, `created_at`, `updated_at`)
22. staff_permissions (`id` [PK int], `staff_id` [FK->staff.id], `permission_key`, `permission_value`, `granted_by`, `granted_at`)
23. hospital_geofence (`id` [PK int], `hospital_id` [FK->hospitals.id], `latitude`, `longitude`, `radius_meters`, `name`, `created_at`)
24. system_state (`id` [PK int], `line_running`, `online_booking_enabled`, `system_mode` ['client'|'college'])

F. BHOOMA AI ENGINE AUDIT & MEMORY TABLES:
25. ai_conversations (`id` [PK int], `hospital_id` [FK->hospitals.id], `user_type`, `user_id`, `user_role`, `title`, `model_used`, `page_context`, `created_at`, `updated_at`)
26. ai_chat_messages (`id` [PK int], `conversation_id` [FK->ai_conversations.id], `role`, `content`, `tokens_used`, `sql_executed`, `response_time_ms`, `created_at`)
27. ai_pending_actions (`id` [PK int], `conversation_id` [FK->ai_conversations.id], `message_id`, `hospital_id` [FK->hospitals.id], `action_type`, `target_table`, `description`, `sql_query`, `sql_params`, `validation_data`, `status`, `confirmed_at`, `executed_at`, `error_message`, `expires_at`, `created_at`)
28. ai_action_log (`id` [PK int], `hospital_id` [FK->hospitals.id], `user_id`, `user_role`, `action_id`, `action_type`, `target_table`, `sql_executed`, `rows_affected`, `success`, `error_message`, `ip_address`, `created_at`)
29. ai_config (`id` [PK int], `hospital_id` [UNIQUE FK->hospitals.id], `enabled`, `model_name`, `ollama_url`, `max_tokens`, `temperature`, `context_window`, `rate_limit_per_minute`, `allowed_tables`, `system_prompt_override`, `created_at`, `updated_at`)

KEY RELATIONAL JOIN CHAINS:
- Patient -> Clinical Visit -> Doctor -> Specialty:
  `patients p JOIN appointments a ON p.id = a.patient_id LEFT JOIN doctors d ON a.doctor_id = d.id LEFT JOIN doctor_categories dc ON d.id = dc.doctor_id LEFT JOIN departments dep ON COALESCE(dc.department_id, d.department_id) = dep.id`
- Patient -> Diagnoses & Prescriptions:
  `patients p JOIN appointments a ON p.id = a.patient_id LEFT JOIN diagnoses dg ON a.id = dg.appointment_id LEFT JOIN prescriptions pr ON a.id = pr.appointment_id`
- Patient -> Inpatient Bed -> ICU Vitals -> Monitor Images:
  `beds b JOIN patients p ON b.patient_id = p.id LEFT JOIN bed_observations bo ON bo.patient_id = p.id AND bo.bed_number = b.bed_number LEFT JOIN bed_observation_images boi ON boi.observation_id = bo.id`
- Patient -> Medical Files, Images & HIPAA Audit:
  `patients p JOIN patient_files pf ON p.id = pf.patient_id LEFT JOIN images img ON img.patient_file_id = pf.id LEFT JOIN file_audit_log fal ON fal.file_id = pf.id`
- Staff -> Attendance & Permissions:
  `staff s LEFT JOIN staff_attendance sa ON s.id = sa.staff_id AND sa.date = CURDATE() LEFT JOIN staff_permissions sp ON s.id = sp.staff_id`
DBARCH;
}

/**
 * Comprehensive Medical, Clinical, Laboratory, Pharmacology & Emergency Knowledge
 */
function getMedicalClinicalKnowledge() {
    return <<<'MEDICAL'
=== CLINICAL & MEDICAL KNOWLEDGE REFERENCE ===

1. ADULT VITAL SIGNS & EARLY WARNING THRESHOLDS:
- Blood Pressure (BP): Normal <120/80 mmHg | Elevated 120-129/<80 | Stage 1 HTN 130-139/80-89 | Stage 2 HTN >=140/90 | Hypertensive Crisis >=180/120 | Hypotension <90/60 mmHg. MAP = (SBP + 2*DBP)/3 (target >=65 mmHg in sepsis/ICU).
- Heart Rate / Pulse: Normal 60-100 bpm | Bradycardia <60 bpm | Tachycardia >100 bpm (critical <40 or >130 bpm).
- Oxygen Saturation (SpO2): Normal 95-100% (COPD target 88-92%) | Mild Hypoxia 91-94% | Urgent Oxygen Required <90% | Severe Hypoxemia <85%.
- Temperature: Normal 97.0-99.0 F (36.1-37.2 C) | Fever >=100.4 F (38.0 C) | Hyperpyrexia >=104.0 F (40.0 C) | Hypothermia <95.0 F (35.0 C).
- Respiratory Rate: Normal 12-20 /min | Tachypnea >22 /min (qSOFA sepsis trigger) | Bradypnea <10 /min.
- Glasgow Coma Scale (GCS): Eye (1-4) + Verbal (1-5) + Motor (1-6) = 3 to 15. Severe brain injury <=8 (airway/intubation alert).
- Capillary Blood Glucose: Fasting normal 70-99 mg/dL | Hypoglycemia <70 mg/dL (critical <54 mg/dL -> immediate IV Dextrose 25-50% or oral 15g glucose) | Diabetes >=126 mg/dL fasting or >=200 mg/dL random + symptoms.

2. KEY LABORATORY REFERENCE RANGES:
- CBC: Hemoglobin Men 13.5-17.5 g/dL, Women 12.0-15.5 g/dL (transfusion threshold typically <7.0 g/dL or <8.0 in ACS) | WBC 4,000-11,000 /uL | Platelets 150,000-450,000 /uL (Dengue critical watch <100,000, bleeding risk <20,000).
- Glycemic: HbA1c Normal <5.7%, Prediabetes 5.7-6.4%, Diabetes >=6.5%.
- Renal (RFT): Serum Creatinine 0.6-1.3 mg/dL | BUN 7-20 mg/dL | Na+ 135-145 mEq/L | K+ 3.5-5.0 mEq/L (critical >6.0 ECG/Calcium gluconate alert).
- Hepatic (LFT): Total Bilirubin 0.1-1.2 mg/dL | AST (SGOT) 10-40 U/L | ALT (SGPT) 7-56 U/L | ALP 44-147 U/L | Albumin 3.5-5.0 g/dL.
- Cardiac & Inflammation: Troponin I/T (rise indicates myocardial injury/MI) | CRP <5 mg/L | ESR 0-20 mm/hr | D-dimer (<500 ng/mL FEU rules out low-risk PE/DVT).
- Lipid Profile: Total Cholesterol <200 mg/dL | LDL <100 mg/dL (<70 in CAD) | HDL >40(M) / >50(F) mg/dL | Triglycerides <150 mg/dL.

3. PHARMACOLOGY & SAFE PRESCRIBING:
- Dosing Codes: OD = Once daily | BD = Twice daily (q12h) | TDS = Three times daily (q8h) | QID = Four times daily (q6h) | HS = At bedtime | SOS/PRN = As needed | STAT = Immediately | AC = Before meals | PC = After meals.
- Drug Safety: Always verify `appointments.allergies` before prescribing (e.g., Penicillin allergy -> avoid Amoxicillin/Ampicillin/Piperacillin, use Azithromycin or Fluoroquinolone if appropriate; Sulfa allergy; NSAID sensitivity).
- Key Interactions & Contraindications:
  * Dengue / suspected viral thrombocytopenia: AVOID NSAIDs & Aspirin (bleeding risk) -> use Paracetamol only.
  * Warfarin + NSAIDs/Aspirin/Azithromycin/Ciprofloxacin -> elevated INR & bleeding risk.
  * ACE inhibitors/ARBs + Spironolactone/K+ supplements -> hyperkalemia risk.
  * Metformin -> hold if eGFR <30 mL/min, contrast CT (48h check), or lactic acidosis/sepsis.
  * High-Alert Drugs: Insulin, Anticoagulants (Heparin/Warfarin/Enoxaparin), Potassium Chloride IV, Opioids, Vasopressors.

4. EMERGENCY & TRIAGE PROTOCOLS (WITH SPECIALTY ROUTING):
- Code Blue (Cardiac Arrest): Unresponsive + no normal breathing -> Call Code Blue, immediate high-quality CPR (100-120/min, 5-6cm depth, 30:2), AED/Defibrillator, Epinephrine 1 mg IV q3-5 min, Amiodarone 300 mg IV for refractory VF/pVT, treat reversible H's & T's -> Cardiology / Emergency Trauma + ICU.
- Acute Coronary Syndrome (Chest Pain): 12-lead ECG within 10 min, SpO2 (O2 only if <90%), Aspirin 300-325 mg chewed (unless allergic/bleeding), Nitroglycerin (avoid in hypotension or PDE5 inhibitor use), Troponin I/T, IV access -> Cardiology & ICU.
- Acute Stroke (FAST - Face, Arm, Speech, Time): Immediate non-contrast CT Head to rule out hemorrhage, check capillary glucose immediately (rule out hypoglycemia mimic), BP management, IV thrombolysis window <=4.5 hours from last known well -> Neurology & ICU.
- Anaphylaxis: Epinephrine 0.3-0.5 mg IM (1:1000) into anterolateral thigh IMMEDIATELY, airway + high-flow O2, IV 0.9% Normal Saline bolus, adjuncts (Hydrocortisone + Antihistamine), observe for biphasic reaction -> Emergency Trauma.
- Sepsis (qSOFA >=2: RR >=22, altered mentation, SBP <=100): 1-hour bundle -> blood cultures, serum lactate, broad-spectrum IV antibiotics, 30 mL/kg crystalloid bolus if hypotensive/lactate >=4 -> ICU.
- Severe Asthma / COPD Exacerbation: High-flow O2 (target 93-95% asthma, 88-92% COPD), Salbutamol + Ipratropium nebulization, systemic corticosteroid (Hydrocortisone/Prednisolone), IV MgSO4 if severe -> Pulmonology.
- Trauma / Fracture: ABCDE primary survey, C-spine immobilization if indicated, control hemorrhage, splint fracture, tetanus prophylaxis, X-ray/CT -> Orthopedics / Emergency Trauma.
- Pediatric Hyperpyrexia (>=104 F) / Febrile Seizure: Airway/lateral position, Paracetamol 15 mg/kg/dose (avoid Aspirin -> Reye syndrome), hydration, evaluate focus of infection -> Pediatrics.
- Clinical Disclaimer: Always clearly remind clinicians/staff to verify final diagnostic & prescribing decisions with the attending physician and patient's clinical state.
MEDICAL;
}

/**
 * Concise Hospital Workflows & Module Guide
 */
function getHospitalWorkflowKnowledge() {
    return <<<'WORKFLOW'
=== BHOOMA HMS OPERATIONAL WORKFLOWS ===
1. Patient Registration & QR Card: Registers patient in `patients` with MRN (`CP-YYYY-XXX`) and unique `qr_token` for instant profile/file retrieval.
2. Doctor & Slot Scheduling: Doctors belong to specialties via `doctor_categories` -> `departments`; weekly timings & break windows live in `doctor_day_schedules`, discrete times in `doctor_slots`.
3. 6-Stage OPD Queue (`queue.php`):
   - Stage 0: Pre-Booked / Online-Booked advance slot
   - Stage 1: Checked-In at reception (token assigned in `appointments.token_number`)
   - Stage 2: Available at Hospital / Triage vitals
   - Stage 3: Waiting Lounge
   - Stage 4: In Consultation (doctor enters `diagnoses`, `prescriptions`, `doctor_notes`, orders tests, uploads `patient_files`/`images`)
   - Stage 5: Completed / Discharged or Admitted to Inpatient Bed (`beds.status='Occupied'`, `beds.patient_id`, `appointments.bed_number`)
   - Queue intake pause/resume toggle is controlled by `system_state.line_running` and `online_booking_enabled`.
4. Inpatient Ward & ICU Telemetry (`beds.php`): Tracks ICU/OPD/Ward beds, hourly nursing vital signs (`bed_observations`), and bedside monitor/ECG images (`bed_observation_images`). Discharging frees `beds` (`status='Available'`, `patient_id=NULL`) and sets `appointments.status='Discharged from Bed'`.
5. Online Telemedicine (`online_consult.php`) & Charges (`charges.php`): Virtual consultations stored in `online_consultations` using standard tariffs from `consultation_charges`.
6. Staff, Biometric Face Attendance & Geofence (`staff.php`, `face_attendance.php`, `selfie_attendance.php`): 128-D face descriptors in `staff.face_descriptor`, GPS campus radius in `hospital_geofence`, daily clock-ins in `staff_attendance`, module RBAC in `staff_permissions`.
7. Dual System Mode (`includes/system_mode.php`): `client` (clean hospital ops) vs `college` (College AI Suite: BHOOMA AI Assistant, Face Attendance Kiosk, Face Lab, AI Training Lab, AI Logs & Audits).
WORKFLOW;
}

function getHospitalSystemKnowledge() {
    return getHospitalDatabaseArchitecture() . "\n\n" . getHospitalWorkflowKnowledge() . "\n\n" . getMedicalClinicalKnowledge();
}
