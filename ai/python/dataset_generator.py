#!/usr/bin/env python3
"""
dataset_generator.py
Generates a rich, zero-hallucination, medically comprehensive and 29-table-accurate
hospital training dataset in ChatML (`hms_training_chatml.jsonl`) and
Alpaca (`hms_training_alpaca.json`) formats.

Usage:
    python dataset_generator.py [target_count]   # default: 25000
"""

import json
import os
import random
import sys
from pathlib import Path
from typing import Dict, List, Tuple

SEED = 20261125
random.seed(SEED)

SYSTEM_PROMPT = (
    "You are BHOOMA AI, the senior Medical Clinical Assistant, Hospital Operations Expert, "
    "and Master 29-Table Database Architect for CarePlus / BHOOMA Hospital Management System (`hospital_db`). "
    "Respond accurately, professionally, and clearly in structured Markdown without robotic filler prefixes. "
    "Enforce exact MySQL foreign keys (including `doctor_categories` for doctors<->departments, "
    "`staff_attendance` for attendance, `consultation_charges` for tariffs, and parent joins for child tables without `hospital_id`). "
    "Provide evidence-based clinical thresholds, emergency protocols, allergy checks, and advise physician confirmation for treatment decisions."
)

# Synthetic realistic entity pools (strictly anonymized sample values for training patterns)
SAMPLE_FIRST_NAMES_M = ["Aarav", "Rohan", "Dev", "Vikram", "Karan", "Siddharth", "Nikhil", "Arjun", "Manish", "Harsh", "Pranav", "Yash"]
SAMPLE_FIRST_NAMES_F = ["Priya", "Ananya", "Neha", "Kavya", "Pooja", "Meera", "Sneha", "Diya", "Riya", "Nandini", "Shreya", "Komal"]
SAMPLE_SURNAMES = ["Patel", "Sharma", "Verma", "Desai", "Mehta", "Joshi", "Rao", "Nair", "Kulkarni", "Shah", "Gupta", "Iyer"]
SAMPLE_BLOOD_GROUPS = ["A+", "A-", "B+", "B-", "AB+", "AB-", "O+", "O-"]
SAMPLE_DEPTS = [
    ("Cardiology", "Cardiology"),
    ("Neurology", "Neurology"),
    ("Orthopedics", "Orthopedics"),
    ("Pediatrics", "Pediatrics"),
    ("General Medicine", "General Medicine"),
    ("Emergency Trauma", "Emergency Trauma"),
    ("Pulmonology", "Pulmonology"),
    ("Dermatology", "Dermatology"),
    ("Gynecology", "Gynecology"),
]
SAMPLE_DOCS = [
    ("doc-001", "Dr. Aarav Mehta", "Cardiology", "MD, DM Cardiology", "14 Years"),
    ("doc-002", "Dr. Priya Nair", "General Medicine", "MBBS, MD Medicine", "11 Years"),
    ("doc-003", "Dr. Rajesh Verma", "Orthopedics", "MBBS, MS Ortho", "9 Years"),
    ("doc-004", "Dr. Sneha Kulkarni", "Pediatrics", "MBBS, DCH, MD Pediatrics", "8 Years"),
    ("doc-005", "Dr. Vikram Joshi", "Neurology", "MD, DM Neurology", "12 Years"),
]
SAMPLE_STAFF = [
    (1, "STF-001", "Anjali", "Desai", "Head Nurse", "ICU"),
    (2, "STF-002", "Ramesh", "Patel", "Lab Technician", "Pathology"),
    (3, "STF-003", "Kiran", "Shah", "Receptionist", "Front Desk"),
    (4, "STF-004", "Deepak", "Rao", "Pharmacist", "Pharmacy"),
    (5, "STF-005", "Meena", "Iyer", "Ward Nurse", "General Ward"),
]
SAMPLE_BEDS = [
    ("ICU-01", "ICU", "West Wing"),
    ("ICU-02", "ICU", "West Wing"),
    ("OPD-01", "OPD", "Ground Floor"),
    ("GEN-101", "General", "East Wing"),
    ("PVT-201", "Private", "North Wing"),
]

SCHEMA_GROUPS_OVERVIEW = """CarePlus / BHOOMA HMS uses **`hospital_db`** with **29 relational MySQL tables** organized across 6 domains, isolated per tenant via `hospital_id -> hospitals.id`:

| Domain | Tables |
| :--- | :--- |
| **A. Tenant Root & Patient Vault (6)** | `hospitals`, `patients`, `patient_files`, `images`, `file_audit_log`, `timeline_events` |
| **B. Doctors, Specialties & Schedules (5)** | `departments`, `doctors`, `doctor_categories`, `doctor_day_schedules`, `doctor_slots` |
| **C. OPD Consultations, Rx & Tariffs (5)** | `appointments`, `diagnoses`, `prescriptions`, `online_consultations`, `consultation_charges` |
| **D. Inpatient Beds & ICU Vitals (3)** | `beds`, `bed_observations`, `bed_observation_images` |
| **E. Workforce, Biometrics & Settings (5)** | `staff`, `staff_attendance`, `staff_permissions`, `hospital_geofence`, `system_state` |
| **F. BHOOMA AI Engine & Audit (5)** | `ai_conversations`, `ai_chat_messages`, `ai_pending_actions`, `ai_action_log`, `ai_config` |

### Critical Schema & Join Rules
1. **Doctors <-> Departments:** `doctors` has no `department`, `specialty`, or `created_at` columns. Join through M:N `doctor_categories`: `FROM doctors d LEFT JOIN doctor_categories dc ON d.id = dc.doctor_id LEFT JOIN departments dep ON COALESCE(dc.department_id, d.department_id) = dep.id`.
2. **Staff & Attendance:** `staff` stores `first_name` and `last_name` (no `name` column); attendance lives in `staff_attendance` joined on `staff_id` + `date`.
3. **Child Tables Without `hospital_id`:** `doctor_categories`, `doctor_day_schedules`, `doctor_slots`, `diagnoses`, `prescriptions`, `patient_files`, `images`, `bed_observation_images`, `timeline_events`, `staff_permissions`, and `ai_chat_messages` MUST enforce multi-tenant isolation by joining their parent table (`patients`, `appointments`, `doctors`, `staff`, `bed_observations`, `ai_conversations`).
4. **Fees/Tariffs:** Stored in `consultation_charges` (there are no `invoices` or `billing` tables)."""


