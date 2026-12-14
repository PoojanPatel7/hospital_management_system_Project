#!/usr/bin/env python3
"""
extract_hospital_db_schema.py
Introspects all 29 tables and relationships from live MySQL `hospital_db`
(with complete canonical 29-table + 49-relationship fallback) and saves
`hms_master_schema.json` cleanly in the script directory.
"""

import json
import os
from typing import Dict, List, Any

CANONICAL_RELATIONSHIPS: List[Dict[str, str]] = [
    {"from": "patients.hospital_id", "to": "hospitals.id", "type": "MANY_TO_ONE", "description": "Multi-tenant isolation of patient records per hospital"},
    {"from": "departments.hospital_id", "to": "hospitals.id", "type": "MANY_TO_ONE", "description": "Hospital clinical departments"},
    {"from": "doctors.hospital_id", "to": "hospitals.id", "type": "MANY_TO_ONE", "description": "Hospital physician directory"},
    {"from": "doctors.department_id", "to": "departments.id", "type": "MANY_TO_ONE", "description": "Nullable legacy department FK; primary specialty mapping uses doctor_categories"},
    {"from": "doctor_categories.doctor_id", "to": "doctors.id", "type": "MANY_TO_MANY", "description": "Junction linking doctors to specialties/departments"},
    {"from": "doctor_categories.department_id", "to": "departments.id", "type": "MANY_TO_MANY", "description": "Junction linking departments to assigned doctors"},
    {"from": "doctor_day_schedules.doctor_id", "to": "doctors.id", "type": "MANY_TO_ONE", "description": "Weekly day-wise working hours, breaks, and custom slots"},
    {"from": "doctor_slots.doctor_id", "to": "doctors.id", "type": "MANY_TO_ONE", "description": "Configured consultation time slots for a doctor"},
    {"from": "beds.hospital_id", "to": "hospitals.id", "type": "MANY_TO_ONE", "description": "Hospital bed inventory (ICU/OPD/Ward)"},
    {"from": "beds.patient_id", "to": "patients.id", "type": "ONE_TO_ONE", "description": "Currently admitted inpatient occupying the bed (NULL when Available)"},
    {"from": "appointments.hospital_id", "to": "hospitals.id", "type": "MANY_TO_ONE", "description": "Hospital isolation for appointments"},
    {"from": "appointments.patient_id", "to": "patients.id", "type": "MANY_TO_ONE", "description": "Patient booked or checked into the appointment"},
    {"from": "appointments.doctor_id", "to": "doctors.id", "type": "MANY_TO_ONE", "description": "Consulting doctor assigned to the appointment"},
    {"from": "appointments.bed_number", "to": "beds.bed_number", "type": "MANY_TO_ONE", "description": "Assigned inpatient bed when admitted at Stage 5"},
    {"from": "diagnoses.appointment_id", "to": "appointments.id", "type": "MANY_TO_ONE", "description": "Clinical diagnosis recorded during consultation"},
    {"from": "prescriptions.appointment_id", "to": "appointments.id", "type": "MANY_TO_ONE", "description": "Prescribed medicines, dosage, frequency, and duration"},
    {"from": "timeline_events.appointment_id", "to": "appointments.id", "type": "MANY_TO_ONE", "description": "Chronological audit event for an appointment"},
    {"from": "timeline_events.patient_id", "to": "patients.id", "type": "MANY_TO_ONE", "description": "Chronological patient journey milestone"},
    {"from": "patient_files.patient_id", "to": "patients.id", "type": "MANY_TO_ONE", "description": "Medical reports, lab PDFs, and scans belonging to patient"},
    {"from": "patient_files.appointment_id", "to": "appointments.id", "type": "MANY_TO_ONE", "description": "Visit/consultation during which file was uploaded"},
    {"from": "patient_files.uploaded_by_id", "to": "staff.id", "type": "MANY_TO_ONE", "description": "Staff user who uploaded the patient file"},
    {"from": "images.patient_id", "to": "patients.id", "type": "MANY_TO_ONE", "description": "Prescription/clinical image linked to patient"},
    {"from": "images.appointment_id", "to": "appointments.id", "type": "MANY_TO_ONE", "description": "Appointment linked to uploaded clinical image"},
    {"from": "images.patient_file_id", "to": "patient_files.id", "type": "MANY_TO_ONE", "description": "Linked binary file vault record in patient_files"},
    {"from": "images.uploaded_by_id", "to": "staff.id", "type": "MANY_TO_ONE", "description": "Staff user who uploaded the clinical image"},
    {"from": "bed_observations.hospital_id", "to": "hospitals.id", "type": "MANY_TO_ONE", "description": "Hospital isolation for nursing vitals"},
    {"from": "bed_observations.bed_number", "to": "beds.bed_number", "type": "MANY_TO_ONE", "description": "Bed where hourly vital signs were recorded"},
    {"from": "bed_observations.patient_id", "to": "patients.id", "type": "MANY_TO_ONE", "description": "Inpatient whose BP, Pulse, SpO2, Temp, Resp were recorded"},
    {"from": "bed_observations.appointment_id", "to": "appointments.id", "type": "MANY_TO_ONE", "description": "Admission appointment associated with observation"},
    {"from": "bed_observations.recorded_by_id", "to": "staff.id", "type": "MANY_TO_ONE", "description": "Nurse or doctor who logged the vital observation"},
    {"from": "bed_observation_images.observation_id", "to": "bed_observations.id", "type": "MANY_TO_ONE", "description": "Monitor/ECG photo attached to a specific vital observation"},
    {"from": "bed_observation_images.patient_id", "to": "patients.id", "type": "MANY_TO_ONE", "description": "Patient shown on bedside monitor image"},
    {"from": "bed_observation_images.patient_file_id", "to": "patient_files.id", "type": "MANY_TO_ONE", "description": "Synced file record in patient_files vault"},
    {"from": "online_consultations.hospital_id", "to": "hospitals.id", "type": "MANY_TO_ONE", "description": "Hospital isolation for telemedicine sessions"},
    {"from": "online_consultations.patient_id", "to": "patients.id", "type": "MANY_TO_ONE", "description": "Remote patient in telemedicine session"},
    {"from": "online_consultations.doctor_id", "to": "doctors.id / staff.staff_code", "type": "MANY_TO_ONE", "description": "Consulting doctor/RMO conducting virtual consultation"},
    {"from": "online_consultations.appointment_id", "to": "appointments.id", "type": "MANY_TO_ONE", "description": "Optional linked OPD appointment"},
    {"from": "consultation_charges.hospital_id", "to": "hospitals.id", "type": "MANY_TO_ONE", "description": "Hospital OPD, specialist, and telemedicine fee catalog"},
    {"from": "file_audit_log.hospital_id", "to": "hospitals.id", "type": "MANY_TO_ONE", "description": "Hospital HIPAA file access audit trail"},
    {"from": "file_audit_log.patient_id", "to": "patients.id", "type": "MANY_TO_ONE", "description": "Patient whose medical file was accessed"},
    {"from": "file_audit_log.file_id", "to": "patient_files.id", "type": "MANY_TO_ONE", "description": "Medical file viewed/uploaded/downloaded/deleted"},
    {"from": "file_audit_log.staff_id", "to": "staff.id", "type": "MANY_TO_ONE", "description": "Staff member who performed the file action"},
    {"from": "staff.hospital_id", "to": "hospitals.id", "type": "MANY_TO_ONE", "description": "Hospital workforce directory"},
    {"from": "staff_attendance.hospital_id", "to": "hospitals.id", "type": "MANY_TO_ONE", "description": "Hospital daily attendance tracking"},
    {"from": "staff_attendance.staff_id", "to": "staff.id", "type": "MANY_TO_ONE", "description": "Staff member linked to attendance & face/GPS check-in"},
    {"from": "staff_permissions.staff_id", "to": "staff.id", "type": "MANY_TO_ONE", "description": "Granular module RBAC permissions per staff member"},
    {"from": "hospital_geofence.hospital_id", "to": "hospitals.id", "type": "MANY_TO_ONE", "description": "GPS campus geofence coordinates and radius"},
    {"from": "ai_conversations.hospital_id", "to": "hospitals.id", "type": "MANY_TO_ONE", "description": "AI chat session isolated by hospital"},
    {"from": "ai_chat_messages.conversation_id", "to": "ai_conversations.id", "type": "MANY_TO_ONE", "description": "Individual user/assistant messages and executed SQL"},
    {"from": "ai_pending_actions.conversation_id", "to": "ai_conversations.id", "type": "MANY_TO_ONE", "description": "Two-step confirmed database write action"},
    {"from": "ai_action_log.hospital_id", "to": "hospitals.id", "type": "MANY_TO_ONE", "description": "Immutable audit log of AI-executed mutations"},
    {"from": "ai_config.hospital_id", "to": "hospitals.id", "type": "ONE_TO_ONE", "description": "Per-hospital AI model and rate-limit configuration"},
]


