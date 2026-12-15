<?php
require_once __DIR__ . '/_guard.php';
require_once __DIR__ . '/../includes/hospital_config.php';
require_once __DIR__ . '/../includes/system_mode.php';

header('Content-Type: application/json');

$auth = cp_require_admin();
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if ($method === 'POST') {
    cp_verify_csrf();
}

$hospitalId = $auth['hospital_id'];
$input = cp_json_input();
$action = $_GET['action'] ?? ($_POST['action'] ?? ($input['action'] ?? 'get_all_settings'));

if ($action === 'get_all_settings') {
    $profile = cp_load_hospital_profile($conn, $hospitalId);
    $settings = cp_get_settings_group($conn, $hospitalId, null);

    // System state
    $sysRow = [];
    if ($res = $conn->query("SELECT line_running, online_booking_enabled, system_mode, schema_version, allow_public_captcha, booking_closed_message FROM system_state WHERE id = 1 LIMIT 1")) {
        $sysRow = $res->fetch_assoc() ?: [];
    }

    // Departments master + assigned doctor counts
    $departments = [];
    $dStmt = $conn->prepare("
        SELECT d.id, d.name, d.icon, COALESCE(d.is_active, 1) AS is_active, COALESCE(d.sort_order, 0) AS sort_order,
               (SELECT COUNT(*) FROM doctor_categories dc WHERE dc.department_id = d.id) AS doctor_count
        FROM departments d
        WHERE (d.hospital_id = ? OR d.hospital_id IS NULL)
        ORDER BY COALESCE(d.sort_order, 0) ASC, d.name ASC
    ");
    if ($dStmt) {
        $dStmt->bind_param("i", $hospitalId);
        $dStmt->execute();
        $dr = $dStmt->get_result();
        while ($row = $dr->fetch_assoc()) {
            $row['is_active'] = (int)$row['is_active'];
            $row['sort_order'] = (int)$row['sort_order'];
            $row['doctor_count'] = (int)$row['doctor_count'];
            $departments[] = $row;
        }
        $dStmt->close();
    }

    // Tariffs / Charges
    $charges = [];
    $cStmt = $conn->prepare("SELECT id, charge_type, charge_name, amount, is_active FROM consultation_charges WHERE hospital_id = ? ORDER BY id ASC");
    if ($cStmt) {
        $cStmt->bind_param("i", $hospitalId);
        $cStmt->execute();
        $cr = $cStmt->get_result();
        while ($row = $cr->fetch_assoc()) $charges[] = $row;
        $cStmt->close();
    }

    // Geofence Zones
    $geofences = [];
    $gStmt = $conn->prepare("SELECT id, name, latitude, longitude, radius_meters, created_at FROM hospital_geofence WHERE hospital_id = ? ORDER BY id ASC");
    if ($gStmt) {
        $gStmt->bind_param("i", $hospitalId);
        $gStmt->execute();
        $gr = $gStmt->get_result();
        while ($row = $gr->fetch_assoc()) $geofences[] = $row;
        $gStmt->close();
    }

    // AI Config
    $aiConfig = null;
    $aStmt = $conn->prepare("SELECT enabled, provider, model_name, medical_model, ollama_url, hybrid_privacy_mode, max_tokens, temperature, context_window, rate_limit_per_minute, allowed_tables, system_prompt_override, (api_key IS NOT NULL AND api_key != '') AS api_key_set FROM ai_config WHERE hospital_id = ? LIMIT 1");
    if ($aStmt) {
        $aStmt->bind_param("i", $hospitalId);
        $aStmt->execute();
        $aiConfig = $aStmt->get_result()->fetch_assoc();
        $aStmt->close();
    }

    // Security hygiene stats
    $plainCount = 0;
    if ($pStmt = $conn->prepare("SELECT COUNT(*) AS c FROM staff WHERE hospital_id = ? AND plain_password IS NOT NULL AND plain_password != ''")) {
        $pStmt->bind_param("i", $hospitalId);
        $pStmt->execute();
        $pr = $pStmt->get_result()->fetch_assoc();
        $plainCount = (int)($pr['c'] ?? 0);
        $pStmt->close();
    }

    jsonResponse([
        'status' => 'success',
        'hospital' => $profile,
        'settings' => $settings,
        'system_state' => [
            'line_running' => (int)($sysRow['line_running'] ?? 1),
            'online_booking_enabled' => (int)($sysRow['online_booking_enabled'] ?? 1),
            'system_mode' => getSystemMode($conn),
            'schema_version' => (int)($sysRow['schema_version'] ?? 2),
            'allow_public_captcha' => (int)($sysRow['allow_public_captcha'] ?? 1),
            'booking_closed_message' => (string)($sysRow['booking_closed_message'] ?? ''),
        ],
        'departments' => $departments,
        'charges' => $charges,
        'geofences' => $geofences,
        'ai_config' => $aiConfig,
        'security_stats' => [
            'staff_with_plaintext_passwords' => $plainCount,
        ],
    ]);
}

if ($action === 'get_audit_logs') {
    $source = trim((string)($_GET['source'] ?? 'security'));
    $search = trim((string)($_GET['q'] ?? ''));
    $limit = min(200, max(10, (int)($_GET['limit'] ?? 60)));

    $rows = [];
    if ($source === 'files') {
        if ($search !== '') {
            $like = "%$search%";
            $stmt = $conn->prepare("SELECT id, patient_id AS subject, action AS event_type, staff_name AS actor, COALESCE(details, CONCAT('File #', COALESCE(file_id, ''))) AS details, ip_address, created_at FROM file_audit_log WHERE hospital_id = ? AND (patient_id LIKE ? OR staff_name LIKE ? OR action LIKE ?) ORDER BY id DESC LIMIT ?");
            $stmt->bind_param("isssi", $hospitalId, $like, $like, $like, $limit);
        } else {
            $stmt = $conn->prepare("SELECT id, patient_id AS subject, action AS event_type, staff_name AS actor, COALESCE(details, CONCAT('File #', COALESCE(file_id, ''))) AS details, ip_address, created_at FROM file_audit_log WHERE hospital_id = ? ORDER BY id DESC LIMIT ?");
            $stmt->bind_param("ii", $hospitalId, $limit);
        }
    } elseif ($source === 'ai') {
        if ($search !== '') {
            $like = "%$search%";
            $stmt = $conn->prepare("SELECT id, target_table AS subject, action_type AS event_type, user_id AS actor, sql_executed AS details, ip_address, created_at FROM ai_action_log WHERE hospital_id = ? AND (target_table LIKE ? OR user_id LIKE ? OR sql_executed LIKE ?) ORDER BY id DESC LIMIT ?");
            $stmt->bind_param("isssi", $hospitalId, $like, $like, $like, $limit);
        } else {
            $stmt = $conn->prepare("SELECT id, target_table AS subject, action_type AS event_type, user_id AS actor, sql_executed AS details, ip_address, created_at FROM ai_action_log WHERE hospital_id = ? ORDER BY id DESC LIMIT ?");
            $stmt->bind_param("ii", $hospitalId, $limit);
        }
    } else {
        if ($search !== '') {
            $like = "%$search%";
            $stmt = $conn->prepare("SELECT id, COALESCE(target_id, target_type, '') AS subject, event_type, actor_name AS actor, details, ip_address, created_at FROM security_audit_log WHERE hospital_id = ? AND (event_type LIKE ? OR actor_name LIKE ? OR details LIKE ? OR target_id LIKE ?) ORDER BY id DESC LIMIT ?");
            $stmt->bind_param("issssi", $hospitalId, $like, $like, $like, $like, $limit);
        } else {
            $stmt = $conn->prepare("SELECT id, COALESCE(target_id, target_type, '') AS subject, event_type, actor_name AS actor, details, ip_address, created_at FROM security_audit_log WHERE hospital_id = ? ORDER BY id DESC LIMIT ?");
            $stmt->bind_param("ii", $hospitalId, $limit);
        }
    }

    if (!empty($stmt)) {
        $stmt->execute();
        $res = $stmt->get_result();
        while ($r = $res->fetch_assoc()) $rows[] = $r;
        $stmt->close();
    }

    jsonResponse(['status' => 'success', 'source' => $source, 'logs' => $rows]);
}

if ($method !== 'POST') {
    http_response_code(405);
    jsonResponse(['status' => 'error', 'message' => 'POST required for settings updates.']);
}

if ($action === 'save_hospital_profile') {
    $name = trim((string)($input['name'] ?? ''));
    $city = trim((string)($input['city'] ?? ''));
    $address = trim((string)($input['address'] ?? ''));
    $email = trim((string)($input['email'] ?? ''));
    $phone = trim((string)($input['phone'] ?? ''));
    $opdHours = trim((string)($input['opd_hours'] ?? ''));
    $emergHours = trim((string)($input['emergency_hours'] ?? ''));
    $tagline = trim((string)($input['tagline'] ?? ''));
    $regNo = trim((string)($input['registration_no'] ?? ''));
    $gstNo = trim((string)($input['gst_no'] ?? ''));
    $confirmed = !empty($input['profile_confirmed']) ? 1 : 0;

    if ($name === '') {
        jsonResponse(['status' => 'error', 'message' => 'Hospital official name cannot be empty.']);
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonResponse(['status' => 'error', 'message' => 'Invalid hospital contact email format.']);
    }

    $stmt = $conn->prepare("UPDATE hospitals SET name = ?, city = ?, address = ?, email = ?, phone = ?, opd_hours = ?, emergency_hours = ?, tagline = ?, registration_no = ?, gst_no = ?, profile_confirmed = ? WHERE id = ?");
    $stmt->bind_param("ssssssssssii", $name, $city, $address, $email, $phone, $opdHours, $emergHours, $tagline, $regNo, $gstNo, $confirmed, $hospitalId);
    if ($stmt->execute()) {
        $stmt->close();
        $_SESSION['hospital_name'] = $name;
        cp_audit_log($conn, 'hospital_profile_updated', 'hospital', (string)$hospitalId, "Updated hospital metadata & profile for '$name'", $hospitalId);
        jsonResponse(['status' => 'success', 'message' => 'Hospital profile and branding saved.', 'hospital' => cp_load_hospital_profile($conn, $hospitalId)]);
    }
    jsonResponse(['status' => 'error', 'message' => 'Failed to save hospital profile.']);
}

if ($action === 'upload_logo') {
    if (empty($_FILES['logo']) || $_FILES['logo']['error'] !== UPLOAD_ERR_OK) {
        jsonResponse(['status' => 'error', 'message' => 'Please choose a valid logo file.']);
    }
    if ($_FILES['logo']['size'] > 3 * 1024 * 1024) {
        jsonResponse(['status' => 'error', 'message' => 'Logo size must be under 3 MB.']);
    }
    $mime = @mime_content_type($_FILES['logo']['tmp_name']) ?: ($_FILES['logo']['type'] ?? '');
    if (!in_array($mime, ['image/png', 'image/jpeg', 'image/jpg', 'image/webp'], true)) {
        jsonResponse(['status' => 'error', 'message' => 'Only PNG, JPG, and WebP logos are supported.']);
    }
    $bin = file_get_contents($_FILES['logo']['tmp_name']);
    $ext = $mime === 'image/png' ? 'png' : ($mime === 'image/webp' ? 'webp' : 'jpg');

    $dir = __DIR__ . '/../uploads/hospital_logos';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $relPath = "uploads/hospital_logos/hosp_{$hospitalId}.{$ext}";
    @file_put_contents(__DIR__ . '/../' . $relPath, $bin);

    $stmt = $conn->prepare("UPDATE hospitals SET logo_path = ?, logo_data = ?, logo_mime = ? WHERE id = ?");
    $null = null;
    $stmt->bind_param("sbsi", $relPath, $null, $mime, $hospitalId);
    $stmt->send_long_data(1, $bin);
    $stmt->execute();
    $stmt->close();

    cp_audit_log($conn, 'hospital_logo_updated', 'hospital', (string)$hospitalId, 'Uploaded custom hospital logo', $hospitalId);
    jsonResponse(['status' => 'success', 'message' => 'Hospital logo uploaded successfully.', 'logo_url' => 'api/file.php?hospital_logo=' . $hospitalId . '&v=' . time()]);
}

if ($action === 'remove_logo') {
    $stmt = $conn->prepare("UPDATE hospitals SET logo_path = NULL, logo_data = NULL, logo_mime = NULL WHERE id = ?");
    $stmt->bind_param("i", $hospitalId);
    $stmt->execute();
    $stmt->close();
    cp_audit_log($conn, 'hospital_logo_removed', 'hospital', (string)$hospitalId, 'Restored default hospital logo', $hospitalId);
    jsonResponse(['status' => 'success', 'message' => 'Custom logo removed; default branding active.', 'logo_url' => 'images/Logo.png']);
}

if ($action === 'save_department') {
    $deptId = trim((string)($input['id'] ?? ''));
    $name = trim((string)($input['name'] ?? ''));
    $icon = trim((string)($input['icon'] ?? 'fa-stethoscope')) ?: 'fa-stethoscope';
    $isActive = isset($input['is_active']) ? (!empty($input['is_active']) ? 1 : 0) : 1;
    $sortOrder = (int)($input['sort_order'] ?? 0);

    if ($name === '') {
        jsonResponse(['status' => 'error', 'message' => 'Department name is required.']);
    }

    if ($deptId === '') {
        $slug = strtolower(trim((string)preg_replace('/[^a-zA-Z0-9]+/', '-', $name), '-'));
        if ($slug === '') $slug = 'dept-' . time();
        // Ensure uniqueness
        $chk = $conn->prepare("SELECT id FROM departments WHERE id = ? LIMIT 1");
        $chk->bind_param("s", $slug);
        $chk->execute();
        if ($chk->get_result()->fetch_assoc()) {
            $slug .= '-' . mt_rand(10, 99);
        }
        $chk->close();

        $stmt = $conn->prepare("INSERT INTO departments (id, name, icon, hospital_id, is_active, sort_order) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssiii", $slug, $name, $icon, $hospitalId, $isActive, $sortOrder);
        $stmt->execute();
        $stmt->close();
        cp_audit_log($conn, 'department_added', 'departments', $slug, "Added department '$name'", $hospitalId);
        jsonResponse(['status' => 'success', 'message' => "Department '$name' added.", 'id' => $slug]);
    } else {
        $stmt = $conn->prepare("UPDATE departments SET name = ?, icon = ?, is_active = ?, sort_order = ? WHERE id = ? AND (hospital_id = ? OR hospital_id IS NULL)");
        $stmt->bind_param("ssiisi", $name, $icon, $isActive, $sortOrder, $deptId, $hospitalId);
        $stmt->execute();
        $stmt->close();
        cp_audit_log($conn, 'department_updated', 'departments', $deptId, "Updated department '$name' (active=$isActive)", $hospitalId);
        jsonResponse(['status' => 'success', 'message' => "Department '$name' updated."]);
    }
}

if ($action === 'delete_department') {
    $deptId = trim((string)($input['id'] ?? ''));
    if ($deptId === '') {
        jsonResponse(['status' => 'error', 'message' => 'Department ID is required.']);
    }
    $chk = $conn->prepare("SELECT COUNT(*) AS c FROM doctor_categories WHERE department_id = ?");
    $chk->bind_param("s", $deptId);
    $chk->execute();
    $cnt = (int)($chk->get_result()->fetch_assoc()['c'] ?? 0);
    $chk->close();
    if ($cnt > 0) {
        jsonResponse(['status' => 'error', 'message' => "Cannot delete: {$cnt} doctor(s) are currently assigned to this department. Deactivate it instead."]);
    }

    $stmt = $conn->prepare("DELETE FROM departments WHERE id = ? AND (hospital_id = ? OR hospital_id IS NULL)");
    $stmt->bind_param("si", $deptId, $hospitalId);
    $stmt->execute();
    $stmt->close();
    cp_audit_log($conn, 'department_deleted', 'departments', $deptId, "Deleted department '$deptId'", $hospitalId);
    jsonResponse(['status' => 'success', 'message' => 'Department deleted.']);
}

if ($action === 'save_group_settings') {
    $group = trim((string)($input['group'] ?? 'general'));
    $values = isset($input['settings']) && is_array($input['settings']) ? $input['settings'] : [];

    foreach ($values as $k => $v) {
        if (!preg_match('/^[a-z0-9_]{2,80}$/', (string)$k)) continue;
        cp_set_setting($conn, $hospitalId, (string)$k, (string)$v, $group);
    }

    // Keep system_state synced for global booking & CAPTCHA toggles
    if ($group === 'appointments') {
        if (array_key_exists('online_booking_enabled', $values)) {
            $vBool = !empty($values['online_booking_enabled']) && $values['online_booking_enabled'] !== '0' ? 1 : 0;
            $st = $conn->prepare("UPDATE system_state SET online_booking_enabled = ? WHERE id = 1");
            $st->bind_param("i", $vBool);
            $st->execute();
            $st->close();
        }
        if (array_key_exists('line_running', $values)) {
            $vBool = !empty($values['line_running']) && $values['line_running'] !== '0' ? 1 : 0;
            $st = $conn->prepare("UPDATE system_state SET line_running = ? WHERE id = 1");
            $st->bind_param("i", $vBool);
            $st->execute();
            $st->close();
        }
        if (array_key_exists('allow_public_captcha', $values)) {
            $vBool = !empty($values['allow_public_captcha']) && $values['allow_public_captcha'] !== '0' ? 1 : 0;
            $st = $conn->prepare("UPDATE system_state SET allow_public_captcha = ? WHERE id = 1");
            $st->bind_param("i", $vBool);
            $st->execute();
            $st->close();
        }
        if (array_key_exists('booking_closed_message', $values)) {
            $msg = trim((string)$values['booking_closed_message']);
            $st = $conn->prepare("UPDATE system_state SET booking_closed_message = ? WHERE id = 1");
            $st->bind_param("s", $msg);
            $st->execute();
            $st->close();
        }
    }

    cp_audit_log($conn, 'settings_group_updated', 'hospital_settings', $group, "Saved settings group '$group'", $hospitalId);
    jsonResponse(['status' => 'success', 'message' => ucfirst($group) . ' settings saved cleanly.']);
}

if ($action === 'save_geofence') {
    $id = (int)($input['id'] ?? 0);
    $name = trim((string)($input['name'] ?? 'Main Building'));
    $lat = (float)($input['latitude'] ?? 0);
    $lng = (float)($input['longitude'] ?? 0);
    $radius = max(10, min(5000, (int)($input['radius_meters'] ?? 150)));

    if ($name === '' || ($lat == 0.0 && $lng == 0.0)) {
        jsonResponse(['status' => 'error', 'message' => 'Zone name and valid GPS coordinates are required.']);
    }

    if ($id > 0) {
        $stmt = $conn->prepare("UPDATE hospital_geofence SET name = ?, latitude = ?, longitude = ?, radius_meters = ? WHERE id = ? AND hospital_id = ?");
        $stmt->bind_param("sddiii", $name, $lat, $lng, $radius, $id, $hospitalId);
        $stmt->execute();
        $stmt->close();
    } else {
        $stmt = $conn->prepare("INSERT INTO hospital_geofence (hospital_id, latitude, longitude, radius_meters, name) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iddis", $hospitalId, $lat, $lng, $radius, $name);
        $stmt->execute();
        $id = $stmt->insert_id;
        $stmt->close();
    }
    cp_audit_log($conn, 'geofence_saved', 'hospital_geofence', (string)$id, "Saved zone '$name' ({$radius}m)", $hospitalId);
    jsonResponse(['status' => 'success', 'message' => "Geofence zone '$name' saved.", 'id' => $id]);
}

if ($action === 'delete_geofence') {
    $id = (int)($input['id'] ?? 0);
    if (!$id) jsonResponse(['status' => 'error', 'message' => 'Geofence ID required.']);
    $stmt = $conn->prepare("DELETE FROM hospital_geofence WHERE id = ? AND hospital_id = ?");
    $stmt->bind_param("ii", $id, $hospitalId);
    $stmt->execute();
    $stmt->close();
    cp_audit_log($conn, 'geofence_deleted', 'hospital_geofence', (string)$id, "Deleted geofence #$id", $hospitalId);
    jsonResponse(['status' => 'success', 'message' => 'Geofence zone removed.']);
}

if ($action === 'change_college_pin') {
    $currentPin = trim((string)($input['current_pin'] ?? ''));
    $newPin = trim((string)($input['new_pin'] ?? ''));
    if (strlen($newPin) < 4) {
        jsonResponse(['status' => 'error', 'message' => 'New College Mode PIN must be at least 4 characters.']);
    }

    $res = $conn->query("SELECT college_pin_hash FROM system_state WHERE id = 1 LIMIT 1");
    $row = $res ? $res->fetch_assoc() : null;
    $hash = (string)($row['college_pin_hash'] ?? '');
    $verified = ($hash !== '') ? password_verify($currentPin, $hash) : hash_equals('9009', $currentPin);
    if (!$verified) {
        cp_audit_log($conn, 'college_pin_change_failed', 'system_state', '1', 'Incorrect current College Mode PIN', $hospitalId);
        jsonResponse(['status' => 'error', 'message' => 'Current College Mode PIN is incorrect.']);
    }

    $newHash = password_hash($newPin, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("UPDATE system_state SET college_pin_hash = ? WHERE id = 1");
    $stmt->bind_param("s", $newHash);
    $stmt->execute();
    $stmt->close();

    cp_audit_log($conn, 'college_pin_changed', 'system_state', '1', 'Updated College Mode security PIN hash', $hospitalId);
    jsonResponse(['status' => 'success', 'message' => 'College Mode security PIN updated securely.']);
}

if ($action === 'purge_plaintext_passwords') {
    $stmt = $conn->prepare("UPDATE staff SET plain_password = NULL WHERE hospital_id = ?");
    $stmt->bind_param("i", $hospitalId);
    $stmt->execute();
    $affected = $stmt->affected_rows;
    $stmt->close();
    cp_audit_log($conn, 'plaintext_passwords_purged', 'staff', 'all', "Cleared plaintext passwords for $affected staff rows", $hospitalId);
    jsonResponse(['status' => 'success', 'message' => "Purged legacy plaintext passwords across {$affected} staff record(s)."]);
}

if ($action === 'force_logout_all_staff') {
    $stmt = $conn->prepare("UPDATE staff SET session_version = session_version + 1 WHERE hospital_id = ?");
    $stmt->bind_param("i", $hospitalId);
    $stmt->execute();
    $affected = $stmt->affected_rows;
    $stmt->close();
    cp_audit_log($conn, 'all_staff_sessions_revoked', 'staff', 'all', "Forced re-login for $affected staff members", $hospitalId);
    jsonResponse(['status' => 'success', 'message' => "Signed out all {$affected} staff browser sessions."]);
}

jsonResponse(['status' => 'error', 'message' => 'Invalid settings action.']);
