<?php
/**
 * NEURA - rule_stress.php
 * Komponen: Rule-Based Reasoning (RBR)
 *
 * Menerima data keystroke dari user dan menjalankan aturan IF-THEN
 * untuk mendeteksi sinyal stres dari pola mengetik.
 *
 * Referensi jurnal:
 * - Chunawale & Bedekar (2023) - Keystroke ML stress detection
 * - Acien et al. (2022) - Keystroke dynamics as mental fatigue biomarker
 */

/**
 * Fungsi utama: analisis keystroke → sinyal stres
 *
 * @param array $ks  Data keystroke dari JavaScript:
 *   - total_chars    : total karakter yang diketik
 *   - backspace_count: jumlah tombol backspace ditekan
 *   - duration_sec   : durasi mengetik dalam detik
 *   - avg_pause_ms   : rata-rata jeda antar ketukan (milidetik)
 *   - long_pause_count: jumlah jeda > 2 detik
 *   - wpm            : words per minute
 *
 * @return array ['signal' => 'low'|'medium'|'high', 'reasons' => [...], 'score' => 0-100]
 */
function analyzeKeystroke(array $ks): array {
    // Nilai default jika data tidak lengkap
    $total_chars      = max(1, (int)($ks['total_chars']      ?? 1));
    $backspace_count  = max(0, (int)($ks['backspace_count']  ?? 0));
    $duration_sec     = max(1, (float)($ks['duration_sec']   ?? 1));
    $avg_pause_ms     = max(0, (float)($ks['avg_pause_ms']   ?? 0));
    $long_pause_count = max(0, (int)($ks['long_pause_count'] ?? 0));
    $wpm              = max(0, (float)($ks['wpm']            ?? 0));

    // ── Hitung metrik turunan ──────────────────────────────────
    // Backspace rate: persentase kesalahan ketik
    $backspace_rate = ($backspace_count / $total_chars) * 100;

    $reasons = [];   // Penjelasan aturan yang aktif
    $score   = 0;    // Skor stres: 0 (rendah) – 100 (sangat tinggi)

    // ── ATURAN 1: Backspace Rate (indikator kegugupan / kehilangan fokus) ──
    // Referensi: Vizer et al. (2009) – typing error rate berkorelasi dengan stres
    if ($backspace_rate > 25) {
        $score  += 35;
        $reasons[] = "Tingkat kesalahan ketik sangat tinggi ({$backspace_rate}% karakter dihapus)";
    } elseif ($backspace_rate > 15) {
        $score  += 20;
        $reasons[] = "Tingkat kesalahan ketik cukup tinggi ({$backspace_rate}% karakter dihapus)";
    } elseif ($backspace_rate > 8) {
        $score  += 10;
        $reasons[] = "Tingkat kesalahan ketik sedikit di atas normal";
    }

    // ── ATURAN 2: Kecepatan Mengetik / WPM (indikator tekanan mental) ──
    // Stres dapat menyebabkan mengetik lebih lambat (ketidakfokusan)
    // atau lebih cepat-tapi-banyak-salah (gugup/tergesa)
    if ($wpm < 15 && $wpm > 0) {
        $score  += 30;
        $reasons[] = "Kecepatan mengetik sangat lambat ({$wpm} WPM), menandakan kesulitan konsentrasi";
    } elseif ($wpm < 25 && $wpm > 0) {
        $score  += 15;
        $reasons[] = "Kecepatan mengetik di bawah rata-rata ({$wpm} WPM)";
    }

    // ── ATURAN 3: Rata-rata Jeda Antar Ketukan ──────────────────
    // Jeda panjang = keraguan, overthinking, atau kehilangan fokus
    if ($avg_pause_ms > 3000) {
        $score  += 25;
        $reasons[] = "Jeda antar ketukan sangat panjang (rata-rata " . round($avg_pause_ms/1000, 1) . " detik)";
    } elseif ($avg_pause_ms > 1500) {
        $score  += 15;
        $reasons[] = "Jeda antar ketukan di atas normal (rata-rata " . round($avg_pause_ms/1000, 1) . " detik)";
    }

    // ── ATURAN 4: Jumlah Pause Panjang (> 2 detik) ──────────────
    // Banyak pause panjang = pikiran terputus-putus
    if ($long_pause_count >= 5) {
        $score  += 20;
        $reasons[] = "Sering berhenti lama saat mengetik ({$long_pause_count} kali jeda > 2 detik)";
    } elseif ($long_pause_count >= 3) {
        $score  += 10;
        $reasons[] = "Beberapa kali berhenti lama saat mengetik ({$long_pause_count} kali)";
    }

    // ── Tentukan sinyal berdasarkan total skor ───────────────────
    $score = min(100, $score); // cap di 100

    if ($score >= 50) {
        $signal = 'high';
    } elseif ($score >= 25) {
        $signal = 'medium';
    } else {
        $signal = 'low';
        if (empty($reasons)) {
            $reasons[] = "Pola mengetik dalam batas normal";
        }
    }

    return [
        'signal'  => $signal,   // 'low' | 'medium' | 'high'
        'score'   => $score,    // 0–100
        'reasons' => $reasons,  // array penjelasan
        'metrics' => [          // data mentah untuk transparansi
            'backspace_rate'   => round($backspace_rate, 1),
            'wpm'              => round($wpm, 1),
            'avg_pause_sec'    => round($avg_pause_ms / 1000, 2),
            'long_pause_count' => $long_pause_count,
        ],
    ];
}