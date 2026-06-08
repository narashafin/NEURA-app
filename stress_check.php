<?php
require_once __DIR__ . '/php/session.php';
require_once __DIR__ . '/php/koneksi.php';
requireLogin('login.html');
$user = getSessionUser();

$db = getDB();
$today_check = $db->prepare('SELECT id, final_label, created_at FROM analisis_results WHERE user_id=? AND DATE(created_at)=CURDATE() ORDER BY created_at DESC LIMIT 1');
$today_check->execute([$user['id']]);
$today_result = $today_check->fetch();

$sudahTes   = (bool)$today_result;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>NEURA — Cek Stres</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"/>
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@600;700;800&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500&display=swap" rel="stylesheet"/>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdn.jsdelivr.net/npm/@tensorflow/tfjs@4.20.0/dist/tf.min.js"></script>
  <link rel="stylesheet" href="assets/css/neura.css"/>
  <style>
    .nav-link { font-size:13px; font-weight:500; color:#94a3b8; padding:6px 14px; border-radius:9999px; transition:all .2s; text-decoration:none; }
    .nav-link:hover { color:#f1f5f9; background:rgba(255,255,255,.06); }
    .nav-link.active { color:#22d3ee; background:rgba(34,211,238,.10); }
    .q-label { font-size:13px; color:#cbd5e1; margin-bottom:6px; display:block; font-weight:500; }
    .q-val { font-size:16px; font-weight:700; color:#22d3ee; min-width:20px; text-align:center; }
    input[type=range] { accent-color:#22d3ee; width:100%; }
    .form-input { width:100%; background:rgba(15,23,42,.9); border:1px solid rgba(255,255,255,.1); border-radius:.75rem; padding:10px 14px; font-size:14px; color:#f1f5f9; outline:none; transition:border-color .15s; }
    .form-input:focus { border-color:rgba(34,211,238,.5); }
    .result-badge { display:inline-flex; align-items:center; gap:8px; padding:8px 24px; border-radius:9999px; font-size:18px; font-weight:700; }
    .low-badge    { background:rgba(34,197,94,.15);  color:#86efac; border:1px solid rgba(34,197,94,.3); }
    .medium-badge { background:rgba(251,191,36,.15); color:#fde68a; border:1px solid rgba(251,191,36,.3); }
    .high-badge   { background:rgba(239,68,68,.15);  color:#fca5a5; border:1px solid rgba(239,68,68,.3); }
    .prob-bar { height:6px; border-radius:9999px; background:rgba(255,255,255,.1); overflow:hidden; }
    .prob-fill { height:100%; background:linear-gradient(90deg,#22d3ee,#a78bfa); border-radius:9999px; transition:width .6s ease; }
  </style>
</head>
<body class="neura-bg min-h-screen text-slate-100">

<div class="fixed inset-0 -z-10 overflow-hidden pointer-events-none">
  <div class="orb orb-cyan"   style="top:-5%;right:5%;width:500px;height:500px;opacity:.08"></div>
  <div class="orb orb-violet" style="bottom:0;left:-5%;width:400px;height:400px;opacity:.08"></div>
  <div class="grid-overlay"></div>
</div>

<header class="sticky top-0 z-40 border-b border-white/[.07] bg-slate-950/80 backdrop-blur-xl" id="siteHeader">
  <nav class="mx-auto flex w-full max-w-7xl items-center justify-between px-6 py-3">
    <div class="flex items-center gap-8">
      <a href="index.php" class="neura-logo text-xl">NEURA</a>
      <div class="hidden md:flex items-center gap-1">
        <a href="dashboard.php"    class="nav-link">Dashboard</a>
        <a href="history.php"      class="nav-link">Riwayat</a>
        <a href="stress_check.php" class="nav-link active">Cek Stres</a>
      </div>
    </div>
    <div class="flex items-center gap-3">
      <span class="hidden md:block text-sm text-slate-400"><?= htmlspecialchars($user['name']) ?></span>
      <a href="php/logout.php" class="hidden md:inline-flex text-sm font-medium text-slate-400 border border-white/10 px-4 py-1.5 rounded-full hover:border-rose-400/40 hover:text-rose-300 transition-colors">Keluar</a>
      <button class="burger-btn md:hidden" id="burgerBtn" aria-label="Menu">
        <span></span><span></span><span></span>
      </button>
    </div>
  </nav>
  <div class="mobile-menu md:hidden" id="mobileMenu">
    <a href="dashboard.php"    class="nav-link">Dashboard</a>
    <a href="history.php"      class="nav-link">Riwayat</a>
    <a href="stress_check.php" class="nav-link active">Cek Stres</a>
    <div class="border-t border-white/[.07] mt-2 pt-2 flex items-center justify-between px-2">
      <span class="text-sm text-slate-400"><?= htmlspecialchars($user['name']) ?></span>
      <a href="php/logout.php" class="text-sm text-rose-300 hover:text-rose-200">Keluar</a>
    </div>
  </div>
  <script>
    document.getElementById('burgerBtn').addEventListener('click',function(){
      document.getElementById('mobileMenu').classList.toggle('open');
    });
  </script>
</header>

<main class="mx-auto max-w-7xl px-4 md:px-6 py-8">

<!-- ══════════════════════════════════════════════
     PANEL: SUDAH TES HARI INI
     Ditampilkan oleh PHP jika $today_result ada.
     Disembunyikan via inline style oleh JS saat "Tes Ulang" diklik.
══════════════════════════════════════════════ -->
<?php if ($sudahTes): ?>
<div id="panelSudahTes" class="space-y-6">
  <div class="text-center">
    <p class="text-slate-400 text-sm mb-1">Hasil tes hari ini</p>
    <h1 class="font-display text-3xl font-bold text-white mb-6">Kamu sudah cek stres hari ini</h1>
    <span class="result-badge <?= strtolower($today_result['final_label']) ?>-badge">
      <?= htmlspecialchars($today_result['final_label']) ?>
    </span>
    <p class="text-slate-400 text-sm mt-3"><?= date('H:i', strtotime($today_result['created_at'])) ?> WIB</p>
  </div>
  <div class="neura-card p-6 text-center">
    <p class="text-slate-400 text-sm mb-4">Kamu hanya bisa melakukan tes sekali per hari untuk hasil yang akurat.</p>
    <div class="flex justify-center gap-3 flex-wrap">
      <a href="dashboard.php" class="text-sm font-medium px-5 py-2.5 rounded-full border border-white/10 text-slate-300 hover:bg-white/5 transition-colors">Kembali ke Dashboard</a>
      <button id="btnRetestAnyway" class="text-sm font-medium px-5 py-2.5 rounded-full border border-violet-400/30 bg-violet-400/10 text-violet-300 hover:bg-violet-400/20 transition-colors">Tes Ulang</button>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- ══════════════════════════════════════════════
     PANEL: FORM TES
     Tersembunyi lewat inline style jika sudah tes.
     Semua navigasi step pakai inline style.display juga.
══════════════════════════════════════════════ -->
<div id="panelTes" style="<?= $sudahTes ? 'display:none;' : '' ?>" class="space-y-6">

  <!-- Header info -->
  <div class="text-center mb-2">
    <p class="text-xs text-slate-400 uppercase tracking-widest mb-3 font-semibold">Analisis Stres Multi-Modal</p>
    <h1 class="font-display text-3xl font-bold text-white mb-2">Cek Tingkat Stres Kamu</h1>
    <p class="text-slate-400 text-sm max-w-md mx-auto">Kuesioner psikologis diproses model Neural Network, pola mengetik diproses Rule-Based Reasoning.</p>
  </div>

  <!-- Progress bar -->
  <div class="neura-card p-4" id="progressCard">
    <div class="flex justify-between mb-2">
      <span class="text-xs text-slate-400 font-medium">Progres</span>
      <span id="progressLabel" class="text-xs text-cyan-300 font-medium">Langkah 1 dari 3</span>
    </div>
    <div class="w-full bg-slate-800 rounded-full h-1.5">
      <div id="progressBar" class="bg-gradient-to-r from-cyan-400 to-violet-500 h-1.5 rounded-full transition-all duration-500" style="width:33%"></div>
    </div>
  </div>

  <!-- ── LANGKAH 1: KUESIONER ───────────────────── -->
  <div id="step1" class="neura-card p-6">
    <div class="flex items-center gap-3 mb-5">
      <span class="flex items-center justify-center w-8 h-8 rounded-full bg-cyan-400/20 text-cyan-300 text-sm font-bold">1</span>
      <div>
        <h2 class="font-semibold text-white">Kuesioner Psikologis</h2>
        <p class="text-xs text-slate-400">Geser slider sesuai kondisimu. Skala 1 (Sangat Rendah) sampai 5 (Sangat Tinggi).</p>
      </div>
    </div>

    <div class="space-y-5">
    <?php
    $questions = [
      ['anxiety_level','Tingkat kecemasan','Seberapa sering merasa cemas?'],
      ['self_esteem','Kepercayaan diri','(1=rendah, 5=tinggi)'],
      ['mental_health_history','Riwayat kesehatan mental','(1=tidak pernah, 5=sering)'],
      ['depression','Gejala depresi','Seberapa sering merasa sedih/hampa?'],
      ['headache','Frekuensi sakit kepala','Seberapa sering sakit kepala?'],
      ['blood_pressure','Tekanan darah','(1=rendah, 5=sering naik)'],
      ['sleep_quality','Kualitas tidur','(1=sangat buruk, 5=sangat baik)'],
      ['breathing_problem','Masalah pernapasan','Seberapa sering sesak napas?'],
      ['noise_level','Kebisingan lingkungan','Seberapa bising lingkungan belajarmu?'],
      ['living_conditions','Kondisi tempat tinggal','(1=buruk, 5=sangat baik)'],
      ['safety','Rasa aman','(1=tidak aman, 5=sangat aman)'],
      ['basic_needs','Kebutuhan dasar terpenuhi','(1=tidak, 5=sangat terpenuhi)'],
      ['academic_performance','Performa akademik','(1=sangat buruk, 5=sangat baik)'],
      ['study_load','Beban belajar/tugas','Seberapa berat beban tugasmu?'],
      ['teacher_student_relationship','Hubungan dosen-mahasiswa','(1=buruk, 5=sangat baik)'],
      ['future_career_concerns','Kekhawatiran karir','Seberapa khawatir soal masa depan?'],
      ['social_support','Dukungan sosial','(1=sedikit, 5=banyak)'],
      ['peer_pressure','Tekanan teman sebaya','Seberapa besar tekanan dari lingkungan sosial?'],
      ['extracurricular_activities','Aktivitas di luar kuliah','(1=tidak aktif, 5=sangat aktif)'],
      ['bullying','Pengalaman perundungan','(1=tidak pernah, 5=sangat sering)'],
    ];
    $cats    = [0=>'Faktor Psikologis',4=>'Faktor Fisiologis',8=>'Faktor Lingkungan',12=>'Faktor Akademik',16=>'Faktor Sosial'];
    $currCat = '';
    foreach ($questions as $i => $q):
      if (isset($cats[$i])):
        if ($currCat) echo '</div></div>';
        $currCat = $cats[$i];
        echo '<div><p class="text-xs font-semibold text-violet-300 uppercase tracking-wider mb-3">'.$cats[$i].'</p><div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-4">';
      endif;
    ?>
      <div>
        <label class="q-label">
          <?= htmlspecialchars($q[1]) ?>
          <span class="text-slate-500 text-xs ml-1">(<?= htmlspecialchars($q[2]) ?>)</span>
        </label>
        <div class="flex items-center gap-3">
          <span class="text-xs text-slate-500">1</span>
          <input type="range" class="q-slider" data-field="<?= $q[0] ?>" min="1" max="5" step="1" value="3"
            oninput="this.parentElement.querySelector('.q-val').textContent=this.value"/>
          <span class="text-xs text-slate-500">5</span>
          <span class="q-val">3</span>
        </div>
      </div>
    <?php endforeach; echo '</div></div>'; ?>
    </div>

    <button id="btnToTyping" class="neura-btn w-full py-3 text-sm font-semibold mt-6">
      Lanjut ke Tes Mengetik →
    </button>
  </div>

  <!-- ── LANGKAH 2: TYPING TEST ─────────────────── -->
  <div id="step2" style="display:none;" class="neura-card p-6">
    <div class="flex items-center justify-between mb-1">
      <div class="flex items-center gap-3">
        <span class="flex items-center justify-center w-8 h-8 rounded-full bg-cyan-400/20 text-cyan-300 text-sm font-bold">2</span>
        <div>
          <h2 class="font-semibold text-white">Tes Mengetik</h2>
          <p class="text-xs text-slate-400">Ketik ulang teks di bawah ini secara alami.</p>
        </div>
      </div>
      <button id="btnBackToKuesioner" class="text-xs text-slate-400 hover:text-white transition-colors px-3 py-1.5 rounded-full border border-white/10 hover:border-white/20">
        ← Kembali
      </button>
    </div>

    <div class="bg-slate-800/60 rounded-xl p-4 border border-white/10 mt-4">
      <p class="text-xs text-slate-400 mb-2 font-medium uppercase tracking-wider">Teks Referensi</p>
      <p id="refText" class="text-slate-100 text-sm leading-relaxed font-mono select-none"></p>
    </div>

    <div class="mt-4">
      <label class="text-xs text-slate-400 font-medium uppercase tracking-wider block mb-2">Ketik di sini</label>
      <textarea id="typingArea" rows="5"
        class="form-input resize-none font-mono text-sm"
        placeholder="Mulai mengetik di sini..."></textarea>
      <div class="flex justify-between mt-2">
        <span id="typingStatus" class="text-xs text-slate-500">Mulai mengetik untuk memulai rekaman</span>
        <span id="typingProgress" class="text-xs text-slate-500">0 / 180 karakter</span>
      </div>
    </div>

    <div class="grid grid-cols-3 gap-3 mt-4">
      <div class="bg-slate-800/50 rounded-xl p-3 text-center">
        <p class="text-xs text-slate-400 mb-1">WPM</p>
        <p id="liveWpm" class="text-xl font-bold text-cyan-300">0</p>
      </div>
      <div class="bg-slate-800/50 rounded-xl p-3 text-center">
        <p class="text-xs text-slate-400 mb-1">Backspace</p>
        <p id="liveBackspace" class="text-xl font-bold text-violet-300">0</p>
      </div>
      <div class="bg-slate-800/50 rounded-xl p-3 text-center">
        <p class="text-xs text-slate-400 mb-1">Jeda Panjang</p>
        <p id="livePause" class="text-xl font-bold text-amber-300">0</p>
      </div>
    </div>

    <button id="btnAnalyze" class="neura-btn w-full py-3 text-sm font-semibold mt-4" disabled>
      Analisis Sekarang
    </button>
  </div>

  <!-- ── LANGKAH 3: HASIL ───────────────────────── -->
  <div id="step3" style="display:none;">

    <!-- Loading spinner -->
    <div id="loadingBox" style="display:none;" class="neura-card p-12 text-center">
      <div class="flex flex-col items-center gap-4">
        <div class="w-10 h-10 border-4 border-cyan-400/30 border-t-cyan-400 rounded-full animate-spin"></div>
        <p id="loadingText" class="text-slate-400 text-sm">Memuat model AI...</p>
      </div>
    </div>

    <!-- Kotak hasil -->
    <div id="resultBox" style="display:none;" class="neura-card p-6">
      <div class="text-center mb-6">
        <p class="text-xs text-slate-400 uppercase tracking-wider mb-3 font-semibold">Hasil Analisis</p>
        <span id="resultBadge" class="result-badge"></span>
        <p id="resultDesc" class="text-slate-300 text-sm mt-3 max-w-sm mx-auto leading-relaxed"></p>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-5">
        <div class="bg-slate-800/50 rounded-xl p-4 border border-white/[.05]">
          <p class="text-xs text-slate-400 font-semibold uppercase tracking-wider mb-3">Neural Network (Kuesioner)</p>
          <div id="mlResultArea"></div>
        </div>
        <div class="bg-slate-800/50 rounded-xl p-4 border border-white/[.05]">
          <p class="text-xs text-slate-400 font-semibold uppercase tracking-wider mb-3">Rule-Based (Pola Mengetik)</p>
          <div id="ruleResultArea"></div>
        </div>
      </div>

      <div id="saranBox" class="rounded-xl p-4 border text-sm leading-relaxed mb-5"></div>

      <div class="text-center">
        <button id="btnRetestResult" class="text-xs text-slate-500 hover:text-slate-300 transition-colors px-4 py-2 rounded-full border border-white/[.08] hover:border-white/20">
          Tes Ulang
        </button>
      </div>
    </div>
  </div>

</div><!-- /panelTes -->
</main>

<script src="assets/js/keystroke.js"></script>
<script>
'use strict';

/* ─────────────────────────────────────────────────────────
   HELPER: show/hide elemen via inline style.display
   Ini TIDAK bisa di-override oleh Tailwind atau CSS apapun
   kecuali jika ada !important — jauh lebih reliable.
───────────────────────────────────────────────────────── */
function elShow(id, displayType) {
  const el = document.getElementById(id);
  if (el) el.style.display = displayType || 'block';
}
function elHide(id) {
  const el = document.getElementById(id);
  if (el) el.style.display = 'none';
}

/* ─────────────────────────────────────────────────────────
   TEKS REFERENSI ACAK
───────────────────────────────────────────────────────── */
const REF_TEXTS = [
  'Kehidupan mahasiswa penuh dengan tekanan akademik dan sosial yang perlu dikelola dengan baik. Menjaga keseimbangan antara belajar dan istirahat adalah kunci untuk menjaga kesehatan mental yang optimal.',
  'Setiap hari kita dihadapkan pada berbagai pilihan yang memerlukan pertimbangan matang. Kemampuan mengelola waktu dengan efektif membantu mengurangi rasa cemas dan meningkatkan produktivitas secara keseluruhan.',
  'Tidur yang cukup dan berkualitas sangat penting bagi fungsi otak dan kesehatan emosional. Para ahli merekomendasikan tujuh hingga delapan jam tidur setiap malam untuk mendukung kinerja akademik yang baik.',
  'Teknologi digital memberikan kemudahan akses informasi, namun juga membawa tantangan baru berupa kecanduan layar dan gangguan fokus. Penting bagi kita untuk mengatur penggunaan perangkat secara bijak setiap harinya.',
  'Olahraga rutin terbukti secara ilmiah dapat menurunkan kadar kortisol dalam tubuh dan meningkatkan suasana hati. Bahkan berjalan kaki selama tiga puluh menit setiap hari sudah cukup memberikan manfaat nyata bagi kesehatan.',
  'Membaca buku secara rutin melatih kemampuan konsentrasi dan memperluas wawasan kita tentang dunia. Kebiasaan membaca sebelum tidur juga membantu menenangkan pikiran setelah menjalani hari yang panjang dan melelahkan.',
  'Komunikasi yang terbuka dengan keluarga dan teman dekat membantu meringankan beban pikiran yang sedang kita hadapi. Dukungan sosial merupakan salah satu faktor terpenting dalam menjaga kesehatan mental seseorang.',
  'Deadline tugas dan ujian yang bertumpuk sering menjadi sumber stres utama bagi mahasiswa di seluruh dunia. Membuat jadwal belajar yang terstruktur dan realistis dapat membantu menghadapi tekanan tersebut dengan lebih tenang.',
];
function pickRandomText() {
  return REF_TEXTS[Math.floor(Math.random() * REF_TEXTS.length)];
}

/* ─────────────────────────────────────────────────────────
   STATE
───────────────────────────────────────────────────────── */
let savedKuesionerValues = null;
let savedKuesionerRaw    = null;
let typingStarted        = false;

const typingArea = document.getElementById('typingArea');
const btnAnalyze = document.getElementById('btnAnalyze');

/* ─────────────────────────────────────────────────────────
   NAVIGASI ANTAR LANGKAH
   Semua menggunakan style.display langsung — tidak ada
   ketergantungan pada Tailwind class atau CSS class custom.
───────────────────────────────────────────────────────── */
function setProgress(n) {
  const widths = ['33%', '66%', '100%'];
  document.getElementById('progressBar').style.width = widths[n - 1];
  document.getElementById('progressLabel').textContent = `Langkah ${n} dari 3`;
}

function showStep(n) {
  // Sembunyikan semua step terlebih dahulu
  elHide('step1');
  elHide('step2');
  elHide('step3');
  // Tampilkan step yang diminta
  elShow('step' + n, 'block');
  setProgress(n);
  // Scroll ke progress bar (dengan offset sticky header)
  requestAnimationFrame(() => {
    const card   = document.getElementById('progressCard');
    const header = document.getElementById('siteHeader');
    if (card && header) {
      const top = card.getBoundingClientRect().top + window.scrollY - header.offsetHeight - 8;
      window.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
    } else {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    }
  });
}

/* ─────────────────────────────────────────────────────────
   LANGKAH 1 → 2: Simpan nilai kuesioner, inisialisasi typing
───────────────────────────────────────────────────────── */
document.getElementById('btnToTyping').addEventListener('click', function() {
  // Kumpulkan nilai slider
  savedKuesionerValues = [];
  savedKuesionerRaw    = {};
  document.querySelectorAll('.q-slider').forEach(function(s) {
    var val = parseInt(s.value, 10);
    savedKuesionerRaw[s.dataset.field] = val;
    savedKuesionerValues.push(val);
  });

  // Set teks referensi acak
  document.getElementById('refText').textContent = pickRandomText();

  // Tampilkan step 2
  showStep(2);

  // Init keystroke recorder + preload model setelah render
  // [FIX] loadModel() sekarang me-return Promise dan disimpan di modelLoadPromise internal.
  //       Ini memastikan model sudah dalam proses loading saat user mengetik,
  //       sehingga saat "Analisis" diklik, model sudah (atau hampir) siap.
  setTimeout(function() {
    try { NeuraKeystroke.startRecording(typingArea); } catch(e) { console.warn('startRecording:', e); }
    try {
      // Mulai loading model di background — tidak perlu await di sini.
      // predictStress() di keystroke.js yang akan await hasilnya saat diperlukan.
      NeuraKeystroke.loadModel();
    } catch(e) { console.warn('loadModel:', e); }
  }, 100);
});

/* ─────────────────────────────────────────────────────────
   LANGKAH 2 → 1: Kembali (jawaban kuesioner tetap tersimpan)
───────────────────────────────────────────────────────── */
document.getElementById('btnBackToKuesioner').addEventListener('click', function() {
  try { NeuraKeystroke.stopRecording(typingArea); } catch(e) {}
  typingStarted        = false;
  typingArea.value     = '';
  document.getElementById('typingStatus').textContent   = 'Mulai mengetik untuk memulai rekaman';
  document.getElementById('typingStatus').style.color   = '';
  document.getElementById('typingProgress').textContent = '0 / 180 karakter';
  btnAnalyze.disabled  = true;
  showStep(1);
});

/* ─────────────────────────────────────────────────────────
   LIVE UPDATE stat mengetik
───────────────────────────────────────────────────────── */
typingArea.addEventListener('input', function() {
  if (!typingStarted) {
    typingStarted = true;
    document.getElementById('typingStatus').textContent = 'Sedang merekam...';
    document.getElementById('typingStatus').style.color = '#f87171';
  }
  var len = typingArea.value.length;
  document.getElementById('typingProgress').textContent = len + ' / 180 karakter';
  try {
    var m = NeuraKeystroke.calculateMetrics();
    document.getElementById('liveBackspace').textContent = m.backspace_count;
    document.getElementById('livePause').textContent     = m.long_pause_count;
    document.getElementById('liveWpm').textContent       = m.wpm > 0 ? m.wpm : 0;
  } catch(e) {}
  btnAnalyze.disabled = (len < 30);
});

/* ─────────────────────────────────────────────────────────
   LANGKAH 2 → 3: Analisis
───────────────────────────────────────────────────────── */
btnAnalyze.addEventListener('click', async function() {
  btnAnalyze.disabled = true;

  try { NeuraKeystroke.stopRecording(typingArea); } catch(e) {}
  var metrics;
  try { metrics = NeuraKeystroke.calculateMetrics(); } catch(e) { metrics = {}; }

  // Tampilkan step 3 + loading
  showStep(3);
  elShow('loadingBox', 'flex');
  elHide('resultBox');
  document.getElementById('loadingText').textContent = 'Memuat model & menjalankan analisis...';

  try {
    var result = await NeuraKeystroke.runAnalysis(savedKuesionerValues, savedKuesionerRaw, metrics);
    elHide('loadingBox');
    renderResult(result);
    elShow('resultBox', 'block');
    requestAnimationFrame(function() {
      document.getElementById('resultBox').scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
  } catch(err) {
    console.error('[NEURA] Error saat analisis:', err);
    var errMsg = err.message || 'Terjadi error tidak diketahui.';
    // Petunjuk lebih spesifik berdasarkan isi pesan error
    var hint = '';
    if (errMsg.includes('status 401') || errMsg.includes('Unauthorized')) {
      hint = '<br><span class="text-amber-400 text-xs">💡 Session mungkin sudah expired. Silakan login ulang.</span>';
    } else if (errMsg.includes('status 404') || errMsg.includes('model.json')) {
      hint = '<br><span class="text-amber-400 text-xs">💡 File model tidak ditemukan. Pastikan folder backend/model/ ada.</span>';
    } else if (errMsg.includes('status 5') || errMsg.includes('Server')) {
      hint = '<br><span class="text-amber-400 text-xs">💡 Masalah di server PHP. Cek error log server kamu.</span>';
    }
    document.getElementById('loadingText').innerHTML =
      '<span class="text-rose-400 font-semibold">Terjadi Kesalahan</span><br>' +
      '<span class="text-slate-400 text-xs">' + errMsg + '</span>' + hint + '<br>' +
      '<div class="flex gap-2 justify-center mt-4">' +
      '<button onclick="window.location.reload()" class="text-sm border border-white/20 px-5 py-2 rounded-full hover:bg-white/5 transition-colors">↺ Coba Lagi</button>' +
      '<button onclick="showStep(2);elHide(\'loadingBox\');" class="text-sm border border-cyan-400/30 text-cyan-300 px-5 py-2 rounded-full hover:bg-cyan-400/10 transition-colors">← Kembali ke Typing</button>' +
      '</div>';
    btnAnalyze.disabled = false; // [FIX] Aktifkan lagi tombol agar user bisa retry
  }
});

/* ─────────────────────────────────────────────────────────
   RENDER HASIL
───────────────────────────────────────────────────────── */
function renderResult(data) {
  var mlResult   = data.mlResult;
  var ruleResult = data.ruleResult;
  var finalLabel = data.finalLabel;

  // Badge utama
  var badge  = document.getElementById('resultBadge');
  var cfgMap = {
    Low:    { cls: 'low-badge',    label: 'Stres Rendah' },
    Medium: { cls: 'medium-badge', label: 'Stres Sedang' },
    High:   { cls: 'high-badge',   label: 'Stres Tinggi' },
  };
  var cfg = cfgMap[finalLabel] || cfgMap.Medium;
  badge.className   = 'result-badge ' + cfg.cls;
  badge.textContent = cfg.label;

  var descMap = {
    Low:    'Kondisi mentalmu terlihat baik. Pertahankan pola hidup sehatmu.',
    Medium: 'Ada tanda-tanda stres sedang. Perhatikan pola tidur dan waktu istirahat.',
    High:   'Terdeteksi stres yang cukup tinggi. Pertimbangkan untuk berbicara dengan orang yang dipercaya.',
  };
  document.getElementById('resultDesc').textContent = descMap[finalLabel] || '';

  // ML result
  var lMap = { Low: 'Rendah', Medium: 'Sedang', High: 'Tinggi' };
  var prob  = mlResult.probabilities || {};
  // [FIX-4] Tampilkan keterangan jika model pakai fallback
  var fallbackNote = mlResult.usedFallback
    ? '<p class="text-xs text-amber-400 mt-2">⚠️ Model AI tidak dapat dimuat; hasil dihitung menggunakan metode fallback.</p>'
    : '';
  document.getElementById('mlResultArea').innerHTML =
    '<p class="text-white font-semibold mb-2">' + (lMap[mlResult.label] || mlResult.label) +
    ' <span class="text-xs text-slate-400 font-normal">(' + Math.round(mlResult.score * 100) + '% keyakinan)</span></p>' +
    ['low', 'medium', 'high'].map(function(k) {
      return '<div class="flex items-center gap-2 mb-1">' +
        '<span class="text-xs text-slate-400 w-16 capitalize">' + (lMap[k] || k) + '</span>' +
        '<div class="prob-bar flex-1"><div class="prob-fill" style="width:' + (prob[k] || 0) + '%"></div></div>' +
        '<span class="text-xs text-slate-400 w-8 text-right">' + (prob[k] || 0) + '%</span>' +
        '</div>';
    }).join('') + fallbackNote;

  // Rule result — gunakan data dari metrics JS langsung sebagai fallback
  var rm    = ruleResult.metrics || ruleResult.rule_metrics || {};
  var sigMap = { low: 'Rendah', medium: 'Sedang', high: 'Tinggi' };
  document.getElementById('ruleResultArea').innerHTML =
    '<p class="text-white font-semibold mb-2">' + (sigMap[ruleResult.rule_signal] || ruleResult.rule_signal) +
    ' <span class="text-xs text-slate-400 font-normal">(Skor: ' + (ruleResult.rule_score || 0) + '/100)</span></p>' +
    '<div class="grid grid-cols-2 gap-1 mb-2">' +
      '<span class="text-xs text-slate-400">WPM:</span><span class="text-xs text-white">' + (rm.wpm !== undefined ? rm.wpm : '-') + '</span>' +
      '<span class="text-xs text-slate-400">Backspace rate:</span><span class="text-xs text-white">' + (rm.backspace_rate !== undefined ? rm.backspace_rate : '-') + '%</span>' +
      '<span class="text-xs text-slate-400">Rata-rata jeda:</span><span class="text-xs text-white">' + (rm.avg_pause_sec !== undefined ? rm.avg_pause_sec : '-') + ' detik</span>' +
      '<span class="text-xs text-slate-400">Pause panjang:</span><span class="text-xs text-white">' + (rm.long_pause_count !== undefined ? rm.long_pause_count : '-') + ' kali</span>' +
    '</div>' +
    (ruleResult.rule_reasons && ruleResult.rule_reasons.length
      ? ruleResult.rule_reasons.map(function(r) { return '<p class="text-xs text-slate-300 mb-1">• ' + r + '</p>'; }).join('')
      : '<p class="text-xs text-slate-400">Pola mengetik dalam batas normal.</p>');

  // Saran
  var saranMap = {
    Low:    { cls: 'bg-green-500/10 border-green-400/30 text-green-200', text: 'Kondisimu baik. Tetap jaga dengan tidur cukup 7–8 jam, olahraga rutin, dan batasi screen time di malam hari.' },
    Medium: { cls: 'bg-amber-500/10 border-amber-400/30 text-amber-200', text: 'Coba teknik relaksasi seperti deep breathing atau meditasi singkat. Kurangi multitasking dan beri diri waktu istirahat yang cukup.' },
    High:   { cls: 'bg-rose-500/10 border-rose-400/30 text-rose-200',   text: 'Stres tinggi perlu ditangani segera. Bicaralah dengan teman, keluarga, atau konselor kampus. Jangan tunda jika kamu merasa kewalahan.' },
  };
  var s  = saranMap[finalLabel] || saranMap.Medium;
  var sb = document.getElementById('saranBox');
  sb.className = 'rounded-xl p-4 border text-sm leading-relaxed mb-5 ' + s.cls;
  sb.innerHTML = '<strong>Saran:</strong> ' + s.text;
}

/* ─────────────────────────────────────────────────────────
   RESET: kembali ke step 1 dengan state bersih
───────────────────────────────────────────────────────── */
function resetTes() {
  savedKuesionerValues = null;
  savedKuesionerRaw    = null;
  typingStarted        = false;

  typingArea.value = '';
  document.getElementById('refText').textContent         = pickRandomText();
  document.getElementById('liveWpm').textContent         = '0';
  document.getElementById('liveBackspace').textContent   = '0';
  document.getElementById('livePause').textContent       = '0';
  document.getElementById('typingStatus').textContent    = 'Mulai mengetik untuk memulai rekaman';
  document.getElementById('typingStatus').style.color    = '';
  document.getElementById('typingProgress').textContent  = '0 / 180 karakter';
  btnAnalyze.disabled = true;

  // Sembunyikan loading & hasil
  elHide('loadingBox');
  elHide('resultBox');

  // Reset slider ke nilai default 3
  document.querySelectorAll('.q-slider').forEach(function(s) {
    s.value = 3;
    var valEl = s.parentElement.querySelector('.q-val');
    if (valEl) valEl.textContent = '3';
  });

  showStep(1);
}

document.getElementById('btnRetestResult').addEventListener('click', resetTes);

/* ─────────────────────────────────────────────────────────
   TOMBOL "TES ULANG" DARI PANEL "SUDAH TES HARI INI"
───────────────────────────────────────────────────────── */
var btnRetestAnyway = document.getElementById('btnRetestAnyway');
if (btnRetestAnyway) {
  btnRetestAnyway.addEventListener('click', function() {
    elHide('panelSudahTes');
    elShow('panelTes', 'block');
    resetTes();   // pastikan step 1 aktif, state bersih
  });
}

/* ─────────────────────────────────────────────────────────
   INIT: pastikan hanya step1 terlihat saat halaman load
───────────────────────────────────────────────────────── */
(function init() {
  // Jika panelTes visible (user belum tes), tampilkan step1 saja
  var panelTes = document.getElementById('panelTes');
  if (panelTes && panelTes.style.display !== 'none') {
    elShow('step1', 'block');
    elHide('step2');
    elHide('step3');
    elHide('loadingBox');
    elHide('resultBox');
  }
})();
</script>
</body>
</html>
