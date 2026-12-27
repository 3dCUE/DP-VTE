<?php
add_shortcode('dentpilot_wojewodztwa', function() {
    $wojewodztwa = [
        'Dolnośląskie', 'Kujawsko-Pomorskie', 'Lubelskie', 'Lubuskie',
        'Łódzkie', 'Małopolskie', 'Opolskie', 'Podkarpackie',
        'Podlaskie', 'Pomorskie', 'Śląskie', 'Świętokrzyskie',
        'Warmińsko-Mazurskie', 'Wielkopolskie', 'Zachodniopomorskie'
    ];

    $html = '<style>
        .dp-woj-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin: 20px 0 10px 0;
        }
        .dp-woj-btn {
            display: inline-block;
            padding: 10px 18px;
            background-color: #ffffff;
            color: #0f2a44;
            border: 1px solid #cbd8e3;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s ease;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.03);
        }
        .dp-woj-btn:hover {
            background-color: #0b6efd;
            color: #ffffff;
            border-color: #0b6efd;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(11, 110, 253, 0.2);
        }
    </style>';

    $html .= '<div class="dp-woj-grid">';
    foreach ($wojewodztwa as $woj) {
        $slug = sanitize_title($woj);
        $url = home_url('/gabinety/' . $slug . '/');
        $html .= '<a href="' . esc_url($url) . '" class="dp-woj-btn">' . esc_html($woj) . '</a>';
    }
    $html .= '</div>';

    return $html;
});
