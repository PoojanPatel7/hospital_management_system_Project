<?php
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/_guard.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

function cp_next_invoice_number(mysqli $conn, int $hospitalId, string $prefix): string {
    $cleanPrefix = preg_replace('/[^A-Z0-9_-]/i', '', strtoupper(trim($prefix)));
    if ($cleanPrefix === '') $cleanPrefix = 'INV';
    $year = date('Y');
    $pattern = $cleanPrefix . '-' . $year . '-%';

    $seq = 1;
    $stmt = $conn->prepare("SELECT invoice_number FROM invoices WHERE hospital_id = ? AND invoice_number LIKE ? ORDER BY id DESC LIMIT 1 FOR UPDATE");
    if ($stmt) {
        $stmt->bind_param("is", $hospitalId, $pattern);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($row && preg_match('/(\d+)$/', (string)$row['invoice_number'], $m)) {
            $seq = ((int)$m[1]) + 1;
        }
    }
    return sprintf('%s-%s-%04d', $cleanPrefix, $year, $seq);
}

function cp_fetch_invoice_detail(mysqli $conn, int $hospitalId, int $invoiceId = 0, string $invoiceNumber = ''): ?array {
    if ($invoiceId > 0) {
        $stmt = $conn->prepare("
            SELECT i.*, p.name AS patient_name, p.surname AS patient_surname, p.phone AS patient_phone, p.age AS patient_age, p.gender AS patient_gender
            FROM invoices i
            LEFT JOIN patients p ON i.patient_id = p.id
            WHERE i.id = ? AND i.hospital_id = ?
            LIMIT 1
        ");
        $stmt->bind_param("ii", $invoiceId, $hospitalId);
    } else {
        $stmt = $conn->prepare("
            SELECT i.*, p.name AS patient_name, p.surname AS patient_surname, p.phone AS patient_phone, p.age AS patient_age, p.gender AS patient_gender
            FROM invoices i
            LEFT JOIN patients p ON i.patient_id = p.id
            WHERE i.invoice_number = ? AND i.hospital_id = ?
            LIMIT 1
        ");
        $stmt->bind_param("si", $invoiceNumber, $hospitalId);
    }
    if (!$stmt) return null;
    $stmt->execute();
    $inv = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$inv) return null;

    $inv['id'] = (int)$inv['id'];
    $inv['hospital_id'] = (int)$inv['hospital_id'];
    $inv['subtotal'] = (float)$inv['subtotal'];
    $inv['discount_amount'] = (float)$inv['discount_amount'];
    $inv['tax_percent'] = (float)$inv['tax_percent'];
    $inv['tax_amount'] = (float)$inv['tax_amount'];
    $inv['total_amount'] = (float)$inv['total_amount'];
    $inv['paid_amount'] = (float)$inv['paid_amount'];
    $inv['balance_due'] = max(0.0, round($inv['total_amount'] - $inv['paid_amount'], 2));
    $inv['patient_full_name'] = trim(($inv['patient_name'] ?? '') . ' ' . ($inv['patient_surname'] ?? '')) ?: (string)$inv['patient_id'];

    $items = [];
    $itStmt = $conn->prepare("SELECT id, charge_id, description, quantity, unit_price, line_total FROM invoice_items WHERE invoice_id = ? ORDER BY id ASC");
    if ($itStmt) {
        $itStmt->bind_param("i", $inv['id']);
        $itStmt->execute();
        $res = $itStmt->get_result();
        while ($r = $res->fetch_assoc()) {
            $r['id'] = (int)$r['id'];
            $r['charge_id'] = $r['charge_id'] !== null ? (int)$r['charge_id'] : null;
            $r['quantity'] = (float)$r['quantity'];
            $r['unit_price'] = (float)$r['unit_price'];
            $r['line_total'] = (float)$r['line_total'];
            $items[] = $r;
        }
        $itStmt->close();
    }
    $inv['items'] = $items;
    return $inv;
}

function cp_load_tariffs(mysqli $conn, int $hospitalId): array {
    $tariffs = [];
    $stmt = $conn->prepare("SELECT id, charge_type, charge_name, amount FROM consultation_charges WHERE is_active = 1 AND (hospital_id = ? OR hospital_id IS NULL) ORDER BY id ASC");
    if ($stmt) {
        $stmt->bind_param("i", $hospitalId);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $row['id'] = (int)$row['id'];
            $row['amount'] = (float)$row['amount'];
            $tariffs[] = $row;
        }
        $stmt->close();
    }
    return $tariffs;
}

