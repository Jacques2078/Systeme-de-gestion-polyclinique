// ============================================================
//  SGIP — JavaScript global (api.js)
// ============================================================

// ── Chemin de base SGIP ───────────────────────────────────────
(function () {
  const href  = window.location.href;
  const match = href.match(/^(https?:\/\/[^/]+(\/[^/]*)*?\/sgip)\//i);
  window.SGIP_ROOT = match ? match[1] : window.location.origin + '/sgip';
})();
const API_BASE = window.SGIP_ROOT + '/backend/api';

// ── Requêtes HTTP ─────────────────────────────────────────────
async function api(endpoint, method = 'GET', body = null) {
  const user   = getUser();
  const profil = user ? user.profil_acces : 'lecture';
  const opts   = {
    method,
    headers: { 'Content-Type': 'application/json', 'X-Profil': profil },
  };
  if (body) opts.body = JSON.stringify(body);
  const url = API_BASE + '/' + endpoint;
  let res;
  try {
    res = await fetch(url, opts);
  } catch (e) {
    throw new Error("Impossible de contacter le serveur. Vérifiez qu'Apache est démarré.");
  }
  const ct = res.headers.get('content-type') || '';
  if (!ct.includes('application/json')) {
    const text = await res.text();
    console.error('Réponse non-JSON :', text.substring(0, 300));
    throw new Error('Erreur PHP côté serveur. Consultez la console (F12).');
  }
  const json = await res.json();
  if (!json.success && res.status >= 400) throw new Error(json.error || 'Erreur serveur');
  return json.data ?? json;
}

// ── Gestion des droits ────────────────────────────────────────
function getProfil() {
  const u = getUser();
  return u ? u.profil_acces : 'lecture';
}
// Retourne true/false (utilisé dans les templates HTML)
function canWrite()  { return getProfil() !== 'lecture'; }
function canDelete() { return getProfil() === 'administration'; }

// Génère les boutons d'action d'un tableau selon le profil
// Usage dans les pages : ${actionBtns('editPatient('+p.id+')', 'askDelete('+p.id+')')}
function actionBtns(editCall, deleteCall) {
  const iconEdit   = `<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>`;
  const iconDelete = `<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/></svg>`;
  let html = '<div style="display:flex;gap:6px;">';
  if (canWrite())  html += `<button class="btn btn-outline btn-sm btn-icon" onclick="${editCall}">${iconEdit}</button>`;
  if (canDelete()) html += `<button class="btn btn-danger btn-sm btn-icon" onclick="${deleteCall}">${iconDelete}</button>`;
  if (!canWrite() && !canDelete()) html += `<span style="color:var(--grey-400);font-size:12px">—</span>`;
  html += '</div>';
  return html;
}

// Applique la bannière de profil et masque le bouton "Nouveau…"
function applyProfilUI() {
  const profil = getProfil();
  if (profil === 'administration') return; // accès complet, rien à faire

  // Masquer le bouton d'ajout dans le page-header
  if (!canWrite()) {
    document.querySelectorAll('.page-header .btn-primary').forEach(b => b.style.display = 'none');
  }

  // Bannière d'info en haut du contenu
  const page = document.querySelector('.page');
  if (!page) return;
  const existing = page.querySelector('.profil-banner');
  if (existing) return; // éviter les doublons

  const banner = document.createElement('div');
  banner.className = 'profil-banner';
  const cfg = {
    lecture:      { bg:'#FEF9C3', border:'#EAB308', color:'#854D0E', icon:'👁', msg:'Mode lecture — consultation uniquement, aucune modification possible.' },
    modification: { bg:'#EFF6FF', border:'#1355A0', color:'#1E40AF', icon:'✏️', msg:'Mode modification — vous pouvez créer et modifier, mais pas supprimer.' },
  };
  const c = cfg[profil];
  if (!c) return;
  banner.style.cssText = `background:${c.bg};border-left:4px solid ${c.border};color:${c.color};padding:10px 16px;border-radius:8px;font-size:13px;margin-bottom:18px;display:flex;align-items:center;gap:8px;`;
  banner.innerHTML = `<span style="font-size:16px">${c.icon}</span> <strong>${c.msg}</strong>`;
  page.insertBefore(banner, page.firstChild);
}

// ── Toast ─────────────────────────────────────────────────────
function toast(msg, type = 'success') {
  let container = document.querySelector('.toast-container');
  if (!container) {
    container = document.createElement('div');
    container.className = 'toast-container';
    document.body.appendChild(container);
  }
  const icons = { success: '✓', error: '✕', info: 'ℹ' };
  const t = document.createElement('div');
  t.className = 'toast ' + type;
  t.innerHTML = `<span style="font-size:16px">${icons[type]}</span> <span>${msg}</span>`;
  container.appendChild(t);
  setTimeout(() => t.remove(), 4000);
}

// ── Modal ─────────────────────────────────────────────────────
function openModal(id) {
  if (!canWrite()) { toast('Accès refusé : profil lecture uniquement.', 'error'); return; }
  const el = document.getElementById(id);
  if (el) el.classList.add('open');
}
function closeModal(id) { const el = document.getElementById(id); if (el) el.classList.remove('open'); }
function initModals() {
  document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', e => { if (e.target === overlay) overlay.classList.remove('open'); });
  });
  document.querySelectorAll('.modal-close').forEach(btn => {
    btn.addEventListener('click', () => btn.closest('.modal-overlay').classList.remove('open'));
  });
}

