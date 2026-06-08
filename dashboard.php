<!-- session check -->
<?php
require_once __DIR__ . '/php/session.php';
require_once __DIR__ . '/php/koneksi.php';
requireLogin('login.html');


$user = getSessionUser(); //data user
$db   = getDB();

$stats = $db->prepare(              // statistika aktivitas
    'SELECT COUNT(*) AS total,
       COALESCE(SUM(duration_min),0) AS total_min,
       COUNT(CASE WHEN activity_date = CURDATE() THEN 1 END) AS today
     FROM tracker WHERE user_id = ?'
);
$stats->execute([$user['id']]);
$s = $stats->fetch();

$today_stmt = $db->prepare(          // aktivitas hari ini
    'SELECT id, activity, category, duration_min, notes, mood, activity_date
     FROM tracker WHERE user_id = ? AND activity_date = CURDATE()
     ORDER BY created_at DESC'
);
$today_stmt->execute([$user['id']]);
$today_activities = $today_stmt->fetchAll();

$last_analisis = $db->prepare(        // hasil cek stres terakhir
    'SELECT final_label, ml_label, rule_signal, created_at
     FROM analisis_results WHERE user_id = ?
     ORDER BY created_at DESC LIMIT 1'
);
$last_analisis->execute([$user['id']]);
$analisis = $last_analisis->fetch();

$stress_report_stmt = $db->prepare(
    'SELECT DATE(created_at) AS day, ROUND(AVG(score), 1) AS avg_score
     FROM stress_results
     WHERE user_id = ? AND created_at >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)
     GROUP BY DATE(created_at)
     ORDER BY DATE(created_at)'
);
$stress_report_stmt->execute([$user['id']]);
$stress_points = $stress_report_stmt->fetchAll();

