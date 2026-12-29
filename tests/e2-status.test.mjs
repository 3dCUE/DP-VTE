import assert from 'node:assert/strict';
import fs from 'node:fs';

// Testy statyczne E2.1: strona statusu pacjenta + kaskada sekwencyjna (DP-STATUS-01).
const s = fs.readFileSync(new URL('../snippets/dp-status-01.php', import.meta.url), 'utf8');
assert.ok(s.startsWith('<?php'));
function must(needle) {
  assert.ok(s.includes(needle), 'Brak: ' + needle);
}
function forbidden(needle) {
  assert.ok(!s.includes(needle), 'Nie powinno być: ' + needle);
}
[
  "add_shortcode( 'dentpilot_status'",
  'dp_status01_token_ok',
  'hash_equals',
  'dp_patient_token',
  'dp_status01_is_ready',
  'dp_queue',
  'dp_queue_index',
  'dp_timeout_at',
  'dp_escalation_ready',
  'dp_status01_handle_post',
  'escalate',
  'dp_engine01_notify_clinic',
  'dp_engine01_escalation_minutes',
  'dp_dispatch_log',
  'dp_status01_ajax_poll',
  'dp_status_poll',
  'setInterval(refresh,30000)',
  'no_more',
  'already',
  '112/999',
  'noindex',
  'wp_verify_nonce',
].forEach(must);
forbidden('tel:');
forbidden("m( 'frame-");

console.log('Testy E2.1 (DP-STATUS-01: status pacjenta + kaskada) przeszły pomyślnie.');
