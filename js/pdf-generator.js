/**
 * Hospital Management System — Patient Medical Dossier PDF Generator Engine
 * Uses jsPDF to compile patient medical history and images into a branded PDF.
 */

// Dynamically ensure jsPDF is loaded
if (typeof window.jspdf === 'undefined') {
    const script = document.createElement('script');
    script.src = 'https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js';
    document.head.appendChild(script);
}

/**
 * Loads an image from a URL and converts it to a sanitized Base64 JPEG data URL
 * along with its natural dimensions.
 */
async function loadImageAsBase64(url) {
    if (!url) return null;
    return new Promise((resolve) => {
        const img = new Image();
        img.crossOrigin = 'anonymous';
        img.onload = () => {
            try {
                const canvas = document.createElement('canvas');
                const w = img.naturalWidth || img.width || 800;
                const h = img.naturalHeight || img.height || 600;
                canvas.width = w;
                canvas.height = h;
                const ctx = canvas.getContext('2d');
                
                // Draw white background for transparent PNGs
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, canvas.width, canvas.height);
                ctx.drawImage(img, 0, 0);
                
                const dataUrl = canvas.toDataURL('image/jpeg', 0.88);
                resolve({
                    dataUrl: dataUrl,
                    width: w,
                    height: h
                });
            } catch (err) {
                console.warn("Canvas conversion failed for: " + url, err);
                resolve(null);
            }
        };
        img.onerror = () => {
            console.warn("Failed to load image from URL: " + url);
            resolve(null);
        };
        img.src = url;
    });
}

/**
 * Main PDF Generation function for a patient
 */
