import assert from 'node:assert/strict';
import fs from 'node:fs';

// Testy statyczne E2: panel gabinetu (DP-PANEL-01), PWA (DP-PWA-01), rozszerzenie formularza (DP-FORM-01/DP-SEC-01)
// i whitelista meta w DP-ADMIN-CLAIMS.
function read(rel) {
  return fs.readFileSync(new URL(rel, import.meta.url), 'utf8');
}
function must(src, needle, label) {
  assert.ok(src.includes(needle), 'Brak: ' + (label || needle));
}
function forbidden(src, needle, label) {
  assert.ok(!src.includes(needle), 'Nie powinno być: ' + (label || needle));
}

/* --- DP-PANEL-01 --- */
{
  const p = read('../snippets/dp-panel-01.php');
  assert.ok(p.startsWith('<?php'));
  [
    "add_shortcode( 'dentpilot_panel_gabinetu'",
    'dp_panel01_token_ok',
    'hash_equals',
    'dp_panel01_noindex',
    'dp_panel01_handle_post',
    'set_status',
    'dp_status',
    'umowione',
    'dp_engine01_notify_clinic',
    'tel:',
    "m( 'json' )",
    "m( 'report' )",
    "m( 'video' )",
    "m( 'poster' )",
    'dp_escalation_ready',
    'dp_panel_nonce',
    'wp_verify_nonce',
  ].forEach((s) => must(p, s));
  forbidden(p, 'dp_photo_', 'brak starych pól zdjęć');
  forbidden(p, 'dp-frames', 'v0.4: bez klatek w panelu');
  /* E4.5: panel pokazuje rabat DentPilot do zastosowania */
  ['dp_partner_discount', 'partner_discount', 'Rabat DentPilot'].forEach((s) => must(p, s));
}

/* --- DP-PWA-01 --- */
{
  const w = read('../snippets/dp-pwa-01.php');
  assert.ok(w.startsWith('<?php'));
  [
    'manifest.webmanifest',
    'application/manifest+json',
    '/sw.js',
    'Service-Worker-Allowed: /',
    'dp-icon.svg',
    'serviceWorker.register',
    'display',
    'standalone',
    'theme_color',
    'dp-pwa-',
    'caches.open',
    'fetch',
    'status_header( 200 )',
  ].forEach((s) => must(w, s));
  forbidden(w, 'addAll([START,ICON]) ??', 'brak placeholderów');
}

/* --- DP-FORM-01 (rozszerzenie E2) --- */
{
  const f = read('../snippets/dp-form-01.php');
  ['dp_declared_submitted', 'dp_services_declared[]', 'dp_equipment[]', 'dp_slot_days', 'CBCT / tomograf', 'Najbliższy wolny termin'].forEach((s) => must(f, s));
  /* E4.5: rabat DentPilot per zabieg (0/3/5/10%) */
  ['[discount]', 'Rabat DentPilot', 'rabat 3%', 'rabat 5%', 'rabat 10%'].forEach((s) => must(f, s));
}

/* --- DP-SEC-01 (zapis nowych pól) --- */
{
  const s = read('../snippets/dp-sec-01.php');
  ['dp_declared_submitted', 'dp_services_declared', 'dp_equipment', 'dp_slot_days', 'cbct', 'mikroskop'].forEach((x) => must(s, x));
  /* E4.5: zapis rabatu (0/3/5/10) w cennik_widelki */
  ['$row[\'discount\']', "'discount' => $disc_p", 'array( 0, 3, 5, 10 )'].forEach((x) => must(s, x));
}

/* --- DP-ADMIN-CLAIMS (whitelista meta + partner) --- */
{
  const a = read('../snippets/dp-admin-claims.php');
  ["'dp_services_declared'", "'dp_equipment'", "'dp_slot_days'"].forEach((x) => must(a, x));
  /* E4.5: kolumna + przełącznik programu partnerskiego */
  ['Program partnerski', "'dp_partner'", 'dp_partner_toggle'].forEach((x) => must(a, x));
  /* v0.9.1: wyraźne przyciski akceptacji + odporny handler (ta sama osoba / brak maila) */
  ['Akceptuj zgłoszenie', 'button-primary', 'existing_owner !==', 'Brak e-maila w zgłoszeniu', 'właściciel już przypisany'].forEach((x) => must(a, x));
}

console.log('Testy E2 (panel, PWA, formularz, whitelista meta) przeszły pomyślnie.');