// ── Sidebar ───────────────────────────────────────────────────
function initSidebar() {
  const ham = document.querySelector('.hamburger');
  const sidebar = document.querySelector('.sidebar');
  if (!ham || !sidebar) return;
  ham.addEventListener('click', () => sidebar.classList.toggle('open'));
  document.addEventListener('click', e => {
    if (!sidebar.contains(e.target) && !ham.contains(e.target)) sidebar.classList.remove('open');
  });
}

// ── Nav active ────────────────────────────────────────────────
function highlightNav() {
  const file = location.pathname.split('/').pop();
  document.querySelectorAll('.sidebar-item').forEach(a => {
    a.classList.toggle('active', a.getAttribute('href') === file);
  });
}

// ── Session ───────────────────────────────────────────────────
function getUser() {
  try { return JSON.parse(sessionStorage.getItem('sgip_user') || 'null'); } catch { return null; }
}
function setUser(u) { sessionStorage.setItem('sgip_user', JSON.stringify(u)); }
function logout() {
  sessionStorage.removeItem('sgip_user');
  window.location.href = window.SGIP_ROOT + '/login.html';
}
function guardPage() {
  if (!getUser()) window.location.href = window.SGIP_ROOT + '/login.html';
}

// ── Topbar utilisateur ────────────────────────────────────────
function renderTopbarUser() {
  const u = getUser();
  if (!u) return;
  const nameEl   = document.querySelector('.topbar-user span');
  const roleEl   = document.querySelector('.topbar-user small');
  const avatarEl = document.querySelector('.topbar-avatar');
  if (nameEl)   nameEl.textContent   = u.prenom + ' ' + u.nom;
  if (roleEl)   roleEl.textContent   = u.poste || u.profil_acces;
  if (avatarEl) {
    avatarEl.textContent = (u.prenom[0] + u.nom[0]).toUpperCase();
    const colors = { administration:'#1355A0', modification:'#0D9488', lecture:'#EAB308' };
    avatarEl.style.background = colors[u.profil_acces] || '#1355A0';
  }
}

// ── Formatage ─────────────────────────────────────────────────
function fmtDate(d) {
  if (!d) return '—';
  return new Date(d).toLocaleDateString('fr-FR');
}
function fmtDatetime(d) {
  if (!d) return '—';
  return new Date(d).toLocaleString('fr-FR', { day:'2-digit', month:'2-digit', year:'numeric', hour:'2-digit', minute:'2-digit' });
}
function fmtMoney(v) {
  return new Intl.NumberFormat('fr-FR', { style:'currency', currency:'XAF', maximumFractionDigits:0 }).format(v || 0);
}
function badgeStatut(statut) {
  const map = {
    paye:           '<span class="badge badge-green">Payé</span>',
    impaye:         '<span class="badge badge-red">Impayé</span>',
    en_attente:     '<span class="badge badge-yellow">En attente</span>',
    disponible:     '<span class="badge badge-green">Disponible</span>',
    occupe:         '<span class="badge badge-red">Occupé</span>',
    en_maintenance: '<span class="badge badge-yellow">Maintenance</span>',
  };
  return map[statut] || `<span class="badge badge-grey">${statut}</span>`;
}

// ── Init ──────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  initSidebar();
  initModals();
  highlightNav();
  renderTopbarUser();
  applyProfilUI();
});