def _col(field: str, col_type: str, key: str = "", null: str = "YES") -> Dict[str, Any]:
    return {"Field": field, "Type": col_type, "Null": null, "Key": key, "Default": None, "Extra": ""}


FALLBACK_TABLES_META: Dict[str, List[Dict[str, Any]]] = {
    "hospitals": [
        _col("id", "int(11)", "PRI", "NO"), _col("name", "varchar(150)", "", "NO"),
        _col("username", "varchar(100)", "UNI", "NO"), _col("password", "varchar(255)", "", "NO"),
        _col("created_at", "timestamp", "", "NO"),
    ],
    "patients": [
        _col("id", "varchar(50)", "PRI", "NO"), _col("name", "varchar(100)", "", "NO"),
        _col("surname", "varchar(100)", "", "NO"), _col("father_name", "varchar(100)", "", "NO"),
        _col("phone", "varchar(50)"), _col("demographics", "varchar(100)"),
        _col("created_at", "timestamp", "", "NO"), _col("gender", "varchar(20)"),
        _col("blood_group", "varchar(10)"), _col("age", "varchar(20)"),
        _col("emergency_contact_name", "varchar(255)"), _col("emergency_contact_phone", "varchar(50)"),
        _col("hospital_id", "int(11)", "MUL"), _col("qr_token", "varchar(64)", "UNI"),
        _col("qr_generated_at", "timestamp"),
    ],
    "departments": [
        _col("id", "varchar(50)", "PRI", "NO"), _col("name", "varchar(100)", "", "NO"),
        _col("icon", "varchar(100)"), _col("hospital_id", "int(11)", "MUL"),
    ],
    "doctors": [
        _col("id", "varchar(50)", "PRI", "NO"), _col("name", "varchar(100)", "", "NO"),
        _col("department_id", "varchar(50)", "MUL"), _col("experience", "varchar(50)"),
        _col("degree", "varchar(100)"), _col("phone", "varchar(50)"),
        _col("hospital_id", "int(11)", "MUL"),
    ],
    "doctor_categories": [
        _col("doctor_id", "varchar(50)", "PRI", "NO"),
        _col("department_id", "varchar(50)", "PRI", "NO"),
    ],
    "doctor_day_schedules": [
        _col("id", "int(11)", "PRI", "NO"), _col("doctor_id", "varchar(50)", "MUL", "NO"),
        _col("day_of_week", "tinyint(4)", "", "NO"), _col("is_available", "tinyint(1)"),
        _col("start_time", "time"), _col("end_time", "time"),
        _col("duration_minutes", "int(11)"), _col("break_start", "time"),
        _col("break_end", "time"), _col("custom_slots", "longtext"),
        _col("created_at", "timestamp", "", "NO"), _col("updated_at", "timestamp", "", "NO"),
    ],
    "doctor_slots": [
        _col("id", "int(11)", "PRI", "NO"), _col("doctor_id", "varchar(50)", "MUL", "NO"),
        _col("time_slot", "varchar(50)", "", "NO"),
    ],
    "beds": [
        _col("id", "varchar(50)", "PRI", "NO"), _col("bed_number", "varchar(50)", "UNI", "NO"),
        _col("type", "varchar(50)"), _col("wing", "varchar(50)"),
        _col("status", "varchar(20)"), _col("patient_id", "varchar(50)", "MUL"),
        _col("hospital_id", "int(11)", "MUL"),
    ],
    "appointments": [
        _col("id", "int(11)", "PRI", "NO"), _col("patient_id", "varchar(50)", "MUL", "NO"),
        _col("doctor_id", "varchar(50)", "MUL"), _col("type", "varchar(50)"),
        _col("date", "date", "", "NO"), _col("slot", "varchar(50)"),
        _col("symptoms", "text"), _col("allergies", "text"),
        _col("status", "varchar(50)"), _col("stage", "int(11)"),
        _col("bed_number", "varchar(50)", "MUL"), _col("doctor_notes", "text"),
        _col("created_at", "timestamp", "", "NO"), _col("hospital_id", "int(11)", "MUL"),
        _col("booking_type", "varchar(50)"), _col("booking_ref", "varchar(100)"),
        _col("token_number", "int(11)"), _col("token_assigned_at", "timestamp"),
        _col("token_assigned_by", "varchar(100)"),
    ],
    "diagnoses": [
        _col("id", "int(11)", "PRI", "NO"),
        _col("appointment_id", "int(11)", "MUL", "NO"),
        _col("description", "text", "", "NO"),
    ],
    "prescriptions": [
        _col("id", "int(11)", "PRI", "NO"),
        _col("appointment_id", "int(11)", "MUL", "NO"),
        _col("medicine_name", "varchar(255)", "", "NO"),
        _col("dosage", "varchar(100)"), _col("frequency", "varchar(100)"),
        _col("duration", "varchar(100)"), _col("instructions", "text"),
    ],
    "timeline_events": [
        _col("id", "int(11)", "PRI", "NO"),
        _col("appointment_id", "int(11)", "MUL", "NO"),
        _col("patient_id", "varchar(50)", "MUL", "NO"),
        _col("event_time", "varchar(50)"),
        _col("event_description", "text", "", "NO"),
        _col("created_at", "timestamp", "", "NO"),
    ],
    "patient_files": [
        _col("id", "int(11)", "PRI", "NO"), _col("patient_id", "varchar(50)", "MUL", "NO"),
        _col("appointment_id", "int(11)", "MUL"), _col("title", "varchar(255)", "", "NO"),
        _col("file_path", "varchar(255)"), _col("record_date", "date"),
        _col("created_at", "timestamp", "", "NO"), _col("file_data", "longblob"),
        _col("file_name", "varchar(255)"), _col("mime_type", "varchar(100)"),
        _col("file_size", "int(11)"), _col("description", "text"),
        _col("category", "varchar(50)"), _col("highlight", "varchar(255)"),
        _col("tags", "varchar(255)"), _col("uploaded_by_id", "int(11)", "MUL"),
        _col("uploaded_by_name", "varchar(150)"), _col("thumbnail_path", "varchar(255)"),
    ],
    "images": [
        _col("id", "int(11)", "PRI", "NO"), _col("patient_id", "varchar(50)", "MUL", "NO"),
        _col("appointment_id", "int(11)", "MUL"), _col("image_name", "varchar(255)", "", "NO"),
        _col("image_path", "varchar(500)"), _col("thumbnail_path", "varchar(500)"),
        _col("image_type", "varchar(50)"), _col("type", "varchar(100)"),
        _col("file_size", "int(11)"), _col("source", "varchar(50)"),
        _col("image_data", "longblob"), _col("patient_file_id", "int(11)", "MUL"),
        _col("uploaded_by_id", "int(11)", "MUL"), _col("uploaded_by_name", "varchar(150)"),
        _col("created_at", "timestamp", "", "NO"),
    ],
    "file_audit_log": [
        _col("id", "int(11)", "PRI", "NO"), _col("hospital_id", "int(11)", "MUL", "NO"),
        _col("patient_id", "varchar(50)", "MUL", "NO"), _col("file_id", "int(11)", "MUL"),
        _col("action", "enum('upload','view','edit','delete','download')", "", "NO"),
        _col("staff_id", "int(11)", "MUL"), _col("staff_name", "varchar(150)"),
        _col("details", "text"), _col("ip_address", "varchar(45)"),
        _col("created_at", "timestamp", "", "NO"),
    ],
    "bed_observations": [
        _col("id", "int(11)", "PRI", "NO"), _col("hospital_id", "int(11)", "MUL", "NO"),
        _col("bed_number", "varchar(50)", "MUL", "NO"), _col("patient_id", "varchar(50)", "MUL", "NO"),
        _col("appointment_id", "int(11)", "MUL"), _col("observed_at", "datetime", "", "NO"),
        _col("observation_hour", "varchar(20)"), _col("vital_pulse", "varchar(30)"),
        _col("vital_bp", "varchar(30)"), _col("vital_spo2", "varchar(20)"),
        _col("vital_temp", "varchar(20)"), _col("vital_resp", "varchar(20)"),
        _col("notes", "text"), _col("recorded_by_id", "int(11)", "MUL"),
        _col("recorded_by_name", "varchar(150)"), _col("created_at", "timestamp", "", "NO"),
    ],
    "bed_observation_images": [
        _col("id", "int(11)", "PRI", "NO"), _col("observation_id", "int(11)", "MUL", "NO"),
        _col("bed_number", "varchar(50)", "MUL", "NO"), _col("patient_id", "varchar(50)", "MUL", "NO"),
        _col("appointment_id", "int(11)", "MUL"), _col("title", "varchar(255)"),
        _col("image_path", "varchar(500)", "", "NO"), _col("thumbnail_path", "varchar(500)"),
        _col("mime_type", "varchar(100)"), _col("file_size", "int(11)"),
        _col("captured_at", "datetime"), _col("patient_file_id", "int(11)", "MUL"),
        _col("created_at", "timestamp", "", "NO"),
    ],
    "online_consultations": [
        _col("id", "int(11)", "PRI", "NO"), _col("hospital_id", "int(11)", "MUL", "NO"),
        _col("patient_id", "varchar(50)", "MUL", "NO"), _col("doctor_id", "varchar(50)", "MUL", "NO"),
        _col("appointment_id", "int(11)", "MUL"),
        _col("status", "enum('initiated','in_progress','completed','cancelled')"),
        _col("diagnosis", "text"), _col("prescription_notes", "text"),
        _col("doctor_notes", "text"), _col("consultation_fee", "decimal(10,2)"),
        _col("fee_status", "enum('pending','paid','waived')"),
        _col("started_at", "timestamp", "", "NO"), _col("completed_at", "timestamp"),
    ],
    "consultation_charges": [
        _col("id", "int(11)", "PRI", "NO"), _col("hospital_id", "int(11)", "MUL", "NO"),
        _col("charge_type", "varchar(50)", "", "NO"), _col("charge_name", "varchar(150)", "", "NO"),
        _col("amount", "decimal(10,2)", "", "NO"), _col("is_active", "tinyint(1)"),
        _col("created_at", "timestamp", "", "NO"), _col("updated_at", "timestamp", "", "NO"),
    ],
    "staff": [
        _col("id", "int(11)", "PRI", "NO"), _col("hospital_id", "int(11)", "MUL", "NO"),
        _col("staff_code", "varchar(50)", "", "NO"), _col("first_name", "varchar(100)", "", "NO"),
        _col("last_name", "varchar(100)", "", "NO"), _col("email", "varchar(150)"),
        _col("phone", "varchar(30)", "", "NO"), _col("role", "varchar(100)", "", "NO"),
        _col("department", "varchar(100)"), _col("gender", "varchar(20)"),
        _col("date_of_birth", "date"), _col("joining_date", "date"),
        _col("shift", "varchar(50)"), _col("status", "varchar(30)"),
        _col("qualification", "varchar(255)"), _col("salary", "decimal(12,2)"),
        _col("blood_group", "varchar(10)"), _col("emergency_contact", "varchar(100)"),
        _col("address", "text"), _col("is_user", "tinyint(1)"),
        _col("username", "varchar(100)"), _col("password", "varchar(255)"),
        _col("plain_password", "varchar(255)"), _col("account_status", "varchar(30)"),
        _col("avatar", "varchar(255)"), _col("face_descriptor", "text"),
        _col("created_at", "timestamp", "", "NO"),
    ],
    "staff_attendance": [
        _col("id", "int(11)", "PRI", "NO"), _col("hospital_id", "int(11)", "MUL", "NO"),
        _col("staff_id", "int(11)", "MUL", "NO"), _col("date", "date", "", "NO"),
        _col("status", "enum('Present','Absent','Late','Half Day','On Leave')"),
        _col("check_in_time", "time"), _col("check_out_time", "time"),
        _col("working_hours", "decimal(5,2)"), _col("notes", "text"),
        _col("marked_by", "varchar(100)"), _col("selfie_verified", "tinyint(1)"),
        _col("location_verified", "tinyint(1)"), _col("check_in_lat", "decimal(10,7)"),
        _col("check_in_lng", "decimal(10,7)"), _col("check_in_method", "varchar(50)"),
        _col("face_confidence", "decimal(5,4)"), _col("created_at", "timestamp", "", "NO"),
        _col("updated_at", "timestamp", "", "NO"),
    ],
    "staff_permissions": [
        _col("id", "int(11)", "PRI", "NO"), _col("staff_id", "int(11)", "MUL", "NO"),
        _col("permission_key", "varchar(100)", "", "NO"), _col("permission_value", "tinyint(1)"),
        _col("granted_by", "int(11)"), _col("granted_at", "timestamp", "", "NO"),
    ],
    "hospital_geofence": [
        _col("id", "int(11)", "PRI", "NO"), _col("hospital_id", "int(11)", "MUL", "NO"),
        _col("latitude", "decimal(10,7)", "", "NO"), _col("longitude", "decimal(10,7)", "", "NO"),
        _col("radius_meters", "int(11)"), _col("name", "varchar(150)"),
        _col("created_at", "timestamp", "", "NO"),
    ],
    "system_state": [
        _col("id", "int(11)", "PRI", "NO"),
        _col("line_running", "tinyint(1)"),
        _col("online_booking_enabled", "tinyint(1)"),
        _col("system_mode", "varchar(32)"),
    ],
    "ai_conversations": [
        _col("id", "int(11)", "PRI", "NO"), _col("hospital_id", "int(11)", "MUL", "NO"),
        _col("user_type", "enum('admin','staff','doctor')"), _col("user_id", "int(11)"),
        _col("user_role", "varchar(100)"), _col("title", "varchar(255)"),
        _col("model_used", "varchar(100)"), _col("page_context", "varchar(100)"),
        _col("created_at", "timestamp", "", "NO"), _col("updated_at", "timestamp", "", "NO"),
    ],
    "ai_chat_messages": [
        _col("id", "int(11)", "PRI", "NO"), _col("conversation_id", "int(11)", "MUL", "NO"),
        _col("role", "enum('user','assistant','system')"), _col("content", "longtext", "", "NO"),
        _col("tokens_used", "int(11)"), _col("sql_executed", "text"),
        _col("response_time_ms", "int(11)"), _col("created_at", "timestamp", "", "NO"),
    ],
    "ai_pending_actions": [
        _col("id", "int(11)", "PRI", "NO"), _col("conversation_id", "int(11)", "MUL", "NO"),
        _col("message_id", "int(11)"), _col("hospital_id", "int(11)", "MUL", "NO"),
        _col("action_type", "varchar(100)", "", "NO"), _col("target_table", "varchar(100)", "", "NO"),
        _col("description", "text", "", "NO"), _col("sql_query", "text", "", "NO"),
        _col("sql_params", "longtext"), _col("validation_data", "longtext"),
        _col("status", "enum('pending','confirmed','cancelled','executed','expired')"),
        _col("confirmed_at", "timestamp"), _col("executed_at", "timestamp"),
        _col("error_message", "text"), _col("expires_at", "timestamp"),
        _col("created_at", "timestamp", "", "NO"),
    ],
    "ai_action_log": [
        _col("id", "int(11)", "PRI", "NO"), _col("hospital_id", "int(11)", "MUL", "NO"),
        _col("user_id", "int(11)"), _col("user_role", "varchar(100)"),
        _col("action_id", "int(11)"), _col("action_type", "varchar(100)", "", "NO"),
        _col("target_table", "varchar(100)", "", "NO"), _col("sql_executed", "text", "", "NO"),
        _col("rows_affected", "int(11)"), _col("success", "tinyint(1)"),
        _col("error_message", "text"), _col("ip_address", "varchar(45)"),
        _col("created_at", "timestamp", "", "NO"),
    ],
    "ai_config": [
        _col("id", "int(11)", "PRI", "NO"), _col("hospital_id", "int(11)", "UNI", "NO"),
        _col("enabled", "tinyint(1)"), _col("model_name", "varchar(100)"),
        _col("ollama_url", "varchar(255)"), _col("max_tokens", "int(11)"),
        _col("temperature", "decimal(3,2)"), _col("context_window", "int(11)"),
        _col("rate_limit_per_minute", "int(11)"), _col("allowed_tables", "text"),
        _col("system_prompt_override", "text"), _col("created_at", "timestamp", "", "NO"),
        _col("updated_at", "timestamp", "", "NO"),
    ],
}