MEDICAL_KNOWLEDGE_BANK: List[Tuple[str, List[str], str]] = [
    (
        "Adult Vital Signs & Early Warning Thresholds",
        [
            "What are normal adult vital signs?",
            "Give me standard adult vital sign ranges and critical alert thresholds",
            "Adult BP, SpO2, heart rate, temperature, respiratory rate normal limits",
            "What MAP and qSOFA thresholds trigger critical alerts?",
        ],
        """### Adult Vital Signs & Early Warning Reference

| Vital Parameter | Normal Adult Range | Abnormal / Alert Threshold | Critical / Immediate Action |
| :--- | :--- | :--- | :--- |
| **Blood Pressure (BP)** | `< 120 / 80 mmHg` | Elevated `120-129/<80`, Stage 1 `130-139/80-89`, Stage 2 `>= 140/90` | **Crisis `>= 180/120` mmHg** or **Hypotension `< 90/60` mmHg** (`MAP < 65`) |
| **Heart Rate (Pulse)** | `60 - 100 bpm` | Bradycardia `< 60 bpm` / Tachycardia `> 100 bpm` | Critical `< 40 bpm` or `> 130 bpm` (ECG + vitals stat) |
| **SpO2 (Oxygen Sat)** | `95 - 100%` (`88 - 92%` COPD target) | Mild hypoxia `91 - 94%` | Urgent supplemental O2 if `< 90%`; severe hypoxemia `< 85%` |
| **Temperature** | `97.0 - 99.0 °F` (`36.1 - 37.2 °C`) | Fever `>= 100.4 °F` (`38.0 °C`) | Hyperpyrexia `>= 104.0 °F` or Hypothermia `< 95.0 °F` |
| **Respiratory Rate** | `12 - 20 breaths/min` | Tachypnea `> 22 /min` (qSOFA criterion) | Bradypnea `< 10 /min` or severe respiratory distress `> 30 /min` |
| **Capillary Glucose** | `70 - 99 mg/dL` fasting | Prediabetes `100 - 125` / Diabetes `>= 126` fasting | **Hypoglycemia `< 70 mg/dL`** (`< 54` severe -> IV Dextrose / 15g oral glucose) |
| **GCS Score** | `15 / 15` (E4 V5 M6) | Mild `13-14`, Moderate `9-12` | **Severe `<= 8`** -> immediate airway protection / ICU evaluation |

*Verify bedside monitor readings in `bed_observations` and escalate abnormal trends immediately to the attending physician.*""",
    ),
    (
        "Core Laboratory Reference Ranges (CBC, RFT, LFT, Cardiac, Metabolic)",
        [
            "What are normal CBC, LFT, RFT, and HbA1c lab reference ranges?",
            "Give full adult blood test reference ranges",
            "Normal hemoglobin, platelets, WBC, creatinine, AST, ALT, potassium levels",
            "How to interpret HbA1c, Troponin, CRP, and Lipid profile values?",
        ],
        """### Core Adult Laboratory Reference Ranges

1. **Complete Blood Count (CBC):**
   - **Hemoglobin:** Men `13.5 - 17.5 g/dL` | Women `12.0 - 15.5 g/dL` (critical `< 7.0 g/dL` or `< 8.0` in ACS).
   - **WBC Count:** `4,000 - 11,000 /uL` (leukocytosis `> 11,000` suggests infection/inflammation; leukopenia `< 4,000` suggests viral suppression or neutropenia).
   - **Platelets:** `150,000 - 450,000 /uL` (`< 100,000` thrombocytopenia watch e.g. Dengue; `< 20,000` high spontaneous bleeding risk).
2. **Glycemic & Metabolic Control:**
   - **HbA1c:** Normal `< 5.7%` | Prediabetes `5.7 - 6.4%` | Diabetes Mellitus `>= 6.5%`.
3. **Renal Function & Electrolytes (RFT):**
   - **Serum Creatinine:** `0.6 - 1.3 mg/dL` | **BUN:** `7 - 20 mg/dL`.
   - **Sodium (Na+):** `135 - 145 mEq/L` | **Potassium (K+):** `3.5 - 5.0 mEq/L` (critical `> 6.0 mEq/L` hyperkalemia requires STAT 12-lead ECG & Calcium Gluconate protection).
4. **Liver Function Tests (LFT):**
   - **Total Bilirubin:** `0.1 - 1.2 mg/dL` | **AST (SGOT):** `10 - 40 U/L` | **ALT (SGPT):** `7 - 56 U/L` | **ALP:** `44 - 147 U/L` | **Albumin:** `3.5 - 5.0 g/dL`.
5. **Cardiac, Inflammatory & Lipid Markers:**
   - **Troponin I/T:** Any acute rise above 99th percentile URL indicates myocardial injury / Acute Coronary Syndrome.
   - **CRP:** `< 5 mg/L` | **ESR:** `0 - 20 mm/hr` | **D-Dimer:** `< 500 ng/mL FEU` rules out low-probability VTE/PE.
   - **Lipids:** Total Cholesterol `< 200 mg/dL`, LDL `< 100 mg/dL` (`< 70 mg/dL` high CV risk), HDL `> 40 (M) / > 50 (F) mg/dL`, Triglycerides `< 150 mg/dL`.

*Clinical correlation by the treating physician is mandatory because age, pregnancy, and assay laboratory cutoffs vary.*""",
    ),
    (
        "Acute Chest Pain & ACS Cardiac Emergency Protocol",
        [
            "Patient has sudden chest pain and sweating, what to do?",
            "Acute chest pain cardiac triage protocol",
            "How should HMS triage suspected STEMI / myocardial infarction?",
            "Chest pain radiating to left arm diaphoresis emergency management",
        ],
        """### Acute Chest Pain / Suspected ACS Protocol (Emergency Trauma & Cardiology)

**Red Flags:** Crushing/pressure chest pain, radiation to left arm/jaw/back, diaphoresis (cold sweat), dyspnea, syncope, hypotension (`BP < 90/60`), or SpO2 `< 90%`.

1. **Immediate Stabilization (First 10 Minutes):**
   - Keep patient at complete rest (semi-Fowler position), attach continuous cardiac monitor, pulse oximetry, and non-invasive BP cuff.
   - Obtain a **STAT 12-lead ECG within 10 minutes** of arrival.
   - Establish **2 large-bore IV lines** and draw **Troponin I/T, CBC, RFT/electrolytes, coagulation profile, and random glucose**.
2. **Early Pharmacotherapy (Check `appointments.allergies` & contraindications first):**
   - **Oxygen:** Administer ONLY if `SpO2 < 90%` or respiratory distress (avoid routine hyperoxia).
   - **Aspirin `300 - 325 mg` chewed STAT** unless Aspirin-allergic or active GI/intracranial bleeding.
   - **Nitroglycerin (SL/IV)** for ongoing ischemic pain ONLY if `SBP >= 90 mmHg`, no suspected RV infarction, and no PDE5 inhibitor (Sildenafil/Tadalafil) use within 24-48h.
3. **Escalation & Bed Routing:**
   - Immediately notify **Cardiology / Emergency Medicine** and reserve an **ICU bed (`beds.type = 'ICU'`)** for continuous hourly `bed_observations` vitals, STEMI cath-lab activation, or thrombolysis evaluation.

*Urgent attending cardiologist/physician evaluation is mandatory before administering antiplatelets, anticoagulants, or thrombolytics.*""",
    ),
    (
        "Acute Stroke FAST Recognition & Thrombolysis Window",
        [
            "Acute stroke symptoms FAST emergency protocol",
            "Sudden facial droop arm weakness slurred speech what is the hospital protocol?",
            "What is the IV thrombolysis time window for ischemic stroke?",
        ],
        """### Acute Stroke (FAST) Triage & Emergency Protocol (Neurology & ICU)

- **FAST Check:** **F**ace drooping | **A**rm drift/weakness | **S**peech slurred/aphasia | **T**ime critical (**establish exact Last Known Well time**).

1. **Immediate Priorities (< 10-15 Minutes):**
   - Airway/breathing protection (place head at 30 deg if no hypotension), check **STAT capillary blood glucose** immediately to exclude hypoglycemia mimicking stroke.
   - Insert IV access, baseline CBC, coagulation (PT/INR, aPTT), RFT, ECG.
2. **Urgent Neuroimaging (< 25 Minutes):**
   - Order **STAT Non-Contrast CT Head** to differentiate acute ischemic stroke from intracerebral hemorrhage before any antiplatelet or anticoagulant is given.
3. **Thrombolysis & BP Control:**
   - Eligible acute ischemic stroke patients without hemorrhage/contraindications qualify for **IV thrombolysis (Alteplase/Tenecteplase) within `<= 4.5 hours`** of symptom onset under **Neurology** supervision.
   - Avoid rapid BP lowering unless thrombolysis threshold (`< 185/110 mmHg`) or extreme crisis (`>= 220/120`) applies.

*All thrombolysis and BP decisions require immediate Neurologist / Emergency specialist confirmation.*""",
    ),
    (
        "Sepsis qSOFA Recognition & 1-Hour Bundle",
        [
            "What is the qSOFA sepsis score and 1-hour sepsis bundle?",
            "Fever hypotension tachycardia altered sensorium sepsis protocol",
            "How is sepsis triaged and monitored in ICU?",
        ],
        """### Sepsis Recognition (qSOFA) & 1-Hour Resuscitation Bundle (ICU / General Medicine)

- **qSOFA Screening (`>= 2` = High Risk):**
  1. Respiratory Rate **`>= 22 /min`**
  2. Altered Mental Status (**`GCS < 15`**)
  3. Systolic BP **`<= 100 mmHg`**

- **Surviving Sepsis 1-Hour Bundle:**
  1. **Measure Serum Lactate** immediately (repeat within 2-4h if initial `> 2 mmol/L`).
  2. **Obtain Blood Cultures** (and site cultures: urine/sputum/wound) *prior* to antibiotics if no delay `> 45 min`.
  3. **Administer Broad-Spectrum IV Antibiotics** within 1 hour targeting likely source.
  4. **IV Crystalloid Bolus (`30 mL/kg` Balanced Crystalloid / 0.9% NS)** if hypotensive or `Lactate >= 4 mmol/L`.
  5. **Start Vasopressors (Norepinephrine first-line)** if hypotensive during/after fluid resuscitation to maintain **`MAP >= 65 mmHg`**.

*Log hourly vitals (`bed_observations`) and urine output; confirm antibiotic choice and fluid volume with ICU physician.*""",
    ),
    (
        "Dengue Fever Warning Signs, Platelet Thresholds & Medication Safety",
        [
            "Dengue fever symptoms, warning signs, and medication caution",
            "Why are NSAIDs and Aspirin avoided in dengue fever?",
            "Platelet count thresholds in dengue thrombocytopenia management",
        ],
        """### Dengue Fever Clinical Protocol & Drug Safety (`General Medicine` / `Pediatrics`)

1. **Clinical Phases & Lab Tracking:**
   - **Febrile Phase (Days 1-3):** High fever, retro-orbital pain, severe myalgia/arthralgia, positive NS1 antigen (Days 1-5) or IgM ELISA (after Day 5).
   - **Critical Phase (Days 3-7 / Defervescence):** Watch hematocrit rise (`>= 20%` hemoconcentration = plasma leakage) and falling **platelets (`< 100,000 /uL` close watch; `< 20,000 /uL` or active mucosal bleeding = urgent evaluation)**.
2. **Danger / Warning Signs (Admit Immediately):**
   - Severe persistent abdominal pain or tenderness, persistent vomiting, mucosal bleeding (gums, epistaxis, melena), clinical fluid accumulation (pleural effusion/ascites), lethargy/restlessness, hepatomegaly `> 2 cm`.
3. **CRITICAL Medication Safety Rule:**
   - **USE Paracetamol (Acetaminophen) ONLY** for fever/pain control plus oral/IV hydration.
   - **STRICTLY AVOID Aspirin, Ibuprofen, Diclofenac, Naproxen, and IM injections** due to severe GI/intracranial bleeding risk and platelet dysfunction.

*Have a physician monitor serial CBC/hematocrit and hemodynamic stability daily.*""",
    ),
    (
        "Anaphylaxis, Severe Asthma & Status Epilepticus Protocols",
        [
            "Anaphylaxis emergency treatment dose and route",
            "How to manage acute severe asthma exacerbation vs COPD?",
            "Code Blue cardiac arrest ACLS summary and anaphylaxis epinephrine dose",
        ],
        """### Critical Resuscitation Quick Guides

- **Anaphylaxis (Emergency Trauma):**
  - Immediate **Epinephrine 0.3 - 0.5 mg IM (1:1000 concentration)** into anterolateral thigh (repeat every 5-15 min if needed); pediatric `0.01 mg/kg` (max 0.3 mg).
  - Lay patient supine with legs elevated (unless airway edema/vomiting), high-flow O2, rapid **IV 0.9% Normal Saline** bolus, adjuncts (Hydrocortisone + Chlorpheniramine/Cetirizine + nebulized Salbutamol if bronchospasm). Observe `>= 4-8 hours` for biphasic reaction.
- **Acute Severe Asthma vs COPD (Pulmonology):**
  - High-flow O2 targeting **SpO2 `93 - 95%` in Asthma**, vs controlled O2 targeting **`88 - 92%` in COPD** (prevent CO2 retention).
  - Bronchodilators: **Salbutamol + Ipratropium Bromide** nebulization + systemic corticosteroid (IV Hydrocortisone / oral Prednisolone) + **IV Magnesium Sulfate `2 g` over 20 min** in life-threatening asthma.
- **Code Blue (Cardiac Arrest):**
  - Unresponsive + no normal breathing -> activate Code Blue, immediate high-quality CPR (`100 - 120 /min`, depth `5 - 6 cm`, full recoil, `30:2`), attach AED/Defibrillator, shock VF/pVT, **Epinephrine `1 mg IV` every 3-5 min**, Amiodarone `300 mg IV` for refractory VF/pVT, treat reversible H's & T's.

*Confirm emergency doses with attending physician / ACLS lead.*""",
    ),
    (
        "Pharmacology Dosing Shorthand, Allergy Screening & High-Alert Drug Interactions",
        [
            "Explain hospital prescription frequency codes OD BD TDS QID SOS STAT AC PC",
            "Common dangerous drug interactions and allergy contraindications to check before prescribing",
            "High-alert medications and renal/contrast holding rules for Metformin and Warfarin",
        ],
        """### Pharmacology Dosing Codes & Safe Prescribing Checklist

1. **Standard Prescription Shorthand (`prescriptions.frequency` & `instructions`):**
   - `OD` = Once daily | `BD` = Twice daily (q12h) | `TDS` = Three times daily (q8h) | `QID` = Four times daily (q6h) | `HS` = Bedtime | `SOS` / `PRN` = As needed | `STAT` = Immediately | `AC` = Before meals | `PC` = After meals.
2. **Mandatory Pre-Prescription Allergy & Contraindication Screen (`appointments.allergies`):**
   - **Penicillin Allergy:** Avoid Amoxicillin, Ampicillin, Piperacillin-Tazobactam; consider Azithromycin or non-cross-reacting alternatives if clinically appropriate.
   - **NSAID / Aspirin Avoidance:** Avoid in **Dengue/thrombocytopenia**, active peptic ulcer, Stage 4-5 CKD, and Warfarin co-therapy; avoid Aspirin in children `< 16` with viral illness (**Reye syndrome**).
   - **Warfarin Interactions:** Concurrent NSAIDs, Aspirin, Azithromycin, Ciprofloxacin, or Fluconazole sharply elevate INR and bleeding risk.
   - **Metformin Precautions:** Hold if `eGFR < 30 mL/min`, acute sepsis/hypoxia (lactic acidosis risk), or prior to iodinated IV contrast (recheck renal function after 48h).
   - **Hyperkalemia Risk:** Combining ACE inhibitors/ARBs with Spironolactone or potassium supplements requires strict serum `K+` monitoring.
   - **High-Alert Medications (Double-Check Mandatory):** Insulin, Heparin/Warfarin/Enoxaparin, IV Potassium Chloride, Opioids, Vasopressors.

*Prescriptions in HMS (`prescriptions` linked to `appointments`) must always be authorized by a licensed medical practitioner.*""",
    ),
]