function cp_billing_meta(mysqli $conn, int $hospitalId): array {
    $billingSettings = cp_get_settings_group($conn, $hospitalId, 'billing');
    $hosp = [];
    $hStmt = $conn->prepare("SELECT id, name, address, phone, email, city, registration_no, gst_no, logo_path, (logo_data IS NOT NULL AND LENGTH(logo_data) > 0) AS has_logo_blob FROM hospitals WHERE id = ? LIMIT 1");
    if ($hStmt) {
        $hStmt->bind_param("i", $hospitalId);
        $hStmt->execute();
        $hosp = $hStmt->get_result()->fetch_assoc() ?: [];
        $hStmt->close();
    }
    $logoUrl = 'images/Logo.png';
    if (!empty($hosp['has_logo_blob'])) {
        $logoUrl = 'api/file.php?hospital_logo=1&hid=' . $hospitalId;
    } elseif (!empty($hosp['logo_path'])) {
        $logoUrl = (string)$hosp['logo_path'];
    }
    return [
        'invoice_prefix' => (string)($billingSettings['invoice_prefix'] ?? 'INV'),
        'currency_symbol' => (string)($billingSettings['currency_symbol'] ?? 'INR'),
        'tax_percent' => (float)($billingSettings['tax_percent'] ?? 0),
        'hospital' => [
            'id' => $hospitalId,
            'name' => (string)($hosp['name'] ?? 'Hospital'),
            'address' => (string)($hosp['address'] ?? ''),
            'phone' => (string)($hosp['phone'] ?? ''),
            'email' => (string)($hosp['email'] ?? ''),
            'registration_no' => (string)($hosp['registration_no'] ?? ''),
            'gst_no' => (string)($hosp['gst_no'] ?? ''),
            'logo_url' => $logoUrl,
        ],
    ];
}