def build_fallback_schema() -> Dict[str, Any]:
    tables: Dict[str, Any] = {}
    for t_name, details in FALLBACK_TABLES_META.items():
        tables[t_name] = {
            "columns": [d["Field"] for d in details],
            "details": details,
        }
    return {
        "tables": tables,
        "relationships": CANONICAL_RELATIONSHIPS,
        "multi_tenant_column": "hospital_id",
        "table_count": len(tables),
        "relationship_count": len(CANONICAL_RELATIONSHIPS),
    }


def try_live_mysql_introspection() -> Dict[str, Any]:
    """Tries connecting to localhost:3306 MySQL `hospital_db` via mysql-connector or pymysql."""
    conn = None
    driver = None
    try:
        import mysql.connector  # type: ignore
        conn = mysql.connector.connect(host="localhost", user="root", password="", database="hospital_db", connection_timeout=3)
        driver = "mysql.connector"
    except Exception:
        try:
            import pymysql  # type: ignore
            conn = pymysql.connect(host="localhost", user="root", password="", database="hospital_db", connect_timeout=3)
            driver = "pymysql"
        except Exception:
            conn = None

    if conn is None:
        raise RuntimeError("MySQL driver/server unavailable")

    try:
        tables: Dict[str, Any] = {}
        cur = conn.cursor()
        cur.execute("SHOW TABLES")
        t_names = [r[0] for r in cur.fetchall()]
        for t in t_names:
            cur.execute(f"SHOW COLUMNS FROM `{t}`")
            cols_raw = cur.fetchall()
            col_names: List[str] = []
            details: List[Dict[str, Any]] = []
            for r in cols_raw:
                col_names.append(r[0])
                details.append({
                    "Field": r[0],
                    "Type": str(r[1]),
                    "Null": r[2],
                    "Key": r[3],
                    "Default": str(r[4]) if r[4] is not None else None,
                    "Extra": r[5],
                })
            tables[t] = {"columns": col_names, "details": details}

        # Pull declared FK constraints from INFORMATION_SCHEMA and merge with canonical logical links
        cur.execute(
            """
            SELECT TABLE_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
            FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL
            ORDER BY TABLE_NAME, COLUMN_NAME
            """
        )
        seen = {(r["from"], r["to"]): r for r in CANONICAL_RELATIONSHIPS}
        merged_rels = list(CANONICAL_RELATIONSHIPS)
        for tbl, col, ref_tbl, ref_col in cur.fetchall():
            frm = f"{tbl}.{col}"
            to = f"{ref_tbl}.{ref_col}"
            if (frm, to) not in seen:
                rel = {
                    "from": frm,
                    "to": to,
                    "type": "MANY_TO_ONE",
                    "description": f"Foreign key constraint from {frm} to {to}",
                }
                seen[(frm, to)] = rel
                merged_rels.append(rel)

        print(f"[INFO] Live MySQL introspection ({driver}) succeeded: {len(tables)} tables, {len(merged_rels)} relationships.")
        return {
            "tables": tables,
            "relationships": merged_rels,
            "multi_tenant_column": "hospital_id",
            "table_count": len(tables),
            "relationship_count": len(merged_rels),
        }
    finally:
        conn.close()


def extract_schema() -> Dict[str, Any]:
    out_file = os.path.join(os.path.dirname(os.path.abspath(__file__)), "hms_master_schema.json")
    try:
        schema_data = try_live_mysql_introspection()
    except Exception as exc:
        print(f"[INFO] Using canonical 29-table hospital_db fallback ({exc}).")
        schema_data = build_fallback_schema()

    with open(out_file, "w", encoding="utf-8") as f:
        json.dump(schema_data, f, indent=2)
    print(f"[OK] Saved {schema_data['table_count']} tables & {schema_data['relationship_count']} relationships -> {out_file}")
    return schema_data


if __name__ == "__main__":
    extract_schema()