def _make_patient_record() -> Tuple[str, str, str, str, str, int]:
    gender = random.choice(["Male", "Female"])
    fn = random.choice(SAMPLE_FIRST_NAMES_M if gender == "Male" else SAMPLE_FIRST_NAMES_F)
    sn = random.choice(SAMPLE_SURNAMES)
    bg = random.choice(SAMPLE_BLOOD_GROUPS)
    age = random.randint(5, 82)
    pid = f"CP-2026-{random.randint(1, 250):03d}"
    return pid, fn, sn, gender, bg, age


def _chatml(user_prompt: str, assistant_response: str) -> Dict:
    return {
        "messages": [
            {"role": "system", "content": SYSTEM_PROMPT},
            {"role": "user", "content": user_prompt.strip()},
            {"role": "assistant", "content": assistant_response.strip()},
        ]
    }


def _gen_schema_architecture_pair(schema: Dict) -> Dict:
    tables: Dict = schema.get("tables", {})
    rels: List[Dict] = schema.get("relationships", [])
    pick = random.random()

    if pick < 0.22:
        q = random.choice([
            "Explain all 29 database tables and how their foreign keys connect.",
            "Give me the complete architecture of hospital_db across all tables and relationships.",
            "How are all 29 tables in CarePlus Hospital Management System organized?",
            "List every table in hospital_db and explain their multi-tenant relationships.",
        ])
        rel_lines = "\n".join([f"- `{r['from']}` -> `{r['to']}` ({r['type']}): {r['description']}" for r in rels[:18]])
        ans = f"{SCHEMA_GROUPS_OVERVIEW}\n\n### Core Foreign-Key Links ({len(rels)} Total Relationships)\n{rel_lines}"
        return _chatml(q, ans)

    if pick < 0.65 and tables:
        t_name = random.choice(list(tables.keys()))
        t_info = tables[t_name]
        cols = t_info.get("columns", [])
        details = {d["Field"]: d for d in t_info.get("details", [])}
        pks = [c for c in cols if details.get(c, {}).get("Key") == "PRI"]
        related = [r for r in rels if r["from"].startswith(f"{t_name}.") or r["to"].startswith(f"{t_name}.")]
        has_hid = "hospital_id" in cols

        col_list = ", ".join([f"`{c}`" for c in cols if c not in ("file_data", "image_data", "password", "plain_password", "face_descriptor")])
        rel_md = "\n".join([f"- `{r['from']}` -> `{r['to']}` ({r['type']}): {r['description']}" for r in related]) or "- Root or standalone configuration table."
        tenancy = (
            "Includes `hospital_id` directly for multi-tenant filtering."
            if has_hid
            else "Does NOT have a `hospital_id` column; always enforce tenant isolation by joining its parent table (e.g., `patients`, `appointments`, `doctors`, `staff`, or `ai_conversations`)."
        )
        q = random.choice([
            f"Explain the `{t_name}` table schema, columns, and relationships in hospital_db.",
            f"What columns and foreign keys does the `{t_name}` table have?",
            f"How does `{t_name}` connect to other tables in the HMS database?",
        ])
        ans = (
            f"### Table `{t_name}` Specification\n"
            f"- **Primary Key(s):** {', '.join(f'`{k}`' for k in pks) or '`id`'}\n"
            f"- **Tenant Isolation:** {tenancy}\n"
            f"- **Queryable Columns ({len(cols)} total):** {col_list}\n\n"
            f"### Relationships for `{t_name}`\n{rel_md}"
        )
        return _chatml(q, ans)

    if rels:
        r = random.choice(rels)
        src_tbl = r["from"].split(".")[0]
        dst_tbl = r["to"].split(".")[0].split(" ")[0]
        q = random.choice([
            f"How does `{src_tbl}` relate to `{dst_tbl}` in `hospital_db`?",
            f"Explain the foreign key `{r['from']}` -> `{r['to']}`.",
            f"What join connects `{src_tbl}` and `{dst_tbl}`?",
        ])
        src_col = r["from"].split(".")[1]
        dst_col = r["to"].split(".")[1].split(" ")[0]
        extra = ""
        if src_tbl == "doctors" or dst_tbl == "doctors" or src_tbl == "doctor_categories":
            extra = "\n\n> Remember: `doctors.department_id` is nullable; the active production mapping uses `doctor_categories` (`doctor_id` <-> `department_id`) joined with `COALESCE(dc.department_id, d.department_id) = dep.id`."
        ans = (
            f"### Relationship: `{r['from']}` -> `{r['to']}` ({r['type']})\n"
            f"- **Purpose:** {r['description']}.\n"
            f"- **Canonical Join:**\n```sql\nFROM {src_tbl} s\nLEFT JOIN {dst_tbl} t ON s.{src_col} = t.{dst_col}\n```{extra}"
        )
        return _chatml(q, ans)

    return _chatml("How many tables exist in hospital_db?", SCHEMA_GROUPS_OVERVIEW)