async function generatePatientPDF(patientId, options = {}) {
    if (!patientId) {
        alert("Patient ID is required to generate PDF.");
        return;
    }

    if (typeof window.jspdf === 'undefined') {
        alert("PDF Engine is initializing. Please tap Export PDF again in 2 seconds.");
        return;
    }

    if (typeof showToast === 'function') {
        showToast('Generating PDF', 'Compiling medical records and high-quality scans...', 'success');
    }

    try {
        let apiUrl = `api/pdf.php?action=get_pdf_data&patient_id=${encodeURIComponent(patientId)}`;
        if (options.appointment_id) apiUrl += `&appointment_id=${encodeURIComponent(options.appointment_id)}`;
        if (options.from_date) apiUrl += `&from_date=${encodeURIComponent(options.from_date)}`;
        if (options.to_date) apiUrl += `&to_date=${encodeURIComponent(options.to_date)}`;

        const res = await fetch(apiUrl);
        if (!res.ok) {
            throw new Error(`Server returned HTTP ${res.status}`);
        }
        const data = await res.json();

        if (data.status !== 'success') {
            throw new Error(data.message || 'Failed to fetch patient records from server.');
        }

        const { jsPDF } = window.jspdf;
        const doc = new jsPDF({
            orientation: 'portrait',
            unit: 'mm',
            format: 'a4',
            compress: true
        });

        const pageWidth = Number(doc.internal.pageSize.getWidth().toFixed(2));
        const pageHeight = Number(doc.internal.pageSize.getHeight().toFixed(2));
        const margin = 20;

        // ================= PAGE 1: COVER PAGE =================
        let currentY = 20;

        // Hospital Logo (dynamic hospital_settings / profile logo with fallback)
        const logoUrl = String(data.hospital?.logo_url || 'images/Logo.png');
        const logoObj = await loadImageAsBase64(logoUrl);
        if (logoObj && logoObj.dataUrl && logoObj.width > 0 && logoObj.height > 0) {
            try {
                const logoMaxW = 36;
                const logoMaxH = 26;
                let logoW = logoMaxW;
                let logoH = (logoObj.height * logoMaxW) / logoObj.width;
                if (logoH > logoMaxH) {
                    logoH = logoMaxH;
                    logoW = (logoObj.width * logoMaxH) / logoObj.height;
                }
                logoW = Math.max(10, Number(logoW.toFixed(2)));
                logoH = Math.max(10, Number(logoH.toFixed(2)));
                const logoX = Number(((pageWidth - logoW) / 2).toFixed(2));
                doc.addImage(logoObj.dataUrl, 'JPEG', logoX, currentY, logoW, logoH, undefined, 'FAST');
                currentY += logoH + 8;
            } catch (e) {
                console.warn("Logo addImage skipped:", e);
                currentY += 15;
            }
        } else {
            currentY += 10;
        }

        // Hospital Name & Details
        const hospName = String(data.hospital?.name || 'Bhooma Medicare Hospital').toUpperCase();
        doc.setFont("helvetica", "bold");
        doc.setFontSize(18);
        doc.setTextColor(15, 23, 42); // slate-900
        doc.text(hospName, pageWidth / 2, currentY, { align: 'center' });
        currentY += 6;

        doc.setFont("helvetica", "normal");
        doc.setFontSize(10);
        doc.setTextColor(100, 116, 139); // slate-500
        const hospAddr = String(data.hospital?.address || 'Multi-Speciality Healthcare Center');
        doc.text(hospAddr, pageWidth / 2, currentY, { align: 'center' });
        currentY += 5;
        
        const hospPhone = String(data.hospital?.phone || '');
        if (hospPhone) {
            doc.text(`Phone: ${hospPhone}`, pageWidth / 2, currentY, { align: 'center' });
            currentY += 8;
        } else {
            currentY += 5;
        }

        // Title Pill
        doc.setDrawColor(226, 232, 240); // slate-200
        doc.setLineWidth(0.5);
        doc.line(margin, currentY, pageWidth - margin, currentY);
        currentY += 9;

        doc.setFont("helvetica", "bold");
        doc.setFontSize(14);
        doc.setTextColor(30, 41, 59); // slate-800
        doc.text("PATIENT MEDICAL DOSSIER & PRESCRIPTIONS", pageWidth / 2, currentY, { align: 'center' });
        currentY += 10;

        // Patient Details Box
        doc.setFillColor(248, 250, 252); // slate-50
        doc.roundedRect(margin, currentY, pageWidth - (margin * 2), 52, 3, 3, 'F');
        doc.setDrawColor(203, 213, 225); // slate-300
        doc.roundedRect(margin, currentY, pageWidth - (margin * 2), 52, 3, 3, 'D');

        let boxY = currentY + 8;
        doc.setFont("helvetica", "bold");
        doc.setFontSize(11);
        doc.setTextColor(15, 23, 42);
        doc.text("PATIENT INFORMATION", margin + 6, boxY);
        boxY += 8;

        doc.setFontSize(9.5);
        const pt = data.patient || {};
        const pName = String(pt.full_name || pt.name || 'Patient');
        const pId = String(pt.id || patientId);
        const pAgeGen = `${pt.age ? pt.age + ' Yrs' : 'N/A'} / ${pt.gender || 'N/A'}`;
        const pBlood = String(pt.blood_group || 'Unknown');
        const pPhone = String(pt.phone || 'N/A');

        doc.setFont("helvetica", "normal");
        doc.setTextColor(71, 85, 105); // slate-600
        doc.text(`Patient Full Name:`, margin + 6, boxY);
        doc.setFont("helvetica", "bold");
        doc.setTextColor(15, 23, 42);
        doc.text(pName, margin + 45, boxY);
        boxY += 7;

        doc.setFont("helvetica", "normal");
        doc.setTextColor(71, 85, 105);
        doc.text(`MRN (Patient ID):`, margin + 6, boxY);
        doc.setFont("helvetica", "bold");
        doc.setTextColor(15, 23, 42);
        doc.text(pId, margin + 45, boxY);
        boxY += 7;

        doc.setFont("helvetica", "normal");
        doc.setTextColor(71, 85, 105);
        doc.text(`Age / Gender:`, margin + 6, boxY);
        doc.setFont("helvetica", "bold");
        doc.setTextColor(15, 23, 42);
        doc.text(pAgeGen, margin + 45, boxY);
        boxY += 7;

        doc.setFont("helvetica", "normal");
        doc.setTextColor(71, 85, 105);
        doc.text(`Blood Group:`, margin + 6, boxY);
        doc.setFont("helvetica", "bold");
        doc.setTextColor(225, 29, 72); // rose-600
        doc.text(pBlood, margin + 45, boxY);

        doc.setFont("helvetica", "normal");
        doc.setTextColor(71, 85, 105);
        doc.text(`Contact:`, margin + 85, boxY);
        doc.setFont("helvetica", "bold");
        doc.setTextColor(15, 23, 42);
        doc.text(pPhone, margin + 102, boxY);

        currentY += 62;

        // Attending Doctors
        if (data.doctors && data.doctors.length > 0) {
            doc.setFont("helvetica", "bold");
            doc.setFontSize(10.5);
            doc.setTextColor(15, 23, 42);
            doc.text("ATTENDING CONSULTANTS & DOCTORS", margin, currentY);
            currentY += 6;

            doc.setFont("helvetica", "normal");
            doc.setFontSize(9);
            doc.setTextColor(51, 65, 85);

            data.doctors.slice(0, 4).forEach((docInfo) => {
                const docName = `• Dr. ${docInfo.name}`;
                const docSpec = docInfo.specialty ? ` — ${docInfo.specialty}` : '';
                doc.text(docName + docSpec, margin + 4, currentY);
                currentY += 5.5;
            });
            currentY += 4;
        }

        // Summary Footnotes on Cover Page
        const totalFiles = (data.files || []).length;
        doc.setFontSize(8.5);
        doc.setTextColor(148, 163, 184); // slate-400
        doc.text(`Generated On: ${data.generated_at || new Date().toLocaleString()}`, margin, pageHeight - 25);
        doc.text(`Generated By: ${data.generated_by || 'Hospital Staff'}`, margin, pageHeight - 20);
        doc.text(`Total Medical Files / Prescriptions Compiled: ${totalFiles}`, margin, pageHeight - 15);

        // ================= PAGE 2+: INDIVIDUAL FILE & IMAGE PAGES =================
        const files = data.files || [];

        for (let i = 0; i < files.length; i++) {
            const f = files[i];

            doc.addPage();
            let pageNum = i + 2;

            // Header band
            doc.setFont("helvetica", "bold");
            doc.setFontSize(8);
            doc.setTextColor(148, 163, 184);
            doc.text(`${hospName}  |  PATIENT: ${pName} (${pId})`, margin, 12);
            doc.text(`PAGE ${pageNum}`, pageWidth - margin, 12, { align: 'right' });

            doc.setDrawColor(241, 245, 249);
            doc.setLineWidth(0.3);
            doc.line(margin, 14, pageWidth - margin, 14);

            // Fetch and render image
            let imgRendered = false;
            let imageBottomY = 20;

            if (!f.is_pdf && f.file_url) {
                const loadedImg = await loadImageAsBase64(f.file_url);

                if (loadedImg && loadedImg.dataUrl && loadedImg.width > 0 && loadedImg.height > 0) {
                    try {
                        const maxW = pageWidth - (margin * 2);
                        const maxH = pageHeight * 0.58; // Allow 58% of page for image

                        let finalW = maxW;
                        let finalH = (loadedImg.height * maxW) / loadedImg.width;

                        if (finalH > maxH) {
                            finalH = maxH;
                            finalW = (loadedImg.width * maxH) / loadedImg.height;
                        }

                        // Strictly ensure sanitized positive numbers
                        finalW = Math.max(20, Number(finalW.toFixed(2)));
                        finalH = Math.max(20, Number(finalH.toFixed(2)));
                        const xPos = Number(((pageWidth - finalW) / 2).toFixed(2));
                        const yPos = 18;

                        // Add Image to PDF
                        doc.addImage(loadedImg.dataUrl, 'JPEG', xPos, yPos, finalW, finalH, undefined, 'FAST');
                        imgRendered = true;
                        imageBottomY = yPos + finalH + 10;
                    } catch (addErr) {
                        console.warn("Failed to add image to PDF:", addErr);
                    }
                }
            }

            // If image could not be loaded or is a PDF document
            if (!imgRendered) {
                const placeholderH = 50;
                doc.setFillColor(241, 245, 249);
                doc.roundedRect(margin, 20, pageWidth - (margin * 2), placeholderH, 3, 3, 'F');
                doc.setDrawColor(203, 213, 225);
                doc.roundedRect(margin, 20, pageWidth - (margin * 2), placeholderH, 3, 3, 'D');

                doc.setFont("helvetica", "bold");
                doc.setFontSize(12);
                doc.setTextColor(225, 29, 72);
                doc.text(f.is_pdf ? "[ PDF Medical Document ]" : "[ Medical Record File ]", pageWidth / 2, 40, { align: 'center' });
                
                doc.setFont("helvetica", "normal");
                doc.setFontSize(9);
                doc.setTextColor(100, 116, 139);
                doc.text("Document stored in digital clinical archive. Please view digital file via system viewer.", pageWidth / 2, 50, { align: 'center' });

                imageBottomY = 20 + placeholderH + 12;
            }

            // Metadata card below image
            let infoY = imageBottomY;
            doc.setDrawColor(226, 232, 240);
            doc.line(margin, infoY, pageWidth - margin, infoY);
            infoY += 7;

            // Document Title
            doc.setFont("helvetica", "bold");
            doc.setFontSize(12);
            doc.setTextColor(15, 23, 42);
            doc.text(String(f.title || 'Doctor Letterhead Pad'), margin, infoY);
            infoY += 6;

            // Category & Date Badge
            doc.setFont("helvetica", "normal");
            doc.setFontSize(9);
            doc.setTextColor(71, 85, 105);
            doc.text(`Category: ${f.category || 'Medical File'}`, margin, infoY);
            
            doc.setFont("helvetica", "bold");
            doc.setTextColor(217, 119, 6); // amber-600
            doc.text(`Date: ${f.record_date || 'N/A'}`, margin + 65, infoY);
            
            doc.setFont("helvetica", "normal");
            doc.setTextColor(71, 85, 105);
            doc.text(`Uploaded By: ${f.uploaded_by_name || 'Hospital Staff'}`, margin + 115, infoY);
            infoY += 6;

            if (f.doctor_name) {
                doc.text(`Consultant: Dr. ${f.doctor_name}`, margin, infoY);
                if (f.appointment_date) {
                    doc.text(`Visit Date: ${f.appointment_date}`, margin + 65, infoY);
                }
                infoY += 6;
            }

            // Clinical Highlight
            if (f.highlight) {
                doc.setFont("helvetica", "bold");
                doc.setTextColor(225, 29, 72); // rose-600
                doc.text(`Clinical Highlight: ${f.highlight}`, margin, infoY);
                infoY += 6;
            }

            // Notes / Description
            if (f.description) {
                doc.setFont("helvetica", "normal");
                doc.setFontSize(8.5);
                doc.setTextColor(51, 65, 85);
                const splitDesc = doc.splitTextToSize(`Notes: ${f.description}`, pageWidth - (margin * 2));
                doc.text(splitDesc, margin, infoY);
            }
        }

        // ================= SAVE / DOWNLOAD =================
        const safePtName = (pt.full_name || pt.name || 'Patient').replace(/[^a-zA-Z0-9_-]/g, '_');
        const fileName = `${safePtName}_${patientId}_Medical_File.pdf`;
        doc.save(fileName);

        if (typeof showToast === 'function') {
            showToast('PDF Exported', `${fileName} downloaded successfully!`, 'success');
        }

    } catch (err) {
        console.error("PDF Generation Error:", err);
        const errMsg = err?.message || 'Unknown error occurred while generating PDF.';
        if (typeof showToast === 'function') {
            showToast('PDF Error', errMsg, 'error');
        } else {
            alert("PDF Export Error: " + errMsg);
        }
    }
}

