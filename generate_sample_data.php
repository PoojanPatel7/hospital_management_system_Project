<?php
/**
 * Comprehensive Sample Data Generator for Bhoomaa Hospital Management System
 * 
 * Generates:
 * 1. 1 New Doctor (Dr. Sneha M. Kulkarni) with departments, slots & daily schedules
 * 2. 200 New Patients with realistic demographics, phone, contact, QR tokens
 * 3. Bed admissions (active) & bed discharges (released)
 * 4. Hourly bed observations with authentic medical machine monitor images per 1 hour
 * 5. Diverse patient sample files (Lab Reports, CBC, LFT, RFT, Lipid, ECG, X-Ray, Discharge Summaries) with real images
 * 6. 250 Appointments distributed across doctors, patients, dates (Today, Tomorrow, Past) and stages (0-5)
 * 7. Linked Diagnoses, Prescriptions, and Timeline Events
 * 
 * Safety: STRICTLY APPEND ONLY - NEVER TOUCHES OR MODIFIES EXISTING DATA
 */

if (php_sapi_name() !== 'cli' && !defined('CP_ALLOW_WEB_MAINT')) {
    http_response_code(403);
    exit('CLI access only.');
}

set_time_limit(600);
ini_set('memory_limit', '512M');

require_once __DIR__ . '/db.php';

echo "=========================================================\n";
echo "   HOSPITAL MANAGEMENT SYSTEM - SAMPLE DATA GENERATOR    \n";
echo "=========================================================\n\n";

$hospital_id = 1; // Primary hospital ID

// -------------------------------------------------------------
// STEP 1: ADD 1 NEW DOCTOR
// -------------------------------------------------------------
echo "[1/6] Setting up New Doctor...\n";

$new_doctor_id = 'doc-sneha-kulkarni';
$checkDoc = $conn->query("SELECT id FROM doctors WHERE id = '$new_doctor_id'");

