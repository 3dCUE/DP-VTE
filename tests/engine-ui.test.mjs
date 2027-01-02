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
must("'0.13.3'", 'wersja 0.13.3');
must("add_shortcode( 'dentpilot_analiza_ai'");
must("id=\"dp-eng-open\"");

// v0.3 (E2): powiadomienie e-mail, link do panelu, ffmpeg (WebM→MP4 / metadane), usługi deklarowane
['dp_engine01_notify_clinic', 'dp_engine01_panel_url', 'dp_engine01_postprocess_video', 'dp_notify_sent', 'transcoded', 'dp_services_declared', 'dp_engine01_submit_limit'].forEach((s) => must(s));
must('danych medycznych');

// v0.4 (E2.1): wywiad przed nagraniem, scenariusze per objaw, walidacja, tylna kamera,
// kaskada + strona statusu, ranking/sort, bez klatek
['dp_engine01_scenario_id', 'dp_engine01_escalation_minutes', 'dp_engine01_dedupe_key', 'dp_patient_token', 'dp_queue_index', 'dp_timeout_at', 'dp_escalation_ready', 'dp_engine01_escalation_cron', 'status_url', 'SCENARIOS', 'scenarioFor', 'facingMode', "exact: 'environment'", 'watchMetrics', 'google.com/maps', 'dp-eng-validation', 'selfChecks'].forEach((s) => must(s));
forbidden('dp_frame_', 'klatki usunięte w v0.4');
forbidden('CUES_FRONT', 'stare cue-y liniowe');
forbidden('dp-eng-cam-flip', 'brak przełącznika kamery (tylna na stałe)');

// v0.5: handoff wywiadu na telefon (transient 15 min), sortowanie po stronie serwera (chipy),
// link do opinii Google zamiast iframe, metryki na żywo (160×90 + wskaźniki), zoom, 8 Mbps
['dp_engine01_handoff_set', 'dp_engine01_handoff_get', 'dp_eng01_ho_', 'saveHandoff', 'fetchHandoff', 'applyHandoff', 'refetchCabinets', 'dp-eng-sort-chips', 'dp-sort-chip', 'data-sort=\"nfz\"', "sanitize_key( wp_unslash( $_POST['sort'] ) )", 'dp_engine01_title_number_key', 'google.com/maps/search/?api=1&query=', 'dp-eng-ind-light', 'dp-eng-ind-sharp', 'dp-eng-ind-frame', 'SW = 160', '8000000', 'caps.zoom', 'setInd'].forEach((s) => must(s));
forbidden('6000000', 'bitrate podniesiony do 8 Mbps');
forbidden('id=\"dp-eng-sort\"', 'select sortowania zastąpiony chipami');

// v0.6: kolejka mowy (bez cancel), spokojniejszy lektor (0.88/0.95), „Koniec nagrywania”,
// fazy sekwencyjne, wybór gabinetu w kroku 4 na przyciskach, czysta logika sortowania + nfz_total, limit 60 MB
['dp_engine01_apply_sort', 'nfz_total', 'dp_engine01_video_max_mb', 'speechQ', 'pumpSpeech', 'speakNow', 'speechEstimate', 'u.rate = 0.88', 'u.pitch = 0.95', 'Koniec nagrywania', 'Nagrywanie rozpoczęte', 'runPhaseScript', 'dp-eng-recdot', 'dp-eng-clinic-opts', 'dp-clinic-opt', 'role=\"radiogroup\"', 'renderClinicOpts', 'markClinicOpts', 'cabNotice'].forEach((s) => must(s));
forbidden('<select name=\"clinic\"', 'krok 4: wybór gabinetu na przyciskach (bez listy rozwijanej)');
forbidden('u.rate = 1', 'tempo lektora ma być spokojniejsze');
forbidden('lastSpeak', 'stare pole lastSpeak zastąpione lastHint');
forbidden('setTimeout(beginCapture, 3000)', 'start po skończeniu zapowiedzi, nie po sztywnych 3 s');
forbidden('25 * MB_IN_BYTES', 'limit wideo podniesiony do 60 MB (filtr)');

