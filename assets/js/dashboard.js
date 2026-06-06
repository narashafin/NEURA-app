/**
 * NEURA — dashboard.js
 * Menangani semua interaksi dashboard:
 *  1. Load & render tabel aktivitas dari API
 *  2. Tambah aktivitas (AJAX)
 *  3. Edit aktivitas (modal + AJAX)
 *  4. Hapus aktivitas (konfirmasi + AJAX)
 *  5. Filter & pencarian real-time
 */

'use strict';

/* ── State ──────────────────────────────────────────────────── */
let allActivities = [];   // data master dari server
let filteredData  = [];   // data setelah filter

/* ── Referensi DOM ──────────────────────────────────────────── */
const trackerBody   = document.getElementById('trackerBody');
const tableWrapper  = document.getElementById('tableWrapper');
const tableLoading  = document.getElementById('tableLoading');
const emptyState    = document.getElementById('emptyState');
const searchInput   = document.getElementById('searchInput');
const filterCat     = document.getElementById('filterCategory');
const trackerForm   = document.getElementById('trackerForm');
const formAlert     = document.getElementById('formAlert');
const addBtn        = document.getElementById('addBtn');
const addBtnText    = document.getElementById('addBtnText');
const addBtnSpinner = document.getElementById('addBtnSpinner');

// Modal Edit
const editModal     = document.getElementById('editModal');
const editForm      = document.getElementById('editForm');
const editAlert     = document.getElementById('editAlert');
const closeModal    = document.getElementById('closeModal');
const cancelEdit    = document.getElementById('cancelEdit');
const modalOverlay  = document.getElementById('modalOverlay');
const editBtn       = document.getElementById('editBtn');
const editBtnText   = document.getElementById('editBtnText');
const editBtnSpinner= document.getElementById('editBtnSpinner');

/* ── Utilities ──────────────────────────────────────────────── */

function showAlert(box, msg, type = 'error') {
  const icon = type === 'success' ? '✅' : '⚠️';
  box.innerHTML = `<div class="alert-${type}">${icon} ${msg}</div>`;
  box.classList.remove('hidden');
}

function hideAlert(box) {
  box.classList.add('hidden');
  box.innerHTML = '';
}

function setLoading(btn, textEl, spinnerEl, loading) {
  btn.disabled = loading;
  textEl.classList.toggle('hidden', loading);
  spinnerEl.classList.toggle('hidden', !loading);
}

/** Format menit → teks jam/menit */
function fmtDur(min) {
  if (!min || min < 1) return '—';
  const h = Math.floor(min / 60);
  const m = min % 60;
  if (h === 0) return `${m} mnt`;
  return m === 0 ? `${h} jam` : `${h}j ${m}m`;
}

/** Format tanggal ISO → dd Mon yyyy */
function fmtDate(dateStr) {
  if (!dateStr) return '—';
  const d = new Date(dateStr + 'T00:00:00');
  return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
}

/** Badge HTML sesuai kategori */
function categoryBadge(cat) {
  const cls = {
    Work:     'badge-work',
    Study:    'badge-study',
    Exercise: 'badge-exercise',
    Health:   'badge-health',
    Personal: 'badge-personal',
    Other:    'badge-other',
  };
  return `<span class="badge ${cls[cat] || 'badge-other'}">${cat}</span>`;
}

const moodEmoji = { Happy:'😄', Neutral:'😐', Tired:'😴', Stressed:'😤', Focused:'🎯' };

/* ── Load Data dari Server ──────────────────────────────────── */
async function loadActivities() {
  tableLoading.classList.remove('hidden');
  tableWrapper.classList.add('hidden');
  emptyState.classList.add('hidden');

  try {
    const res  = await fetch('php/tracker_get.php');
    const data = await res.json();

    if (!data.success) {
      // Jika session expired, redirect ke login
      if (res.status === 401) {
        window.location.href = 'login.html';
        return;
      }
      console.error('Gagal memuat data:', data.message);
      return;
    }

    allActivities = data.activities || [];
    applyFilter();
  } catch (err) {
    console.error('Fetch error:', err);
  } finally {
    tableLoading.classList.add('hidden');
  }
}

/* ── Filter & Pencarian ─────────────────────────────────────── */
function applyFilter() {
  const keyword = searchInput.value.trim().toLowerCase();
  const cat     = filterCat.value;

  filteredData = allActivities.filter(a => {
    const matchCat  = !cat  || a.category === cat;
    const matchKw   = !keyword
      || a.activity.toLowerCase().includes(keyword)
      || (a.notes || '').toLowerCase().includes(keyword)
      || a.category.toLowerCase().includes(keyword);
    return matchCat && matchKw;
  });

  renderTable();
}

searchInput.addEventListener('input', applyFilter);
filterCat.addEventListener('change', applyFilter);