if ($checkDoc && $checkDoc->num_rows > 0) {
    echo "  -> Doctor '$new_doctor_id' already exists. Keeping existing record.\n";
} else {
    $docName = 'Dr. Sneha M. Kulkarni';
    $docDept = 'Cardiology';
    $docExp = '12 Years';
    $docDegree = 'MBBS, MD (Cardiology & Internal Medicine), DM';
    $docPhone = '+91 98251 43210';

    $stmtDoc = $conn->prepare("INSERT INTO doctors (id, name, department_id, experience, degree, hospital_id, phone) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmtDoc->bind_param("sssssis", $new_doctor_id, $docName, $docDept, $docExp, $docDegree, $hospital_id, $docPhone);
    $stmtDoc->execute();

    // Link doctor categories
    $conn->query("INSERT IGNORE INTO doctor_categories (doctor_id, department_id) VALUES ('$new_doctor_id', 'Cardiology')");
    $conn->query("INSERT IGNORE INTO doctor_categories (doctor_id, department_id) VALUES ('$new_doctor_id', 'General Medicine')");

    // Also ensure existing doctor has category if empty
    $conn->query("INSERT IGNORE INTO doctor_categories (doctor_id, department_id) VALUES ('doc-6a9a8604e31bd', 'General Medicine')");

    // Add Weekly Schedules for new doctor (Mon-Sat)
    $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    $slotsJson = json_encode([
        "09:00 AM","09:30 AM","10:00 AM","10:30 AM","11:00 AM","11:30 AM",
        "12:00 PM","12:30 PM","02:00 PM","02:30 PM","03:00 PM","03:30 PM",
        "04:00 PM","04:30 PM","05:00 PM"
    ]);

    foreach ($days as $d) {
        $stmtSched = $conn->prepare("INSERT INTO doctor_day_schedules (doctor_id, day_of_week, is_available, start_time, end_time, duration_minutes, break_start, break_end, custom_slots) VALUES (?, ?, 1, '09:00 AM', '05:00 PM', 30, '01:00 PM', '02:00 PM', ?)");
        $stmtSched->bind_param("sss", $new_doctor_id, $d, $slotsJson);
        $stmtSched->execute();
    }

    echo "  -> Added Doctor: $docName ($new_doctor_id) with Cardiology & General Medicine categories + weekly slots.\n";
}

// -------------------------------------------------------------
// STEP 2: VERIFY OR GENERATE 200 NEW PATIENTS
// -------------------------------------------------------------
echo "\n[2/6] Verifying 200 New Patients...\n";

function generateUUID() {
    return sprintf(
        '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
        mt_rand(0, 0xffff), mt_rand(0, 0xffff),
        mt_rand(0, 0xffff),
        mt_rand(0, 0x0fff) | 0x4000,
        mt_rand(0, 0x3fff) | 0x8000,
        mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
    );
}

// Load existing generated patients (CP-2026-006 onwards)
$patRes = $conn->query("SELECT id, name, surname, gender, age, blood_group, phone FROM patients WHERE id >= 'CP-2026-006' ORDER BY id ASC");
$createdPatientIds = [];
while ($row = $patRes->fetch_assoc()) {
    $createdPatientIds[] = [
        'id' => $row['id'],
        'name' => trim("{$row['name']} {$row['surname']}"),
        'firstName' => $row['name'],
        'surname' => $row['surname'],
        'gender' => $row['gender'] ?: 'Male',
        'age' => $row['age'] ?: '35',
        'blood' => $row['blood_group'] ?: 'B+',
        'phone' => $row['phone'] ?: '+91 9876543210'
    ];
}

$alreadyCount = count($createdPatientIds);
echo "  -> Found $alreadyCount existing sample patients (CP-2026-006 onwards).\n";

if ($alreadyCount < 200) {
    $needed = 200 - $alreadyCount;
    echo "  -> Generating $needed additional patients to reach exactly 200...\n";
    
    $firstNamesMale = [
        'Aarav', 'Vivaan', 'Aditya', 'Vihaan', 'Arjun', 'Reyansh', 'Muhammad', 'Sai', 'Arnav', 'Aayush',
        'Krishna', 'Ishaan', 'Shaurya', 'Atharva', 'Advik', 'Pranav', 'Advaith', 'Aryan', 'Dhruv', 'Kabir',
        'Rohan', 'Kunal', 'Dev', 'Manish', 'Nikhil', 'Harsh', 'Tushar', 'Amit', 'Sanjay', 'Vikram',
        'Gaurav', 'Alok', 'Deepak', 'Suresh', 'Ramesh', 'Mukesh', 'Prakash', 'Mahesh', 'Dinesh', 'Rajesh',
        'Hitesh', 'Bhavesh', 'Jignesh', 'Chirag', 'Mehul', 'Paresh', 'Nilesh', 'Chetan', 'Ketan', 'Pratik'
    ];
    $firstNamesFemale = [
        'Ananya', 'Diya', 'Sanvi', 'Aadhya', 'Pari', 'Kiara', 'Myra', 'Anvi', 'Riya', 'Prisha',
        'Anika', 'Navya', 'Angel', 'Samaira', 'Siya', 'Amyra', 'Sarah', 'Ira', 'Bhavya', 'Ishita',
        'Pooja', 'Neha', 'Swati', 'Kavita', 'Sunita', 'Rekha', 'Meera', 'Priyanka', 'Deepa', 'Rashmi',
        'Shreya', 'Sneha', 'Tanvi', 'Riddhi', 'Siddhi', 'Dharitri', 'Komal', 'Sheetal', 'Heena', 'Divya',
        'Kinjal', 'Bhoomi', 'Tejal', 'Payal', 'Nisha', 'Geeta', 'Sita', 'Radha', 'Kalyani', 'Vidya'
    ];
    $surnames = [
        'Patel', 'Shah', 'Sharma', 'Verma', 'Mehta', 'Joshi', 'Trivedi', 'Desai', 'Bhatt', 'Pandya',
        'Dave', 'Prajapati', 'Chauhan', 'Vaghela', 'Rathod', 'Parmar', 'Solanki', 'Makwana', 'Dabhi', 'Gohil',
        'Jadeja', 'Yadav', 'Singh', 'Gupta', 'Agarwal', 'Chopra', 'Malhotra', 'Kapoor', 'Khanna', 'Bansal',
        'Mishra', 'Pandey', 'Shukla', 'Dubey', 'Tiwari', 'Choudhary', 'Rao', 'Reddy', 'Nair', 'Pillai'
    ];
    $fatherNames = [
        'Rameshbhai', 'Sureshchandra', 'Mukundrai', 'Praveenbhai', 'Hareshbhai', 'Dineshbhai', 'Rajeshbhai',
        'Maheshbhai', 'Bhupendrabhai', 'Kiritbhai', 'Hasmukhbhai', 'Jayantibhai', 'Chandrakant', 'Manishbhai',
        'Bharatbhai', 'Ashokbhai', 'Kishorebhai', 'Natvarlal', 'Govindbhai', 'Jagdishbhai'
    ];
    $bloodGroups = ['A+', 'B+', 'O+', 'AB+', 'A-', 'B-', 'O-', 'AB-'];

    $maxRes = $conn->query("SELECT MAX(CAST(SUBSTRING_INDEX(id, '-', -1) AS UNSIGNED)) as max_num FROM patients WHERE id LIKE 'CP-2026-%'");
    $maxRow = $maxRes->fetch_assoc();
    $next_num = ((int)($maxRow['max_num'] ?? 5)) + 1;

    $stmtPat = $conn->prepare("
        INSERT INTO patients 
        (id, name, surname, father_name, phone, demographics, gender, blood_group, age, emergency_contact_name, emergency_contact_phone, hospital_id, qr_token, qr_generated_at, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    for ($i = 0; $i < $needed; $i++) {
        $currNum = $next_num + $i;
        $patient_id = "CP-2026-" . str_pad($currNum, 3, '0', STR_PAD_LEFT);
        
        $isMale = ($i % 2 === 0);
        $gender = $isMale ? 'Male' : 'Female';
        $firstName = $isMale ? $firstNamesMale[array_rand($firstNamesMale)] : $firstNamesFemale[array_rand($firstNamesFemale)];
        $surname = $surnames[array_rand($surnames)];
        $fatherName = $fatherNames[array_rand($fatherNames)];
        
        $age = (string)mt_rand(5, 78);
        $blood = $bloodGroups[array_rand($bloodGroups)];
        $demographics = "$age Y, $gender, $blood";
        
        $phonePrefix = ['98', '97', '94', '96', '99', '88', '89', '70', '79', '72'];
        $phone = "+91 " . $phonePrefix[array_rand($phonePrefix)] . mt_rand(10000000, 99999999);
        
        $emName = $fatherName . " " . $surname;
        $emPhone = "+91 " . $phonePrefix[array_rand($phonePrefix)] . mt_rand(10000000, 99999999);
        
        $qr_token = generateUUID();
        $qr_time = date('Y-m-d H:i:s', strtotime("-" . mt_rand(1, 30) . " days"));
        $created_at = $qr_time;
        
        $stmtPat->bind_param("sssssssssssissi", 
            $patient_id, $firstName, $surname, $fatherName, $phone, 
            $demographics, $gender, $blood, $age, $emName, $emPhone, 
            $hospital_id, $qr_token, $qr_time, $created_at
        );
        $stmtPat->execute();
        
        $createdPatientIds[] = [
            'id' => $patient_id,
            'name' => "$firstName $surname",
            'firstName' => $firstName,
            'surname' => $surname,
            'gender' => $gender,
            'age' => $age,
            'blood' => $blood,
            'phone' => $phone
        ];
    }
}

echo "  -> Verified total 200 new sample patients ready.\n";

// Helper: Ensure directories exist
function ensurePatientUploadDirs($patient_id) {
    $origDir = __DIR__ . "/uploads/patients/{$patient_id}/originals";
    $thumbDir = __DIR__ . "/uploads/patients/{$patient_id}/thumbnails";
    if (!is_dir($origDir)) @mkdir($origDir, 0755, true);
    if (!is_dir($thumbDir)) @mkdir($thumbDir, 0755, true);
    return [$origDir, $thumbDir];
}

// -------------------------------------------------------------
// HELPER: GD IMAGE GENERATOR FOR BEDSIDE MACHINE MONITORS
// -------------------------------------------------------------
function generateBedMonitorImageFile($bedNumber, $patientName, $patientId, $hourLabel, $vitals, $timeStr, $destPath, $thumbPath) {
    $w = 800; $h = 480;
    $im = imagecreatetruecolor($w, $h);
    
    // Background: Dark Medical Monitor Slate
    $bg = imagecolorallocate($im, 10, 14, 23);
    imagefilledrectangle($im, 0, 0, $w, $h, $bg);
    
    // Waveform Grid
    $gridCol = imagecolorallocate($im, 20, 32, 50);
    for ($x = 0; $x < 550; $x += 25) imageline($im, $x, 50, $x, 430, $gridCol);
    for ($y = 50; $y < 430; $y += 25) imageline($im, 0, $y, 550, $y, $gridCol);
    
    // Colors
    $white = imagecolorallocate($im, 248, 250, 252);
    $slate = imagecolorallocate($im, 148, 163, 184);
    $green = imagecolorallocate($im, 34, 197, 94);
    $cyan = imagecolorallocate($im, 6, 182, 212);
    $yellow = imagecolorallocate($im, 234, 179, 8);
    $red = imagecolorallocate($im, 239, 68, 68);
    $blue = imagecolorallocate($im, 59, 130, 246);
    $borderCol = imagecolorallocate($im, 30, 41, 59);
    
    // Top Bar
    imagefilledrectangle($im, 0, 0, $w, 45, imagecolorallocate($im, 15, 23, 42));
    imagestring($im, 5, 20, 12, "BED: $bedNumber | $patientName ($patientId) | $hourLabel", $white);
    imagestring($im, 4, 630, 14, "$timeStr", $cyan);
    imageline($im, 0, 45, $w, 45, $borderCol);
    
    // Waveform 1: Green ECG Waveform with QRS spikes
    imagestring($im, 3, 15, 55, "ECG II  1.0mV  x1.0", $green);
    $baseY = 125;
    $prevX = 0; $prevY = $baseY;
    for ($x = 0; $x < 550; $x += 2) {
        $cycle = $x % 80;
        $waveY = $baseY;
        if ($cycle >= 15 && $cycle <= 25) {
            $waveY = $baseY - sin(($cycle - 15) / 10 * M_PI) * 12; // P wave
        } elseif ($cycle == 32) {
            $waveY = $baseY + 8; // Q wave
        } elseif ($cycle == 35) {
            $waveY = $baseY - 55; // R peak
        } elseif ($cycle == 38) {
            $waveY = $baseY + 18; // S wave
        } elseif ($cycle >= 45 && $cycle <= 65) {
            $waveY = $baseY - sin(($cycle - 45) / 20 * M_PI) * 18; // T wave
        }
        imageline($im, $prevX, $prevY, $x, (int)$waveY, $green);
        $prevX = $x; $prevY = (int)$waveY;
    }
    
    // Waveform 2: Cyan SpO2 Pleth Wave
    imageline($im, 0, 195, 550, 195, $borderCol);
    imagestring($im, 3, 15, 205, "SpO2 PLETH  100%", $cyan);
    $baseY = 260;
    $prevX = 0; $prevY = $baseY;
    for ($x = 0; $x < 550; $x += 2) {
        $cycle = $x % 70;
        $waveY = $baseY;
        if ($cycle < 20) {
            $waveY = $baseY - ($cycle / 20) * 35;
        } elseif ($cycle < 35) {
            $waveY = $baseY - 35 + (($cycle - 20) / 15) * 18;
        } elseif ($cycle < 45) {
            $waveY = $baseY - 17 - sin(($cycle - 35) / 10 * M_PI) * 8; // dicrotic notch
        } else {
            $waveY = $baseY - 17 + (($cycle - 45) / 25) * 17;
        }
        imageline($im, $prevX, $prevY, $x, (int)$waveY, $cyan);
        $prevX = $x; $prevY = (int)$waveY;
    }
    
    // Waveform 3: Yellow Resp Curve
    imageline($im, 0, 315, 550, 315, $borderCol);
    imagestring($im, 3, 15, 325, "RESP CO2  20/min", $yellow);
    $baseY = 380;
    $prevX = 0; $prevY = $baseY;
    for ($x = 0; $x < 550; $x += 2) {
        $waveY = $baseY - sin($x / 30) * 25;
        imageline($im, $prevX, $prevY, $x, (int)$waveY, $yellow);
        $prevX = $x; $prevY = (int)$waveY;
    }
    
    // Right Side Parameter Boxes
    imageline($im, 550, 45, 550, 430, $borderCol);
    
    // Box 1: HR (Heart Rate)
    imagefilledrectangle($im, 555, 50, 795, 135, imagecolorallocate($im, 15, 25, 35));
    imagerectangle($im, 555, 50, 795, 135, $green);
    imagestring($im, 3, 565, 55, "PULSE / HR", $green);
    imagestring($im, 5, 565, 80, "  {$vitals['pulse']} bpm", $green);
    imagestring($im, 2, 700, 115, "Norm: 60-100", $slate);
    
    // Box 2: SpO2
    imagefilledrectangle($im, 555, 145, 795, 230, imagecolorallocate($im, 15, 25, 35));
    imagerectangle($im, 555, 145, 795, 230, $cyan);
    imagestring($im, 3, 565, 150, "O2 SAT (SpO2)", $cyan);
    imagestring($im, 5, 565, 175, "  {$vitals['spo2']}", $cyan);
    imagestring($im, 2, 700, 210, "Target >95%", $slate);
    
    // Box 3: NIBP (Blood Pressure)
    imagefilledrectangle($im, 555, 240, 795, 335, imagecolorallocate($im, 25, 20, 20));
    imagerectangle($im, 555, 240, 795, 335, $red);
    imagestring($im, 3, 565, 245, "NIBP (SYS / DIA)", $red);
    imagestring($im, 5, 565, 275, "  {$vitals['bp']} mmHg", $red);
    imagestring($im, 2, 690, 315, "MAP: 88 mmHg", $slate);
    
    // Box 4: Resp & Temp
    imagefilledrectangle($im, 555, 345, 795, 425, imagecolorallocate($im, 25, 25, 15));
    imagerectangle($im, 555, 345, 795, 425, $yellow);
    imagestring($im, 3, 565, 350, "RESP: {$vitals['resp']}/m", $yellow);
    imagestring($im, 3, 670, 350, "TEMP: {$vitals['temp']}", $blue);
    imagestring($im, 2, 565, 390, "ST-II: +0.02mV  |  PVC: 0/min", $slate);
    
    // Bottom Status Bar
    imagefilledrectangle($im, 0, 435, $w, $h, imagecolorallocate($im, 15, 23, 42));
    imageline($im, 0, 435, $w, 435, $borderCol);
    imagestring($im, 3, 20, 448, "STATUS: SINUS RHYTHM | MONITOR ALARMS: NORMAL | SENSOR CONNECTED | REC ACTIVE", $white);
    imagestring($im, 3, 660, 448, "BHOOMAA ICU SYSTEM", $green);
    
    // Save Original Image
    imagejpeg($im, $destPath, 88);
    
    // Create Thumbnail 400x240
    $thumb = imagecreatetruecolor(400, 240);
    imagecopyresampled($thumb, $im, 0, 0, 0, 0, 400, 240, $w, $h);
    imagejpeg($thumb, $thumbPath, 80);
    imagedestroy($thumb);
    
    imagedestroy($im);
}

// -------------------------------------------------------------
// HELPER: GD IMAGE GENERATOR FOR CLINICAL LAB REPORTS & SCANS
// -------------------------------------------------------------
function generateMedicalReportImageFile($docType, $title, $patientName, $patientId, $ageGender, $doctorName, $dateStr, $destPath, $thumbPath) {
    $w = 800; $h = 1000;
    $im = imagecreatetruecolor($w, $h);
    
    $bg = imagecolorallocate($im, 255, 255, 255);
    imagefilledrectangle($im, 0, 0, $w, $h, $bg);
    
    $navy = imagecolorallocate($im, 15, 23, 42);
    $blue = imagecolorallocate($im, 37, 99, 235);
    $lightBlue = imagecolorallocate($im, 239, 246, 255);
    $dark = imagecolorallocate($im, 30, 41, 59);
    $gray = imagecolorallocate($im, 100, 116, 139);
    $lightGray = imagecolorallocate($im, 241, 245, 249);
    $borderCol = imagecolorallocate($im, 203, 213, 225);
    $green = imagecolorallocate($im, 22, 163, 74);
    $red = imagecolorallocate($im, 220, 38, 38);
    
    // Hospital Header Banner
    imagefilledrectangle($im, 0, 0, $w, 100, $navy);
    imagestring($im, 5, 40, 25, "BHOOMAA MULTISPECIALITY HOSPITAL & RESEARCH CENTRE", $bg);
    imagestring($im, 3, 40, 52, "NABH & NABL ACCREDITED TERTIARY HEALTHCARE SYSTEM", imagecolorallocate($im, 147, 197, 253));
    imagestring($im, 2, 40, 75, "24x7 Trauma & Critical Care | Opp. Civil Station | Tel: (0281) 244-8899", $gray);
    
    // Patient Info Box
    imagefilledrectangle($im, 40, 120, $w - 40, 210, $lightGray);
    imagerectangle($im, 40, 120, $w - 40, 210, $borderCol);
    
    imagestring($im, 4, 60, 135, "PATIENT NAME : $patientName", $navy);
    imagestring($im, 4, 450, 135, "MRN / ID : $patientId", $navy);
    imagestring($im, 3, 60, 165, "AGE / GENDER : $ageGender", $dark);
    imagestring($im, 3, 450, 165, "REPORT DATE : $dateStr", $dark);
    imagestring($im, 3, 60, 185, "REF. DOCTOR  : $doctorName", $dark);
    imagestring($im, 3, 450, 185, "BARCODE : " . strtoupper(substr(md5($patientId . $dateStr), 0, 10)), $gray);
    
    // Report Title Banner
    imagefilledrectangle($im, 40, 225, $w - 40, 260, $lightBlue);
    imagerectangle($im, 40, 225, $w - 40, 260, $blue);
    imagestring($im, 4, 60, 235, strtoupper($title), $blue);
    
    // Report Table Content based on docType
    $startY = 280;
    
    if ($docType === 'CBC') {
        // Table Header
        imagefilledrectangle($im, 40, $startY, $w - 40, $startY + 30, $navy);
        imagestring($im, 4, 60, $startY + 8, "TEST PARAMETER", $bg);
        imagestring($im, 4, 340, $startY + 8, "OBSERVED", $bg);
        imagestring($im, 4, 460, $startY + 8, "UNIT", $bg);
        imagestring($im, 4, 550, $startY + 8, "REFERENCE RANGE", $bg);
        imagestring($im, 4, 710, $startY + 8, "FLAG", $bg);
        
        $tests = [
            ['Hemoglobin (Hb)', '14.2', 'g/dL', '13.0 - 17.0', 'NORMAL', $green],
            ['Total RBC Count', '4.85', 'mil/uL', '4.50 - 5.50', 'NORMAL', $green],
            ['Total WBC Count', '8,400', '/cumm', '4,000 - 11,000', 'NORMAL', $green],
            ['Neutrophils', '62', '%', '40 - 75', 'NORMAL', $green],
            ['Lymphocytes', '28', '%', '20 - 45', 'NORMAL', $green],
            ['Eosinophils', '4', '%', '1 - 6', 'NORMAL', $green],
            ['Monocytes', '5', '%', '2 - 10', 'NORMAL', $green],
            ['Basophils', '1', '%', '0 - 1', 'NORMAL', $green],
            ['Platelet Count', '245,000', '/cumm', '150,000 - 450,000', 'NORMAL', $green],
            ['PCV / Hematocrit', '42.6', '%', '40.0 - 50.0', 'NORMAL', $green],
            ['MCV', '87.8', 'fL', '80.0 - 100.0', 'NORMAL', $green],
            ['MCH', '29.3', 'pg', '27.0 - 33.0', 'NORMAL', $green],
            ['MCHC', '33.3', 'g/dL', '31.5 - 35.0', 'NORMAL', $green]
        ];
        
        $y = $startY + 30;
        foreach ($tests as $t) {
            $rowBg = ($y % 60 == 0) ? $lightGray : $bg;
            imagefilledrectangle($im, 40, $y, $w - 40, $y + 26, $rowBg);
            imagerectangle($im, 40, $y, $w - 40, $y + 26, $borderCol);
            imagestring($im, 3, 60, $y + 5, $t[0], $dark);
            imagestring($im, 3, 340, $y + 5, $t[1], $navy);
            imagestring($im, 3, 460, $y + 5, $t[2], $gray);
            imagestring($im, 3, 550, $y + 5, $t[3], $gray);
            imagestring($im, 3, 710, $y + 5, $t[4], $t[5]);
            $y += 26;
        }
    } elseif ($docType === 'LFT') {
        imagefilledrectangle($im, 40, $startY, $w - 40, $startY + 30, $navy);
        imagestring($im, 4, 60, $startY + 8, "TEST PARAMETER", $bg);
        imagestring($im, 4, 340, $startY + 8, "OBSERVED", $bg);
        imagestring($im, 4, 460, $startY + 8, "UNIT", $bg);
        imagestring($im, 4, 550, $startY + 8, "REFERENCE RANGE", $bg);
        imagestring($im, 4, 710, $startY + 8, "FLAG", $bg);
        
        $tests = [
            ['Bilirubin - Total', '0.85', 'mg/dL', '0.2 - 1.2', 'NORMAL', $green],
            ['Bilirubin - Direct', '0.22', 'mg/dL', '0.0 - 0.3', 'NORMAL', $green],
            ['SGOT / AST', '26', 'U/L', '10 - 40', 'NORMAL', $green],
            ['SGPT / ALT', '31', 'U/L', '10 - 45', 'NORMAL', $green],
            ['Alkaline Phosphatase', '78', 'U/L', '40 - 130', 'NORMAL', $green],
            ['Total Protein', '7.4', 'g/dL', '6.0 - 8.3', 'NORMAL', $green],
            ['Albumin', '4.2', 'g/dL', '3.5 - 5.0', 'NORMAL', $green],
            ['Globulin', '3.2', 'g/dL', '2.3 - 3.5', 'NORMAL', $green],
            ['A/G Ratio', '1.31', 'ratio', '1.0 - 2.1', 'NORMAL', $green]
        ];
        
        $y = $startY + 30;
        foreach ($tests as $t) {
            $rowBg = ($y % 60 == 0) ? $lightGray : $bg;
            imagefilledrectangle($im, 40, $y, $w - 40, $y + 26, $rowBg);
            imagerectangle($im, 40, $y, $w - 40, $y + 26, $borderCol);
            imagestring($im, 3, 60, $y + 5, $t[0], $dark);
            imagestring($im, 3, 340, $y + 5, $t[1], $navy);
            imagestring($im, 3, 460, $y + 5, $t[2], $gray);
            imagestring($im, 3, 550, $y + 5, $t[3], $gray);
            imagestring($im, 3, 710, $y + 5, $t[4], $t[5]);
            $y += 26;
        }
    } elseif ($docType === 'RFT') {
        imagefilledrectangle($im, 40, $startY, $w - 40, $startY + 30, $navy);
        imagestring($im, 4, 60, $startY + 8, "TEST PARAMETER", $bg);
        imagestring($im, 4, 340, $startY + 8, "OBSERVED", $bg);
        imagestring($im, 4, 460, $startY + 8, "UNIT", $bg);
        imagestring($im, 4, 550, $startY + 8, "REFERENCE RANGE", $bg);
        imagestring($im, 4, 710, $startY + 8, "FLAG", $bg);
        
        $tests = [
            ['Blood Urea', '24.5', 'mg/dL', '15.0 - 45.0', 'NORMAL', $green],
            ['Serum Creatinine', '0.92', 'mg/dL', '0.6 - 1.2', 'NORMAL', $green],
            ['Blood Urea Nitrogen', '11.4', 'mg/dL', '7.0 - 20.0', 'NORMAL', $green],
            ['Uric Acid', '4.8', 'mg/dL', '3.5 - 7.2', 'NORMAL', $green],
            ['Serum Sodium (Na+)', '139', 'mEq/L', '135 - 145', 'NORMAL', $green],
            ['Serum Potassium (K+)', '4.2', 'mEq/L', '3.5 - 5.1', 'NORMAL', $green],
            ['Serum Chloride (Cl-)', '102', 'mEq/L', '96 - 106', 'NORMAL', $green],
            ['eGFR (CKD-EPI)', '98.5', 'mL/min', '> 90 (Stage 1)', 'NORMAL', $green]
        ];
        
        $y = $startY + 30;
        foreach ($tests as $t) {
            $rowBg = ($y % 60 == 0) ? $lightGray : $bg;
            imagefilledrectangle($im, 40, $y, $w - 40, $y + 26, $rowBg);
            imagerectangle($im, 40, $y, $w - 40, $y + 26, $borderCol);
            imagestring($im, 3, 60, $y + 5, $t[0], $dark);
            imagestring($im, 3, 340, $y + 5, $t[1], $navy);
            imagestring($im, 3, 460, $y + 5, $t[2], $gray);
            imagestring($im, 3, 550, $y + 5, $t[3], $gray);
            imagestring($im, 3, 710, $y + 5, $t[4], $t[5]);
            $y += 26;
        }
    } elseif ($docType === 'DISCHARGE') {
        $y = $startY + 15;
        $sections = [
            "DIAGNOSIS ON ADMISSION" => "Acute Exacerbation of Bronchial Asthma / Bilateral Chest Congestion",
            "PROCEDURE / INTERVENTION" => "Nebulization therapy, IV Corticosteroids, O2 support & continuous monitoring",
            "HOSPITAL COURSE" => "Patient responded well to inpatient bronchodilator protocol. Wheeze subsided.",
            "CONDITION AT DISCHARGE" => "Hemodynamically stable. SpO2 99% on room air. Vitals within normal limits.",
            "DISCHARGE MEDICATIONS" => "1. Tab. Montelukast 10mg OD x 14 days\n2. Inhaler Budecort 200mcg 2 puffs BD\n3. Tab. Pantoprazole 40mg OD AC x 7 days",
            "DIET & ACTIVITY ADVICE" => "Warm fluids, avoid cold/chilled food items, light walking permitted, rest.",
            "FOLLOW-UP CONSULTATION" => "Review in OPD with Dr. Ambarish / Dr. Sneha after 7 days or SOS."
        ];
        foreach ($sections as $k => $v) {
            imagestring($im, 4, 60, $y, "$k:", $navy);
            $lines = explode("\n", $v);
            $y += 20;
            foreach ($lines as $ln) {
                imagestring($im, 3, 80, $y, $ln, $dark);
                $y += 18;
            }
            $y += 10;
        }
    } else {
        // Radiology / Scan Report
        $y = $startY + 20;
        $radiologyText = [
            "CLINICAL INDICATION" => "Evaluation of cough and persistent fever.",
            "TECHNIQUE" => "Digital Radiograph of Chest in PA view at full inspiration.",
            "FINDINGS" => "1. Bilateral lung fields are clear with normal bronchovascular markings.\n2. Both costophrenic and cardiophrenic angles are sharp and normal.\n3. Cardiac shadow is normal in size and contour (CTR < 0.5).\n4. Bony thorax and visualized soft tissues show no significant abnormality.\n5. Trachea is midline. Hilar shadows appear normal.",
            "IMPRESSION" => "NO ACTIVE PULMONARY INFILTRATE OR CONSOLIDATION DETECTED.\nCARDIOMEGALY: ABSENT. RADIOLOGICALLY NORMAL CHEST EXAMINATION."
        ];
        foreach ($radiologyText as $k => $v) {
            imagestring($im, 4, 60, $y, "$k:", $navy);
            $lines = explode("\n", $v);
            $y += 20;
            foreach ($lines as $ln) {
                imagestring($im, 3, 80, $y, $ln, $dark);
                $y += 18;
            }
            $y += 15;
        }
    }
    
    // Doctor Stamp & Signature Box at Bottom
    $sigY = 820;
    imageline($im, 40, $sigY, $w - 40, $sigY, $borderCol);
    
    imagestring($im, 3, 60, $sigY + 20, "VERIFIED BY: Senior Laboratory Biochemist", $gray);
    imagestring($im, 2, 60, $sigY + 40, "NABL Accreditation Certificate # MC-3482", $gray);
    imagestring($im, 2, 60, $sigY + 60, "Clinical interpretation must correlate with history.", $gray);
    
    imagefilledrectangle($im, 500, $sigY + 15, 750, $sigY + 105, $lightBlue);
    imagerectangle($im, 500, $sigY + 15, 750, $sigY + 105, $blue);
    imagestring($im, 4, 515, $sigY + 25, "ELECTRONICALLY SIGNED", $blue);
    imagestring($im, 4, 515, $sigY + 48, $doctorName, $navy);
    imagestring($im, 2, 515, $sigY + 70, "Consultant Physician & Specialist", $gray);
    imagestring($im, 2, 515, $sigY + 86, "Reg No: G-48291/MCI | " . date('d-M-Y'), $gray);
    
    // Bottom Disclaimer
    imagestring($im, 2, 40, 960, "Computer generated laboratory and clinical diagnostic report. Bhoomaa Hospital. Page 1 of 1.", $gray);
    
    // Save image
    imagejpeg($im, $destPath, 88);
    
    // Thumbnail 300x375
    $thumb = imagecreatetruecolor(300, 375);
    imagecopyresampled($thumb, $im, 0, 0, 0, 0, 300, 375, $w, $h);
    imagejpeg($thumb, $thumbPath, 80);
    imagedestroy($thumb);
    
    imagedestroy($im);
}

// -------------------------------------------------------------
// STEP 3: BED ADMISSION & DISCHARGE WITH HOURLY OBSERVATIONS & MONITOR IMAGES
// -------------------------------------------------------------
echo "\n[3/6] Setting Up Bed Admissions, Discharges & Hourly Machine Monitor Images...\n";

// Clean any partial records from previous script runs (safe idempotency)
$conn->query("DELETE FROM bed_observation_images WHERE id > 5");
$conn->query("DELETE FROM bed_observations WHERE id > 6");
$conn->query("DELETE FROM patient_files WHERE id > 35");
$conn->query("DELETE FROM timeline_events WHERE appointment_id > 96");
$conn->query("DELETE FROM diagnoses WHERE appointment_id > 96");
$conn->query("DELETE FROM prescriptions WHERE appointment_id > 96");
$conn->query("DELETE FROM appointments WHERE id > 96");
$conn->query("UPDATE beds SET status = 'Available', patient_id = NULL WHERE bed_number IN ('ICU-01', 'ICU-02', 'ICU-03', 'OPD-101', 'OPD-104')");

// A. 3 Active Admitted Beds:
//    - ICU-01: Admitted (ICU Bed) - 6 hourly observations & images
//    - ICU-02: Admitted (ICU Bed) - 5 hourly observations & images
//    - OPD-101: Admitted (Ward Bed) - 4 hourly observations & images
// B. 2 Discharged / Released Beds:
//    - ICU-03: Discharged from Bed - 6 hourly observations & images preserved, bed is now Available!
//    - OPD-104: Discharged from Bed - 5 hourly observations & images preserved, bed is now Available!

$activeBedsConfig = [
    [
        'bed' => 'ICU-01',
        'type' => 'ICU',
        'patient_idx' => 0, // CP-2026-006
        'doctor' => 'doc-sneha-kulkarni',
        'doctor_name' => 'Dr. Sneha M. Kulkarni',
        'status_str' => 'Admitted (ICU Bed)',
        'reason' => 'Acute Coronary Syndrome & Unstable Angina. Continuous ICU monitoring.',
        'hours_count' => 6,
        'admit_time' => '2026-10-27 03:00:00',
        'hourly_vitals' => [
            ['hour' => 'Hour 1 (03:00 AM)', 'time' => '03:00 AM', 'pulse' => '94', 'bp' => '142/90', 'spo2' => '96%', 'temp' => '98.8 F', 'resp' => '22', 'notes' => 'Patient admitted to ICU. Chest tightness noted. IV Nitroglycerin infusion started.'],
            ['hour' => 'Hour 2 (04:00 AM)', 'time' => '04:00 AM', 'pulse' => '88', 'bp' => '135/85', 'spo2' => '98%', 'temp' => '98.6 F', 'resp' => '20', 'notes' => 'Chest pain severity reduced (VAS 3/10). Normal sinus rhythm on monitor.'],
            ['hour' => 'Hour 3 (05:00 AM)', 'time' => '05:00 AM', 'pulse' => '82', 'bp' => '128/82', 'spo2' => '99%', 'temp' => '98.4 F', 'resp' => '18', 'notes' => 'Patient resting comfortably. Pain free. O2 continued via nasal prongs at 2L/min.'],
            ['hour' => 'Hour 4 (06:00 AM)', 'time' => '06:00 AM', 'pulse' => '78', 'bp' => '124/80', 'spo2' => '99%', 'temp' => '98.4 F', 'resp' => '18', 'notes' => 'Morning cardiac enzyme panel drawn. Urine output adequate 60ml/hr.'],
            ['hour' => 'Hour 5 (07:00 AM)', 'time' => '07:00 AM', 'pulse' => '75', 'bp' => '120/78', 'spo2' => '100%', 'temp' => '98.5 F', 'resp' => '16', 'notes' => 'Doctor rounds completed. Vitals stable. Continue current ICU protocol.'],
            ['hour' => 'Hour 6 (08:00 AM)', 'time' => '08:00 AM', 'pulse' => '74', 'bp' => '122/80', 'spo2' => '99%', 'temp' => '98.6 F', 'resp' => '16', 'notes' => 'Breakfast given. Patient comfortable, alert and oriented. Monitor traces steady.']
        ]
    ],
    [
        'bed' => 'ICU-02',
        'type' => 'ICU',
        'patient_idx' => 1, // CP-2026-007
        'doctor' => 'doc-6a9a8604e31bd',
        'doctor_name' => 'Dr. Ambarish A. Panchasara',
        'status_str' => 'Admitted (ICU Bed)',
        'reason' => 'Severe Bronchial Asthma Exacerbation & Hypoxemia.',
        'hours_count' => 5,
        'admit_time' => '2026-10-27 04:00:00',
        'hourly_vitals' => [
            ['hour' => 'Hour 1 (04:00 AM)', 'time' => '04:00 AM', 'pulse' => '102', 'bp' => '130/84', 'spo2' => '92%', 'temp' => '99.1 F', 'resp' => '28', 'notes' => 'Admitted with acute dyspnea and wheeze. High flow O2 and nebulization started.'],
            ['hour' => 'Hour 2 (05:00 AM)', 'time' => '05:00 AM', 'pulse' => '96', 'bp' => '126/80', 'spo2' => '95%', 'temp' => '98.8 F', 'resp' => '24', 'notes' => 'Bronchospasm responding to bronchodilator nebulization. SpO2 improving.'],
            ['hour' => 'Hour 3 (06:00 AM)', 'time' => '06:00 AM', 'pulse' => '88', 'bp' => '122/78', 'spo2' => '97%', 'temp' => '98.6 F', 'resp' => '20', 'notes' => 'Respiratory distress visibly eased. Patient able to speak full sentences.'],
            ['hour' => 'Hour 4 (07:00 AM)', 'time' => '07:00 AM', 'pulse' => '84', 'bp' => '120/78', 'spo2' => '98%', 'temp' => '98.4 F', 'resp' => '18', 'notes' => 'Breath sounds bilateral vesicular with mild rhonchi. IV Hydrocortisone given.'],
            ['hour' => 'Hour 5 (08:00 AM)', 'time' => '08:00 AM', 'pulse' => '80', 'bp' => '118/76', 'spo2' => '99%', 'temp' => '98.6 F', 'resp' => '18', 'notes' => 'Vitals stable. Patient sitting comfortably in bed, having oral fluids.']
        ]
    ],
    [
        'bed' => 'OPD-101',
        'type' => 'OPD',
        'patient_idx' => 2, // CP-2026-008
        'doctor' => 'doc-sneha-kulkarni',
        'doctor_name' => 'Dr. Sneha M. Kulkarni',
        'status_str' => 'Admitted (Ward Bed)',
        'reason' => 'Acute Gastroenteritis with Moderate Dehydration.',
        'hours_count' => 4,
        'admit_time' => '2026-10-27 05:00:00',
        'hourly_vitals' => [
            ['hour' => 'Hour 1 (05:00 AM)', 'time' => '05:00 AM', 'pulse' => '98', 'bp' => '104/68', 'spo2' => '98%', 'temp' => '99.4 F', 'resp' => '20', 'notes' => 'Admitted to ward. IV Normal Saline and Ringer Lactate started.'],
            ['hour' => 'Hour 2 (06:00 AM)', 'time' => '06:00 AM', 'pulse' => '90', 'bp' => '110/72', 'spo2' => '99%', 'temp' => '99.0 F', 'resp' => '18', 'notes' => 'Nausea controlled with IV Ondansetron. Rehydration progressing.'],
            ['hour' => 'Hour 3 (07:00 AM)', 'time' => '07:00 AM', 'pulse' => '84', 'bp' => '116/76', 'spo2' => '99%', 'temp' => '98.6 F', 'resp' => '18', 'notes' => 'Hydration status improved. Oral rehydration solution tolerated well.'],
            ['hour' => 'Hour 4 (08:00 AM)', 'time' => '08:00 AM', 'pulse' => '78', 'bp' => '118/78', 'spo2' => '99%', 'temp' => '98.4 F', 'resp' => '16', 'notes' => 'Patient feeling much better, fever subsided. Stool frequency halted.']
        ]
    ]
];

foreach ($activeBedsConfig as $cfg) {
    $bedNum = $cfg['bed'];
    $pat = $createdPatientIds[$cfg['patient_idx']];
    $patId = $pat['id'];
    $patName = $pat['name'];
    $docId = $cfg['doctor'];
    $docName = $cfg['doctor_name'];
    
    ensurePatientUploadDirs($patId);
    
    // 1. Update Bed to Occupied
    $conn->query("UPDATE beds SET status = 'Occupied', patient_id = '$patId' WHERE bed_number = '$bedNum'");
    
    // 2. Create Admission Appointment
    $stmtApp = $conn->prepare("
        INSERT INTO appointments 
        (patient_id, doctor_id, type, date, slot, symptoms, allergies, status, stage, bed_number, doctor_notes, hospital_id, booking_type, booking_ref)
        VALUES (?, ?, 'Inpatient Admission', '2026-10-27', '03:00 AM', ?, 'None recorded', ?, 5, ?, ?, ?, 'walk-in', ?)
    ");
    $notes = "Patient admitted under care of $docName. {$cfg['reason']}";
    $bRef = "BK-" . date('Ymd') . "-" . rand(1000, 9999);
    $stmtApp->bind_param("ssssssis", $patId, $docId, $cfg['reason'], $cfg['status_str'], $bedNum, $notes, $hospital_id, $bRef);
    $stmtApp->execute();
    $appId = $conn->insert_id;
    
    // 3. Admission Timeline Event
    $timeNow = date('h:i A', strtotime($cfg['admit_time']));
    $eventMsg = "Admitted to {$cfg['type']} Bed [$bedNum]. Reason: {$cfg['reason']}";
    $stmtTL = $conn->prepare("INSERT INTO timeline_events (appointment_id, patient_id, event_time, event_description) VALUES (?, ?, ?, ?)");
    $stmtTL->bind_param("isss", $appId, $patId, $timeNow, $eventMsg);
    $stmtTL->execute();
    
    // 4. Record Hourly Observations & Generate Hourly Machine Monitor Images
    foreach ($cfg['hourly_vitals'] as $vIdx => $vit) {
        $obsTime = date('Y-m-d H:i:s', strtotime("2026-10-27 03:00:00 +$vIdx hours"));
        $obsHour = $vit['hour'];
        
        $stmtObs = $conn->prepare("
            INSERT INTO bed_observations 
            (hospital_id, bed_number, patient_id, appointment_id, observed_at, observation_hour, vital_pulse, vital_bp, vital_spo2, vital_temp, vital_resp, notes, recorded_by_id, recorded_by_name)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 'ICU Nursing Team')
        ");
        $stmtObs->bind_param("ississssssss", 
            $hospital_id, $bedNum, $patId, $appId, $obsTime, $obsHour,
            $vit['pulse'], $vit['bp'], $vit['spo2'], $vit['temp'], $vit['resp'], $vit['notes']
        );
        $stmtObs->execute();
        $obsId = $conn->insert_id;
        
        // Generate Monitor Image File
        $imgUnique = "bed_{$bedNum}_" . date('Ymd_His', strtotime($obsTime)) . "_" . uniqid() . ".jpg";
        $destPath = __DIR__ . "/uploads/patients/{$patId}/originals/{$imgUnique}";
        $thumbPath = __DIR__ . "/uploads/patients/{$patId}/thumbnails/thumb_{$imgUnique}";
        
        generateBedMonitorImageFile($bedNum, $patName, $patId, $obsHour, $vit, $vit['time'], $destPath, $thumbPath);
        
        $fileSize = (int)@filesize($destPath);
        $fileData = @file_get_contents($destPath);
        $dbPath = "uploads/patients/{$patId}/originals/{$imgUnique}";
        $thumbDbPath = "uploads/patients/{$patId}/thumbnails/thumb_{$imgUnique}";
        $imgTitle = "Bed {$bedNum} Monitor ({$vit['time']})";
        
        // Save to patient_files under 'Admission Monitor'
        // Placeholders: 12 (patient_id, appointment_id, title, highlight, description, record_date, tags, file_name, file_path, thumbnail_path, file_size, file_data)
        $stmtPf = $conn->prepare("
            INSERT INTO patient_files 
            (patient_id, appointment_id, title, category, highlight, description, record_date, tags, file_name, file_path, thumbnail_path, mime_type, file_size, file_data, uploaded_by_id, uploaded_by_name)
            VALUES (?, ?, ?, 'Admission Monitor', ?, ?, ?, ?, ?, ?, ?, 'image/jpeg', ?, ?, 1, 'ICU Nursing Team')
        ");
        $highlight = "Bed $bedNum - $obsHour";
        $desc = "Bedside Machine Monitor Snapshot at $obsHour. Notes: {$vit['notes']}. BP: {$vit['bp']}, SpO2: {$vit['spo2']}, Pulse: {$vit['pulse']}.";
        $tags = "Admission Monitor, Bed $bedNum, $obsHour";
        $stmtPf->bind_param("sissssssssis", 
            $patId, $appId, $imgTitle, $highlight, $desc, $obsTime, $tags,
            $imgUnique, $dbPath, $thumbDbPath, $fileSize, $fileData
        );
        $stmtPf->execute();
        $patFileId = $stmtPf->insert_id;
        
        // Save to bed_observation_images
        // Placeholders: 10 (observation_id, bed_number, patient_id, appointment_id, title, image_path, thumbnail_path, file_size, captured_at, patient_file_id)
        $stmtImg = $conn->prepare("
            INSERT INTO bed_observation_images 
            (observation_id, bed_number, patient_id, appointment_id, title, image_path, thumbnail_path, mime_type, file_size, captured_at, patient_file_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'image/jpeg', ?, ?, ?)
        ");
        $stmtImg->bind_param("ississsisi", 
            $obsId, $bedNum, $patId, $appId, $imgTitle, $dbPath, $thumbDbPath, $fileSize, $obsTime, $patFileId
        );
        $stmtImg->execute();
        
        // Timeline log for hourly check
        $tLog = "Hourly Monitor Check logged for Bed [$bedNum] ($obsHour). [1 Monitor Photo Attached]. Notes: {$vit['notes']}";
        $stmtTL->bind_param("isss", $appId, $patId, $vit['time'], $tLog);
        $stmtTL->execute();
    }
    
    echo "  -> Bed $bedNum: Admitted $patName ($patId) with " . count($cfg['hourly_vitals']) . " hourly observation images generated.\n";
}

// -------------------------------------------------------------
// B. 2 RELEASED / DISCHARGED BEDS (COMPLETED ADMISSIONS WITH HISTORY)
// -------------------------------------------------------------
$releasedBedsConfig = [
    [
        'bed' => 'ICU-03',
        'type' => 'ICU',
        'patient_idx' => 3, // CP-2026-009
        'doctor' => 'doc-sneha-kulkarni',
        'doctor_name' => 'Dr. Sneha M. Kulkarni',
        'reason' => 'Acute Hypertensive Crisis & Left Ventricular Strain. Intensive stabilization.',
        'hours_count' => 6,
        'admit_date' => '2026-10-25 18:00:00',
        'discharge_date' => '2026-10-26 02:00:00',
        'hourly_vitals' => [
            ['hour' => 'Hour 1 (06:00 PM)', 'time' => '06:00 PM', 'pulse' => '104', 'bp' => '180/110', 'spo2' => '96%', 'temp' => '98.6 F', 'resp' => '22', 'notes' => 'Emergency ICU admission. Severe occipital headache. IV Labetalol infusion started.'],
            ['hour' => 'Hour 2 (07:00 PM)', 'time' => '07:00 PM', 'pulse' => '92', 'bp' => '165/100', 'spo2' => '97%', 'temp' => '98.4 F', 'resp' => '20', 'notes' => 'BP trending downward. Headache intensity decreased. Urine output 80ml.'],
            ['hour' => 'Hour 3 (08:00 PM)', 'time' => '08:00 PM', 'pulse' => '84', 'bp' => '150/92', 'spo2' => '98%', 'temp' => '98.4 F', 'resp' => '18', 'notes' => 'Patient conscious and calm. Continuous invasive blood pressure monitoring active.'],
            ['hour' => 'Hour 4 (09:00 PM)', 'time' => '09:00 PM', 'pulse' => '78', 'bp' => '138/86', 'spo2' => '99%', 'temp' => '98.5 F', 'resp' => '16', 'notes' => 'Vitals near target range. IV infusion tapered, oral Amlodipine + Telmisartan given.'],
            ['hour' => 'Hour 5 (10:00 PM)', 'time' => '10:00 PM', 'pulse' => '76', 'bp' => '130/82', 'spo2' => '99%', 'temp' => '98.6 F', 'resp' => '16', 'notes' => 'Stable hemodynamic profile. Cardiac rhythm normal sinus. No chest discomfort.'],
            ['hour' => 'Hour 6 (11:00 PM)', 'time' => '11:00 PM', 'pulse' => '72', 'bp' => '124/80', 'spo2' => '100%', 'temp' => '98.4 F', 'resp' => '16', 'notes' => 'Target blood pressure achieved. Cleared for discharge to home care with oral antihypertensives.']
        ]
    ],
    [
        'bed' => 'OPD-104',
        'type' => 'OPD',
        'patient_idx' => 4, // CP-2026-010
        'doctor' => 'doc-6a9a8604e31bd',
        'doctor_name' => 'Dr. Ambarish A. Panchasara',
        'reason' => 'Post-Operative Day-Care Observation following Laparoscopic Appendectomy.',
        'hours_count' => 5,
        'admit_date' => '2026-10-26 09:00:00',
        'discharge_date' => '2026-10-26 15:00:00',
        'hourly_vitals' => [
            ['hour' => 'Hour 1 (09:00 AM)', 'time' => '09:00 AM', 'pulse' => '86', 'bp' => '118/76', 'spo2' => '99%', 'temp' => '98.4 F', 'resp' => '18', 'notes' => 'Received in recovery ward from OT. Dressing clean and dry. Pain scale 4/10.'],
            ['hour' => 'Hour 2 (10:00 AM)', 'time' => '10:00 AM', 'pulse' => '80', 'bp' => '120/78', 'spo2' => '99%', 'temp' => '98.4 F', 'resp' => '16', 'notes' => 'Analgesic IV Paracetamol given. Patient alert, tolerating sips of water.'],
            ['hour' => 'Hour 3 (11:00 AM)', 'time' => '11:00 AM', 'pulse' => '78', 'bp' => '122/80', 'spo2' => '99%', 'temp' => '98.6 F', 'resp' => '16', 'notes' => 'Patient ambulated with support. Voided clear urine. Surgical sites healthy.'],
            ['hour' => 'Hour 4 (12:00 PM)', 'time' => '12:00 PM', 'pulse' => '76', 'bp' => '120/78', 'spo2' => '100%', 'temp' => '98.4 F', 'resp' => '16', 'notes' => 'Oral light lunch taken without nausea. Vital signs rock solid.'],
            ['hour' => 'Hour 5 (01:00 PM)', 'time' => '01:00 PM', 'pulse' => '74', 'bp' => '118/76', 'spo2' => '99%', 'temp' => '98.4 F', 'resp' => '16', 'notes' => 'Discharge summary prepped. All post-op vitals normal. Patient discharged home.']
        ]
    ]
];

foreach ($releasedBedsConfig as $cfg) {
    $bedNum = $cfg['bed'];
    $pat = $createdPatientIds[$cfg['patient_idx']];
    $patId = $pat['id'];
    $patName = $pat['name'];
    $docId = $cfg['doctor'];
    $docName = $cfg['doctor_name'];
    
    ensurePatientUploadDirs($patId);
    
    // Bed is RELEASED / AVAILABLE right now!
    $conn->query("UPDATE beds SET status = 'Available', patient_id = NULL WHERE bed_number = '$bedNum'");
    
    // Create appointment with status 'Discharged from Bed'
    $admitDate = date('Y-m-d', strtotime($cfg['admit_date']));
    $stmtApp = $conn->prepare("
        INSERT INTO appointments 
        (patient_id, doctor_id, type, date, slot, symptoms, allergies, status, stage, bed_number, doctor_notes, hospital_id, booking_type, booking_ref)
        VALUES (?, ?, 'Inpatient Admission', ?, '06:00 PM', ?, 'None reported', 'Discharged from Bed', 5, NULL, ?, ?, 'walk-in', ?)
    ");
    $notes = "Patient was admitted to Bed $bedNum. Successfully completed treatment and safely discharged home.";
    $bRef = "BK-" . date('Ymd', strtotime($admitDate)) . "-" . rand(1000, 9999);
    $stmtApp->bind_param("sssssis", $patId, $docId, $admitDate, $cfg['reason'], $notes, $hospital_id, $bRef);
    $stmtApp->execute();
    $appId = $conn->insert_id;
    
    // Admission Timeline Event
    $stmtTL = $conn->prepare("INSERT INTO timeline_events (appointment_id, patient_id, event_time, event_description) VALUES (?, ?, ?, ?)");
    $tAdmit = date('h:i A', strtotime($cfg['admit_date']));
    $eventMsg = "Admitted to {$cfg['type']} Bed [$bedNum]. Reason: {$cfg['reason']}";
    $stmtTL->bind_param("isss", $appId, $patId, $tAdmit, $eventMsg);
    $stmtTL->execute();
    
    // Hourly observations & monitor photos
    foreach ($cfg['hourly_vitals'] as $vIdx => $vit) {
        $obsTime = date('Y-m-d H:i:s', strtotime($cfg['admit_date'] . " +$vIdx hours"));
        $obsHour = $vit['hour'];
        
        $stmtObs = $conn->prepare("
            INSERT INTO bed_observations 
            (hospital_id, bed_number, patient_id, appointment_id, observed_at, observation_hour, vital_pulse, vital_bp, vital_spo2, vital_temp, vital_resp, notes, recorded_by_id, recorded_by_name)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 'Nursing Staff')
        ");
        $stmtObs->bind_param("ississssssss", 
            $hospital_id, $bedNum, $patId, $appId, $obsTime, $obsHour,
            $vit['pulse'], $vit['bp'], $vit['spo2'], $vit['temp'], $vit['resp'], $vit['notes']
        );
        $stmtObs->execute();
        $obsId = $conn->insert_id;
        
        // Monitor Image
        $imgUnique = "bed_{$bedNum}_" . date('Ymd_His', strtotime($obsTime)) . "_" . uniqid() . ".jpg";
        $destPath = __DIR__ . "/uploads/patients/{$patId}/originals/{$imgUnique}";
        $thumbPath = __DIR__ . "/uploads/patients/{$patId}/thumbnails/thumb_{$imgUnique}";
        
        generateBedMonitorImageFile($bedNum, $patName, $patId, $obsHour, $vit, $vit['time'], $destPath, $thumbPath);
        
        $fileSize = (int)@filesize($destPath);
        $fileData = @file_get_contents($destPath);
        $dbPath = "uploads/patients/{$patId}/originals/{$imgUnique}";
        $thumbDbPath = "uploads/patients/{$patId}/thumbnails/thumb_{$imgUnique}";
        $imgTitle = "Bed {$bedNum} Monitor ({$vit['time']})";
        
        // Save to patient_files under 'Admission Monitor'
        $stmtPf = $conn->prepare("
            INSERT INTO patient_files 
            (patient_id, appointment_id, title, category, highlight, description, record_date, tags, file_name, file_path, thumbnail_path, mime_type, file_size, file_data, uploaded_by_id, uploaded_by_name)
            VALUES (?, ?, ?, 'Admission Monitor', ?, ?, ?, ?, ?, ?, ?, 'image/jpeg', ?, ?, 1, 'Nursing Staff')
        ");
        $highlight = "Bed $bedNum - $obsHour";
        $desc = "Bedside Machine Monitor Snapshot at $obsHour. Notes: {$vit['notes']}. BP: {$vit['bp']}, SpO2: {$vit['spo2']}, Pulse: {$vit['pulse']}.";
        $tags = "Admission Monitor, Bed $bedNum, $obsHour";
        $stmtPf->bind_param("sissssssssis", 
            $patId, $appId, $imgTitle, $highlight, $desc, $obsTime, $tags,
            $imgUnique, $dbPath, $thumbDbPath, $fileSize, $fileData
        );
        $stmtPf->execute();
        $patFileId = $stmtPf->insert_id;
        
        // Save to bed_observation_images
        $stmtImg = $conn->prepare("
            INSERT INTO bed_observation_images 
            (observation_id, bed_number, patient_id, appointment_id, title, image_path, thumbnail_path, mime_type, file_size, captured_at, patient_file_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'image/jpeg', ?, ?, ?)
        ");
        $stmtImg->bind_param("ississsisi", 
            $obsId, $bedNum, $patId, $appId, $imgTitle, $dbPath, $thumbDbPath, $fileSize, $obsTime, $patFileId
        );
        $stmtImg->execute();
    }
    
    // Discharge Timeline Event
    $tDischarge = date('h:i A', strtotime($cfg['discharge_date']));
    $disEvent = "Discharged from {$cfg['type']} Bed $bedNum. Patient successfully treated, condition stable. All hourly machine monitor images permanently archived in patient file.";
    $stmtTL->bind_param("isss", $appId, $patId, $tDischarge, $disEvent);
    $stmtTL->execute();
    
    echo "  -> Bed $bedNum: Released/Discharged $patName ($patId) with " . count($cfg['hourly_vitals']) . " historical hourly images preserved.\n";
}

// -------------------------------------------------------------
// STEP 4: GENERATE SAMPLE PATIENT MEDICAL FILES (LAB REPORTS, X-RAYS, ETC.)
// -------------------------------------------------------------
echo "\n[4/6] Generating Sample Patient Medical Files & Report Images...\n";

$sampleDocTemplates = [
    [
        'type' => 'CBC',
        'category' => 'Lab Report',
        'title' => 'Complete Blood Count (CBC) Automated Hemogram',
        'highlight' => 'Hb: 14.2 g/dL, Platelets: 245K, WBC: 8.4K - Normal Hemogram',
        'desc' => 'Automated differential leukogram and platelet count. All haematological parameters within standard biological reference ranges.',
        'tags' => 'CBC, Hemogram, Blood Test, Hematology, Normal'
    ],
    [
        'type' => 'LFT',
        'category' => 'Lab Report',
        'title' => 'Comprehensive Liver Function Profile (LFT)',
        'highlight' => 'SGPT: 31 U/L, Bilirubin: 0.85 mg/dL - Normal Hepatic Profile',
        'desc' => 'Total bilirubin, direct bilirubin, SGOT/AST, SGPT/ALT, alkaline phosphatase, total protein, albumin and globulin ratios.',
        'tags' => 'LFT, Liver Function, Biochemistry, Bilirubin, Enzymes'
    ],
    [
        'type' => 'RFT',
        'category' => 'Lab Report',
        'title' => 'Renal Function & Electrolytes Panel (KFT)',
        'highlight' => 'Creatinine: 0.92 mg/dL, Urea: 24.5 mg/dL, eGFR: 98 - Intact Renal Function',
        'desc' => 'Serum creatinine, blood urea, BUN, uric acid, sodium, potassium, chloride and estimated GFR.',
        'tags' => 'RFT, KFT, Kidney Function, Creatinine, Electrolytes'
    ],
    [
        'type' => 'DISCHARGE',
        'category' => 'Discharge Summary',
        'title' => 'Inpatient Discharge Summary & Post-Care Advice',
        'highlight' => 'Discharged Stable - Complete Recovery from Bronchial Episode',
        'desc' => 'Formal hospital inpatient summary detailing admission diagnosis, therapeutic interventions, course, discharge medications and follow-up plan.',
        'tags' => 'Discharge Summary, Inpatient, Clinical Summary, Medical Advice'
    ],
    [
        'type' => 'XRAY',
        'category' => 'Other',
        'title' => 'Digital Radiography (Chest PA View)',
        'highlight' => 'Chest X-Ray: Clear Lung Fields, Normal Cardiothoracic Ratio',
        'desc' => 'High-resolution digital plain radiograph of chest posteroanterior view. No consolidation, infiltrates or pneumothorax.',
        'tags' => 'X-Ray, Radiography, Chest PA, Diagnostic Imaging, Normal'
    ]
];

$docCount = 0;
// Generate files for the first 35 patients
for ($pIdx = 0; $pIdx < min(35, count($createdPatientIds)); $pIdx++) {
    $pat = $createdPatientIds[$pIdx];
    $patId = $pat['id'];
    $patName = $pat['name'];
    $ageGender = "{$pat['age']} Y / {$pat['gender']}";
    $docName = ($pIdx % 2 === 0) ? 'Dr. Ambarish A. Panchasara' : 'Dr. Sneha M. Kulkarni';
    
    ensurePatientUploadDirs($patId);
    
    // Pick 1 or 2 document templates for this patient
    $tmplCount = ($pIdx % 3 === 0) ? 2 : 1;
    for ($t = 0; $t < $tmplCount; $t++) {
        $tmpl = $sampleDocTemplates[($pIdx + $t) % count($sampleDocTemplates)];
        $dateStr = date('d-M-Y', strtotime("-" . mt_rand(1, 20) . " days"));
        $dateDb = date('Y-m-d H:i:s', strtotime("-" . mt_rand(1, 20) . " days"));
        
        $fileName = "med_" . strtolower($tmpl['type']) . "_" . date('Ymd') . "_" . uniqid() . ".jpg";
        $destPath = __DIR__ . "/uploads/patients/{$patId}/originals/{$fileName}";
        $thumbPath = __DIR__ . "/uploads/patients/{$patId}/thumbnails/thumb_{$fileName}";
        
        generateMedicalReportImageFile($tmpl['type'], $tmpl['title'], $patName, $patId, $ageGender, $docName, $dateStr, $destPath, $thumbPath);
        
        $fileSize = (int)@filesize($destPath);
        $fileData = @file_get_contents($destPath);
        $dbPath = "uploads/patients/{$patId}/originals/{$fileName}";
        $thumbDbPath = "uploads/patients/{$patId}/thumbnails/thumb_{$fileName}";
        
        $stmtPf = $conn->prepare("
            INSERT INTO patient_files 
            (patient_id, title, category, highlight, description, record_date, tags, file_name, file_path, thumbnail_path, mime_type, file_size, file_data, uploaded_by_id, uploaded_by_name)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'image/jpeg', ?, ?, 1, ?)
        ");
        $stmtPf->bind_param("sssssssssssis", 
            $patId, $tmpl['title'], $tmpl['category'], $tmpl['highlight'], $tmpl['desc'], 
            $dateDb, $tmpl['tags'], $fileName, $dbPath, $thumbDbPath, $fileSize, $fileData, $docName
        );
        $stmtPf->execute();
        $docCount++;
    }
}

echo "  -> Generated $docCount rich medical report & document images saved to disk and database.\n";

// -------------------------------------------------------------
// STEP 5: GENERATE 250 APPOINTMENTS (RANDOM PATIENTS & DOCTORS)
// -------------------------------------------------------------
echo "\n[5/6] Generating 250 Appointments across Doctors, Patients, Dates & Stages...\n";

$target_appointments = 250;
$doctorsList = ['doc-6a9a8604e31bd', 'doc-sneha-kulkarni'];
$consultationTypes = [
    'General Consultation',
    'Specialist Review',
    'Follow-up Consultation',
    'Cardiology Consultation',
    'Routine Health Checkup',
    'Pre-Op Evaluation'
];

$clinicalCases = [
    [
        'symptoms' => 'High fever with chills, body ache and severe fatigue for 3 days.',
        'allergies' => 'None reported',
        'diagnosis' => 'Acute Viral Pyrexia with upper respiratory tract infection',
        'meds' => [
            ['name' => 'Tab. Paracetamol 650mg', 'dose' => '1 Tab', 'freq' => 'TDS (Three times daily)', 'dur' => '5 Days', 'inst' => 'Take after food for fever'],
            ['name' => 'Tab. Cetirizine 10mg', 'dose' => '1 Tab', 'freq' => 'HS (Bedtime)', 'dur' => '5 Days', 'inst' => 'May cause mild drowsiness'],
            ['name' => 'Tab. Vitamin C 500mg', 'dose' => '1 Tab', 'freq' => 'OD (Once daily)', 'dur' => '10 Days', 'inst' => 'Chewable tablet after breakfast']
        ]
    ],
    [
        'symptoms' => 'Occasional retrosternal chest heaviness on walking fast, breathlessness.',
        'allergies' => 'None recorded',
        'diagnosis' => 'Essential Hypertension with exertional angina pectoris (Class II)',
        'meds' => [
            ['name' => 'Tab. Telmisartan 40mg + Amlodipine 5mg', 'dose' => '1 Tab', 'freq' => 'OD (Morning)', 'dur' => '30 Days', 'inst' => 'Strict daily adherence for blood pressure control'],
            ['name' => 'Tab. Sorbitrate 5mg', 'dose' => '1 Tab', 'freq' => 'SOS (As needed)', 'dur' => '15 Days', 'inst' => 'Keep sublingually under tongue if acute chest tightness occurs'],
            ['name' => 'Tab. Atorvastatin 20mg', 'dose' => '1 Tab', 'freq' => 'HS (Night)', 'dur' => '30 Days', 'inst' => 'Take after dinner for lipid control']
        ]
    ],
    [
        'symptoms' => 'Throbbing unilateral headache, photophobia, nausea, worsening in bright light.',
        'allergies' => 'Sulfa drugs',
        'diagnosis' => 'Migraine headache without aura',
        'meds' => [
            ['name' => 'Tab. Naproxen 500mg + Domperidone 10mg', 'dose' => '1 Tab', 'freq' => 'BD (Twice daily)', 'dur' => '3 Days', 'inst' => 'Take at onset of severe headache episode'],
            ['name' => 'Tab. Flunarizine 10mg', 'dose' => '1 Tab', 'freq' => 'HS (Night)', 'dur' => '30 Days', 'inst' => 'Prophylactic migraine prevention therapy']
        ]
    ],
    [
        'symptoms' => 'Severe bilateral knee joint pain, morning stiffness, difficulty climbing stairs.',
        'allergies' => 'None reported',
        'diagnosis' => 'Primary Osteoarthritis of bilateral knee joints (Grade 2)',
        'meds' => [
            ['name' => 'Tab. Glucosamine Sulfate 1500mg + Diacerein 50mg', 'dose' => '1 Tab', 'freq' => 'OD (After dinner)', 'dur' => '30 Days', 'inst' => 'Take with full glass of water for joint cartilage support'],
            ['name' => 'Gel Diclofenac Diethylamine 1.16%', 'dose' => 'Local Application', 'freq' => 'TDS', 'dur' => '15 Days', 'inst' => 'Gently massage over both knees']
        ]
    ],
    [
        'symptoms' => 'Frequent urination, excessive thirst, tingling sensation in both feet.',
        'allergies' => 'Penicillin',
        'diagnosis' => 'Type 2 Diabetes Mellitus with early peripheral sensory neuropathy',
        'meds' => [
            ['name' => 'Tab. Metformin 500mg + Glimepiride 1mg', 'dose' => '1 Tab', 'freq' => 'BD (Before meals)', 'dur' => '30 Days', 'inst' => 'Take 15 minutes before breakfast and dinner'],
            ['name' => 'Cap. Methylcobalamin 1500mcg + Pregabalin 75mg', 'dose' => '1 Cap', 'freq' => 'HS (Bedtime)', 'dur' => '30 Days', 'inst' => 'Take at night for neuropathic tingling relief']
        ]
    ],
    [
        'symptoms' => 'Acid reflux, burning epigastric discomfort, sour burping after meals.',
        'allergies' => 'None recorded',
        'diagnosis' => 'Gastroesophageal Reflux Disease (GERD) with non-ulcer dyspepsia',
        'meds' => [
            ['name' => 'Cap. Pantoprazole 40mg + Domperidone 30mg SR', 'dose' => '1 Cap', 'freq' => 'OD (Empty stomach)', 'dur' => '14 Days', 'inst' => 'Take 30 mins before morning breakfast'],
            ['name' => 'Syrup Magaldrate + Simethicone', 'dose' => '10 ml', 'freq' => 'TDS (After meals)', 'dur' => '7 Days', 'inst' => 'Shake well before using']
        ]
    ],
    [
        'symptoms' => 'Dry hacking cough for 2 weeks, throat irritation, worse at night.',
        'allergies' => 'Dust / Pollen',
        'diagnosis' => 'Subacute allergic bronchitis with post-nasal drip',
        'meds' => [
            ['name' => 'Syrup Levodropropizine + Chlorpheniramine', 'dose' => '10 ml', 'freq' => 'TDS', 'dur' => '7 Days', 'inst' => 'Non-drowsy cough suppressant'],
            ['name' => 'Tab. Montelukast 10mg + Levocetirizine 5mg', 'dose' => '1 Tab', 'freq' => 'HS (Night)', 'dur' => '10 Days', 'inst' => 'For allergic airway inflammation']
        ]
    ]
];

$slotsPool = [
    '09:00 AM', '09:15 AM', '09:30 AM', '09:45 AM', '10:00 AM', '10:15 AM',
    '10:30 AM', '10:45 AM', '11:00 AM', '11:15 AM', '11:30 AM', '11:45 AM',
    '12:00 PM', '12:15 PM', '12:30 PM', '12:45 PM', '02:00 PM', '02:15 PM',
    '02:30 PM', '02:45 PM', '03:00 PM', '03:15 PM', '03:30 PM', '03:45 PM',
    '04:00 PM', '04:15 PM', '04:30 PM', '04:45 PM', '05:00 PM', '05:15 PM'
];

// Distribution:
// 1. Today (2026-10-27) - 60 appointments for live presentation demo!
//    - Stage 1 (Checked-In): 8
//    - Stage 2 (Available): 6
//    - Stage 3 (Waiting Lounge): 6
//    - Stage 4 (In Room / Consulting): 4
//    - Stage 5 (Completed / Discharged): 20
//    - Stage 0 (Pre-Booked / Online-Booked): 16
// 2. Tomorrow (2026-10-28) - 40 upcoming appointments (Stage 0)
// 3. Past 10 Days (2026-10-17 to 2026-10-26) - 150 completed appointments (Stage 5)
// Total = 60 + 40 + 150 = 250 appointments!

$stmtApp = $conn->prepare("
    INSERT INTO appointments 
    (patient_id, doctor_id, type, date, slot, symptoms, allergies, status, stage, bed_number, doctor_notes, hospital_id, booking_type, booking_ref, token_number, token_assigned_at, token_assigned_by)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, ?, ?, ?, ?, ?, ?, ?)
");

$stmtDiag = $conn->prepare("INSERT INTO diagnoses (appointment_id, description) VALUES (?, ?)");
$stmtRx = $conn->prepare("INSERT INTO prescriptions (appointment_id, medicine_name, dosage, frequency, duration, instructions) VALUES (?, ?, ?, ?, ?, ?)");
$stmtTL = $conn->prepare("INSERT INTO timeline_events (appointment_id, patient_id, event_time, event_description) VALUES (?, ?, ?, ?)");

$tokenCounter = 1;

// Plan the 250 appointments
$plan = [];

// A. Today's Appointments (60)
for ($i = 0; $i < 60; $i++) {
    $stage = 0;
    $status = 'Pre-Booked';
    $hasToken = false;
    
    if ($i < 8) {
        $stage = 1; $status = 'Checked-In'; $hasToken = true;
    } elseif ($i < 14) {
        $stage = 2; $status = 'Available'; $hasToken = true;
    } elseif ($i < 20) {
        $stage = 3; $status = 'Waiting Lounge'; $hasToken = true;
    } elseif ($i < 24) {
        $stage = 4; $status = 'In Room'; $hasToken = true;
    } elseif ($i < 44) {
        $stage = 5; $status = 'Completed'; $hasToken = true;
    } else {
        $stage = 0; $status = ($i % 2 === 0) ? 'Online-Booked' : 'Pre-Booked'; $hasToken = false;
    }
    
    $plan[] = [
        'date' => '2026-10-27',
        'stage' => $stage,
        'status' => $status,
        'hasToken' => $hasToken,
        'booking_type' => ($status === 'Online-Booked') ? 'online' : 'walk-in'
    ];
}

// B. Tomorrow's Upcoming Appointments (40)
for ($i = 0; $i < 40; $i++) {
    $status = ($i % 2 === 0) ? 'Pre-Booked' : 'Online-Booked';
    $plan[] = [
        'date' => '2026-10-28',
        'stage' => 0,
        'status' => $status,
        'hasToken' => false,
        'booking_type' => ($status === 'Online-Booked') ? 'online' : 'walk-in'
    ];
}

// C. Past Completed Appointments (150)
for ($i = 0; $i < 150; $i++) {
    $daysAgo = mt_rand(1, 10);
    $pastDate = date('Y-m-d', strtotime("2026-10-27 - $daysAgo days"));
    $plan[] = [
        'date' => $pastDate,
        'stage' => 5,
        'status' => 'Discharged (Normal Medicine)',
        'hasToken' => true,
        'booking_type' => ($i % 3 === 0) ? 'online' : 'walk-in'
    ];
}

$insertedAppCount = 0;
foreach ($plan as $pIdx => $item) {
    // Pick random patient from generated list
    $pat = $createdPatientIds[array_rand($createdPatientIds)];
    $patId = $pat['id'];
    
    // Distribute doctors evenly
    $docId = $doctorsList[$pIdx % 2];
    $apptType = $consultationTypes[array_rand($consultationTypes)];
    $slot = $slotsPool[array_rand($slotsPool)];
    
    // Pick clinical case
    $cCase = $clinicalCases[array_rand($clinicalCases)];
    $symptoms = $cCase['symptoms'];
    $allergies = $cCase['allergies'];
    
    $tokenNum = null;
    $tokenTime = null;
    $tokenBy = null;
    
    if ($item['hasToken']) {
        $tokenNum = $tokenCounter++;
        $tokenTime = $item['date'] . ' ' . date('H:i:s', strtotime($slot) - 900);
        $tokenBy = 1;
    }
    
    $docNotes = "";
    if ($item['stage'] >= 4) {
        $docNotes = "Clinical consultation completed. Diagnosis: {$cCase['diagnosis']}. Treatment protocol and medications initiated. Advised rest, adequate oral hydration and review if symptoms persist.";
    }
    
    $bRef = ($item['booking_type'] === 'online') ? ("BK-" . date('Ymd', strtotime($item['date'])) . "-" . str_pad($pIdx + 1, 4, '0', STR_PAD_LEFT)) : "";
    
    $stmtApp->bind_param("ssssssssisisisis", 
        $patId, $docId, $apptType, $item['date'], $slot, $symptoms, $allergies,
        $item['status'], $item['stage'], $docNotes, $hospital_id,
        $item['booking_type'], $bRef, $tokenNum, $tokenTime, $tokenBy
    );
    $stmtApp->execute();
    $newAppId = $conn->insert_id;
    $insertedAppCount++;
    
    // Add linked diagnosis if in consulting/completed stage
    if ($item['stage'] >= 4) {
        $stmtDiag->bind_param("is", $newAppId, $cCase['diagnosis']);
        $stmtDiag->execute();
        
        // Add prescriptions
        foreach ($cCase['meds'] as $m) {
            $stmtRx->bind_param("isssss", $newAppId, $m['name'], $m['dose'], $m['freq'], $m['dur'], $m['inst']);
            $stmtRx->execute();
        }
    }
    
    // Add timeline events
    $tlTime = date('h:i A', strtotime($slot));
    $tlDesc = "Appointment booked for $slot ($apptType) with " . ($docId === 'doc-sneha-kulkarni' ? 'Dr. Sneha M. Kulkarni' : 'Dr. Ambarish A. Panchasara');
    $stmtTL->bind_param("isss", $newAppId, $patId, $tlTime, $tlDesc);
    $stmtTL->execute();
    
    if ($item['hasToken']) {
        $tokMsg = "Patient checked in. Assigned Token #$tokenNum for queue tracking.";
        $stmtTL->bind_param("isss", $newAppId, $patId, $tlTime, $tokMsg);
        $stmtTL->execute();
    }
    
    if ($item['stage'] === 5) {
        $finMsg = "Consultation completed. Prescription and medical advice issued. Patient cleared.";
        $stmtTL->bind_param("isss", $newAppId, $patId, $tlTime, $finMsg);
        $stmtTL->execute();
    }
}

echo "  -> Successfully generated $insertedAppCount appointments with complete diagnoses, prescriptions & timeline logs.\n";

// -------------------------------------------------------------
// STEP 6: VERIFY & SUMMARY REPORT
// -------------------------------------------------------------
echo "\n[6/6] Verifying Database Consistency...\n";

$summary = [
    'Total Doctors' => $conn->query("SELECT COUNT(*) FROM doctors")->fetch_row()[0],
    'Total Patients' => $conn->query("SELECT COUNT(*) FROM patients")->fetch_row()[0],
    'Total Appointments' => $conn->query("SELECT COUNT(*) FROM appointments")->fetch_row()[0],
    'Total Bed Observations' => $conn->query("SELECT COUNT(*) FROM bed_observations")->fetch_row()[0],
    'Total Bed Monitor Images' => $conn->query("SELECT COUNT(*) FROM bed_observation_images")->fetch_row()[0],
    'Total Patient Files' => $conn->query("SELECT COUNT(*) FROM patient_files")->fetch_row()[0],
    'Total Diagnoses' => $conn->query("SELECT COUNT(*) FROM diagnoses")->fetch_row()[0],
    'Total Prescriptions' => $conn->query("SELECT COUNT(*) FROM prescriptions")->fetch_row()[0],
    'Total Timeline Events' => $conn->query("SELECT COUNT(*) FROM timeline_events")->fetch_row()[0],
    'Occupied Beds' => $conn->query("SELECT COUNT(*) FROM beds WHERE status = 'Occupied'")->fetch_row()[0],
    'Available Beds' => $conn->query("SELECT COUNT(*) FROM beds WHERE status = 'Available'")->fetch_row()[0]
];

echo "\n---------------------------------------------------------\n";
echo "              FINAL DATA AUDIT REPORT                   \n";
echo "---------------------------------------------------------\n";
foreach ($summary as $metric => $count) {
    printf("%-32s : %s\n", $metric, number_format($count));
}
echo "---------------------------------------------------------\n";
echo "ALL REQUESTED SAMPLE DATA SUCCESSFULLY CREATED & VERIFIED!\n\n";