// v0.7: dedupe v3 (Adent), tylko tylna kamera + lampa, bez checkboxa NFZ w wywiadzie,
// ceny gabinetów + sortowanie „Najtaniej”, 5 wyników + „Załaduj więcej”
['dp_engine01_dedupe_rows', 'dp_engine01_base_title', 'dp_engine01_address_key', 'dp_engine01_prices_from_content', 'dp-eng-cabs-more', 'Załaduj więcej wyników', 'has_more', 'hasMore', 'price_from', 'cena gabinetu: od', 'cabinetsRequest', 'updateMoreBtn'].forEach((s) => must(s));
forbidden('name=\"nfz\"', 'v0.7: checkbox NFZ usunięty z wywiadu (zostaje chip w wynikach)');
must('getSettings().facingMode', 'wykrywanie kamery przedniej/tylnej');

// v0.7.2: bez przycisku „Użyj aparatu telefonu (macro/4K)”, odstępy po nagraniu, ostrzeżenie o świetle lampy
forbidden('data-video-file="native"', 'v0.7.2: usunięty przycisk aparatu systemowego');
forbidden('Użyj aparatu telefonu', 'v0.7.2: brak odwołań do usuniętej opcji');
must('dp-eng-light-note', 'notka o świetle lampy');
must('podrażnić oczy', 'ostrzeżenie o świetle (lektor + notka)');
must('margin:0 0 12px;padding:4px 0', 'większe odstępy między checkboxami samooceny');
must('14px 0 20px', 'odstęp nad/pod przyciskiem „Nagraj ponownie”');

// v0.8 (E3-G): asystent kadru — markery twarzy (MediaPipe Face Landmarker, self-host), pre-roll głosowy
['DP-GUIDE-START', 'DP-GUIDE-END', 'dpGuideEval', 'loadFaceGuide', 'faceGuideTick', 'preRoll', 'guideStats', 'vision_bundle.mjs', 'face_landmarker.task', 'detectForVideo', 'data-faceguide', 'dp_engine01_faceguide_base'].forEach((s) => must(s));
['jsdelivr', 'unpkg', 'cdnjs'].forEach((s) => forbidden(s, 'v0.8: brak CDN — model i biblioteka tylko z własnego hostingu'));

// v0.8.1: asystent — obiektyw w górnym rogu + kierowanie z pełnego kadru (toothAll/toothCx/toothCy),
// opinie Google w popupie (iframe ładowany po kliknięciu), dedupe adresów z ukośnikiem
['górnym rogu', 'toothAll', 'toothCx', 'toothCy', 'dpGuideMoveMsg', 'dp-eng-gmodal', 'dp-eng-gmap', 'dp-eng-gmodal-close', 'output=embed', '<iframe', 'openGoogle', 'closeGoogle', 'Otwórz w Google Maps', 'dp-eng-gmap-open'].forEach((s) => must(s));

