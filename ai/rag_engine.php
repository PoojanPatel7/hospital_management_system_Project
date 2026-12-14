<?php
// ai/rag_engine.php
// Lightweight Hybrid RAG (Ollama Embeddings + Fast PHP BM25/Keyword Fallback)

require_once __DIR__ . '/system_knowledge.php';
require_once __DIR__ . '/ollama_client.php';

define('RAG_CACHE_FILE', __DIR__ . '/rag_embeddings_cache.json');

function getHospitalKnowledgeChunks() {
    return [
        [
            'id' => 'vitals_thresholds',
            'keywords' => ['bp', 'blood pressure', 'pulse', 'heart rate', 'spo2', 'oxygen', 'temperature', 'temp', 'fever', 'respiratory', 'rr', 'gcs', 'glucose', 'sugar', 'vitals', 'normal range', 'hypoglycemia', 'hypertensive'],
            'text' => "ADULT VITAL SIGNS & EARLY WARNING THRESHOLDS:\n"
                . "• BP: Normal <120/80 mmHg | Stage 1 130-139/80-89 | Stage 2 >=140/90 | Crisis >=180/120 | Hypotension <90/60 (MAP target >=65).\n"
                . "• Heart Rate: Normal 60-100 bpm (Bradycardia <60, Tachycardia >100, Critical <40 or >130).\n"
                . "• SpO2: Normal 95-100% (COPD target 88-92%) | Hypoxia <90% urgent O2 | Severe <85%.\n"
                . "• Temp: Normal 97.0-99.0 F | Fever >=100.4 F | Hyperpyrexia >=104.0 F | Hypothermia <95.0 F.\n"
                . "• Resp Rate: Normal 12-20/min | Tachypnea >=22/min (qSOFA sepsis flag) | GCS <=8 airway alert.\n"
                . "• Glucose: Fasting 70-99 mg/dL | Hypoglycemia <70 (<54 critical -> IV Dextrose) | Diabetes >=126 fasting."
        ],
        [
            'id' => 'lab_ranges',
            'keywords' => ['cbc', 'hemoglobin', 'hb', 'wbc', 'platelet', 'platelets', 'hba1c', 'creatinine', 'bun', 'renal', 'rft', 'kft', 'lft', 'bilirubin', 'ast', 'alt', 'sgot', 'sgpt', 'potassium', 'sodium', 'troponin', 'crp', 'esr', 'd-dimer', 'lipid', 'cholesterol', 'lab', 'blood test'],
            'text' => "CORE LABORATORY REFERENCE RANGES:\n"
                . "• CBC: Hb Men 13.5-17.5 / Women 12.0-15.5 g/dL (<7 transfusion watch); WBC 4,000-11,000/uL; Platelets 150,000-450,000/uL (<100,000 Dengue alert, <20,000 bleed risk).\n"
                . "• Glycemic: HbA1c <5.7% normal | 5.7-6.4% prediabetes | >=6.5% diabetes.\n"
                . "• Renal (RFT): Creatinine 0.6-1.3 mg/dL | BUN 7-20 mg/dL | Na+ 135-145 mEq/L | K+ 3.5-5.0 mEq/L (>6.0 STAT ECG + Calcium Gluconate).\n"
                . "• Hepatic (LFT): Total Bilirubin 0.1-1.2 mg/dL | AST 10-40 U/L | ALT 7-56 U/L | ALP 44-147 U/L | Albumin 3.5-5.0 g/dL.\n"
                . "• Cardiac/Inflammation: Troponin rise indicates acute MI; CRP <5 mg/L; D-dimer <500 ng/mL rules out low-risk VTE/PE; LDL <100 (<70 CAD)."
        ],
        [
            'id' => 'pharmacology_safety',
            'keywords' => ['drug', 'medicine', 'prescription', 'dose', 'dosage', 'allergy', 'allergies', 'interaction', 'contraindication', 'side effect', 'paracetamol', 'ibuprofen', 'nsaid', 'aspirin', 'amoxicillin', 'penicillin', 'metformin', 'warfarin', 'antibiotic', 'od', 'bd', 'tds', 'qid'],
            'text' => "PHARMACOLOGY & SAFE PRESCRIBING RULES:\n"
                . "• Dosing Codes: OD=once/day, BD=twice/day, TDS=3x/day, QID=4x/day, HS=bedtime, SOS/PRN=as needed, STAT=immediately.\n"
                . "• Allergy Cross-Check: Always verify `appointments.allergies`. Penicillin allergy -> avoid Amoxicillin/Ampicillin/Piperacillin.\n"
                . "• Critical Contraindications: Dengue/thrombocytopenia -> AVOID NSAIDs & Aspirin (use Paracetamol only); Warfarin + NSAIDs -> bleeding risk; Metformin -> hold if eGFR <30, sepsis, or contrast CT (48h)."
        ],
        [
            'id' => 'emergency_cardiac',
            'keywords' => ['code blue', 'cardiac arrest', 'cpr', 'aed', 'chest pain', 'acs', 'stemi', 'mi', 'heart attack', 'angina', 'nitroglycerin', 'troponin', 'ecg', 'ekg', 'diaphoresis'],
            'text' => "CARDIAC ARREST & ACUTE CHEST PAIN PROTOCOLS:\n"
                . "• Code Blue (Cardiac Arrest): Unresponsive + no normal breathing -> immediate CPR (100-120/min, 30:2), AED/Defibrillator, Epinephrine 1 mg IV q3-5m, Amiodarone 300 mg IV for refractory VF/pVT -> Cardiology + ICU.\n"
                . "• ACS / Chest Pain: 12-lead ECG <10 min, SpO2 (O2 only if <90%), chewed Aspirin 300-325 mg unless contraindicated/allergic, Nitroglycerin ONLY if SBP >=90 and no PDE5 inhibitor use, Troponin + IV access -> Cardiology / ICU."
        ],
        [
            'id' => 'emergency_neuro_sepsis_allergy',
            'keywords' => ['stroke', 'fast', 'paralysis', 'slurred', 'thrombolysis', 'anaphylaxis', 'allergic reaction', 'epinephrine', 'adrenaline', 'sepsis', 'qsofa', 'lactate', 'shock', 'dengue', 'asthma', 'copd', 'trauma', 'fracture', 'seizure', 'pediatric', 'burn'],
            'text' => "NEURO, SEPSIS, ANAPHYLAXIS & RESPIRATORY PROTOCOLS:\n"
                . "• Acute Stroke (FAST): Check STAT glucose first, urgent non-contrast CT Head (<25m) to rule out hemorrhage, IV thrombolysis window <=4.5h -> Neurology + ICU.\n"
                . "• Anaphylaxis: Epinephrine 0.3-0.5 mg IM (1:1000) anterolateral thigh IMMEDIATELY, high-flow O2, NS bolus -> Emergency Trauma.\n"
                . "• Sepsis (qSOFA >=2: RR>=22, GCS<15, SBP<=100): 1-hour bundle -> blood cultures, lactate, IV broad-spectrum antibiotics, 30 mL/kg crystalloid if hypotensive -> ICU.\n"
                . "• Severe Asthma/COPD: O2 (target 93-95% asthma, 88-92% COPD), Salbutamol+Ipratropium nebulizer, systemic steroid, IV MgSO4 if severe -> Pulmonology.\n"
                . "• Dengue / Hyperpyrexia: Paracetamol only (avoid NSAIDs/Aspirin), monitor platelets & hematocrit."
        ],
        [
            'id' => 'hms_workflows',
            'keywords' => ['opd', 'queue', 'stage', 'check in', 'token', 'qr', 'admission', 'discharge', 'bed', 'icu', 'telemedicine', 'online consultation', 'selfie', 'face', 'geofence', 'college mode', 'client mode', 'workflow', 'how does'],
            'text' => getHospitalWorkflowKnowledge()
        ]
    ];
}

