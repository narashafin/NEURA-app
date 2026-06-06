<?php
require_once __DIR__ . '/php/session.php';
if (isLoggedIn()) { header('Location: dashboard.php'); exit; }
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>NEURA</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@600;700;800&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="assets/css/neura.css" />
  <style>
    .reveal { opacity:0; transform:translateY(24px); transition:opacity .55s ease,transform .55s ease; }
    .reveal.visible { opacity:1; transform:none; }
    .stat-card { transition:transform .2s,border-color .2s; }
    .stat-card:hover { transform:translateY(-3px); border-color:rgba(34,211,238,.3); }
    .step-line { flex:1; height:1px; background:linear-gradient(90deg,rgba(34,211,238,.3),rgba(139,92,246,.3)); margin-top:24px; }
    /* Hero font — ukuran dikontrol ketat supaya tidak ngelebar */
    .hero-title {
      font-family: var(--font-display);
      font-weight: 800;
      line-height: 1.1;
      letter-spacing: -0.02em;
      font-size: clamp(2rem, 8vw, 3.5rem);
    }
    .hero-title .accent {
      background: linear-gradient(135deg,#22d3ee 0%,#a78bfa 100%);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
    }
  </style>
</head>
<body class="neura-bg text-slate-100 overflow-x-hidden">

  <div class="fixed inset-0 -z-10 overflow-hidden pointer-events-none">
    <div class="orb orb-cyan"   style="top:-10%;left:60%;width:480px;height:480px;opacity:.12"></div>
    <div class="orb orb-violet" style="top:50%;left:-8%;width:420px;height:420px;opacity:.10"></div>
    <div class="orb orb-cyan"   style="bottom:-5%;right:-5%;width:360px;height:360px;opacity:.08"></div>
    <div class="grid-overlay"></div>
  </div>

  <!-- Navbar -->
  <header class="sticky top-0 z-50 border-b border-white/10 bg-slate-950/70 backdrop-blur-xl">
    <nav class="mx-auto flex w-full max-w-4xl items-center justify-between px-5 py-3.5">
      <span class="neura-logo text-xl">NEURA</span>
      <div class="flex items-center gap-2">
        <a href="login.html" class="rounded-full border border-white/20 px-4 py-1.5 text-sm font-medium text-slate-200 hover:border-cyan-400/50 hover:text-cyan-200 transition-colors">
          Masuk
        </a>
        <a href="register.html" class="neura-btn px-4 py-1.5 text-sm">
          Daftar
        </a>
      </div>
    </nav>
  </header>

  <main class="mx-auto max-w-4xl px-5 pb-20">

    <!-- HERO -->
    <section class="pt-14 md:pt-24 text-center reveal">
      <div class="inline-flex items-center gap-2 rounded-full border border-cyan-400/30 bg-cyan-400/10 px-3.5 py-1.5 text-xs font-semibold uppercase tracking-widest text-cyan-300 mb-5">
        <span class="w-1.5 h-1.5 rounded-full bg-cyan-400 animate-pulse"></span>
        Sistem Deteksi Stres Berbasis AI
      </div>

      <h1 class="hero-title text-white mb-5 max-w-2xl mx-auto">
        Kenali Stresmu<br/>
        <span class="accent">Sebelum Terlambat.</span>
      </h1>

      <p class="max-w-lg mx-auto text-sm sm:text-base text-slate-300 font-light leading-relaxed mb-8">
        NEURA mendeteksi tingkat stres mahasiswa secara dini menggunakan kuesioner psikologis dan analisis pola mengetik berbasis kecerdasan buatan.
      </p>

      <div class="flex items-center justify-center gap-3 flex-wrap">
        <a href="register.html" class="neura-btn px-7 py-2.5 text-sm">
          Cek Stres Sekarang
        </a>
        <a href="login.html" class="rounded-full border border-white/20 px-7 py-2.5 text-sm font-semibold text-slate-200 hover:border-cyan-400/50 hover:text-cyan-200 transition-colors">
          Sudah punya akun
        </a>
      </div>
    </section>

    <!-- STATS -->
    <section class="mt-10 md:mt-14 reveal">
      <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <?php
        $stats = [
          ['2 Teknik AI', 'Digunakan sekaligus', 'text-cyan-300'],
          ['20 Indikator', 'Faktor psikologis', 'text-violet-300'],
          ['3 Kategori', 'Hasil tingkat stres', 'text-emerald-300'],
          ['Real-time', 'Analisis pola ketik', 'text-amber-300'],
        ];
        foreach ($stats as $s): ?>
        <div class="stat-card neura-card p-4 text-center border border-white/5">
          <p class="text-lg sm:text-xl font-black <?= $s[2] ?> leading-tight"><?= $s[0] ?></p>
          <p class="text-xs text-slate-400 mt-1 leading-snug"><?= $s[1] ?></p>
        </div>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- CARA KERJA -->
    <section class="mt-14 md:mt-20 reveal">
      <p class="text-center text-xs font-semibold uppercase tracking-widest text-slate-500 mb-2">Cara Kerja</p>
      <h2 class="text-center font-display text-xl sm:text-2xl font-bold text-white mb-8">3 langkah deteksi stres</h2>

      <!-- Desktop horizontal -->
      <div class="hidden sm:flex items-start gap-0">
        <?php
        $steps = [
          ['01', 'Isi Kuesioner', 'Jawab 20 pertanyaan seputar kondisi psikologis, akademik, dan sosialmu.', 'text-cyan-300', 'border-cyan-400/30 bg-cyan-400/10'],
          ['02', 'Tes Mengetik', 'Ketik ulang teks referensi. Sistem merekam kecepatan, jeda, dan kesalahan ketikmu.', 'text-violet-300', 'border-violet-400/30 bg-violet-400/10'],
          ['03', 'Lihat Hasil', 'Model AI menggabungkan kedua data dan menampilkan tingkat stres beserta saran personal.', 'text-emerald-300', 'border-emerald-400/30 bg-emerald-400/10'],
        ];
        foreach ($steps as $i => $s): ?>
        <div class="flex-1 flex flex-col items-center text-center px-4">
          <div class="w-11 h-11 rounded-full border <?= $s[4] ?> flex items-center justify-center <?= $s[3] ?> font-black text-sm mb-3 shrink-0">
            <?= $s[0] ?>
          </div>
          <h3 class="font-display font-bold text-white text-sm mb-1.5"><?= $s[1] ?></h3>
          <p class="text-slate-400 text-xs leading-relaxed"><?= $s[2] ?></p>
        </div>
        <?php if ($i < 2): ?><div class="step-line shrink-0"></div><?php endif; endforeach; ?>
      </div>

      <!-- Mobile vertical -->
      <div class="sm:hidden space-y-3">
        <?php foreach ($steps as $s): ?>
        <div class="neura-card p-4 flex gap-3 items-start">
          <div class="w-9 h-9 shrink-0 rounded-full border <?= $s[4] ?> flex items-center justify-center <?= $s[3] ?> font-black text-xs">
            <?= $s[0] ?>
          </div>
          <div>
            <h3 class="font-display font-bold text-white text-sm mb-1"><?= $s[1] ?></h3>
            <p class="text-slate-400 text-xs leading-relaxed"><?= $s[2] ?></p>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- KENAPA PENTING -->
    <section class="mt-14 md:mt-20 reveal">
      <p class="text-center text-xs font-semibold uppercase tracking-widest text-slate-500 mb-2">Kenapa NEURA Penting</p>
      <h2 class="text-center font-display text-xl sm:text-2xl font-bold text-white mb-8">Stres mahasiswa sering tidak terdeteksi</h2>

      <div class="grid sm:grid-cols-3 gap-3">
        <?php
        $whys = [
          ['Tanpa Kamera', 'Privasi terjaga sepenuhnya. Analisis hanya berbasis jawaban kuesioner dan pola mengetik, tidak ada pengawasan visual.', 'cyan'],
          ['Dua Teknik AI', 'Neural Network untuk kuesioner psikologis dan Rule-Based Reasoning untuk pola mengetik dijalankan bersamaan.', 'violet'],
          ['Saran Langsung', 'Setiap hasil dilengkapi saran penanganan yang disesuaikan dengan tingkat stresmu, bukan sekadar angka.', 'emerald'],
        ];
        foreach ($whys as $w): ?>
        <div class="stat-card neura-card p-5 border border-white/5">
          <div class="w-6 h-1 rounded-full mb-3 bg-<?= $w[2] ?>-400/60"></div>
          <h3 class="font-display font-bold text-white text-sm mb-1.5"><?= $w[0] ?></h3>
          <p class="text-slate-400 text-xs leading-relaxed"><?= $w[1] ?></p>
        </div>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- CTA -->
    <section class="mt-14 md:mt-20 text-center reveal">
      <div class="neura-card p-8 md:p-12 max-w-xl mx-auto border border-cyan-400/10">
        <h2 class="font-display text-xl sm:text-2xl font-bold text-white mb-2">Mulai cek kondisimu sekarang</h2>
        <p class="text-slate-400 text-xs sm:text-sm mb-6 leading-relaxed">Gratis. Tanpa kamera. Hanya butuh beberapa menit.</p>
        <a href="register.html" class="neura-btn px-8 py-2.5 text-sm">Buat Akun Gratis</a>
      </div>
    </section>

  </main>

  <footer class="border-t border-white/10 bg-slate-950/60 backdrop-blur py-6">
    <div class="mx-auto max-w-4xl px-5 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-500">
      <span class="neura-logo text-lg">NEURA</span>
      <p>Project Kecerdasan Buatan — Informatika 4B, Unsika 2026</p>
    </div>
  </footer>

  <script src="assets/js/main.js"></script>
  <script>
    const obs = new IntersectionObserver(entries => {
      entries.forEach(e => { if (e.isIntersecting) e.target.classList.add('visible'); });
    }, { threshold: 0.08 });
    document.querySelectorAll('.reveal').forEach(el => obs.observe(el));
  </script>
</body>
</html>