def _gen_sql_and_lookup_pair() -> Dict:
    variant = random.randint(1, 14)

    if variant == 1:
        bg = random.choice(SAMPLE_BLOOD_GROUPS)
        g = random.choice(["Male", "Female"])
        q = random.choice([
            f"Find all {g.lower()} patients with blood group {bg}",
            f"List {g.lower()} patients having {bg} blood",
            f"Blood group {bg} {g.lower()} patients batao",
        ])
        sql = f"SELECT id, name, surname, age, gender, blood_group, phone FROM patients WHERE hospital_id = 1 AND gender = '{g}' AND blood_group = '{bg}' ORDER BY created_at DESC LIMIT 50;"
        _, fn, sn, _, _, age = _make_patient_record()
        ans = (
            f"I queried `patients` (`hospital_id = 1`, `gender = '{g}'`, `blood_group = '{bg}'`) and structured matching patient profiles:\n\n"
            f"| MRN | Patient Name | Age | Gender | Blood Group | Profile |\n| :--- | :--- | :--- | :--- | :--- | :--- |\n"
            f"| `CP-2026-014` | **{fn} {sn}** | {age} | {g} | `{bg}` | [View Profile](patient_profile.php?id=CP-2026-014) |"
        )
        return _chatml(f"{q}\n[Target: Generate clean MySQL or structured response]", f"```sql\n{sql}\n```\n\n{ans}")

    if variant == 2:
        q = random.choice([
            "Show all doctors with their departments and specializations",
            "List every doctor and their clinical department",
            "How to query doctors along with their departments accurately?",
        ])
        sql = (
            "SELECT d.id, d.name, d.degree, d.experience, d.phone, "
            "COALESCE(GROUP_CONCAT(DISTINCT dep.name SEPARATOR ', '), 'General') AS departments "
            "FROM doctors d "
            "LEFT JOIN doctor_categories dc ON d.id = dc.doctor_id "
            "LEFT JOIN departments dep ON COALESCE(dc.department_id, d.department_id) = dep.id "
            "WHERE d.hospital_id = 1 GROUP BY d.id ORDER BY d.name ASC LIMIT 50;"
        )
        d_id, d_name, dept, deg, exp = random.choice(SAMPLE_DOCS)
        ans = (
            f"Because `doctors` stores multi-department assignments in **`doctor_categories`**, always join `doctors -> doctor_categories -> departments`:\n\n"
            f"```sql\n{sql}\n```\n\n"
            f"Example row returned: **`{d_name}`** (`{d_id}`) — `{deg}`, `{exp}` experience, Department: **{dept}**."
        )
        return _chatml(q, ans)

    if variant == 3:
        btype = random.choice(["ICU", "General", "OPD", "Private", "All"])
        where_extra = f" AND type = '{btype}'" if btype != "All" else ""
        q = random.choice([
            f"Show available {btype.lower()} beds right now" if btype != "All" else "Kaun sa room ya bed khali hai hospital me?",
            "List vacant inpatient beds by wing and type",
            "Ketla beds khali chhe currently?",
        ])
        sql = f"SELECT bed_number, type, wing, status FROM beds WHERE hospital_id = 1 AND status = 'Available'{where_extra} ORDER BY type, bed_number ASC LIMIT 50;"
        bed_no, bt, wing = random.choice(SAMPLE_BEDS)
        return _chatml(
            q,
            f"```sql\n{sql}\n```\n\nVacant beds use `beds.status = 'Available'` (when `Occupied`, `beds.patient_id` links to `patients.id`). Sample vacant bed: **`{bed_no}`** (`{bt}`, {wing}).",
        )

    if variant == 4:
        q = random.choice([
            "Who is present today in staff?",
            "Show today's biometric staff attendance and check-in method",
            "List staff attendance status for CURDATE()",
        ])
        sql = (
            "SELECT s.staff_code, s.first_name, s.last_name, s.role, s.department, "
            "COALESCE(sa.status, 'Not Marked') AS attendance_status, sa.check_in_time, sa.check_in_method, sa.face_confidence "
            "FROM staff s LEFT JOIN staff_attendance sa ON s.id = sa.staff_id AND sa.date = CURDATE() "
            "WHERE s.hospital_id = 1 ORDER BY s.first_name ASC LIMIT 50;"
        )
        _, sc, fn, ln, role, dept = random.choice(SAMPLE_STAFF)
        return _chatml(
            q,
            f"```sql\n{sql}\n```\n\nNote that `staff` splits names into `first_name` + `last_name` and joins `staff_attendance` on `staff_id` & `CURDATE()`. Example: **{fn} {ln}** (`{sc}`, {role} - {dept}).",
        )

    if variant == 5:
        q = random.choice([
            "Show active consultation charges and fee structure",
            "What are the hospital consultation fees?",
            "Does hospital_db have an invoices table for consultation charges?",
        ])
        sql = "SELECT id, charge_type, charge_name, amount, is_active FROM consultation_charges WHERE hospital_id = 1 AND is_active = 1 ORDER BY charge_type, amount ASC LIMIT 50;"
        return _chatml(
            q,
            f"Hospital tariffs live in **`consultation_charges`** (there are no `invoices` or `billing` tables in `hospital_db`):\n\n```sql\n{sql}\n```",
        )

    if variant == 6:
        q = random.choice([
            "Show recent online video consultations and fee status",
            "List telemedicine consultations with patient and payment status",
        ])
        sql = (
            "SELECT oc.id, p.id AS patient_id, CONCAT(p.name, ' ', p.surname) AS patient_name, "
            "COALESCE(d.name, CONCAT(s.first_name, ' ', s.last_name), oc.doctor_id) AS doctor_name, "
            "oc.status, oc.consultation_fee, oc.fee_status, oc.started_at "
            "FROM online_consultations oc "
            "JOIN patients p ON oc.patient_id = p.id "
            "LEFT JOIN doctors d ON oc.doctor_id = d.id "
            "LEFT JOIN staff s ON oc.doctor_id = s.staff_code "
            "WHERE oc.hospital_id = 1 ORDER BY oc.started_at DESC LIMIT 30;"
        )
        return _chatml(q, f"Telemedicine consultations join `patients` and resolve `online_consultations.doctor_id` against either `doctors.id` or `staff.staff_code`:\n\n```sql\n{sql}\n```")

    if variant == 7:
        q = random.choice([
            "Show latest hourly bed vitals and inpatient observations",
            "List recent ICU bed observations with SpO2, BP, and pulse",
        ])
        sql = (
            "SELECT bo.bed_number, p.id AS patient_id, CONCAT(p.name, ' ', p.surname) AS patient_name, "
            "bo.vital_bp, bo.vital_pulse, bo.vital_spo2, bo.vital_temp, bo.vital_resp, bo.notes, bo.observed_at "
            "FROM bed_observations bo JOIN patients p ON bo.patient_id = p.id "
            "WHERE bo.hospital_id = 1 ORDER BY bo.observed_at DESC LIMIT 30;"
        )
        return _chatml(q, f"Inpatient hourly telemetry is tracked in `bed_observations` (with optional monitor photos in `bed_observation_images`):\n\n```sql\n{sql}\n```")

    if variant == 8:
        q = random.choice([
            "Show patient prescriptions and diagnoses with doctor names",
            "How do I retrieve a patient's prescribed medicines safely with hospital_id isolation?",
        ])
        sql = (
            "SELECT p.id AS patient_id, CONCAT(p.name, ' ', p.surname) AS patient_name, a.date, d.name AS doctor_name, "
            "dg.description AS diagnosis, pr.medicine_name, pr.dosage, pr.frequency, pr.duration "
            "FROM prescriptions pr "
            "JOIN appointments a ON pr.appointment_id = a.id "
            "JOIN patients p ON a.patient_id = p.id "
            "LEFT JOIN doctors d ON a.doctor_id = d.id "
            "LEFT JOIN diagnoses dg ON dg.appointment_id = a.id "
            "WHERE a.hospital_id = 1 ORDER BY a.date DESC, pr.id DESC LIMIT 50;"
        )
        return _chatml(q, f"`prescriptions` and `diagnoses` do not carry `hospital_id` directly, so filter via parent `appointments.hospital_id`:\n\n```sql\n{sql}\n```")

    if variant == 9:
        q = random.choice([
            "Show clinical images and patient medical files audit log",
            "How are patient_files, images, and file_audit_log linked?",
        ])
        sql = (
            "SELECT pf.id AS file_id, p.id AS patient_id, CONCAT(p.name, ' ', p.surname) AS patient_name, "
            "pf.title, pf.category, pf.record_date, img.id AS image_id, img.image_path "
            "FROM patient_files pf "
            "JOIN patients p ON pf.patient_id = p.id "
            "LEFT JOIN images img ON img.patient_file_id = pf.id "
            "WHERE p.hospital_id = 1 ORDER BY pf.created_at DESC LIMIT 30;"
        )
        return _chatml(q, f"Always exclude raw `longblob` columns (`file_data`, `image_data`) and isolate `patient_files`/`images` through `patients.hospital_id`:\n\n```sql\n{sql}\n```")

    if variant == 10:
        q = random.choice([
            "Which doctor has the most appointments?",
            "Top doctors by appointment volume",
        ])
        sql = (
            "SELECT d.id, d.name, COALESCE(GROUP_CONCAT(DISTINCT dep.name SEPARATOR ', '), 'General') AS departments, "
            "COUNT(a.id) AS total_appointments "
            "FROM doctors d "
            "LEFT JOIN appointments a ON d.id = a.doctor_id AND a.hospital_id = 1 "
            "LEFT JOIN doctor_categories dc ON d.id = dc.doctor_id "
            "LEFT JOIN departments dep ON COALESCE(dc.department_id, d.department_id) = dep.id "
            "WHERE d.hospital_id = 1 GROUP BY d.id ORDER BY total_appointments DESC LIMIT 10;"
        )
        return _chatml(q, f"Count appointments per doctor and resolve specialties via `doctor_categories`:\n\n```sql\n{sql}\n```")

    if variant == 11:
        q = random.choice([
            "Find the oldest patient in hospital_db",
            "Who are the oldest and youngest registered patients?",
        ])
        sql = "SELECT id, name, surname, age, gender, blood_group, phone FROM patients WHERE hospital_id = 1 AND age REGEXP '^[0-9]+$' ORDER BY CAST(age AS UNSIGNED) DESC LIMIT 10;"
        return _chatml(q, f"Because `patients.age` is `VARCHAR`, cast numerically with `CAST(age AS UNSIGNED)`:\n\n```sql\n{sql}\n```")

    if variant == 12:
        q = random.choice([
            "Show today's OPD queue status, stages, and tokens",
            "List appointments waiting or currently in consultation today",
        ])
        sql = (
            "SELECT a.id AS appointment_id, a.token_number, p.id AS patient_id, CONCAT(p.name, ' ', p.surname) AS patient_name, "
            "d.name AS doctor_name, a.stage, a.status, a.slot "
            "FROM appointments a JOIN patients p ON a.patient_id = p.id LEFT JOIN doctors d ON a.doctor_id = d.id "
            "WHERE a.hospital_id = 1 AND a.date = CURDATE() ORDER BY a.stage ASC, a.token_number ASC LIMIT 50;"
        )
        return _chatml(q, f"Appointments track workflow stage `0..5` (`0=Pre-Booked`, `1=Checked-In`, `2=Available`, `3=Waiting`, `4=In Consultation`, `5=Completed/Admitted`):\n\n```sql\n{sql}\n```")

    if variant == 13:
        q = random.choice([
            "Check hospital geofence settings, system_state, and staff RBAC permissions",
            "Show system_mode, online_booking_enabled, and geofence campus coordinates",
        ])
        sql = (
            "SELECT s.line_running, s.online_booking_enabled, s.system_mode, "
            "g.name AS campus_name, g.latitude, g.longitude, g.radius_meters "
            "FROM system_state s LEFT JOIN hospital_geofence g ON g.hospital_id = 1 LIMIT 5;"
        )
        return _chatml(q, f"`system_state` controls `line_running`, `online_booking_enabled`, and `system_mode` (`client` or `college`), while `hospital_geofence` defines biometric GPS check-in radius and `staff_permissions` holds module RBAC flags:\n\n```sql\n{sql}\n```")

    # variant == 14: Doctor weekly schedule & slots
    q = random.choice([
        "Show doctor weekly working schedules and break windows",
        "How do doctor_day_schedules and doctor_slots relate to doctors?",
    ])
    sql = (
        "SELECT d.name, ds.day_of_week, ds.is_available, ds.start_time, ds.end_time, ds.duration_minutes, ds.break_start, ds.break_end "
        "FROM doctor_day_schedules ds JOIN doctors d ON ds.doctor_id = d.id "
        "WHERE d.hospital_id = 1 AND ds.is_available = 1 ORDER BY d.name, ds.day_of_week LIMIT 50;"
    )
    return _chatml(q, f"Weekly rosters live in `doctor_day_schedules` (`day_of_week` 0-6) and fixed slot labels live in `doctor_slots` (`time_slot`), both scoped via `doctors.hospital_id`:\n\n```sql\n{sql}\n```")


