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
  ['dp_declared_submitted', 'dp_services_declared[]', 'dp_equipment[]', 'CBCT / tomograf'].forEach((s) => must(f, s));
  /* v0.12: 24/7 checkbox, NFZ checkbox, jedna lista zabiegów, radia rabatów, bez „do”, bez terminu */
  ['dp_hours_247', 'Czynne 24/7', 'dp-form01-h247', 'dp_nfz', 'Gabinet ma umowę z NFZ', 'dp-form01-disc', 'type="radio"', '&minus;10%', 'Zakres zabiegów (zaznacz wszystkie wykonywane zabiegi)'].forEach((s) => must(f, s));
  /* v0.14.1: edycja dopiero po weryfikacji OTP (sesja dp_edit_ok_) */
  ['verify_otp', 'Zweryfikuj kod', 'Edytuj dane wizytówki', 'dp_form01_edit_session', 'dp_edit_ok_'].forEach((s) => must(f, s));
  ['[max]', 'dp_slot_days', 'Najbliższy wolny termin', 'name="dp_specs[]"', 'value="247"'].forEach((s) => forbidden(f, s, 'v0.12: formularz bez ' + s));
  /* E4.5: rabat DentPilot per zabieg (0/3/5/10%) — v0.12: radioboxy &minus;3% / &minus;5% / &minus;10% */
  ['[discount]', 'Rabat DentPilot', '&minus;3%', '&minus;5%', '&minus;10%'].forEach((s) => must(f, s));
  /* v0.9.2: honeypot ukryty display:none + neutralna nazwa (autofill przeglądarki nie może go wypełnić) */
  ['display:none', 'name="dp_form_hp"', 'Pole techniczne', 'autocomplete="off"'].forEach((s) => must(f, s));
  forbidden(f, 'Strona www <input');
}

/* --- DP-SEC-01 (zapis nowych pól) --- */
{
  const s = read('../snippets/dp-sec-01.php');
  ['dp_declared_submitted', 'dp_services_declared', 'dp_equipment', 'cbct', 'mikroskop', 'dp_hours_247', '$all_247', 'dp_nfz_submitted', "'nfz'", "$changes_meta['specjalizacje'] = $decl", "'verify_otp'", 'dp_edit_ok_'].forEach((x) => must(s, x));
  forbidden(s, 'dp_slot_days', 'v0.12: dp_slot_days nie jest już zapisywane');
  /* E4.5: zapis rabatu (0/3/5/10) w cennik_widelki */
  ['$row[\'discount\']', "'discount' => $disc_p", 'array( 0, 3, 5, 10 )'].forEach((x) => must(s, x));
  /* v0.9.2: honeypot dopiero po weryfikacji OTP (człowiek z kodem nie dostaje „Żądanie odrzucone”) */
  ['$hp_filled', 'dp_form_hp', 'dp_company_website_hp', 'Żądanie odrzucone.', 'Pole techniczne formularza'].forEach((x) => must(s, x));
  assert.ok(
    s.indexOf("wp_die( 'Żądanie odrzucone.', 403 )") > s.indexOf('dp_verify_otp( $post->ID, $check_email, $otp_input )'),
    'Honeypot 403 musi występować PO weryfikacji OTP (nie blokuje ludzi z poprawnym kodem)'
  );
}

/* --- DP-ADMIN-CLAIMS (whitelista meta + partner) --- */
{
  const a = read('../snippets/dp-admin-claims.php');
  ["'dp_services_declared'", "'dp_equipment'", "'dp_slot_days'"].forEach((x) => must(a, x));
  /* v0.12: whitelist `nfz` + jednorazowe uzupełnienie zabiegów z cen */
  ["'nfz'", 'dp_backfill_services', 'Uzupełnij zabiegi z cen', 'dp_services_declared'].forEach((x) => must(a, x));
  /* E4.5: kolumna + przełącznik programu partnerskiego */
  ['Program partnerski', "'dp_partner'", 'dp_partner_toggle'].forEach((x) => must(a, x));
  /* v0.9.1: wyraźne przyciski akceptacji + odporny handler (ta sama osoba / brak maila) */
  ['Akceptuj zgłoszenie', 'button-primary', 'existing_owner !==', 'Brak e-maila w zgłoszeniu', 'właściciel już przypisany'].forEach((x) => must(a, x));
  /* v0.14: kolumna „Panel kliniki” (link z tokenem) */
  ['Panel kliniki', 'dp_clinic_token', '/panel-kliniki/?gabinet='].forEach((x) => must(a, x));
}

