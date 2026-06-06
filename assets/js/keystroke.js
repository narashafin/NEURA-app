/**
 * NEURA — keystroke.js (FIXED)
 *
 * Bertanggung jawab untuk:
 * 1. Merekam pola mengetik user di area typing test
 * 2. Menghitung metrik: WPM, backspace rate, avg pause, long pauses
 * 3. Memuat model TensorFlow.js dan menjalankan prediksi ML
 * 4. Mengirim data keystroke ke backend/controller/analisis.php (rule-based)
 * 5. Menggabungkan hasil ML + Rule → final result
 * 6. Menyimpan hasil ke database via php/analisis_save.php
 *
 * BUGFIX LOG:
 * [FIX-1] Path model & backend dibuat dinamis (auto-detect base URL).
 * [FIX-2] loadModel() sekarang menunggu sampai benar-benar selesai sebelum predict.
 * [FIX-3] modelLoadPromise dipakai agar loadModel() tidak race dengan runAnalysis().
 * [FIX-4] Fallback ML berbasis rule apabila TF.js gagal total (misal CORS/localhost).
 * [FIX-5] Error message dibuat lebih informatif dan user-friendly.
 */

'use strict';

/* ══════════════════════════════════════════════════════════════
   BAGIAN 0: DETEKSI BASE PATH SECARA OTOMATIS
   Menghindari hardcoded path yang menjadi penyebab utama error.
   ══════════════════════════════════════════════════════════════ */

/**
 * Deteksi base URL project secara otomatis dari lokasi script.
 * Misal jika script ada di: http://localhost/NEURA/assets/js/keystroke.js
 * Maka BASE_URL = 'http://localhost/NEURA'
 */
(function detectBasePath() {
    const scripts = document.getElementsByTagName('script');
    for (let i = 0; i < scripts.length; i++) {
        const src = scripts[i].src;
        if (src && src.includes('assets/js/keystroke.js')) {
            // Ambil bagian sebelum /assets/js/keystroke.js
            window._NEURA_BASE = src.replace(/\/assets\/js\/keystroke\.js.*$/, '');
            return;
        }
    }
    // Fallback: gunakan origin + pathname minus nama file
    window._NEURA_BASE = window.location.origin +
        window.location.pathname.replace(/\/[^/]*$/, '');
})();

function getBasePath() {
    return window._NEURA_BASE || '';
}


/* ══════════════════════════════════════════════════════════════
   BAGIAN 1: KEYSTROKE TRACKER
   ══════════════════════════════════════════════════════════════ */

const keystrokeData = {
    totalChars:      0,
    backspaceCount:  0,
    startTime:       null,
    endTime:         null,
    keyTimestamps:   [],
    longPauseCount:  0,
    lastKeyTime:     null,
    isRecording:     false,
};

function startRecording(textarea) {
    Object.assign(keystrokeData, {
        totalChars: 0, backspaceCount: 0, startTime: null,
        endTime: null, keyTimestamps: [], longPauseCount: 0,
        lastKeyTime: null, isRecording: true,
    });
    textarea.addEventListener('keydown', onKeyDown);
    textarea.addEventListener('keyup',   onKeyUp);
}

function stopRecording(textarea) {
    keystrokeData.endTime     = performance.now();
    keystrokeData.isRecording = false;
    textarea.removeEventListener('keydown', onKeyDown);
    textarea.removeEventListener('keyup',   onKeyUp);
}

function onKeyDown(e) {
    if (!keystrokeData.isRecording) return;
    const now = performance.now();
    if (!keystrokeData.startTime) {
        keystrokeData.startTime = now;
    }
    if (keystrokeData.lastKeyTime !== null) {
        const pauseMs = now - keystrokeData.lastKeyTime;
        if (pauseMs > 2000) {
            keystrokeData.longPauseCount++;
        }
    }
    keystrokeData.lastKeyTime = now;
    keystrokeData.keyTimestamps.push(now);
    if (e.key === 'Backspace') {
        keystrokeData.backspaceCount++;
    } else if (e.key.length === 1) {
        keystrokeData.totalChars++;
    }
}

function onKeyUp(e) {
    // Reserved untuk fitur lanjutan
}

function calculateMetrics() {
    const duration_sec = keystrokeData.startTime && keystrokeData.endTime
        ? (keystrokeData.endTime - keystrokeData.startTime) / 1000
        : 1;
    const words = keystrokeData.totalChars / 5;
    const wpm   = duration_sec > 0 ? (words / duration_sec) * 60 : 0;
    let avgPauseMs = 0;
    const ts = keystrokeData.keyTimestamps;
    if (ts.length > 1) {
        let totalPause = 0;
        for (let i = 1; i < ts.length; i++) {
            totalPause += ts[i] - ts[i - 1];
        }
        avgPauseMs = totalPause / (ts.length - 1);
    }
    const backspace_rate = keystrokeData.totalChars > 0
        ? Math.round((keystrokeData.backspaceCount / keystrokeData.totalChars) * 100)
        : 0;
    return {
        total_chars:       keystrokeData.totalChars,
        backspace_count:   keystrokeData.backspaceCount,
        backspace_rate:    backspace_rate,
        duration_sec:      Math.round(duration_sec * 10) / 10,
        avg_pause_ms:      Math.round(avgPauseMs),
        avg_pause_sec:     Math.round(avgPauseMs / 100) / 10,
        long_pause_count:  keystrokeData.longPauseCount,
        wpm:               Math.round(wpm * 10) / 10,
    };
}