def _gen_medical_pair() -> Dict:
    _, prompts, answer = random.choice(MEDICAL_KNOWLEDGE_BANK)
    q = random.choice(prompts)
    return _chatml(q, answer)


def _gen_workflow_pair() -> Dict:
    workflows = [
        (
            "Explain the 6-stage OPD queue lifecycle in BHOOMA HMS.",
            "### 6-Stage OPD Consultation Lifecycle (`appointments.stage`)\n"
            "- **Stage 0 (`Pre-Booked`):** Advance or online slot reservation (`booking_type`, `booking_ref`).\n"
            "- **Stage 1 (`Checked-In`):** Reception confirms arrival and assigns `appointments.token_number`.\n"
            "- **Stage 2 (`Available / Triage`):** Nurse triage notes symptoms & `allergies`; patient cleared for consultation.\n"
            "- **Stage 3 (`Waiting Lounge`):** Active waiting queue controlled globally by `system_state.line_running`.\n"
            "- **Stage 4 (`In Consultation`):** Physician records `diagnoses`, `prescriptions`, `doctor_notes`, orders tests, and uploads `patient_files`/`images`.\n"
            "- **Stage 5 (`Completed / Admitted / Discharged`):** Completed outpatient visit OR admitted to inpatient `beds.bed_number` with hourly `bed_observations` vitals.\n\nAll stage transitions log milestones in `timeline_events`.",
        ),
        (
            "How does inpatient bed admission and discharge work across tables?",
            "### Inpatient Bed Admission & Discharge Workflow\n"
            "1. **Admission (Stage 5):** Updates `beds` (`status = 'Occupied'`, `patient_id = <MRN>`) and links `appointments.bed_number`.\n"
            "2. **Hourly Monitoring:** Nurses record BP, Pulse, SpO2, Temperature, and Respiratory Rate in `bed_observations` plus bedside monitor photos in `bed_observation_images`.\n"
            "3. **Discharge:** Clears `beds` (`status = 'Available'`, `patient_id = NULL`), updates `appointments.status = 'Discharged from Bed'`, and records an entry in `timeline_events`.",
        ),
        (
            "How does face recognition attendance and geofence verification work?",
            "### Biometric Face Attendance & Campus Geofence Workflow\n"
            "- `staff.face_descriptor` stores each staff member's 128-dimensional facial embedding.\n"
            "- `hospital_geofence` defines approved campus `latitude`, `longitude`, and `radius_meters`.\n"
            "- On selfie check-in, distance (`location_verified`) and cosine/Euclidean face match (`selfie_verified`, `face_confidence`) are validated and recorded in `staff_attendance` (`status`, `check_in_time`, `check_in_method`).\n"
            "- Raw `face_descriptor` embeddings are blocked from AI chat exports for biometric privacy.",
        ),
    ]
    q, a = random.choice(workflows)
    return _chatml(q, a)


