<?php
add_shortcode('dentpilot_wpisy', function($atts) {
    $atts = shortcode_atts([
        'kategoria' => '',
        'ilosc'     => 6,
    ], $atts);

    $args = [
        'post_type'      => 'post',
        'posts_per_page' => intval($atts['ilosc']),
        'post_status'    => 'publish',
    ];

    if (!empty($atts['kategoria'])) {
        $args['category_name'] = sanitize_text_field($atts['kategoria']);
    }

    $query = new WP_Query($args);

    if (!$query->have_posts()) {
        return '<p style="text-align:center; color:#5a7184;">Wkrótce pojawią się tutaj pierwsze poradniki.</p>';
    }

    $html = '<style>
        .dp-posts-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; margin: 20px 0; }
        .dp-post-card { background: #ffffff; border: 1px solid #e3ebf2; border-radius: 16px; overflow: hidden; display: flex; flex-direction: column; box-shadow: 0 4px 12px rgba(0,0,0,0.03); transition: transform 0.2s ease; }
        .dp-post-card:hover { transform: translateY(-4px); }
        .dp-post-thumb { width: 100%; height: 190px; object-fit: cover; background: #eef5ff; }
        .dp-post-body { padding: 20px; display: flex; flex-direction: column; flex-grow: 1; }
        .dp-post-cat { font-size: 12px; font-weight: 700; color: #0b6efd; text-transform: uppercase; margin-bottom: 8px; }
        .dp-post-title { font-size: 18px; font-weight: 700; color: #0f2a44; margin: 0 0 10px 0; line-height: 1.4; text-decoration: none; }
        .dp-post-excerpt { font-size: 14px; color: #5a7184; line-height: 1.5; margin-bottom: 16px; flex-grow: 1; }
        .dp-post-link { font-size: 14px; font-weight: 700; color: #0b6efd; text-decoration: none; }
        @media (max-width: 900px) { .dp-posts-grid { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 600px) { .dp-posts-grid { grid-template-columns: 1fr; } }
    </style><div class="dp-posts-grid">';

    while ($query->have_posts()) {
        $query->the_post();
        $cats = get_the_category();
        $cat_name = !empty($cats) ? $cats[0]->name : 'Poradnik';
        $thumb = has_post_thumbnail() ? get_the_post_thumbnail_url(get_the_ID(), 'medium_large') : '';

        $html .= '<div class="dp-post-card">';
        if ($thumb) {
            $html .= '<a href="' . get_permalink() . '"><img src="' . esc_url($thumb) . '" class="dp-post-thumb" alt="' . esc_attr(get_the_title()) . '"></a>';
        }
        $html .= '<div class="dp-post-body">';
        $html .= '<span class="dp-post-cat">' . esc_html($cat_name) . '</span>';
        $html .= '<a href="' . get_permalink() . '" class="dp-post-title">' . get_the_title() . '</a>';
        $html .= '<p class="dp-post-excerpt">' . wp_trim_words(get_the_excerpt(), 18, '...') . '</p>';
        $html .= '<a href="' . get_permalink() . '" class="dp-post-link">Czytaj dalej →</a>';
        $html .= '</div></div>';
    }
    wp_reset_postdata();
    $html .= '</div>';

    return $html;
});
