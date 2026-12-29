import assert from 'node:assert/strict';
import fs from 'node:fs';

// Testy statyczne v0.2: sprawdzają, że snippet zawiera wymagane elementy (overlay, nagranie wideo,
// wskazówki głosowe, QR-handoff, miasto z geolokalizacji, stream Range, raport, jeden nośnik).
const php = fs.readFileSync(new URL('../snippets/dp-engine-01.php', import.meta.url), 'utf8');

assert.ok(php.startsWith('<?php'), 'Plik musi zaczynać się od <?php');
assert.ok(!php.startsWith('\uFEFF'), 'Brak BOM');

function must(needle, label) {
  assert.ok(php.includes(needle), 'Brak w snippecie: ' + (label || needle));
}
function forbidden(needle, label) {
  assert.ok(!php.includes(needle), 'Nie powinno być w snippecie: ' + (label || needle));
}

// Wersja i shortcode
must("'0.4'", 'wersja 0.4');
must("add_shortcode( 'dentpilot_analiza_ai'");
must("id=\"dp-eng-open\"");

// v0.3 (E2): powiadomienie e-mail, link do panelu, ffmpeg (WebM→MP4 / metadane), usługi deklarowane
['dp_engine01_notify_clinic', 'dp_engine01_panel_url', 'dp_engine01_postprocess_video', 'dp_notify_sent', 'transcoded', 'dp_services_declared', 'dp_engine01_submit_limit'].forEach((s) => must(s));
must('danych medycznych');

// v0.4 (E2.1): wywiad przed nagraniem, scenariusze per objaw, walidacja, tylna kamera,
// kaskada + strona statusu, ranking/sort, Google w modalu, bez klatek
['dp_engine01_scenario_id', 'dp_engine01_escalation_minutes', 'dp_engine01_dedupe_key', 'dp_patient_token', 'dp_queue_index', 'dp_timeout_at', 'dp_escalation_ready', 'dp_engine01_escalation_cron', 'status_url', 'SCENARIOS', 'scenarioFor', 'facingMode', "exact: 'environment'", '6000000', 'watchMetrics', 'dp-eng-sort', 'dp-eng-gmodal', 'google.com/maps', 'output=embed', 'dp-eng-validation', 'selfChecks'].forEach((s) => must(s));
forbidden('dp_frame_', 'klatki usunięte w v0.4');
forbidden('CUES_FRONT', 'stare cue-y liniowe');
forbidden('dp-eng-cam-flip', 'brak przełącznika kamery (tylna na stałe)');

// Overlay (czyste okno badania)
['id="dp-eng"', 'id="dp-eng-close"', 'dp-eng-lock', 'aria-label="Zamknij badanie"'].forEach((s) => must(s));

// Krok 2: nagranie wideo (MediaRecorder, tylna kamera) + wskazówki głosowe + wibracje
['MediaRecorder', 'getUserMedia', 'speechSynthesis', 'SpeechSynthesisUtterance', 'navigator.vibrate', 'videoBitsPerSecond', 'setTorch'].forEach((s) => must(s));

// QR-handoff z desktopu
['DP-QR-START', 'DP-QR-END', 'dpQrMatrix', '?sesja=', "data-video-file=\"upload\""].forEach((s) => must(s));

// Krok 2: chipy + miasto (geolokalizacja + wyszukiwarka)
['class="dp-chip"', 'name="symptom"', 'name="duration"', 'dp_engine01_locate', 'dp_engine01_city_search', 'id="dp-eng-city-q"', 'id="dp-eng-city"'].forEach((s) => must(s));
forbidden('<select name="city"', 'lista rozwijana miast');
forbidden('use_geo', 'checkbox geolokalizacji');

// Jeden nośnik (wideo) — brak starych pól zdjęć
forbidden('dp_photo_dziasla');
forbidden('dp_photo_gardlo');
forbidden('dp_photo_zeby');
must("$_FILES['dp_video']");
must("$_FILES['dp_poster']");
forbidden("'dp_frame_'", 'v0.4: brak pól klatek');

// Backend: Range + raport + meta
['HTTP_RANGE', 'Accept-Ranges: bytes', 'status_header( 206 )', 'Content-Range', "what === 'report'", 'dp_engine01_report_html', "dp_media_json", '25 * MB_IN_BYTES'].forEach((s) => must(s));

// Klatki bez etykiet treści (sekcje dopiero po E3)
must('bez klasyfikacji treści');
forbidden('gardlo:');
forbidden('gardło:');

// Bezpieczeństwo
['hash_equals', 'X-Robots-Tag: noindex, nofollow', 'dp_hp', 'consent_contact', 'consent_photos'].forEach((s) => must(s));
must('dp_engine01_verify_nonce');
must('dp_engine01_rate_limit');
forbidden('eval(');

console.log('Testy DP-ENGINE-01 (UI/struktura v0.4) przeszły pomyślnie.');