function cosineSimilarity($vecA, $vecB) {
    if (!is_array($vecA) || !is_array($vecB) || count($vecA) !== count($vecB) || empty($vecA)) {
        return 0.0;
    }
    $dot = 0.0;
    $normA = 0.0;
    $normB = 0.0;
    $n = count($vecA);
    for ($i = 0; $i < $n; $i++) {
        $a = (float)$vecA[$i];
        $b = (float)$vecB[$i];
        $dot += $a * $b;
        $normA += $a * $a;
        $normB += $b * $b;
    }
    if ($normA <= 0.0 || $normB <= 0.0) return 0.0;
    return $dot / (sqrt($normA) * sqrt($normB));
}

/**
 * Retrieves top-K relevant clinical/workflow chunks via cached Ollama embeddings (when available)
 * with instant deterministic keyword scoring fallback.
 */
function retrieveRelevantKnowledge($query, $aiConfig = [], $topK = 3) {
    $chunks = getHospitalKnowledgeChunks();
    $qLower = strtolower(trim((string)$query));

    // Attempt semantic retrieval ONLY if local Ollama embedding model is configured & cached/available
    $useEmbeddings = (($aiConfig['provider'] ?? 'ollama') === 'ollama');
    $ollamaUrl = $aiConfig['ollama_url'] ?? OLLAMA_URL;

    if ($useEmbeddings && function_exists('ollamaEmbed')) {
        $cache = [];
        if (file_exists(RAG_CACHE_FILE)) {
            $decoded = json_decode((string)@file_get_contents(RAG_CACHE_FILE), true);
            if (is_array($decoded)) $cache = $decoded;
        }

        // Only embed query if chunk embeddings are already cached OR embedding model is installed
        $canEmbed = !empty($cache['chunks']);
        if (!$canEmbed && function_exists('listOllamaModels')) {
            $installed = listOllamaModels($ollamaUrl);
            foreach ($installed as $m) {
                if (stripos($m, 'embed') !== false) {
                    $canEmbed = true;
                    break;
                }
            }
        }

        if ($canEmbed) {
            $cacheUpdated = false;
            foreach ($chunks as $c) {
                if (empty($cache['chunks'][$c['id']])) {
                    $vec = ollamaEmbed($c['text'], null, $ollamaUrl);
                    if (is_array($vec) && !empty($vec)) {
                        $cache['chunks'][$c['id']] = $vec;
                        $cacheUpdated = true;
                    } else {
                        break;
                    }
                }
            }
            if ($cacheUpdated) {
                @file_put_contents(RAG_CACHE_FILE, json_encode($cache));
            }

            if (count($cache['chunks'] ?? []) === count($chunks)) {
                $qVec = ollamaEmbed($query, null, $ollamaUrl);
                if (is_array($qVec) && !empty($qVec)) {
                    $scored = [];
                    foreach ($chunks as $c) {
                        $sim = cosineSimilarity($qVec, $cache['chunks'][$c['id']]);
                        $scored[] = ['score' => $sim, 'chunk' => $c];
                    }
                    usort($scored, fn($a, $b) => $b['score'] <=> $a['score']);
                    $selected = array_slice($scored, 0, $topK);
                    return implode("\n\n", array_map(fn($s) => $s['chunk']['text'], $selected));
                }
            }
        }
    }

    // Fast deterministic BM25-like keyword scoring fallback (0ms latency)
    $scored = [];
    foreach ($chunks as $idx => $c) {
        $score = 0;
        foreach ($c['keywords'] as $kw) {
            if (strpos($qLower, $kw) !== false) {
                $score += (strpos($kw, ' ') !== false) ? 4 : 2;
            }
        }
        // Slight boost to vitals & pharmacology for generic medical questions
        if ($score === 0 && in_array($c['id'], ['vitals_thresholds', 'pharmacology_safety'], true)) {
            $score = 1;
        }
        $scored[] = ['score' => $score, 'idx' => $idx, 'chunk' => $c];
    }

    usort($scored, function ($a, $b) {
        if ($b['score'] !== $a['score']) return $b['score'] <=> $a['score'];
        return $a['idx'] <=> $b['idx'];
    });

    $picked = array_slice($scored, 0, $topK);
    return implode("\n\n", array_map(fn($item) => $item['chunk']['text'], $picked));
}