function cp_create_invoice_tx(mysqli $conn, array $auth, array $input, string $defaultType): array {
    $hospitalId = (int)$auth['hospital_id'];
    $patientId = trim((string)($input['patient_id'] ?? ''));
    $appointmentId = trim((string)($input['appointment_id'] ?? ''));
    $bedNumber = trim((string)($input['bed_number'] ?? ''));
    $invoiceType = trim((string)($input['invoice_type'] ?? $defaultType));
    $allowedTypes = ['opd', 'online', 'ipd_discharge', 'procedure'];
    if (!in_array($invoiceType, $allowedTypes, true)) {
        $invoiceType = $defaultType;
    }

    if ($patientId === '') {
        return ['status' => 'error', 'code' => 400, 'message' => 'patient_id is required to generate an invoice.'];
    }

    // Verify patient exists in current tenant (or linked appointment belongs to hospital)
    $ptStmt = $conn->prepare("SELECT id, name, surname, phone FROM patients WHERE id = ? AND hospital_id = ? LIMIT 1");
    $ptStmt->bind_param("si", $patientId, $hospitalId);
    $ptStmt->execute();
    $patient = $ptStmt->get_result()->fetch_assoc();
    $ptStmt->close();
    if (!$patient) {
        return ['status' => 'error', 'code' => 404, 'message' => 'Patient not found in this hospital.'];
    }

    // Resolve line items
    $tariffs = cp_load_tariffs($conn, $hospitalId);
    $tariffById = [];
    $tariffByType = [];
    foreach ($tariffs as $t) {
        $tariffById[$t['id']] = $t;
        if (!isset($tariffByType[$t['charge_type']])) {
            $tariffByType[$t['charge_type']] = $t;
        }
    }

    $items = [];
    if (!empty($input['items']) && is_array($input['items'])) {
        foreach ($input['items'] as $raw) {
            if (!is_array($raw)) continue;
            $desc = trim((string)($raw['description'] ?? ''));
            $qty = max(0.01, (float)($raw['quantity'] ?? 1));
            $unitPrice = max(0.0, (float)($raw['unit_price'] ?? 0));
            $chargeId = isset($raw['charge_id']) && (int)$raw['charge_id'] > 0 ? (int)$raw['charge_id'] : null;
            if ($desc === '') continue;
            $items[] = [
                'charge_id' => $chargeId,
                'description' => substr($desc, 0, 255),
                'quantity' => round($qty, 2),
                'unit_price' => round($unitPrice, 2),
                'line_total' => round($qty * $unitPrice, 2),
            ];
        }
    }

    if (empty($items)) {
        if ($invoiceType === 'online' || ($defaultType === 'online')) {
            $t = $tariffByType['online_consultation'] ?? null;
            $fee = $t ? $t['amount'] : 500.0;
            $items[] = [
                'charge_id' => $t ? $t['id'] : null,
                'description' => $t ? $t['charge_name'] : 'Online Video Consultation Fee',
                'quantity' => 1.0,
                'unit_price' => $fee,
                'line_total' => $fee,
            ];
        } elseif ($invoiceType === 'ipd_discharge' || $defaultType === 'ipd_discharge') {
            $bedType = 'GENERAL';
            if ($bedNumber !== '') {
                $bStmt = $conn->prepare("SELECT type FROM beds WHERE bed_number = ? AND hospital_id = ? LIMIT 1");
                if ($bStmt) {
                    $bStmt->bind_param("si", $bedNumber, $hospitalId);
                    $bStmt->execute();
                    if ($bRow = $bStmt->get_result()->fetch_assoc()) {
                        $bedType = strtoupper((string)$bRow['type']);
                    }
                    $bStmt->close();
                }
            }
            $days = max(1, (int)($input['stay_days'] ?? 1));
            $keyMap = [
                'ICU' => 'icu_bed_daily',
                'HDU' => 'hdu_bed_daily',
                'GENERAL' => 'general_bed_daily',
            ];
            $tKey = $keyMap[$bedType] ?? 'general_bed_daily';
            $t = $tariffByType[$tKey] ?? ($tariffByType['ipd_admission'] ?? null);
            $rate = $t ? $t['amount'] : ($bedType === 'ICU' ? 3500.0 : ($bedType === 'HDU' ? 2200.0 : 1200.0));
            $items[] = [
                'charge_id' => $t ? $t['id'] : null,
                'description' => ($t ? $t['charge_name'] : "Inpatient {$bedType} Bed Charge") . ($bedNumber ? " (Bed #{$bedNumber})" : ''),
                'quantity' => (float)$days,
                'unit_price' => $rate,
                'line_total' => round($days * $rate, 2),
            ];
        } else {
            $t = $tariffByType['opd_consultation'] ?? ($tariffs[0] ?? null);
            $fee = $t ? $t['amount'] : 300.0;
            $items[] = [
                'charge_id' => $t ? $t['id'] : null,
                'description' => $t ? $t['charge_name'] : 'OPD Doctor Consultation Fee',
                'quantity' => 1.0,
                'unit_price' => $fee,
                'line_total' => $fee,
            ];
        }

        if (!empty($input['charge_ids']) && is_array($input['charge_ids'])) {
            foreach ($input['charge_ids'] as $cid) {
                $cid = (int)$cid;
                if (isset($tariffById[$cid])) {
                    $t = $tariffById[$cid];
                    $items[] = [
                        'charge_id' => $cid,
                        'description' => $t['charge_name'],
                        'quantity' => 1.0,
                        'unit_price' => $t['amount'],
                        'line_total' => $t['amount'],
                    ];
                }
            }
        }
    }

    if (empty($items)) {
        return ['status' => 'error', 'code' => 400, 'message' => 'At least one valid line item is required.'];
    }

    $billing = cp_billing_meta($conn, $hospitalId);
    $subtotal = 0.0;
    foreach ($items as $it) {
        $subtotal += (float)$it['line_total'];
    }
    $subtotal = round($subtotal, 2);

    $discount = max(0.0, min($subtotal, round((float)($input['discount_amount'] ?? 0), 2)));
    $taxPercent = isset($input['tax_percent']) && $input['tax_percent'] !== '' ? max(0.0, min(100.0, round((float)$input['tax_percent'], 2))) : (float)$billing['tax_percent'];
    $taxable = max(0.0, $subtotal - $discount);
    $taxAmount = round($taxable * ($taxPercent / 100.0), 2);
    $totalAmount = round($taxable + $taxAmount, 2);

    $paidAmount = max(0.0, min($totalAmount, round((float)($input['paid_amount'] ?? 0), 2)));
    if (!empty($input['mark_paid'])) {
        $paidAmount = $totalAmount;
    }

    $paymentStatus = 'unpaid';
    if ($totalAmount > 0 && $paidAmount >= $totalAmount) {
        $paymentStatus = 'paid';
    } elseif ($totalAmount == 0.0 && !empty($input['mark_paid'])) {
        $paymentStatus = 'paid';
    } elseif ($paidAmount > 0) {
        $paymentStatus = 'partial';
    }

    $paymentMethod = trim((string)($input['payment_method'] ?? 'Cash'));
    $notes = trim((string)($input['notes'] ?? ''));
    $actorRaw = $auth['actor'] ?? 'Staff';
    $createdBy = is_array($actorRaw) ? (string)($actorRaw['name'] ?? 'Staff') : (string)$actorRaw;
    $apptInt = (int)$appointmentId;
    $apptVal = $apptInt > 0 ? $apptInt : null;
    $bedVal = $bedNumber !== '' ? $bedNumber : null;

    $conn->begin_transaction();
    try {
        $invoiceNumber = cp_next_invoice_number($conn, $hospitalId, $billing['invoice_prefix']);
        $ins = $conn->prepare("
            INSERT INTO invoices
            (hospital_id, invoice_number, patient_id, appointment_id, bed_number, invoice_type, subtotal, discount_amount, tax_percent, tax_amount, total_amount, paid_amount, payment_status, payment_method, notes, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $ins->bind_param(
            "ississddddddssss",
            $hospitalId,
            $invoiceNumber,
            $patientId,
            $apptVal,
            $bedVal,
            $invoiceType,
            $subtotal,
            $discount,
            $taxPercent,
            $taxAmount,
            $totalAmount,
            $paidAmount,
            $paymentStatus,
            $paymentMethod,
            $notes,
            $createdBy
        );
        if (!$ins->execute()) {
            throw new Exception('Failed to insert invoice record.');
        }
        $invoiceId = (int)$conn->insert_id;
        $ins->close();

        $itIns = $conn->prepare("INSERT INTO invoice_items (invoice_id, charge_id, description, quantity, unit_price, line_total) VALUES (?, ?, ?, ?, ?, ?)");
        foreach ($items as $it) {
            $cid = $it['charge_id'];
            $desc = $it['description'];
            $qty = (float)$it['quantity'];
            $up = (float)$it['unit_price'];
            $lt = (float)$it['line_total'];
            $itIns->bind_param("iisddd", $invoiceId, $cid, $desc, $qty, $up, $lt);
            if (!$itIns->execute()) {
                throw new Exception('Failed to save invoice line item.');
            }
        }
        $itIns->close();

        // Sync appointment consultation_fee if linked
        if ($apptVal !== null) {
            $uAppt = $conn->prepare("UPDATE appointments SET consultation_fee = ? WHERE id = ? AND hospital_id = ?");
            if ($uAppt) {
                $uAppt->bind_param("dii", $totalAmount, $apptVal, $hospitalId);
                $uAppt->execute();
                $uAppt->close();
            }
        }

        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        return ['status' => 'error', 'code' => 500, 'message' => $e->getMessage()];
    }

    cp_audit_log($conn, 'invoice_created', 'invoice', $invoiceNumber, "Type={$invoiceType}, Total={$totalAmount}, Paid={$paidAmount}", $hospitalId);
    if ($paidAmount > 0) {
        cp_audit_log($conn, 'invoice_paid', 'invoice', $invoiceNumber, "Initial payment {$paidAmount} via {$paymentMethod}", $hospitalId);
    }

    $created = cp_fetch_invoice_detail($conn, $hospitalId, $invoiceId);
    return [
        'status' => 'success',
        'message' => "Invoice {$invoiceNumber} created.",
        'invoice' => $created,
        'billing' => $billing,
    ];
}

// ================= DISPATCH =================
if ($action === 'get_defaults') {
    $auth = cp_require_auth();
    $hospitalId = (int)$auth['hospital_id'];
    echo json_encode([
        'status' => 'success',
        'billing' => cp_billing_meta($conn, $hospitalId),
        'tariffs' => cp_load_tariffs($conn, $hospitalId),
    ]);
    exit();
}

if ($action === 'list') {
    $auth = cp_require_auth();
    $hospitalId = (int)$auth['hospital_id'];
    $patientId = trim((string)($_GET['patient_id'] ?? ''));
    $appointmentId = trim((string)($_GET['appointment_id'] ?? ''));
    $bedNumber = trim((string)($_GET['bed_number'] ?? ''));
    $paymentStatus = trim((string)($_GET['payment_status'] ?? ''));
    $invoiceType = trim((string)($_GET['invoice_type'] ?? ''));
    $q = trim((string)($_GET['q'] ?? ''));
    $limit = max(1, min(300, (int)($_GET['limit'] ?? 100)));

    $where = ["i.hospital_id = ?"];
    $types = "i";
    $params = [$hospitalId];

    if ($patientId !== '') {
        $where[] = "i.patient_id = ?";
        $types .= "s";
        $params[] = $patientId;
    }
    if ($appointmentId !== '') {
        $where[] = "i.appointment_id = ?";
        $types .= "s";
        $params[] = $appointmentId;
    }
    if ($bedNumber !== '') {
        $where[] = "i.bed_number = ?";
        $types .= "s";
        $params[] = $bedNumber;
    }
    if (in_array($paymentStatus, ['unpaid', 'partial', 'paid', 'waived'], true)) {
        $where[] = "i.payment_status = ?";
        $types .= "s";
        $params[] = $paymentStatus;
    }
    if (in_array($invoiceType, ['opd', 'online', 'ipd_discharge', 'procedure'], true)) {
        $where[] = "i.invoice_type = ?";
        $types .= "s";
        $params[] = $invoiceType;
    }
    if ($q !== '') {
        $like = '%' . $q . '%';
        $where[] = "(i.invoice_number LIKE ? OR i.patient_id LIKE ? OR p.name LIKE ? OR p.surname LIKE ? OR p.phone LIKE ?)";
        $types .= "sssss";
        array_push($params, $like, $like, $like, $like, $like);
    }

    $whereSql = implode(' AND ', $where);
    $sql = "
        SELECT i.*, p.name AS patient_name, p.surname AS patient_surname, p.phone AS patient_phone,
               (SELECT COUNT(*) FROM invoice_items ii WHERE ii.invoice_id = i.id) AS item_count
        FROM invoices i
        LEFT JOIN patients p ON i.patient_id = p.id
        WHERE {$whereSql}
        ORDER BY i.id DESC
        LIMIT ?
    ";
    $types .= "i";
    $params[] = $limit;

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();

    $invoices = [];
    $summary = ['total_billed' => 0.0, 'total_collected' => 0.0, 'total_pending' => 0.0, 'count' => 0];
    while ($row = $res->fetch_assoc()) {
        $row['id'] = (int)$row['id'];
        $row['item_count'] = (int)$row['item_count'];
        $row['subtotal'] = (float)$row['subtotal'];
        $row['discount_amount'] = (float)$row['discount_amount'];
        $row['tax_percent'] = (float)$row['tax_percent'];
        $row['tax_amount'] = (float)$row['tax_amount'];
        $row['total_amount'] = (float)$row['total_amount'];
        $row['paid_amount'] = (float)$row['paid_amount'];
        $row['balance_due'] = max(0.0, round($row['total_amount'] - $row['paid_amount'], 2));
        $row['patient_full_name'] = trim(($row['patient_name'] ?? '') . ' ' . ($row['patient_surname'] ?? '')) ?: (string)$row['patient_id'];
        $invoices[] = $row;

        $summary['count']++;
        if ($row['payment_status'] !== 'waived') {
            $summary['total_billed'] += $row['total_amount'];
            $summary['total_collected'] += $row['paid_amount'];
            $summary['total_pending'] += $row['balance_due'];
        }
    }
    $stmt->close();

    echo json_encode([
        'status' => 'success',
        'invoices' => $invoices,
        'summary' => [
            'count' => $summary['count'],
            'total_billed' => round($summary['total_billed'], 2),
            'total_collected' => round($summary['total_collected'], 2),
            'total_pending' => round($summary['total_pending'], 2),
        ],
        'billing' => cp_billing_meta($conn, $hospitalId),
    ]);
    exit();
}

if ($action === 'get') {
    $auth = cp_require_auth();
    $hospitalId = (int)$auth['hospital_id'];
    $id = (int)($_GET['id'] ?? 0);
    $invNum = trim((string)($_GET['invoice_number'] ?? ''));
    if ($id <= 0 && $invNum === '') {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Invoice id or invoice_number is required.']);
        exit();
    }
    $inv = cp_fetch_invoice_detail($conn, $hospitalId, $id, $invNum);
    if (!$inv) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Invoice not found.']);
        exit();
    }
    echo json_encode([
        'status' => 'success',
        'invoice' => $inv,
        'billing' => cp_billing_meta($conn, $hospitalId),
    ]);
    exit();
}

if (in_array($action, ['create_from_consultation', 'create_from_bed_discharge', 'create_custom'], true)) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        exit();
    }
    cp_verify_csrf();
    $auth = cp_require_any_permission(
        ['can_manage_appointments', 'can_edit_patients', 'can_assign_tokens', 'can_consult_online'],
        'Permission denied: Billing & Invoice creation requires appointment, patient edit, token, or consultation permission.'
    );
    $input = cp_json_input();
    if (empty($input)) {
        $input = $_POST;
    }

    $defaultType = $action === 'create_from_bed_discharge'
        ? 'ipd_discharge'
        : ($action === 'create_from_consultation' ? 'opd' : 'procedure');

    // Detect online channel automatically when linked to online appointment
    if ($action === 'create_from_consultation' && !empty($input['appointment_id']) && empty($input['invoice_type'])) {
        $aStmt = $conn->prepare("SELECT consultation_channel, booking_type FROM appointments WHERE id = ? AND hospital_id = ? LIMIT 1");
        if ($aStmt) {
            $aid = (string)$input['appointment_id'];
            $aStmt->bind_param("si", $aid, $auth['hospital_id']);
            $aStmt->execute();
            if ($aRow = $aStmt->get_result()->fetch_assoc()) {
                if (($aRow['consultation_channel'] ?? '') === 'online' || ($aRow['booking_type'] ?? '') === 'online') {
                    $defaultType = 'online';
                }
            }
            $aStmt->close();
        }
    }

    $result = cp_create_invoice_tx($conn, $auth, $input, $defaultType);
    if (($result['status'] ?? '') !== 'success') {
        http_response_code((int)($result['code'] ?? 400));
        echo json_encode(['status' => 'error', 'message' => $result['message'] ?? 'Failed to create invoice.']);
        exit();
    }
    echo json_encode($result);
    exit();
}