/**
 * Generates an official CarePulse OS Inpatient / Clinical Discharge Summary PDF
 * using hospital profile metadata, vitals logs, diagnoses, prescriptions, and discharge advice.
 */
async function generateDischargeSummaryPdf(patientId, options = {}) {
    if (!patientId) return;

    try {
        if (typeof window.jspdf === 'undefined' || typeof window.jspdf.jsPDF !== 'function') {
            throw new Error("PDF generator library (jsPDF) is not loaded on this page.");
        }

        if (typeof showToast === 'function') {
            showToast('Generating Discharge PDF', 'Compiling inpatient vitals, diagnoses & discharge advice...', 'info');
        }

        const res = await fetch(`api/pdf.php?action=get_pdf_data&patient_id=${encodeURIComponent(patientId)}`);
        const data = await res.json();
        if (data.status !== 'success') {
            throw new Error(data.message || 'Unable to load clinical discharge data.');
        }

        const { jsPDF } = window.jspdf;
        const doc = new jsPDF({ orientation: 'portrait', unit: 'mm', format: 'a4', compress: true });
        const pageW = Number(doc.internal.pageSize.getWidth().toFixed(2));
        const pageH = Number(doc.internal.pageSize.getHeight().toFixed(2));
        const margin = 16;
        const contentW = pageW - (margin * 2);

        const h = data.hospital || {};
        const pt = data.patient || {};
        const appts = Array.isArray(data.appointments) ? data.appointments : [];
        const obsList = Array.isArray(data.bed_observations) ? data.bed_observations : [];
        const latestAppt = appts[0] || {};
        const latestObs = obsList[0] || {};

        let y = 14;

        // Letterhead Header
        const logoUrl = String(h.logo_url || 'images/Logo.png');
        const logoObj = await loadImageAsBase64(logoUrl);
        if (logoObj && logoObj.dataUrl && logoObj.width > 0 && logoObj.height > 0) {
            try {
                const maxW = 24;
                const maxH = 18;
                let w = maxW;
                let ht = (logoObj.height * maxW) / logoObj.width;
                if (ht > maxH) {
                    ht = maxH;
                    w = (logoObj.width * maxH) / logoObj.height;
                }
                doc.addImage(logoObj.dataUrl, 'JPEG', margin, y, Number(w.toFixed(2)), Number(ht.toFixed(2)), undefined, 'FAST');
            } catch (e) {}
        }

        doc.setFont("helvetica", "bold");
        doc.setFontSize(15);
        doc.setTextColor(24, 32, 38);
        doc.text(String(h.name || 'CarePulse Hospital').toUpperCase(), margin + 28, y + 5);

        doc.setFont("helvetica", "normal");
        doc.setFontSize(8.5);
        doc.setTextColor(92, 100, 112);
        const addrLine = [h.address, h.phone ? `Tel: ${h.phone}` : ''].filter(Boolean).join('  |  ');
        if (addrLine) doc.text(addrLine, margin + 28, y + 10);
        const regLine = [h.registration_no ? `Reg: ${h.registration_no}` : '', h.gst_no ? `GSTIN: ${h.gst_no}` : ''].filter(Boolean).join('  |  ');
        if (regLine) doc.text(regLine, margin + 28, y + 14.5);

        y += 22;
        doc.setDrawColor(168, 67, 42);
        doc.setLineWidth(0.7);
        doc.line(margin, y, pageW - margin, y);
        y += 6;

        // Title Banner
        doc.setFillColor(24, 32, 38);
        doc.roundedRect(margin, y, contentW, 9, 2, 2, 'F');
        doc.setFont("helvetica", "bold");
        doc.setFontSize(11);
        doc.setTextColor(255, 255, 255);
        doc.text("DISCHARGE & CLINICAL SUMMARY", pageW / 2, y + 6, { align: 'center' });
        y += 13;

        function ensureSpace(needed = 24) {
            if (y + needed > pageH - 22) {
                doc.addPage();
                y = 18;
            }
        }

        function sectionTitle(label) {
            ensureSpace(16);
            doc.setFillColor(250, 247, 242);
            doc.roundedRect(margin, y, contentW, 7, 1.5, 1.5, 'F');
            doc.setDrawColor(226, 217, 204);
            doc.roundedRect(margin, y, contentW, 7, 1.5, 1.5, 'D');
            doc.setFont("helvetica", "bold");
            doc.setFontSize(9.5);
            doc.setTextColor(168, 67, 42);
            doc.text(label.toUpperCase(), margin + 3, y + 4.8);
            y += 10;
        }

        // Patient Demographics Box
        const pName = String(pt.full_name || `${pt.name || ''} ${pt.surname || ''}`.trim() || 'Patient');
        const bedLabel = String(options.bedNumber || pt.current_bed || latestAppt.bed_number || latestObs.bed_number || 'OPD / General');
        const dischargedAt = new Date().toLocaleString();

        doc.setFillColor(252, 250, 247);
        doc.roundedRect(margin, y, contentW, 28, 2, 2, 'F');
        doc.setDrawColor(226, 217, 204);
        doc.roundedRect(margin, y, contentW, 28, 2, 2, 'D');

        doc.setFont("helvetica", "bold");
        doc.setFontSize(10);
        doc.setTextColor(24, 32, 38);
        doc.text(`${pName} (${pt.id || patientId})`, margin + 4, y + 6.5);

        doc.setFont("helvetica", "normal");
        doc.setFontSize(8.5);
        doc.setTextColor(75, 85, 99);
        doc.text(`Age / Gender: ${pt.age || '--'} Yrs / ${pt.gender || '--'}   |   Blood Group: ${pt.blood_group || '--'}`, margin + 4, y + 12.5);
        doc.text(`Contact: ${pt.phone || 'N/A'}   |   Bed / Unit: ${bedLabel}`, margin + 4, y + 18);
        doc.text(`Attending Consultant: ${latestAppt.doctor_name ? 'Dr. ' + latestAppt.doctor_name : 'Hospital Duty Team'}   |   Issued: ${dischargedAt}`, margin + 4, y + 23.5);
        y += 33;

        // Diagnoses & Presenting Complaints
        sectionTitle("Diagnosis & Clinical Findings");
        const diags = Array.isArray(latestAppt.diagnoses) && latestAppt.diagnoses.length ? latestAppt.diagnoses.join(', ') : (latestAppt.symptoms || 'Routine clinical evaluation & inpatient observation');
        const allergyText = latestAppt.allergies || 'NKDA / None Reported';
        doc.setFont("helvetica", "bold");
        doc.setFontSize(9);
        doc.setTextColor(24, 32, 38);
        const diagLines = doc.splitTextToSize(`Primary Diagnosis / Complaints: ${diags}`, contentW - 4);
        doc.text(diagLines, margin + 2, y);
        y += diagLines.length * 4.5 + 2;

        doc.setFont("helvetica", "normal");
        doc.setFontSize(8.5);
        doc.setTextColor(185, 28, 28);
        doc.text(`Known Allergies: ${allergyText}`, margin + 2, y);
        y += 7;

        // Discharge Medications
        const meds = Array.isArray(latestAppt.medicines) ? latestAppt.medicines : [];
        if (meds.length > 0) {
            sectionTitle("Discharge Medications (Rx)");
            meds.slice(0, 12).forEach((m, idx) => {
                ensureSpace(8);
                doc.setFont("helvetica", "bold");
                doc.setFontSize(8.5);
                doc.setTextColor(24, 32, 38);
                const medLine = `${idx + 1}. ${m.name || 'Medication'}  -  ${m.dose || m.dosage || ''}  (${m.freq || m.frequency || ''} ${m.days ? 'x ' + m.days + 'd' : ''})`;
                doc.text(medLine.trim(), margin + 3, y);
                y += 4.5;
                if (m.note || m.instructions) {
                    doc.setFont("helvetica", "normal");
                    doc.setFontSize(8);
                    doc.setTextColor(92, 100, 112);
                    doc.text(`    Instructions: ${m.note || m.instructions}`, margin + 3, y);
                    y += 4;
                }
            });
            y += 3;
        }

        // Recent Inpatient Vitals / Monitor Summary
        if (obsList.length > 0) {
            sectionTitle("Inpatient Vitals & Course Summary");
            obsList.slice(0, 6).forEach((obs) => {
                ensureSpace(10);
                const vitalsStr = [
                    obs.vital_bp ? `BP ${obs.vital_bp}` : '',
                    obs.vital_pulse ? `HR ${obs.vital_pulse}bpm` : '',
                    obs.vital_spo2 ? `SpO2 ${obs.vital_spo2}` : '',
                    obs.vital_temp ? `Temp ${obs.vital_temp}F` : '',
                    obs.vital_resp ? `RR ${obs.vital_resp}` : ''
                ].filter(Boolean).join(' | ');
                const stamp = `${obs.observed_date || ''} ${obs.observed_time_12h || ''} (${obs.observation_hour || 'Round'})`.trim();
                doc.setFont("helvetica", "bold");
                doc.setFontSize(8);
                doc.setTextColor(24, 32, 38);
                doc.text(stamp, margin + 3, y);
                doc.setFont("helvetica", "normal");
                doc.setTextColor(75, 85, 99);
                const vText = vitalsStr + (obs.notes ? ` — ${obs.notes}` : '');
                const wrapped = doc.splitTextToSize(vText || 'Vitals stable.', contentW - 6);
                doc.text(wrapped, margin + 3, y + 4);
                y += 4 + wrapped.length * 4 + 2;
            });
            y += 2;
        }

        // Discharge Advice / Plan
        sectionTitle("Discharge Advice & Follow-Up Plan");
        const advice = String(options.dischargeNotes || latestAppt.doctor_notes || 'Patient condition stable on discharge. Continue prescribed medication, maintain hydration, and return immediately if red-flag symptoms appear.');
        doc.setFont("helvetica", "normal");
        doc.setFontSize(9);
        doc.setTextColor(24, 32, 38);
        const adviceLines = doc.splitTextToSize(advice, contentW - 4);
        ensureSpace(adviceLines.length * 4.8 + 18);
        doc.text(adviceLines, margin + 2, y);
        y += adviceLines.length * 4.8 + 10;

        // Signatures & Footer
        if (h.pdf_show_signature_line !== false) {
            ensureSpace(22);
            y += 6;
            doc.setDrawColor(148, 163, 184);
            doc.line(margin, y, margin + 60, y);
            doc.line(pageW - margin - 60, y, pageW - margin, y);
            doc.setFont("helvetica", "bold");
            doc.setFontSize(8);
            doc.setTextColor(75, 85, 99);
            doc.text("Attending Consultant", margin + 12, y + 4.5);
            doc.text("Medical Superintendent / Nurse In-Charge", pageW - margin - 58, y + 4.5);
        }

        const totalPages = doc.internal.getNumberOfPages();
        const footerNote = String(h.pdf_footer_text || 'Computer-generated clinical discharge record • Verify hospital seal if physical copy.');
        for (let i = 1; i <= totalPages; i++) {
            doc.setPage(i);
            doc.setFont("helvetica", "normal");
            doc.setFontSize(7.5);
            doc.setTextColor(148, 163, 184);
            doc.text(`${footerNote}  (Page ${i} of ${totalPages})`, pageW / 2, pageH - 8, { align: 'center' });
        }

        const safePtName = pName.replace(/[^a-zA-Z0-9_-]/g, '_');
        const outFile = `${safePtName}_${patientId}_Discharge_Summary.pdf`;
        doc.save(outFile);

        if (typeof showToast === 'function') {
            showToast('Discharge Summary Saved', `${outFile} downloaded.`, 'success');
        }
    } catch (err) {
        console.error("Discharge PDF Error:", err);
        if (typeof showToast === 'function') {
            showToast('Discharge PDF Error', err?.message || 'Unable to create Discharge Summary PDF.', 'error');
        }
    }
}
window.generateDischargeSummaryPdf = generateDischargeSummaryPdf;