/* ── Render Tabel ───────────────────────────────────────────── */
function renderTable() {
  if (filteredData.length === 0) {
    tableWrapper.classList.add('hidden');
    emptyState.classList.remove('hidden');
    return;
  }

  emptyState.classList.add('hidden');
  tableWrapper.classList.remove('hidden');

  trackerBody.innerHTML = filteredData.map(a => `
    <tr class="border-b border-white/5 text-sm">
      <td class="py-3 px-3">
        <p class="font-medium text-white">${escHtml(a.activity)}</p>
        ${a.notes ? `<p class="text-xs text-slate-500 mt-0.5 max-w-xs truncate">${escHtml(a.notes)}</p>` : ''}
      </td>
      <td class="py-3 px-3 hidden md:table-cell">${categoryBadge(a.category)}</td>
      <td class="py-3 px-3 hidden sm:table-cell text-slate-300">${fmtDur(Number(a.duration_min))}</td>
      <td class="py-3 px-3 hidden lg:table-cell text-slate-400">${moodEmoji[a.mood] || ''} ${escHtml(a.mood)}</td>
      <td class="py-3 px-3 text-slate-400 text-xs">${fmtDate(a.activity_date)}</td>
      <td class="py-3 px-3 text-right whitespace-nowrap">
        <button
          class="text-xs font-semibold text-cyan-400 hover:text-cyan-300 transition-colors mr-3"
          onclick="openEditModal(${JSON.stringify(a).replace(/"/g, '&quot;')})"
        >Edit</button>
        <button
          class="text-xs font-semibold text-rose-400 hover:text-rose-300 transition-colors"
          onclick="deleteActivity(${a.id}, '${escHtml(a.activity)}')"
        >Hapus</button>
      </td>
    </tr>
  `).join('');
}

/** Escape HTML untuk keamanan (XSS prevention) */
function escHtml(str) {
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

/* ── Tambah Aktivitas ───────────────────────────────────────── */
trackerForm.addEventListener('submit', async (e) => {
  e.preventDefault();
  hideAlert(formAlert);
  setLoading(addBtn, addBtnText, addBtnSpinner, true);

  const fd = new FormData(trackerForm);

  // Validasi minimal
  if (!fd.get('activity') || fd.get('activity').trim().length < 3) {
    showAlert(formAlert, 'Nama aktivitas minimal 3 karakter.', 'error');
    setLoading(addBtn, addBtnText, addBtnSpinner, false);
    return;
  }

  try {
    const res  = await fetch('php/tracker_add.php', { method: 'POST', body: fd });
    const data = await res.json();

    if (data.success) {
      showAlert(formAlert, data.message, 'success');
      trackerForm.reset();
      // Reset tanggal ke hari ini
      document.getElementById('t_date').value = new Date().toISOString().split('T')[0];
      await loadActivities();   // refresh tabel
    } else {
      showAlert(formAlert, data.message, 'error');
    }
  } catch {
    showAlert(formAlert, 'Gagal menghubungi server.', 'error');
  } finally {
    setLoading(addBtn, addBtnText, addBtnSpinner, false);
    // Auto-hide alert sukses
    setTimeout(() => hideAlert(formAlert), 3500);
  }
});

/* ── Edit Aktivitas ─────────────────────────────────────────── */
function openEditModal(activity) {
  hideAlert(editAlert);

  document.getElementById('edit_id').value       = activity.id;
  document.getElementById('edit_activity').value = activity.activity;
  document.getElementById('edit_category').value = activity.category;
  document.getElementById('edit_duration').value = activity.duration_min;
  document.getElementById('edit_mood').value     = activity.mood;
  document.getElementById('edit_date').value     = activity.activity_date;
  document.getElementById('edit_notes').value    = activity.notes || '';

  editModal.classList.remove('hidden');
  document.body.style.overflow = 'hidden';
}

function closeEditModal() {
  editModal.classList.add('hidden');
  document.body.style.overflow = '';
}

closeModal.addEventListener('click', closeEditModal);
cancelEdit.addEventListener('click', closeEditModal);
modalOverlay.addEventListener('click', closeEditModal);

// ESC tutup modal
document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape') closeEditModal();
});

editForm.addEventListener('submit', async (e) => {
  e.preventDefault();
  hideAlert(editAlert);
  setLoading(editBtn, editBtnText, editBtnSpinner, true);

  const fd = new FormData(editForm);

  if (!fd.get('activity') || fd.get('activity').trim().length < 3) {
    showAlert(editAlert, 'Nama aktivitas minimal 3 karakter.', 'error');
    setLoading(editBtn, editBtnText, editBtnSpinner, false);
    return;
  }

  try {
    const res  = await fetch('php/tracker_edit.php', { method: 'POST', body: fd });
    const data = await res.json();

    if (data.success) {
      closeEditModal();
      await loadActivities();
    } else {
      showAlert(editAlert, data.message, 'error');
    }
  } catch {
    showAlert(editAlert, 'Gagal menghubungi server.', 'error');
  } finally {
    setLoading(editBtn, editBtnText, editBtnSpinner, false);
  }
});

/* ── Hapus Aktivitas ────────────────────────────────────────── */
async function deleteActivity(id, name) {
  // Konfirmasi sebelum hapus
  if (!confirm(`Hapus aktivitas "${name}"?\n\nTindakan ini tidak bisa dibatalkan.`)) return;

  try {
    const fd = new FormData();
    fd.append('id', id);

    const res  = await fetch('php/tracker_delete.php', { method: 'POST', body: fd });
    const data = await res.json();

    if (data.success) {
      await loadActivities();
    } else {
      alert('Gagal menghapus: ' + data.message);
    }
  } catch {
    alert('Gagal menghubungi server.');
  }
}

/* ── Inisialisasi ───────────────────────────────────────────── */
window.openEditModal = openEditModal;     // ekspos ke HTML onclick
window.deleteActivity = deleteActivity;

loadActivities();