if ($action === 'record_payment') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        exit();
    }
    cp_verify_csrf();
    $auth = cp_require_any_permission(
        ['can_manage_appointments', 'can_edit_patients', 'can_assign_tokens', 'can_consult_online'],
        'Permission denied for recording invoice payments.'
    );
    $hospitalId = (int)$auth['hospital_id'];
    $input = cp_json_input();
    $invoiceId = (int)($input['id'] ?? $_POST['id'] ?? 0);
    $amount = round((float)($input['amount'] ?? $_POST['amount'] ?? 0), 2);
    $markFull = !empty($input['mark_full'] ?? $_POST['mark_full'] ?? false);
    $method = trim((string)($input['payment_method'] ?? $_POST['payment_method'] ?? 'Cash'));

    $inv = cp_fetch_invoice_detail($conn, $hospitalId, $invoiceId);
    if (!$inv) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Invoice not found.']);
        exit();
    }
    if ($inv['payment_status'] === 'waived') {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Cannot accept payment on a waived invoice.']);
        exit();
    }

    if ($markFull) {
        $newPaid = $inv['total_amount'];
    } else {
        if ($amount <= 0) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Payment amount must be greater than zero.']);
            exit();
        }
        $newPaid = min($inv['total_amount'], round($inv['paid_amount'] + $amount, 2));
    }

    $newStatus = ($newPaid >= $inv['total_amount']) ? 'paid' : ($newPaid > 0 ? 'partial' : 'unpaid');
    $upd = $conn->prepare("UPDATE invoices SET paid_amount = ?, payment_status = ?, payment_method = ? WHERE id = ? AND hospital_id = ?");
    $upd->bind_param("dssii", $newPaid, $newStatus, $method, $invoiceId, $hospitalId);
    $upd->execute();
    $upd->close();

    cp_audit_log($conn, 'invoice_paid', 'invoice', $inv['invoice_number'], "Paid total={$newPaid}/{$inv['total_amount']} ({$method})", $hospitalId);

    echo json_encode([
        'status' => 'success',
        'message' => $newStatus === 'paid' ? "Invoice {$inv['invoice_number']} marked fully paid." : "Payment recorded on {$inv['invoice_number']}.",
        'invoice' => cp_fetch_invoice_detail($conn, $hospitalId, $invoiceId),
    ]);
    exit();
}