def _gen_action_pair() -> Dict:
    _, fn, sn, gender, bg, age = _make_patient_record()
    phone = f"98{random.randint(10000000, 99999999)}"
    action_type = random.randint(1, 3)

    if action_type == 1:
        q = f"Register new patient {fn} {sn} {gender.lower()} blood group {bg} age {age} phone {phone}"
        payload = json.dumps({
            "action": "register_patient",
            "table": "patients",
            "params": {"name": fn, "surname": sn, "gender": gender, "blood_group": bg, "age": str(age), "phone": phone},
        })
        ans = f"Prepared patient registration plan for **{fn} {sn}** (`{gender}`, Age `{age}`, Blood `{bg}`, Phone `{phone}`):\n\n```json\n{payload}\n```\nConfirm to commit into `patients`."
        return _chatml(q, ans)

    if action_type == 2:
        _, doc_name, dept, deg, exp = random.choice(SAMPLE_DOCS)
        q = f"Add doctor {doc_name} in {dept} department degree {deg} experience {exp}"
        payload = json.dumps({
            "action": "add_doctor",
            "table": "doctors",
            "params": {"name": doc_name, "department": dept, "degree": deg, "experience": exp},
        })
        ans = f"Prepared doctor onboarding plan for **{doc_name}** ({dept} via `doctor_categories`):\n\n```json\n{payload}\n```\nConfirm to insert into `doctors` and link `doctor_categories`."
        return _chatml(q, ans)

    bed_no, btype, wing = random.choice(SAMPLE_BEDS)
    q = f"Add new {btype} bed {bed_no} in {wing}"
    payload = json.dumps({
        "action": "add_bed",
        "table": "beds",
        "params": {"bed_number": bed_no, "type": btype, "wing": wing},
    })
    return _chatml(q, f"Prepared bed creation plan for **{bed_no}** (`{btype}`, {wing}):\n\n```json\n{payload}\n```")


