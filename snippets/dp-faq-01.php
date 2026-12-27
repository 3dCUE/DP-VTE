<?php
add_shortcode('dentpilot_faq_miasto', function($atts) {
    $atts = shortcode_atts([
        'miasto'      => 'Warszawa',
        'miejscownik' => '',
        'dopelniacz'  => '',
        'region'      => 'mazowieckim',
        'ceny'        => '',
    ], $atts);

    $mianownik = trim(sanitize_text_field($atts['miasto']));
    $region    = trim(sanitize_text_field($atts['region']));
    $low_city  = mb_strtolower($mianownik, 'UTF-8');

    $odmiany = [
        'warszawa'            => ['Warszawie', 'Warszawy'],
        'kraków'              => ['Krakowie', 'Krakowa'],
        'wrocław'             => ['Wrocławiu', 'Wrocławia'],
        'poznań'              => ['Poznaniu', 'Poznania'],
        'gdańsk'              => ['Gdańsku', 'Gdańska'],
        'gdynia'              => ['Gdyni', 'Gdyni'],
        'sopot'               => ['Sopocie', 'Sopotu'],
        'szczecin'            => ['Szczecinie', 'Szczecina'],
        'łódź'                => ['Łodzi', 'Łodzi'],
        'katowice'            => ['Katowicach', 'Katowic'],
        'lublin'              => ['Lublinie', 'Lublina'],
        'bydgoszcz'           => ['Bydgoszczy', 'Bydgoszczy'],
        'toruń'               => ['Toruniu', 'Torunia'],
        'białystok'           => ['Białymstoku', 'Białegostoku'],
        'rzeszów'             => ['Rzeszowie', 'Rzeszowa'],
        'krosno'              => ['Krośnie', 'Krosna'],
        'przemyśl'            => ['Przemyślu', 'Przemyśla'],
        'stalowa wola'        => ['Stalowej Woli', 'Stalowej Woli'],
        'mielec'              => ['Mielcu', 'Mielca'],
        'jasło'               => ['Jaśle', 'Jasła'],
        'sanok'               => ['Sanoku', 'Sanoka'],
        'dębica'              => ['Dębicy', 'Dębicy'],
        'radom'               => ['Radomiu', 'Radomia'],
        'płock'               => ['Płocku', 'Płocka'],
        'siedlce'             => ['Siedlcach', 'Siedlec'],
        'pruszków'            => ['Pruszkowie', 'Pruszkowa'],
        'piaseczno'           => ['Piasecznie', 'Piaseczna'],
        'legionowo'           => ['Legionowie', 'Legionowa'],
        'wołomin'             => ['Wołominie', 'Wołomina'],
        'otwock'              => ['Otwocku', 'Otwocka'],
        'kielce'              => ['Kielcach', 'Kielc'],
        'olsztyn'             => ['Olsztynie', 'Olsztyna'],
        'elbląg'              => ['Elblągu', 'Elbląga'],
        'opole'               => ['Opolu', 'Opola'],
        'zielona góra'        => ['Zielonej Górze', 'Zielonej Góry'],
        'gorzów wielkopolski' => ['Gorzowie Wielkopolskim', 'Gorzowa Wielkopolskiego'],
        'częstochowa'         => ['Częstochowie', 'Częstochowy'],
        'gliwice'             => ['Gliwicach', 'Gliwic'],
        'sosnowiec'           => ['Sosnowcu', 'Sosnowca'],
        'bielsko-biała'       => ['Bielsku-Białej', 'Bielska-Białej'],
        'rybnik'              => ['Rybniku', 'Rybnika'],
        'tychy'               => ['Tychach', 'Tychów'],
        'tarnów'              => ['Tarnowie', 'Tarnowa'],
        'nowy sącz'           => ['Nowym Sączu', 'Nowego Sącza'],
        'kalisz'              => ['Kaliszu', 'Kalisza'],
        'koszalin'            => ['Koszalinie', 'Koszalina'],
        'słupsk'              => ['Słupsku', 'Słupska'],
        'włocławek'           => ['Włocławku', 'Włocławka'],
        'grudziądz'           => ['Grudziądzu', 'Grudziądza'],
        'zamość'              => ['Zamościu', 'Zamościa'],
    ];

    if (!empty($atts['miejscownik']) && !empty($atts['dopelniacz'])) {
        $miejscownik = sanitize_text_field($atts['miejscownik']);
        $dopelniacz  = sanitize_text_field($atts['dopelniacz']);
    } elseif (isset($odmiany[$low_city])) {
        $miejscownik = $odmiany[$low_city][0];
        $dopelniacz  = $odmiany[$low_city][1];
    } else {
        if (preg_match('/a$/u', $mianownik)) {
            $base = mb_substr($mianownik, 0, -1, 'UTF-8');
            $miejscownik = $base . 'ie';
            $dopelniacz  = $base . 'y';
        } elseif (preg_match('/o$/u', $mianownik)) {
            $base = mb_substr($mianownik, 0, -1, 'UTF-8');
            $miejscownik = $base . 'ie';
            $dopelniacz  = $base . 'a';
        } else {
            $miejscownik = $mianownik . 'u';
            $dopelniacz  = $mianownik . 'a';
        }
    }

    $slug = sanitize_title($mianownik);
    $clinics_q = new WP_Query([
        'post_type'      => 'placowka',
        'post_status'    => 'publish',
        'posts_per_page' => 3,
        'no_found_rows'  => false,
        'tax_query'      => [[
            'taxonomy' => 'miasto',
            'field'    => 'slug',
            'terms'    => $slug,
        ]],
    ]);
    $count = (int) $clinics_q->found_posts;
    $names = [];
    if ($clinics_q->have_posts()) {
        while ($clinics_q->have_posts()) {
            $clinics_q->the_post();
            $names[] = esc_html(get_the_title());
        }
        wp_reset_postdata();
    }
    if ($count > 0) {
        $mod10 = $count % 10;
        $mod100 = $count % 100;
        if ($count === 1) {
            $noun = 'placówka';
        } elseif ($mod10 >= 2 && $mod10 <= 4 && ($mod100 < 12 || $mod100 > 14)) {
            $noun = 'placówki';
        } else {
            $noun = 'placówek';
        }
        $names_str = implode(', ', $names);
        $clinics_info = "W katalogu DentPilot w {$miejscownik} jest obecnie {$count} {$noun} (m.in. {$names_str}), do których możesz wysłać bezpłatne zgłoszenie o wolny termin.";
    } else {
        $clinics_info = "W {$miejscownik} trwa obecnie aktywacja sieci partnerskiej DentPilot – możesz wysłać zanonimizowane zgłoszenie przez Analizę AI, a przekażemy je bezpośrednio do dyżurujących placówek w okolicy.";
    }

    $metro_cities = ['kraków', 'wrocław', 'poznań', 'gdańsk', 'gdynia', 'sopot', 'katowice', 'łódź', 'szczecin'];
    if ($low_city === 'warszawa' || $atts['ceny'] === 'warszawa') {
        $tier = 'warszawa';
    } elseif (in_array($low_city, $metro_cities) || $atts['ceny'] === 'metro') {
        $tier = 'metro';
    } else {
        $tier = 'standard';
    }

    $prices = [
        'warszawa' => [
            'plomba'   => '300 – 600 zł',
            'kanal'    => '900 – 2 200 zł',
            'implant'  => '5 000 – 7 500 zł',
            'osemka'   => '750 – 1 300 zł',
            'aparat'   => '7 000 – 15 000 zł',
            'higiena'  => '350 – 550 zł',
            'bonding'  => '650 – 1 100 zł',
            'korona'   => '2 000 – 2 800 zł',
        ],
        'metro' => [
            'plomba'   => '280 – 520 zł',
            'kanal'    => '800 – 1 950 zł',
            'implant'  => '4 700 – 6 800 zł',
            'osemka'   => '650 – 1 200 zł',
            'aparat'   => '6 500 – 14 000 zł',
            'higiena'  => '320 – 490 zł',
            'bonding'  => '550 – 950 zł',
            'korona'   => '1 800 – 2 500 zł',
        ],
        'standard' => [
            'plomba'   => '250 – 450 zł',
            'kanal'    => '700 – 1 650 zł',
            'implant'  => '4 500 – 6 000 zł',
            'osemka'   => '600 – 1 100 zł',
            'aparat'   => '6 000 – 13 000 zł',
            'higiena'  => '300 – 450 zł',
            'bonding'  => '500 – 800 zł',
            'korona'   => '1 600 – 2 300 zł',
        ],
    ][$tier];

    $s = abs(crc32($mianownik));
    $blocks = [
        [
            'q' => [
                "Gdzie w {$miejscownik} szybko i w rozsądnej cenie zrobić plombę lub wyleczyć ząb?",
                "Tani i dobry dentysta {$mianownik} – gdzie szybko umówić wizytę zachowawczą?",
                "Polecany stomatolog w {$miejscownik} – jak szybko znaleźć wolny termin na leczenie zęba?"
            ][$s % 3],
            'a' => [
                "Założenie światłoutwardzalnego wypełnienia kompozytowego (plomby) w gabinetach na terenie {$dopelniacz} kosztuje średnio {$prices['plomba']}, a czas oczekiwania na planową wizytę wynosi zwykle od 1 do 5 dni. {$clinics_info}",
                "W prywatnych gabinetach stomatologicznych w {$miejscownik} koszt nowej plomby mieści się zazwyczaj w przedziale {$prices['plomba']}. {$clinics_info}",
                "Leczenie zachowawcze zęba w {$miejscownik} to wydatek rzędu {$prices['plomba']} w zależności od wielkości ubytku. Aby nie dzwonić po kilkunastu klinikach, możesz opisać objawy w Asystencie AI DentPilot. {$clinics_info}"
            ][($s + 1) % 3],
        ],
        [
            'q' => [
                "Jaki gabinet stomatologiczny w {$miejscownik} wybrać do leczenia kanałowego pod mikroskopem?",
                "Gdzie w {$miejscownik} zrobić leczenie kanałowe (endodoncję) i ile kosztuje zabieg?",
                "Dobry endodonta {$mianownik} – na co zwrócić uwagę przy leczeniu kanałowym?"
            ][($s + 1) % 3],
            'a' => [
                "Wybierając endodontę w {$miejscownik}, upewnij się, że gabinet dysponuje mikroskopem zabiegowym oraz pracownią RTG/CBCT 3D. Pełne leczenie kanałowe (1–4 kanały) w województwie {$region} kosztuje średnio {$prices['kanal']}.",
                "Leczenie kanałowe pod mikroskopem w {$miejscownik} to wydatek od {$prices['kanal']} (w zależności od liczby kanałów w zębie). Powiększenie mikroskopowe zwiększa skuteczność ratowania zęba powyżej 95%.",
                "W klinikach stomatologicznych na terenie {$dopelniacz} koszt endodoncji mikroskopowej wynosi zazwyczaj {$prices['kanal']}. Do ceny leczenia kanałów należy doliczyć ostateczną odbudowę korony zęba."
            ][($s + 2) % 3],
        ],
        [
            'q' => [
                "Ile kosztuje implant zęba z koroną w {$miejscownik}?",
                "Implanty zębowe {$mianownik} – jaka jest pełna cena zabiegu i gdzie szukać specjalisty?",
                "Gdzie w {$miejscownik} wstawić implant zęba i ile wynosi łączny koszt leczenia?"
            ][($s + 2) % 3],
            'a' => [
                "Kompletny implant zębowy (część chirurgiczna + łącznik i korona pełnoceramiczna lub cyrkonowa) w klinikach w {$miejscownik} kosztuje średnio {$prices['implant']}. Przed zabiegiem wymagana jest tomografia CBCT (200–350 zł).",
                "Pełna odbudowa brakującego zęba na implancie w {$miejscownik} to wydatek rzędu {$prices['implant']} rozłożony na dwa etapy (wszczepienie implantu oraz zamocowanie korony po wygojeniu).",
                "Ceny implantów zębowych wraz z koroną protetyczną na terenie {$dopelniacz} mieszczą się najczęściej w widełkach {$prices['implant']}. Implant chroni przed zanikiem kości i nie wymaga szlifowania sąsiednich zębów."
            ][$s % 3],
        ],
        [
            'q' => [
                "Dobry ortodonta {$mianownik} – ile kosztuje aparat ortodontyczny dla dziecka lub dorosłego?",
                "Gdzie w {$miejscownik} założyć aparat na zęby dla dziecka i jak przygotować się do wizyty?",
                "Ortodoncja w {$miejscownik} – jaki jest koszt leczenia wad zgryzu i nakładek?"
            ][$s % 3],
            'a' => [
                "Konsultacja ortodontyczna ze skanem 3D i planem leczenia w {$miejscownik} kosztuje ok. 250–450 zł, natomiast pełne leczenie aparatem stałym lub przezroczystymi nakładkami to koszt {$prices['aparat']}. Pierwszą wizytę kontrolną u dziecka warto odbyć już około 6.–7. roku życia.",
                "Leczenie ortodontyczne w gabinetach w {$miejscownik} kosztuje średnio {$prices['aparat']} za pełny okres terapii (zwykle 12–24 miesiące). Nowoczesne gabinety oferują zarówno aparaty stałe, jak i niewidoczne nakładki.",
                "W klinikach ortodontycznych na terenie {$dopelniacz} koszt aparatu stałego lub nakładek wynosi zazwyczaj {$prices['aparat']}. Przed założeniem aparatu wszystkie zęby muszą być wyleczone i oczyszczone z kamienia."
            ][($s + 1) % 3],
        ],
        [
            'q' => [
                "Gdzie w {$miejscownik} pilnie usunąć ósemkę (ząb mądrości) lub zgłosić się z silnym bólem?",
                "Chirurgiczne usunięcie ósemki {$mianownik} – ile kosztuje i gdzie przyjmują pilnie?",
                "Nagły ból zęba w {$miejscownik} – gdzie szybko umówić wizytę bólową lub chirurgiczną?"
            ][($s + 1) % 3],
            'a' => [
                "Chirurgiczne usunięcie zatrzymanej ósemki w {$miejscownik} kosztuje średnio {$prices['osemka']} (plus zdjęcie pantomograficzne lub tomografia CBCT). W przypadku ostrego bólu nocnego lub obrzęku wiele placówek przyjmuje pacjentów w ciągu 24 godzin.",
                "Ekstrakcja chirurgiczna zęba mądrości w gabinetach na terenie {$dopelniacz} to wydatek rzędu {$prices['osemka']}. Zabieg wykonuje się w skutecznym znieczuleniu miejscowym.",
                "Jeśli ząb mądrości powoduje stan zapalny dziąsła lub ból przy otwieraniu ust, konsultacja u chirurga stomatologicznego w {$miejscownik} oraz usunięcie ósemki kosztuje zazwyczaj {$prices['osemka']}."
            ][($s + 2) % 3],
        ],
        [
            'q' => [
                "Ile kosztuje bonding zębów lub wybielanie uśmiechu w {$miejscownik}?",
                "Stomatologia estetyczna {$mianownik} – jakie są ceny bondingu i wybielania w gabinecie?",
                "Gdzie w {$miejscownik} zrobić odbudowę estetyczną zębów (bonding) bez szlifowania?"
            ][($s + 2) % 3],
            'a' => [
                "Bonding kompozytowy jednego zęba w {$miejscownik} kosztuje średnio {$prices['bonding']} i pozwala poprawić kształt lub kolor zęba na jednej wizycie bez szlifowania szkliwa. Profesjonalne wybielanie gabinetowe to wydatek rzędu 900 – 1 500 zł.",
                "W gabinetach stomatologii estetycznej na terenie {$dopelniacz} cena bondingu wynosi zazwyczaj {$prices['bonding']} za ząb, natomiast wybielanie nakładkowe lub lampą kosztuje od 850 zł do 1 500 zł.",
                "Odbudowa estetyczna kompozytem w {$miejscownik} to koszt {$prices['bonding']} za pojedynczy ząb (efekt utrzymuje się 3–5 lat). Przed wybielaniem lub bondingiem wymagana jest higienizacja."
            ][$s % 3],
        ],
        [
            'q' => [
                "Ile kosztuje korona porcelanowa lub cyrkonowa na ząb w {$miejscownik}?",
                "Protetyka {$mianownik} – jaka jest cena korony pełnoceramicznej lub cyrkonowej?",
                "Gdzie w {$miejscownik} odbudować złamany ząb koroną protetyczną i ile to kosztuje?"
            ][$s % 3],
            'a' => [
                "Korona pełnoceramiczna lub cyrkonowa na ząb w gabinetach w {$miejscownik} kosztuje średnio {$prices['korona']}. Wykonanie korony wymaga zazwyczaj 2 wizyt (oszlifowanie, skan 3D i zacementowanie) w odstępie 7–14 dni.",
                "Na terenie {$dopelniacz} koszt nowoczesnej korony cyrkonowej lub E-max wynosi zazwyczaj {$prices['korona']}. Korona chroni osłabiony ząb (np. po leczeniu kanałowym) przed pęknięciem.",
                "Odbudowa zniszczonego zęba koroną protetyczną w {$miejscownik} to wydatek rzędu {$prices['korona']}. W wielu klinikach skan wewnątrzustny 3D zastępuje tradycyjne wyciski."
            ][($s + 1) % 3],
        ],
        [
            'q' => [
                "Ile kosztuje pełna higienizacja zębów (skaling i piaskowanie) w {$miejscownik}?",
                "Skaling i piaskowanie zębów {$mianownik} – jaka jest cena pakietu higienizacji?",
                "Gdzie w {$miejscownik} usunąć kamień nazębny i osady?"
            ][($s + 1) % 3],
            'a' => [
                "Kompleksowy pakiet higienizacji (usunięcie kamienia ultradźwiękami, piaskowanie osadów, polerowanie oraz fluoryzacja) w gabinetach w {$miejscownik} kosztuje zazwyczaj {$prices['higiena']} i trwa około 45–60 minut.",
                "Pełna higienizacja jamy ustnej na terenie {$dopelniacz} to koszt rzędu {$prices['higiena']}. Zabieg warto wykonywać profilaktycznie co 6 miesięcy, aby zapobiegać próchnicy i krwawieniu dziąseł.",
                "W klinikach stomatologicznych w {$miejscownik} pakiet skaling + piaskowanie + fluoryzacja kosztuje średnio {$prices['higiena']}. Regularna higienizacja jest często warunkiem utrzymania gwarancji na plomby i korony."
            ][($s + 2) % 3],
        ],
        [
            'q' => [
                "Gdzie w {$miejscownik} szukać pomocy, gdy ząb zacznie boleć w weekend lub w święto?",
                "Pogotowie stomatologiczne {$mianownik} – jak działa dyżur bólowy w weekend?",
                "Silny ból zęba w sobotę lub niedzielę w {$miejscownik} – gdzie się zgłosić?"
            ][($s + 2) % 3],
            'a' => [
                "W soboty, niedziele oraz dni świąteczne mieszkańcy {$dopelniacz} mogą skorzystać z dyżurujących prywatnych gabinetów bólowych lub placówek pełniących stomatologiczną pomoc doraźną NFZ (zazwyczaj w godz. 19:00–7:00 w dni powszednie oraz całodobowo w weekendy).",
                "Przy nagłym, silnym bólu zęba w weekend w {$miejscownik} najlepiej zgłosić się na dyżur stomatologiczny lub przesłać zgłoszenie przez Asystenta AI DentPilot, który kieruje pilne przypadki do dyżurujących klinik.",
                "Jeśli w {$miejscownik} pojawi się ostry ból zęba poza godzinami pracy zwykłych gabinetów, doraźnej pomocy udziela stomatologiczna pomoc doraźna (NFZ lub prywatne pogotowie dentystyczne)."
            ][$s % 3],
        ],
        [
            'q' => [
                "Czy do dentysty lub chirurga szczękowego w {$miejscownik} potrzebne jest skierowanie i czy można płacić na raty?",
                "Leczenie zębów na raty w {$miejscownik} – jak wyglądają płatności i skierowania w gabinetach?",
                "Czy w gabinetach stomatologicznych w {$miejscownik} można rozłożyć koszt leczenia na raty?"
            ][$s % 3],
            'a' => [
                "Do żadnego prywatnego gabinetu stomatologicznego, endodonty, ortodonty ani chirurga na terenie {$dopelniacz} nie potrzebujesz skierowania (wyjątkiem jest badanie RTG/CBCT, na które lekarz wystawia skierowanie na miejscu). Większość klinik umożliwia płatność w transzach lub na raty przy leczeniu powyżej 1 000 – 1 500 zł.",
                "Prywatne placówki stomatologiczne w {$miejscownik} przyjmują pacjentów bez skierowania, akceptują płatności kartą i BLIK-iem, a przy większych planach leczenia (implanty, korony, ortodoncja) oferują wygodne systemy ratalne.",
                "Na terenie {$dopelniacz} wizyty u specjalistów stomatologii nie wymagają skierowania. Wiele gabinetów w {$miejscownik} pozwala rozłożyć koszt kompleksowego leczenia na raty lub opłacać je etapami po każdej wizycie."
            ][($s + 1) % 3],
        ],
    ];

    $schema_entities = [];
    foreach ($blocks as $item) {
        $schema_entities[] = [
            '@type' => 'Question',
            'name'  => $item['q'],
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text'  => $item['a'],
            ],
        ];
    }
    $schema_json = wp_json_encode([
        '@context'   => 'https://schema.org',
        '@type'      => 'FAQPage',
        'mainEntity' => $schema_entities,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    ob_start();
    ?>
    <script type="application/ld+json"><?php echo $schema_json; ?></script>
    <div class="dp-local-faq-wrap" style="margin-top: 36px;">
        <h2 style="font-size: 26px; font-weight: 700; color: #0f2a44; margin-bottom: 8px;">FAQ – Dentysta i leczenie stomatologiczne w <?php echo esc_html($miejscownik); ?></h2>
        <p style="font-size: 15px; color: #5a7184; margin-bottom: 20px;">Najczęstsze pytania pacjentów z <?php echo esc_html($dopelniacz); ?> o ceny zabiegów, dostępność terminów oraz wybór odpowiedniego specjalisty.</p>
        <div class="e-n-accordion">
            <?php foreach ($blocks as $idx => $item): ?>
                <details class="e-n-accordion-item" <?php echo $idx === 0 ? 'open' : ''; ?>>
                    <summary class="e-n-accordion-item-title" style="list-style:none; display:flex; justify-content:space-between; align-items:center;">
                        <span><?php echo esc_html($item['q']); ?></span>
                        <span style="color:#0b6efd; font-size:18px; margin-left:12px;">+</span>
                    </summary>
                    <div class="e-con" style="border-top: 1px solid #e3ebf2;">
                        <p style="margin:0;"><?php echo esc_html($item['a']); ?></p>
                    </div>
                </details>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
    return ob_get_clean();
});