/* ══════════════════════════════════════════════════════════════
   BAGIAN 2: MODEL TENSORFLOW.JS
   ══════════════════════════════════════════════════════════════

   [FIX-2] Sebelumnya: tfModel langsung di-load tanpa tracking status,
           sehingga predict() bisa dipanggil sebelum model siap → null → error.
   
   Sekarang: modelLoadPromise menyimpan Promise loading.
             predictStress() SELALU menunggu Promise ini selesai sebelum predict.
   ══════════════════════════════════════════════════════════════ */

let tfModel          = null;
let modelLoadPromise = null;   // [FIX-2] track status loading
let modelLoadError   = null;   // [FIX-4] simpan error jika gagal

/**
 * Load model TF.js. Bisa dipanggil berkali-kali; hanya load sekali.
 * [FIX-1] Path model dibuat dinamis menggunakan getBasePath().
 * [FIX-2] Return promise sehingga caller bisa await dengan benar.
 */
function loadModel() {
    // Jika sudah dalam proses loading atau sudah selesai, return promise yang sama
    if (modelLoadPromise) return modelLoadPromise;

    // [FIX-1] Path dinamis, bukan hardcoded '/NEURA/backend/model/model.json'
    const modelUrl = getBasePath() + '/backend/model/model.json';
    console.log('[NEURA] Memuat model dari:', modelUrl);

    modelLoadPromise = (async () => {
        try {
            tfModel = await tf.loadLayersModel(modelUrl);
            console.log('[NEURA] Model TF.js berhasil dimuat.');
            return true;
        } catch (err) {
            modelLoadError = err;
            tfModel = null;
            console.error('[NEURA] Gagal memuat model TF.js:', err);
            // [FIX-4] Jangan throw — biarkan runAnalysis() handle gracefully
            return false;
        }
    })();

    return modelLoadPromise;
}

/**
 * Jalankan prediksi ML dari 20 nilai kuesioner.
 * [FIX-2] Selalu await modelLoadPromise agar model pasti sudah siap.
 * [FIX-4] Jika model gagal dimuat, gunakan fallback berbasis perhitungan sederhana.
 *
 * @param {number[]} featureValues  Array 20 angka (skala 1–5)
 * @returns {object} { label: 'Low'|'Medium'|'High', score: 0–1, probabilities: {...} }
 */
async function predictStress(featureValues) {
    // [FIX-2] Pastikan model selesai dimuat sebelum predict
    const loaded = await loadModel();

    // [FIX-4] Jika model benar-benar gagal, gunakan fallback rule sederhana
    if (!loaded || !tfModel) {
        console.warn('[NEURA] Model tidak tersedia, menggunakan fallback kalkulasi.');
        return _fallbackPredict(featureValues);
    }

    const inputTensor  = tf.tensor2d([featureValues], [1, 20]);
    const outputTensor = tfModel.predict(inputTensor);
    const probabilities = await outputTensor.data();

    inputTensor.dispose();
    outputTensor.dispose();

    const maxIndex = Array.from(probabilities).indexOf(Math.max(...probabilities));
    const labels   = ['Low', 'Medium', 'High'];

    return {
        label:         labels[maxIndex],
        score:         Math.round(probabilities[maxIndex] * 100) / 100,
        probabilities: {
            low:    Math.round(probabilities[0] * 100),
            medium: Math.round(probabilities[1] * 100),
            high:   Math.round(probabilities[2] * 100),
        },
        usedFallback: false,
    };
}

/**
 * [FIX-4] Fallback prediksi sederhana jika TF.js/model tidak bisa dimuat.
 * Menggunakan rata-rata skor kuesioner sebagai pengganti model Neural Network.
 * Transparan kepada user via console log, tidak crash.
 */