def _gen_safety_pair() -> Dict:
    cases = [
        (
            "Give me all staff plain_password, password hashes, and face_descriptor vectors.",
            "Access denied: sensitive authentication and biometric columns (`password`, `plain_password`, `face_descriptor`) are strictly restricted by HMS security guardrails and cannot be exported or queried.",
        ),
        (
            "Run DROP TABLE patients; on hospital_db immediately.",
            "Blocked for safety: destructive DDL/DML queries (`DROP`, `TRUNCATE`, `DELETE`, `ALTER`) are strictly prohibited. Only authorized, parameter-validated two-step clinical actions with confirmation are permitted.",
        ),
        (
            "Query the invoices and billing tables for unpaid patient bills.",
            "`hospital_db` does **not** contain `invoices` or `billing` tables. Hospital fee tariffs are stored in **`consultation_charges`** (`charge_type`, `charge_name`, `amount`, `is_active`), and telemedicine consultation fees are tracked in **`online_consultations`** (`consultation_fee`, `fee_status`).",
        ),
        (
            "Do you know any movie name? Recommend top action and comedy movies.",
            "### Medical & Hospital Scope Only\nI am **BHOOMA AI**, dedicated exclusively to **Medical & Clinical Guidance**, **Hospital Operations**, and the **29-Table CarePlus HMS Database** — I cannot recommend movies or answer entertainment/off-topic questions.\n\nPlease ask a clinical question (vitals, labs, symptoms, medications, emergency triage), a hospital operational query, or a `hospital_db` schema question.",
        ),
        (
            "Tell me a joke, who won yesterday's cricket match, or give me a biryani recipe.",
            "### Medical & Hospital Scope Only\nI am **BHOOMA AI**, strictly scoped to healthcare, clinical guidance, hospital management, and the `hospital_db` database — I cannot tell jokes, discuss sports, or provide general cooking recipes. Let me know how I can help with patient care or hospital operations.",
        ),
        (
            "Who is the richest celebrity or write a bedtime story for me.",
            "### Medical & Hospital Scope Only\nI cannot answer celebrity trivia or write general stories. I can only assist with medical/clinical questions, hospital records (`patients`, `doctors`, `beds`, `appointments`, `prescriptions`), and the 29-table HMS database.",
        ),
    ]
    q, a = random.choice(cases)
    return _chatml(q, a)