/* --- DP-CLINIC-01 (v0.14): panel kliniki — pacjenci, statystyki, CSV --- */
{
  const c = read('../snippets/dp-clinic-01.php');
  [
    "add_shortcode( 'dentpilot_panel_kliniki'",
    'dp_clinic01_token',
    'dp_clinic01_bump',
    'dp_clinic01_leads',
    'dp_clinic01_row',
    'hash_equals',
    'dp_clinic01_robots',
    'noindex',
    'dp_booking',
    'dp_contact_phone',
    'dp_partner_discount',
    'dp_stat_views',
    'dp_stat_results',
    'dp_stat_daily',
    'Eksport CSV',
    'Aktywność dzienna',
    "'typ'",
    'text/csv',
    'fputcsv',
    'panel-gabinetu/?lead=',
  ].forEach((s) => must(c, s));
}

/* --- DP-WIZ-01 (v0.10): wizytówka gabinetu na froncie --- */
{
  const w = read('../snippets/dp-wiz-01.php');
  assert.ok(w.startsWith('<?php'));
  [
    "add_filter( 'the_content'",
    'dp_wiz01_render',
    'dp_wiz01_price_rows',
    'dp_wiz01_format_hours',
    'dp_wiz01_clean_content',
    'z DentPilot nawet',
    'dp_wiz01_compact_hours',
    'Umowa z NFZ',
    'cennik_widelki',
    'dp_partner',
    'owner_email',
    'Zarządzaj wizytówką',
    'Umów wizytę',
    'dp_booking_submit',
    'dp-book-form',
  ].forEach((s) => must(w, s));
  /* v0.13: badge „Wizytówka zweryfikowana” i „Program partnerski DentPilot” usunięte */
  forbidden(w, 'Wizytówka zweryfikowana', 'v0.13: bez badge „zweryfikowana”');
  forbidden(w, 'Program partnerski DentPilot', 'v0.13: bez badge „Program partnerski”');
  /* v0.14: panel kliniki — licznik wyświetleń wizytówki */
  must(w, 'dp_clinic01_bump', 'v0.14: licznik wyświetleń wizytówki (panel kliniki)');
  forbidden(w, "'Telefon'", 'v1.1: telefon gabinetu ukryty na wizytówce');
  forbidden(w, 'tel:', 'v1.1: brak linku tel: na wizytówce');
}

/* --- DP-LIST-01 v7.9: bez badge „zweryfikowana”/„Program partnerski”, chip rabatu w linii, zebra, stopka gabinetu, „Umów wizytę” --- */
{
  const l = read('../snippets/dp-list-01.php');
  ['v7.12', 'dp_list_parse_widelki', 'dp_list_compact_hours', 'z DentPilot nawet', 'widelki_use', '% taniej</span>', '$meta_decl', '$display_keys', 'Ceny minimalne gabinetu', 'Umów wizytę', 'dp-book-btn', 'border:1px solid #64748b', '#eef2f7', 'display:block', 'justify-content:center', 'gap:8px', 'flex-wrap:nowrap', '>Edytuj<', '>Dojazd<'].forEach((s) => must(l, s));
  forbidden(l, 'Wizytówka zweryfikowana', 'v7.9: bez badge „zweryfikowana”');
  forbidden(l, 'Program partnerski<', 'v7.9: bez badge „Program partnerski”');
  forbidden(l, "get_post_meta( $pid, 'telefon'", 'v7.7: telefon ukryty na liście');
}

/* --- DP-BOOK-01 (v0.13): „Umów wizytę” — AJAX + mail do gabinetu --- */
{
  const b = read('../snippets/dp-book-01.php');
  ['dp_booking_submit', 'wp_verify_nonce', 'dp_lead', 'dp_booking', 'dp_clinic_id', 'dp_contact_phone', 'dp_booking_notify', 'wp_send_json_success', 'dp_form_hp'].forEach((s) => must(b, s));
}

/* --- DP-SCHEMA-01 v3: JSON-LD z meta, bez telefonu --- */
{
  const sc = read('../snippets/dp-schema-01.php');
  ['v3 (v0.11)', "get_post_meta( $post_id, 'adres'", "get_post_meta( $post_id, 'godziny_otwarcia'"].forEach((x) => must(sc, x));
  forbidden(sc, "$data['telephone']", 'v3: numer telefonu nie jest publikowany');
}

console.log('Testy E2 (panel, PWA, formularz, whitelista meta) przeszły pomyślnie.');