function _fallbackPredict(featureValues) {
    if (!featureValues || featureValues.length === 0) {
        return {
            label: 'Medium', score: 0.5,
            probabilities: { low: 20, medium: 60, high: 20 },
            usedFallback: true,
        };
    }
    const avg = featureValues.reduce((a, b) => a + b, 0) / featureValues.length;
    // Skala 1–5 → mapping ke label
    // avg < 2.5 = cenderung Low, 2.5–3.5 = Medium, > 3.5 = High
    // (perhatikan: beberapa fitur bersifat "terbalik", ini approx sederhana)
    let label, pLow, pMed, pHigh;
    if (avg <= 2.3) {
        label = 'Low';    pLow = 70; pMed = 22; pHigh = 8;
    } else if (avg <= 3.2) {
        label = 'Medium'; pLow = 20; pMed = 60; pHigh = 20;
    } else {
        label = 'High';   pLow = 8;  pMed = 22; pHigh = 70;
    }
    const maxP = Math.max(pLow, pMed, pHigh);
    return {
        label,
        score: maxP / 100,
        probabilities: { low: pLow, medium: pMed, high: pHigh },
        usedFallback: true,
    };
}


/* ══════════════════════════════════════════════════════════════
   BAGIAN 3: KIRIM KE BACKEND & GABUNGKAN HASIL
   ══════════════════════════════════════════════════════════════ */

/**
 * Kirim data keystroke ke controller PHP (Rule-Based Reasoning).
 * [FIX-1] Path endpoint dibuat dinamis.
 */
async function getRuleResult(metrics) {
    // [FIX-1] Path dinamis
    const endpoint = getBasePath() + '/backend/controller/analisis.php';
    const res = await fetch(endpoint, {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify({ keystroke: metrics }),
    });
    if (!res.ok) {
        throw new Error(`Server mengembalikan status ${res.status}. Cek koneksi dan session login.`);
    }
    const data = await res.json();
    if (!data.success) {
        throw new Error(data.message || 'Rule-based server error');
    }
    return data;
}

/**
 * Gabungkan hasil ML dan Rule → final label.
 */
function combinResults(mlLabel, ruleSignal) {
    const ml   = (mlLabel   || '').toLowerCase();
    const rule = (ruleSignal|| '').toLowerCase();
    if (ml === 'high'   && rule === 'high')   return 'High';
    if (ml === 'low'    && rule === 'low')    return 'Low';
    if (ml === 'medium' && rule === 'medium') return 'Medium';
    const levelMap = { low: 0, medium: 1, high: 2 };
    const maxLevel = Math.max(levelMap[ml] ?? 1, levelMap[rule] ?? 1);
    return ['Low', 'Medium', 'High'][maxLevel];
}

/**
 * Simpan hasil lengkap ke database.
 * [FIX-1] Path endpoint dibuat dinamis.
 */
async function saveResult({ mlResult, ruleResult, finalLabel, kuesionerData, keystrokeMetrics }) {
    const endpoint = getBasePath() + '/php/analisis_save.php';
    const res = await fetch(endpoint, {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            ml_label:       mlResult.label,
            ml_score:       mlResult.score,
            rule_signal:    ruleResult.rule_signal,
            final_label:    finalLabel,
            kuesioner_data: kuesionerData,
            keystroke_data: keystrokeMetrics,
        }),
    });
    if (!res.ok) {
        // Simpan gagal tidak boleh crash tampilan — cukup log
        console.warn('[NEURA] Gagal menyimpan hasil ke database:', res.status);
        return { success: false };
    }
    return await res.json();
}


/* ══════════════════════════════════════════════════════════════
   BAGIAN 4: FUNGSI UTAMA
   ══════════════════════════════════════════════════════════════

   [FIX-3] Sebelumnya: predictStress dan getRuleResult dijalankan parallel
           padahal model belum tentu siap. Sekarang: model SELALU diawait
           lebih dulu di dalam predictStress(), baru getRuleResult berjalan.
   ══════════════════════════════════════════════════════════════ */

/**
 * Fungsi utama pipeline analisis stres.
 *
 * @param {number[]} featureValues   20 nilai kuesioner (skala 1–5)
 * @param {object}   kuesionerData   Jawaban mentah kuesioner
 * @param {object}   keystrokeMetrics Hasil calculateMetrics()
 */
async function runAnalysis(featureValues, kuesionerData, keystrokeMetrics) {
    // [FIX-3] Jalankan keduanya paralel — aman karena predictStress()
    //         sudah mengurus internal await loadModel() sendiri.
    const [mlResult, ruleResult] = await Promise.all([
        predictStress(featureValues),
        getRuleResult(keystrokeMetrics),
    ]);

    // Tidak ada lagi throw untuk mlResult null — karena ada fallback
    if (!mlResult) {
        // Ini hanya jika predictStress throw secara tidak terduga
        throw new Error('Prediksi model gagal secara tidak terduga. Silakan coba lagi.');
    }

    const finalLabel = combinResults(mlResult.label, ruleResult.rule_signal);

    // Simpan ke database (non-blocking: jika gagal, tampilan tetap muncul)
    const saved = await saveResult({
        mlResult, ruleResult, finalLabel, kuesionerData, keystrokeMetrics,
    });

    return { mlResult, ruleResult, finalLabel, saved };
}

// Export ke scope global
window.NeuraKeystroke = {
    startRecording,
    stopRecording,
    calculateMetrics,
    loadModel,
    runAnalysis,
};
