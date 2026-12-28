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
must("'0.3'", 'wersja 0.3');
must("add_shortcode( 'dentpilot_analiza_ai'");
must("id=\"dp-eng-open\"");

// v0.3 (E2): powiadomienie e-mail, link do panelu, ffmpeg (WebM→MP4 / metadane), usługi deklarowane
['dp_engine01_notify_clinic', 'dp_engine01_panel_url', 'dp_engine01_postprocess_video', 'dp_notify_sent', 'transcoded', 'dp_services_declared', 'dp_engine01_submit_limit'].forEach((s) => must(s));
must('danych medycznych');

// Overlay (czyste okno badania)
['id="dp-eng"', 'id="dp-eng-close"', 'dp-eng-lock', 'aria-label="Zamknij badanie"'].forEach((s) => must(s));

// Krok 1: nagranie wideo (MediaRecorder) + wskazówki głosowe + wibracje
['MediaRecorder', 'getUserMedia', 'speechSynthesis', 'SpeechSynthesisUtterance', 'navigator.vibrate', 'videoBitsPerSecond', 'CUES_FRONT', 'CUES_REAR', 'Lampa'].forEach((s) => must(s));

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
must("'dp_frame_'");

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

console.log('Testy DP-ENGINE-01 (UI/struktura v0.2) przeszły pomyślnie.');