// v0.13 (Etap A): skan twarzy — krok 2 (kamera przednia, bez nagrywania), czysta dpFaceEval, obserwacje w dossier
['DP-FACE-START', 'DP-FACE-END', 'dpFaceEval', 'dpFaceAgg', 'dpFaceLevel', 'dp-eng-face-start', 'dp-eng-face-skip', 'dp-eng-face-stop', 'dp-eng-face-next', 'dp-eng-face-live', 'dp-eng-face-stage', 'dp-eng-face-result', 'dp-eng-face-mirror', 'Krok 2: Skan twarzy', 'Krok 3: Nagranie', "facingMode: { ideal: 'user' }", "fd.append('face_obs'", 'dp_engine01_face_obs', 'Wstępne obserwacje', 'face: { tasks:', 'observations'].forEach((s) => must(s));
forbidden("'Krok 2: ' + sc.title", 'v0.13: nagranie jest krokiem 3 (skan twarzy to krok 2)');
// v0.13.1: czytelne komunikaty (brak modelu twarzy na serwerze / błąd kamery z nazwą wyjątku) + fallback getUserMedia
['brak modelu analizy twarzy na serwerze', 'Nie udało się uruchomić przedniej kamery', 'var cu2 = { video: true, audio: false };', 'live.play()'].forEach((s) => must(s));
// v0.13.2: wykrywanie katalogu modelu twarzy (faceguide/1/ albo faceguide/) po stronie PHP
['$fg_rel  =', 'file_exists( $fg_root', "$fg_rel = '/uploads/dp-models/faceguide/';", 'WP_CONTENT_DIR'].forEach((s) => must(s));
// v0.13.3: prowadzenie „za rękę” — głos lektora (scan twarzy + wywiad + powitanie), zielona elipsa, kroki, wyciszenie
['id="dp-eng-voice"', 'id="dp-eng-face-oval"', 'id="dp-eng-face-steps"', 'dp-eng-face-oval.ok{', 'function sayVoice(', 'function updateVoiceBtn(', 'voiceOff: false', 'Za chwilę zeskanuję Twoją twarz', 'Przybliż telefon do twarzy.', 'Przesuń telefon w lewo.', 'Podnieś telefon wyżej.', 'Krok pierwszy: wywiad', 'Dzień dobry. To krótka wstępna analiza', 'Teraz uśmiechnij się i pokaż zęby.', 'frame.fit'].forEach((s) => must(s));

// v0.9 (E4.5): rabaty DentPilot — cennik_widelki.discount, filtr checkboxów „co najmniej”, cena po rabacie, dossier/panel
['dp_engine01_discounts_from_widelki', 'dp_engine01_price_after_discount', 'dp_engine01_apply_discount_filter', 'discount_pct', 'price_after', 'dp-eng-disc-chips', 'data-sort="price"', '>3% taniej<', '>5% taniej<', '>10% taniej<', 'Rabat DentPilot (co najmniej)', 'z DentPilot −', 'dp-eng-disc-tag', 'partner_discount', 'dp_partner_discount', "fd.append('discount'", 'discount_tier'].filter((s) => s !== 'data-sort="price"').forEach((s) => must(s));
forbidden('data-sort="price"', 'v0.9: chip „Najtaniej” zastąpiony filtrem rabatu DentPilot');
forbidden('>Najtaniej<', 'v0.9: brak chipa „Najtaniej”');
/* v0.12: bez sortowania „Najszybszy termin” (dp_slot_days usunięte) + NFZ z meta `nfz` po przejęciu */
forbidden('data-sort="slot"', 'v0.12: brak chipa „Najszybszy termin”');
forbidden('Najszybszy termin', 'v0.12: brak chipa „Najszybszy termin”');
must("get_post_meta( $id, 'nfz', true )", 'v0.12: NFZ z meta po przejęciu wizytówki');
must('dp_clinic01_bump', 'v0.14: licznik wyświetleń w wynikach triage (panel kliniki)');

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
['HTTP_RANGE', 'Accept-Ranges: bytes', 'status_header( 206 )', 'Content-Range', "what === 'report'", 'dp_engine01_report_html', "dp_media_json", 'MB_IN_BYTES'].forEach((s) => must(s));

// Klatki bez etykiet treści (sekcje dopiero po E3)
must('bez klasyfikacji treści');
forbidden('gardlo:');
forbidden('gardło:');

// Bezpieczeństwo
['hash_equals', 'X-Robots-Tag: noindex, nofollow', 'dp_hp', 'consent_contact', 'consent_photos'].forEach((s) => must(s));
must('dp_engine01_verify_nonce');
must('dp_engine01_rate_limit');
forbidden('eval(');

console.log('Testy DP-ENGINE-01 (UI/struktura v0.6) przeszły pomyślnie.');