// Build last 30 days labels and fill missing dates with null
$stress_dates = [];
$stress_scores = [];
$dailyMap = [];
foreach ($stress_points as $row) {
    $dailyMap[$row['day']] = $row['avg_score'] !== null ? (float)$row['avg_score'] : null;
}
for ($i = 29; $i >= 0; $i--) {
    $dateKey = date('Y-m-d', strtotime("-{$i} days"));
    $stress_dates[] = date('d M', strtotime($dateKey));
    $stress_scores[] = $dailyMap[$dateKey] ?? null;
}
?>
<!-- end Data Retrieval -->

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>NEURA — Dashboard</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"/>
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@600;700;800&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500&display=swap" rel="stylesheet"/>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="assets/css/neura.css"/>
  <style>
    .nav-link {
      font-size: 13px; font-weight: 500; color: #94a3b8;
      padding: 6px 14px; border-radius: 9999px;
      transition: all .2s; text-decoration: none;
    }
    .nav-link:hover { color: #f1f5f9; background: rgba(255,255,255,.06); }
    .nav-link.active { color: #22d3ee; background: rgba(34,211,238,.10); }
    .stat-card {
      background: rgba(15,23,42,.75); border: 1px solid rgba(255,255,255,.08);
      border-radius: 1rem; padding: 1.25rem 1.5rem; backdrop-filter: blur(16px);
    }
    .activity-row {
      display: flex; align-items: center; gap: 12px;
      padding: 12px 0; border-bottom: 1px solid rgba(255,255,255,.06);
    }
    .activity-row:last-child { border-bottom: none; }
    .cat-dot {
      width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0;
    }
    .mood-badge {
      font-size: 11px; padding: 2px 10px; border-radius: 20px;
      font-weight: 500; flex-shrink: 0;
    }
    .overlay {
      position: fixed; inset: 0; background: rgba(2,8,23,.7);
      backdrop-filter: blur(4px); z-index: 50;
      display: flex; align-items: center; justify-content: center;
      opacity: 0; pointer-events: none; transition: opacity .2s;
    }
    .overlay.show { opacity: 1; pointer-events: all; }
    .modal {
      background: #0f172a; border: 1px solid rgba(255,255,255,.1);
      border-radius: 1.25rem; padding: 2rem; width: 100%; max-width: 460px;
      transform: translateY(16px); transition: transform .2s;
    }
    .overlay.show .modal { transform: translateY(0); }
    .form-label { font-size: 12px; font-weight: 500; color: #94a3b8; margin-bottom: 6px; display: block; text-transform: uppercase; letter-spacing: .05em; }
    .form-input {
      width: 100%; background: rgba(15,23,42,.9);
      border: 1px solid rgba(255,255,255,.1); border-radius: .75rem;
      padding: 10px 14px; font-size: 14px; color: #f1f5f9;
      outline: none; transition: border-color .15s;
    }
    .form-input:focus { border-color: rgba(34,211,238,.5); }
    .btn-primary {
      width: 100%; padding: 11px; border-radius: .75rem; font-size: 14px; font-weight: 600;
      background: linear-gradient(135deg, #22d3ee, #a78bfa);
      color: #020817; cursor: pointer; border: none; transition: opacity .15s;
    }
    .btn-primary:hover { opacity: .9; }
    .btn-ghost {
      font-size: 13px; color: #94a3b8; background: none; border: none;
      cursor: pointer; padding: 8px 14px; border-radius: .5rem; transition: color .15s;
    }
    .btn-ghost:hover { color: #f1f5f9; }
    .stress-badge { padding: 4px 14px; border-radius: 20px; font-size: 12px; font-weight: 600; }
    .stress-low    { background: rgba(34,197,94,.15);  color: #86efac; }
    .stress-medium { background: rgba(251,191,36,.15); color: #fde68a; }
    .stress-high   { background: rgba(239,68,68,.15);  color: #fca5a5; }
  </style>
</head>
<body class="neura-bg min-h-screen text-slate-100">

<div class="fixed inset-0 -z-10 overflow-hidden pointer-events-none">
  <div class="orb orb-cyan"   style="top:-5%;right:5%;width:500px;height:500px;opacity:.08"></div>
  <div class="orb orb-violet" style="bottom:0;left:-5%;width:400px;height:400px;opacity:.08"></div>
  <div class="grid-overlay"></div>
</div>

<!-- Navbar -->
<header class="sticky top-0 z-40 border-b border-white/[.07] bg-slate-950/80 backdrop-blur-xl">
  <nav class="mx-auto flex w-full max-w-7xl items-center justify-between px-6 py-3">
    <div class="flex items-center gap-8">
      <a href="index.php" class="neura-logo text-xl">NEURA</a>
      <div class="hidden md:flex items-center gap-1">
        <a href="dashboard.php" class="nav-link active">Dashboard</a>
        <a href="history.php"   class="nav-link">Riwayat</a>
        <a href="stress_check.php" class="nav-link">Cek Stres</a>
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
    <a href="dashboard.php" class="nav-link active">Dashboard</a>
    <a href="history.php"   class="nav-link">Riwayat</a>
    <a href="stress_check.php" class="nav-link">Cek Stres</a>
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
<!-- end Navbar -->

<main class="mx-auto max-w-5xl px-4 md:px-6 py-8 space-y-7">

  <!-- Greeting -->
  <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
    <div>
      <p class="text-slate-400 text-sm mb-1"><?= date('l, d F Y') ?></p>
      <h1 class="font-display text-3xl font-bold text-white">
        Halo, <?= htmlspecialchars(explode(' ', $user['name'])[0]) ?>
      </h1>
    </div>
  </div>
  <!-- end Greeting -->

  <!-- Ringkasan Stres -->
  <?php if ($analisis): ?>
  <div class="neura-card p-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div>
        <p class="text-xs text-slate-400 uppercase tracking-wider mb-1 font-semibold">Hasil Cek Stres Terakhir</p>
        <div class="flex items-center gap-3">
          <span class="stress-badge stress-<?= strtolower($analisis['final_label']) ?> text-sm px-4 py-1">
            <?= $analisis['final_label'] === 'Low' ? 'Stres Rendah' : ($analisis['final_label'] === 'Medium' ? 'Stres Sedang' : 'Stres Tinggi') ?>
          </span>
          <span class="text-xs text-slate-500"><?= date('d M Y, H:i', strtotime($analisis['created_at'])) ?> WIB</span>
        </div>
        <p class="text-xs text-slate-400 mt-2">
          <?php if ($analisis['final_label'] === 'Low'): ?>
            Kondisi mentalmu terlihat baik. Pertahankan pola hidup sehat.
          <?php elseif ($analisis['final_label'] === 'Medium'): ?>
            Ada tanda stres sedang. Perhatikan pola tidur dan waktu istirahat.
          <?php else: ?>
            Terdeteksi stres tinggi. Pertimbangkan berbicara dengan orang yang dipercaya.
          <?php endif; ?>
        </p>
      </div>
      <a href="stress_check.php" class="text-sm font-medium text-cyan-300 border border-cyan-400/30 bg-cyan-400/10 px-4 py-2 rounded-full hover:bg-cyan-400/20 transition-colors whitespace-nowrap self-start sm:self-center">
        Cek Sekarang
      </a>
    </div>
  </div>
  <?php else: ?>
  <!-- end Ringkasan Stres -->

  <!-- Panel Cek Stres -->
  <div class="neura-card p-5 border-dashed">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div>
        <p class="text-xs text-slate-400 uppercase tracking-wider mb-1 font-semibold">Cek Stres Hari Ini</p>
        <p class="text-sm text-slate-300">Belum ada data stres. Lakukan cek stres untuk memantau kondisi mentalmu.</p>
      </div>
      <a href="stress_check.php" class="text-sm font-medium text-cyan-300 border border-cyan-400/30 bg-cyan-400/10 px-4 py-2 rounded-full hover:bg-cyan-400/20 transition-colors whitespace-nowrap self-start sm:self-center">
        Mulai Cek
      </a>
    </div>
  </div>
  <!-- end Panel Cek Stres -->

  <?php endif; ?>

  <!-- Stat cards -->
  <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
    <div class="stat-card">
      <p class="text-xs text-slate-400 uppercase tracking-wider mb-1">Aktivitas Hari Ini</p>
      <p class="text-3xl font-bold text-white"><?= count($today_activities) ?></p>
    </div>
    <div class="stat-card">
      <p class="text-xs text-slate-400 uppercase tracking-wider mb-1">Total Aktivitas</p>
      <p class="text-3xl font-bold text-white"><?= (int)$s['total'] ?></p>
    </div>
    <div class="stat-card col-span-2 md:col-span-1">
      <p class="text-xs text-slate-400 uppercase tracking-wider mb-1">Total Durasi</p>
      <p class="text-3xl font-bold text-white">
    <?php
  $m = (int)$s['total_min'];
  if ($m >= 60) {
      $jam = floor($m / 60);
      $sisa = $m % 60;
      echo $jam . 'j' . ($sisa ? ' ' . $sisa . 'm' : '');
  } else {
      echo $m . 'm';
  }
  ?>
      </p>
    </div>
  </div>

  <!-- Laporan Stres 30 Hari -->
  <div class="neura-card p-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
      <div>
        <h2 class="font-semibold text-white text-base">Laporan Skor Stres 1 Bulan Terakhir</h2>
      </div>
      <span class="text-xs text-slate-400">Data diperbarui setiap hari</span>
    </div>
    <div class="w-full overflow-x-auto">
      <canvas id="stressChart" height="240"></canvas>
    </div>
  </div>

  <!-- Aktivitas hari ini -->
  <div class="neura-card p-6">
    <div class="flex items-center justify-between mb-5">
      <h2 class="font-semibold text-white text-base">Aktivitas Hari Ini</h2>
      <button id="btnTambah"
        class="text-sm font-medium text-cyan-300 border border-cyan-400/30 bg-cyan-400/10 px-4 py-1.5 rounded-full hover:bg-cyan-400/20 transition-colors">
        Tambah
      </button>
    </div>

    <div id="todayList">
      <?php if (empty($today_activities)): ?>
      <div id="emptyState" class="py-10 text-center">
        <p class="text-slate-500 text-sm mb-4">Belum ada aktivitas hari ini.</p>
        <button id="btnTambahEmpty"
          class="text-sm font-semibold text-cyan-300 border border-cyan-400/30 bg-cyan-400/10 px-5 py-2 rounded-full hover:bg-cyan-400/20 transition-colors">
          Isi Kegiatan
        </button>
      </div>
      <?php else: ?>
      <?php foreach ($today_activities as $a): ?>
      <?php
        $catColor = [
          'Work'=>'#818cf8','Study'=>'#22d3ee','Exercise'=>'#4ade80',
          'Health'=>'#f472b6','Personal'=>'#fb923c','Other'=>'#94a3b8'
        ][$a['category']] ?? '#94a3b8';
        $moodStyle = [
          'Happy'=>'background:rgba(74,222,128,.15);color:#86efac',
          'Neutral'=>'background:rgba(148,163,184,.15);color:#cbd5e1',
          'Tired'=>'background:rgba(251,146,60,.15);color:#fdba74',
          'Stressed'=>'background:rgba(239,68,68,.15);color:#fca5a5',
          'Focused'=>'background:rgba(34,211,238,.15);color:#67e8f9',
        ][$a['mood']] ?? '';
      ?>
      <div class="activity-row">
        <span class="cat-dot" style="background:<?= $catColor ?>"></span>
        <div class="flex-1 min-w-0">
          <p class="text-sm font-medium text-white truncate"><?= htmlspecialchars($a['activity']) ?></p>
          <p class="text-xs text-slate-500"><?= htmlspecialchars($a['category']) ?> &middot; <?= (int)$a['duration_min'] ?> menit</p>
        </div>
        <span class="mood-badge" style="<?= $moodStyle ?>"><?= htmlspecialchars($a['mood']) ?></span>
      </div>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <?php if (!empty($today_activities)): ?>
    <div class="mt-4 pt-4 border-t border-white/[.06]">
      <a href="history.php" class="text-xs text-slate-400 hover:text-cyan-300 transition-colors">
        Lihat semua riwayat
      </a>
    </div>
    <?php endif; ?>
  </div>

</main>

<!-- Modal tambah aktivitas -->
<div class="overlay" id="modalOverlay">
  <div class="modal">
    <div class="flex items-center justify-between mb-6">
      <h3 class="font-semibold text-white text-base">Tambah Kegiatan</h3>
      <button class="btn-ghost" id="btnCloseModal">Tutup</button>
    </div>

    <div id="formAlert" class="hidden mb-4 text-sm p-3 rounded-xl border border-rose-400/30 bg-rose-400/10 text-rose-300"></div>

    <div class="space-y-4">
      <div>
        <label class="form-label">Nama Kegiatan</label>
        <input id="f_activity" type="text" class="form-input" placeholder="Contoh: Belajar PHP, Olahraga pagi..."/>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="form-label">Kategori</label>
          <select id="f_category" class="form-input">
            <option value="Study">Study</option>
            <option value="Work">Work</option>
            <option value="Exercise">Exercise</option>
            <option value="Health">Health</option>
            <option value="Personal">Personal</option>
            <option value="Other">Other</option>
          </select>
        </div>
        <div>
          <label class="form-label">Durasi (menit)</label>
          <input id="f_duration" type="number" min="1" max="1440" class="form-input" placeholder="30"/>
        </div>
      </div>
      <div>
        <label class="form-label">Mood</label>
        <select id="f_mood" class="form-input">
          <option value="Happy">Happy</option>
          <option value="Neutral" selected>Neutral</option>
          <option value="Focused">Focused</option>
          <option value="Tired">Tired</option>
          <option value="Stressed">Stressed</option>
        </select>
      </div>
      <div>
        <label class="form-label">Catatan (opsional)</label>
        <textarea id="f_notes" class="form-input" rows="2" placeholder="Catatan tambahan..."></textarea>
      </div>
      <button class="btn-primary" id="btnSimpan">Simpan Kegiatan</button>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const overlay   = document.getElementById('modalOverlay');
const btnTambah = document.getElementById('btnTambah');
const btnTambahEmpty = document.getElementById('btnTambahEmpty');
const btnClose  = document.getElementById('btnCloseModal');
const formAlert = document.getElementById('formAlert');

function openModal() { overlay.classList.add('show'); }
function closeModal() { overlay.classList.remove('show'); formAlert.classList.add('hidden'); }

const stressChartLabels = <?= json_encode($stress_dates, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const stressChartScores = <?= json_encode($stress_scores, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

function renderStressChart() {
  const ctx = document.getElementById('stressChart');
  if (!ctx) return;

  new Chart(ctx, {
    type: 'line',
    data: {
      labels: stressChartLabels,
      datasets: [{
        label: 'Skor Stres',
        data: stressChartScores,
        fill: true,
        tension: 0.35,
        borderColor: '#22d3ee',
        backgroundColor: 'rgba(34,211,238,0.18)',
        pointBackgroundColor: '#22d3ee',
        pointBorderColor: '#0f172a',
        spanGaps: true,
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      scales: {
        x: {
          grid: { display: false, drawBorder: false },
          ticks: { color: '#cbd5e1', maxRotation: 0, autoSkip: true, maxTicksLimit: 10 }
        },
        y: {
          beginAtZero: true,
          suggestedMax: 100,
          ticks: { color: '#cbd5e1' },
          grid: { color: 'rgba(148,163,184,0.16)' }
        }
      },
      plugins: {
        legend: { display: false },
        tooltip: {
          backgroundColor: '#0f172a',
          titleColor: '#ffffff',
          bodyColor: '#cbd5e1',
          borderColor: 'rgba(148,163,184,0.25)',
          borderWidth: 1,
          callbacks: {
            label: ctx => ctx.parsed.y === null ? 'Tidak ada data' : `Skor: ${ctx.parsed.y}`
          }
        }
      }
    }
  });
}

renderStressChart();

btnTambah.addEventListener('click', openModal);
if (btnTambahEmpty) btnTambahEmpty.addEventListener('click', openModal);
btnClose.addEventListener('click', closeModal);
overlay.addEventListener('click', e => { if (e.target === overlay) closeModal(); });

document.getElementById('btnSimpan').addEventListener('click', async () => {
  const activity = document.getElementById('f_activity').value.trim();
  const category = document.getElementById('f_category').value;
  const duration = document.getElementById('f_duration').value;
  const mood     = document.getElementById('f_mood').value;
  const notes    = document.getElementById('f_notes').value.trim();

  if (!activity) { showFormAlert('Nama kegiatan wajib diisi.'); return; }
  if (!duration || duration < 1) { showFormAlert('Durasi harus diisi minimal 1 menit.'); return; }

  const fd = new FormData();
  fd.append('activity', activity);
  fd.append('category', category);
  fd.append('duration_min', duration);
  fd.append('mood', mood);
  fd.append('notes', notes);
  fd.append('activity_date', new Date().toISOString().slice(0,10));

  const res  = await fetch('php/tracker_add.php', { method:'POST', body:fd });
  const data = await res.json();

  if (data.success) {
    closeModal();
    // Tambah baris baru ke list tanpa reload
    addActivityRow({ activity, category, duration_min: parseInt(duration), mood, notes });
    // Update counter
    const counter = document.querySelector('.stat-card:first-child .text-3xl');
    if (counter) counter.textContent = parseInt(counter.textContent||0) + 1;
    // Hapus empty state kalau ada
    const empty = document.getElementById('emptyState');
    if (empty) empty.remove();
  } else {
    showFormAlert(data.message || 'Gagal menyimpan.');
  }
});

function showFormAlert(msg) {
  formAlert.textContent = msg;
  formAlert.classList.remove('hidden');
}

const catColor = {
  Work:'#818cf8', Study:'#22d3ee', Exercise:'#4ade80',
  Health:'#f472b6', Personal:'#fb923c', Other:'#94a3b8'
};
const moodStyle = {
  Happy: 'background:rgba(74,222,128,.15);color:#86efac',
  Neutral: 'background:rgba(148,163,184,.15);color:#cbd5e1',
  Tired: 'background:rgba(251,146,60,.15);color:#fdba74',
  Stressed: 'background:rgba(239,68,68,.15);color:#fca5a5',
  Focused: 'background:rgba(34,211,238,.15);color:#67e8f9',
};

function addActivityRow(a) {
  const list = document.getElementById('todayList');
  const div  = document.createElement('div');
  div.className = 'activity-row';
  div.innerHTML = `
    <span class="cat-dot" style="background:${catColor[a.category]||'#94a3b8'}"></span>
    <div class="flex-1 min-w-0">
      <p class="text-sm font-medium text-white truncate">${escHtml(a.activity)}</p>
      <p class="text-xs text-slate-500">${escHtml(a.category)} &middot; ${a.duration_min} menit</p>
    </div>
    <span class="mood-badge" style="${moodStyle[a.mood]||''}">${escHtml(a.mood)}</span>`;
  list.prepend(div);
  // Tampilkan link "Lihat semua riwayat" kalau belum ada
  if (!document.querySelector('.mt-4.pt-4')) {
    list.insertAdjacentHTML('afterend',
      `<div class="mt-4 pt-4 border-t border-white/[.06]">
         <a href="history.php" class="text-xs text-slate-400 hover:text-cyan-300 transition-colors">Lihat semua riwayat</a>
       </div>`);
  }
  // Reset form
  ['f_activity','f_duration','f_notes'].forEach(id => document.getElementById(id).value = '');
  document.getElementById('f_category').value = 'Study';
  document.getElementById('f_mood').value = 'Neutral';
}

function escHtml(s) {
  return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
</script>
</body>
</html>
