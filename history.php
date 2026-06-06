<?php
require_once __DIR__ . '/php/session.php';
require_once __DIR__ . '/php/koneksi.php';
requireLogin('login.html');

$user = getSessionUser();
$db   = getDB();

// Ambil semua tanggal unik yang ada aktivitasnya
$dates_stmt = $db->prepare(
    'SELECT DISTINCT activity_date
     FROM tracker WHERE user_id = ?
     ORDER BY activity_date DESC'
);
$dates_stmt->execute([$user['id']]);
$dates = $dates_stmt->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>NEURA — Riwayat Kegiatan</title>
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
    .day-header {
      font-size: 13px; font-weight: 600; color: #94a3b8;
      text-transform: uppercase; letter-spacing: .06em;
      padding: 6px 0 10px;
    }
    .activity-row {
      display: flex; align-items: center; gap: 12px;
      padding: 11px 0; border-bottom: 1px solid rgba(255,255,255,.05);
    }
    .activity-row:last-child { border-bottom: none; }
    .cat-dot { width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0; }
    .mood-badge { font-size: 11px; padding: 2px 10px; border-radius: 20px; font-weight: 500; flex-shrink: 0; }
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
    .btn-ghost { font-size: 13px; color: #94a3b8; background: none; border: none; cursor: pointer; padding: 8px 14px; border-radius: .5rem; transition: color .15s; }
    .btn-ghost:hover { color: #f1f5f9; }
    .btn-del { font-size: 11px; color: #64748b; background: none; border: none; cursor: pointer; padding: 4px 8px; border-radius: .4rem; transition: color .15s; }
    .btn-del:hover { color: #f87171; }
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
  <nav class="mx-auto flex w-full max-w-5xl items-center justify-between px-6 py-3">
    <div class="flex items-center gap-8">
      <a href="index.php" class="neura-logo text-xl">NEURA</a>
      <div class="hidden md:flex items-center gap-1">
        <a href="dashboard.php"    class="nav-link">Dashboard</a>
        <a href="history.php"      class="nav-link active">Riwayat</a>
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
    <a href="dashboard.php"    class="nav-link">Dashboard</a>
    <a href="history.php"      class="nav-link active">Riwayat</a>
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

<main class="mx-auto max-w-5xl px-4 md:px-6 py-8 space-y-6">

  <div class="flex items-center justify-between">
    <div>
      <h1 class="font-display text-2xl font-bold text-white">Riwayat Kegiatan</h1>
      <p class="text-slate-400 text-sm mt-1">Semua aktivitas yang pernah dicatat</p>
    </div>
    <button id="btnTambah"
      class="text-sm font-medium text-cyan-300 border border-cyan-400/30 bg-cyan-400/10 px-4 py-2 rounded-full hover:bg-cyan-400/20 transition-colors">
      Tambah Kegiatan
    </button>
  </div>

  <div id="historyContainer" class="space-y-4">
  <?php if (empty($dates)): ?>
    <div class="neura-card p-12 text-center">
      <p class="text-slate-500 text-sm">Belum ada riwayat kegiatan.</p>
    </div>
  <?php else: ?>
    <?php
      $catColor = ['Work'=>'#818cf8','Study'=>'#22d3ee','Exercise'=>'#4ade80','Health'=>'#f472b6','Personal'=>'#fb923c','Other'=>'#94a3b8'];
      $moodStyle= ['Happy'=>'background:rgba(74,222,128,.15);color:#86efac','Neutral'=>'background:rgba(148,163,184,.15);color:#cbd5e1','Tired'=>'background:rgba(251,146,60,.15);color:#fdba74','Stressed'=>'background:rgba(239,68,68,.15);color:#fca5a5','Focused'=>'background:rgba(34,211,238,.15);color:#67e8f9'];
      foreach ($dates as $date):
        $acts_stmt = $db->prepare('SELECT * FROM tracker WHERE user_id=? AND activity_date=? ORDER BY created_at DESC');
        $acts_stmt->execute([$user['id'], $date]);
        $acts = $acts_stmt->fetchAll();
        $isToday = ($date === date('Y-m-d'));
        $fmt = $isToday ? 'Hari ini' : date('d F Y', strtotime($date));
    ?>
    <div class="neura-card p-5" data-date="<?= $date ?>">
      <p class="day-header"><?= $fmt ?></p>
      <div class="space-y-0">
        <?php foreach ($acts as $a): ?>
        <div class="activity-row" data-id="<?= $a['id'] ?>">
          <span class="cat-dot" style="background:<?= $catColor[$a['category']] ?? '#94a3b8' ?>"></span>
          <div class="flex-1 min-w-0">
            <p class="text-sm font-medium text-white truncate"><?= htmlspecialchars($a['activity']) ?></p>
            <p class="text-xs text-slate-500"><?= htmlspecialchars($a['category']) ?> &middot; <?= (int)$a['duration_min'] ?> menit<?= $a['notes'] ? ' &middot; '.htmlspecialchars(mb_strimwidth($a['notes'],0,40,'...')) : '' ?></p>
          </div>
          <span class="mood-badge" style="<?= $moodStyle[$a['mood']] ?? '' ?>"><?= htmlspecialchars($a['mood']) ?></span>
          <button class="btn-del" onclick="deleteActivity(<?= $a['id'] ?>, this)">Hapus</button>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endforeach; ?>
  <?php endif; ?>
  </div>

</main>

<!-- Modal tambah -->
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
        <input id="f_activity" type="text" class="form-input" placeholder="Contoh: Belajar PHP..."/>
      </div>
      <div>
        <label class="form-label">Tanggal</label>
        <input id="f_date" type="date" class="form-input" value="<?= date('Y-m-d') ?>"/>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="form-label">Kategori</label>
          <select id="f_category" class="form-input">
            <option value="Study">Study</option><option value="Work">Work</option>
            <option value="Exercise">Exercise</option><option value="Health">Health</option>
            <option value="Personal">Personal</option><option value="Other">Other</option>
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
          <option value="Happy">Happy</option><option value="Neutral" selected>Neutral</option>
          <option value="Focused">Focused</option><option value="Tired">Tired</option>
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

<script>
const overlay  = document.getElementById('modalOverlay');
const btnClose = document.getElementById('btnCloseModal');
document.getElementById('btnTambah').addEventListener('click', () => overlay.classList.add('show'));
btnClose.addEventListener('click', () => overlay.classList.remove('show'));
overlay.addEventListener('click', e => { if (e.target === overlay) overlay.classList.remove('show'); });

const catColor = { Work:'#818cf8',Study:'#22d3ee',Exercise:'#4ade80',Health:'#f472b6',Personal:'#fb923c',Other:'#94a3b8' };
const moodStyle= { Happy:'background:rgba(74,222,128,.15);color:#86efac', Neutral:'background:rgba(148,163,184,.15);color:#cbd5e1', Tired:'background:rgba(251,146,60,.15);color:#fdba74', Stressed:'background:rgba(239,68,68,.15);color:#fca5a5', Focused:'background:rgba(34,211,238,.15);color:#67e8f9' };

function escHtml(s) {
  return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

document.getElementById('btnSimpan').addEventListener('click', async () => {
  const activity = document.getElementById('f_activity').value.trim();
  const date_val = document.getElementById('f_date').value;
  const category = document.getElementById('f_category').value;
  const duration = document.getElementById('f_duration').value;
  const mood     = document.getElementById('f_mood').value;
  const notes    = document.getElementById('f_notes').value.trim();
  const fa       = document.getElementById('formAlert');

  if (!activity) { fa.textContent='Nama kegiatan wajib diisi.'; fa.classList.remove('hidden'); return; }
  if (!duration || duration < 1) { fa.textContent='Durasi minimal 1 menit.'; fa.classList.remove('hidden'); return; }
  fa.classList.add('hidden');

  const fd = new FormData();
  fd.append('activity', activity); fd.append('category', category);
  fd.append('duration_min', duration); fd.append('mood', mood);
  fd.append('notes', notes); fd.append('activity_date', date_val);

  const res  = await fetch('php/tracker_add.php', { method:'POST', body:fd });
  const data = await res.json();

  if (data.success) {
    overlay.classList.remove('show');
    // Cek apakah sudah ada group tanggal ini
    let group = document.querySelector(`[data-date="${date_val}"]`);
    if (!group) {
      const isToday = (date_val === new Date().toISOString().slice(0,10));
      const fmt = isToday ? 'Hari ini' : new Date(date_val+'T00:00:00').toLocaleDateString('id-ID',{day:'2-digit',month:'long',year:'numeric'});
      group = document.createElement('div');
      group.className = 'neura-card p-5';
      group.dataset.date = date_val;
      group.innerHTML = `<p class="day-header">${fmt}</p><div class="space-y-0"></div>`;
      // Sisipkan di urutan yang benar (terbaru di atas)
      const container = document.getElementById('historyContainer');
      const existing  = [...container.querySelectorAll('[data-date]')];
      const after = existing.find(el => el.dataset.date < date_val);
      container.insertBefore(group, after || container.firstChild);
    }
    const row = document.createElement('div');
    row.className = 'activity-row';
    row.dataset.id = data.id || '';
    row.innerHTML = `
      <span class="cat-dot" style="background:${catColor[category]||'#94a3b8'}"></span>
      <div class="flex-1 min-w-0">
        <p class="text-sm font-medium text-white truncate">${escHtml(activity)}</p>
        <p class="text-xs text-slate-500">${escHtml(category)} &middot; ${duration} menit</p>
      </div>
      <span class="mood-badge" style="${moodStyle[mood]||''}">${escHtml(mood)}</span>
      <button class="btn-del" onclick="deleteActivity(${data.id||0}, this)">Hapus</button>`;
    group.querySelector('.space-y-0').prepend(row);
    ['f_activity','f_duration','f_notes'].forEach(id=>document.getElementById(id).value='');
    document.getElementById('f_date').value = new Date().toISOString().slice(0,10);
  } else {
    fa.textContent = data.message || 'Gagal menyimpan.';
    fa.classList.remove('hidden');
  }
});

async function deleteActivity(id, btn) {
  if (!confirm('Hapus kegiatan ini?')) return;
  const fd = new FormData(); fd.append('id', id);
  const res  = await fetch('php/tracker_delete.php', { method:'POST', body:fd });
  const data = await res.json();
  if (data.success) {
    const row   = btn.closest('.activity-row');
    const group = btn.closest('[data-date]');
    row.remove();
    if (!group.querySelectorAll('.activity-row').length) group.remove();
  }
}
</script>
</body>
</html>