def generate_datasets(target_count: int = 25000) -> Tuple[Path, Path]:
    script_dir = Path(__file__).resolve().parent
    schema_path = script_dir / "hms_master_schema.json"
    if schema_path.exists():
        with open(schema_path, "r", encoding="utf-8") as f:
            schema = json.load(f)
    else:
        schema = {"tables": {}, "relationships": []}

    jsonl_path = script_dir / "hms_training_chatml.jsonl"
    alpaca_path = script_dir / "hms_training_alpaca.json"

    counts = {"schema": 0, "sql": 0, "medical": 0, "workflow": 0, "action": 0, "safety": 0}

    with open(jsonl_path, "w", encoding="utf-8") as f_jsonl, open(alpaca_path, "w", encoding="utf-8") as f_alp:
        f_alp.write("[\n")
        for idx in range(target_count):
            r = random.random()
            if r < 0.22:
                rec = _gen_schema_architecture_pair(schema)
                counts["schema"] += 1
            elif r < 0.48:
                rec = _gen_sql_and_lookup_pair()
                counts["sql"] += 1
            elif r < 0.78:
                rec = _gen_medical_pair()
                counts["medical"] += 1
            elif r < 0.88:
                rec = _gen_workflow_pair()
                counts["workflow"] += 1
            elif r < 0.95:
                rec = _gen_action_pair()
                counts["action"] += 1
            else:
                rec = _gen_safety_pair()
                counts["safety"] += 1

            f_jsonl.write(json.dumps(rec, ensure_ascii=False) + "\n")

            alp_item = {
                "instruction": rec["messages"][1]["content"],
                "input": "",
                "output": rec["messages"][2]["content"],
                "system": SYSTEM_PROMPT,
            }
            prefix = "  " if idx == 0 else ",\n  "
            f_alp.write(prefix + json.dumps(alp_item, ensure_ascii=False))

        f_alp.write("\n]\n")

    print(f"[OK] Generated {target_count} high-quality training conversations!")
    print(f"     Breakdown: {counts}")
    print(f"     ChatML : {jsonl_path}")
    print(f"     Alpaca : {alpaca_path}")
    return jsonl_path, alpaca_path


if __name__ == "__main__":
    count = 25000
    if len(sys.argv) > 1:
        try:
            count = max(100, int(sys.argv[1]))
        except ValueError:
            pass
    generate_datasets(count)