if ($action === 'waive') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        exit();
    }
    cp_verify_csrf();
    $auth = cp_require_admin();
    $hospitalId = (int)$auth['hospital_id'];
    $input = cp_json_input();
    $invoiceId = (int)($input['id'] ?? $_POST['id'] ?? 0);
    $reason = trim((string)($input['reason'] ?? $_POST['reason'] ?? 'Waived by hospital administration'));

    $inv = cp_fetch_invoice_detail($conn, $hospitalId, $invoiceId);
    if (!$inv) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Invoice not found.']);
        exit();
    }

    $newNotes = trim(($inv['notes'] ? $inv['notes'] . "\n" : '') . "[Waived: {$reason}]");
    $upd = $conn->prepare("UPDATE invoices SET payment_status = 'waived', notes = ? WHERE id = ? AND hospital_id = ?");
    $upd->bind_param("sii", $newNotes, $invoiceId, $hospitalId);
    $upd->execute();
    $upd->close();

    cp_audit_log($conn, 'invoice_waived', 'invoice', $inv['invoice_number'], "Reason: {$reason}", $hospitalId);

    echo json_encode([
        'status' => 'success',
        'message' => "Invoice {$inv['invoice_number']} waived.",
        'invoice' => cp_fetch_invoice_detail($conn, $hospitalId, $invoiceId),
    ]);
    exit();
}

http_response_code(400);
echo json_encode(['status' => 'error', 'message' => 'Unknown invoices API action.']);
