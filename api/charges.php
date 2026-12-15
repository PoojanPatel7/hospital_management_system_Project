<?php
require_once __DIR__ . '/_guard.php';

header('Content-Type: application/json');

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$input = cp_json_input();
$action = $_GET['action'] ?? ($_POST['action'] ?? ($input['action'] ?? ''));

if ($method === 'GET') {
    $auth = cp_require_auth();
    $hospital_id = $auth['hospital_id'];

    if ($action === 'get_all') {
        $stmt = $conn->prepare("SELECT id, charge_type, charge_name, amount, is_active FROM consultation_charges WHERE hospital_id = ? ORDER BY id ASC");
        $stmt->bind_param("i", $hospital_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $charges = [];
        while ($row = $result->fetch_assoc()) {
            $charges[] = $row;
        }
        $stmt->close();
        jsonResponse(['status' => 'success', 'charges' => $charges]);
    }
} elseif ($method === 'POST') {
    $auth = cp_require_admin();
    cp_verify_csrf();
    $hospital_id = $auth['hospital_id'];

    $post = !empty($_POST) ? $_POST : $input;

    if ($action === 'update') {
        $id = (int)($post['id'] ?? 0);
        $amount = (float)($post['amount'] ?? 0);
        $name = isset($post['charge_name']) ? trim((string)$post['charge_name']) : null;
        $type = isset($post['charge_type']) ? trim((string)$post['charge_type']) : null;

        if ($name !== null && $name !== '' && $type !== null && $type !== '') {
            $stmt = $conn->prepare("UPDATE consultation_charges SET charge_type = ?, charge_name = ?, amount = ? WHERE id = ? AND hospital_id = ?");
            $stmt->bind_param("ssdii", $type, $name, $amount, $id, $hospital_id);
        } else {
            $stmt = $conn->prepare("UPDATE consultation_charges SET amount = ? WHERE id = ? AND hospital_id = ?");
            $stmt->bind_param("dii", $amount, $id, $hospital_id);
        }

        if ($stmt && $stmt->execute()) {
            $stmt->close();
            cp_audit_log($conn, 'charge_updated', 'consultation_charges', (string)$id, "Updated charge #$id to $amount", $hospital_id);
            jsonResponse(['status' => 'success', 'message' => 'Charge updated successfully']);
        }
        jsonResponse(['status' => 'error', 'message' => 'Failed to update charge']);
    } elseif ($action === 'add') {
        $type = trim((string)($post['charge_type'] ?? ''));
        $name = trim((string)($post['charge_name'] ?? ''));
        $amount = (float)($post['amount'] ?? 0);

        if ($type === '' || $name === '') {
            jsonResponse(['status' => 'error', 'message' => 'Charge type and name are required']);
        }

        $stmt = $conn->prepare("INSERT INTO consultation_charges (hospital_id, charge_type, charge_name, amount) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("issd", $hospital_id, $type, $name, $amount);
        if ($stmt->execute()) {
            $newId = $stmt->insert_id;
            $stmt->close();
            cp_audit_log($conn, 'charge_added', 'consultation_charges', (string)$newId, "Added charge '$name' ($amount)", $hospital_id);
            jsonResponse(['status' => 'success', 'id' => $newId, 'message' => 'Charge added successfully']);
        }
        jsonResponse(['status' => 'error', 'message' => 'Failed to add charge']);
    } elseif ($action === 'toggle') {
        $id = (int)($post['id'] ?? 0);
        $is_active = !empty($post['is_active']) ? 1 : 0;

        $stmt = $conn->prepare("UPDATE consultation_charges SET is_active = ? WHERE id = ? AND hospital_id = ?");
        $stmt->bind_param("iii", $is_active, $id, $hospital_id);
        if ($stmt->execute()) {
            $stmt->close();
            cp_audit_log($conn, 'charge_toggled', 'consultation_charges', (string)$id, "Set active=$is_active", $hospital_id);
            jsonResponse(['status' => 'success', 'message' => 'Charge status updated']);
        }
        jsonResponse(['status' => 'error', 'message' => 'Failed to update status']);
    } elseif ($action === 'delete') {
        $id = (int)($post['id'] ?? 0);

        $stmt = $conn->prepare("DELETE FROM consultation_charges WHERE id = ? AND hospital_id = ?");
        $stmt->bind_param("ii", $id, $hospital_id);
        if ($stmt->execute()) {
            $stmt->close();
            cp_audit_log($conn, 'charge_deleted', 'consultation_charges', (string)$id, "Deleted charge #$id", $hospital_id);
            jsonResponse(['status' => 'success', 'message' => 'Charge deleted successfully']);
        }
        jsonResponse(['status' => 'error', 'message' => 'Failed to delete charge']);
    }
}

jsonResponse(['status' => 'error', 'message' => 'Invalid action']);
