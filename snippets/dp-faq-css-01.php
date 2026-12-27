<?php
add_action('wp_head', function() {
    ?>
    <style id="dentpilot-accordion-styles">
        /* Kontener główny akordeonu na pełną szerokość kontenera */
        .elementor-accordion,
        .e-n-accordion {
            max-width: 100% !important;
            width: 100% !important;
            margin: 24px 0 !important;
            display: flex !important;
            flex-direction: column !important;
            gap: 12px !important;
        }

        /* Pojedyncza karta pytania */
        .elementor-accordion .elementor-accordion-item,
        .e-n-accordion-item {
            background-color: #ffffff !important;
            border: 1px solid #dce7f0 !important;
            border-radius: 14px !important;
            margin-bottom: 0 !important;
            overflow: hidden !important;
            box-shadow: 0 3px 10px rgba(15, 42, 68, 0.03) !important;
            transition: all 0.25s ease !important;
        }

        .elementor-accordion .elementor-accordion-item:hover,
        .e-n-accordion-item:hover {
            border-color: #0b6efd !important;
            box-shadow: 0 6px 18px rgba(11, 110, 253, 0.08) !important;
        }

        /* Nagłówek pytania */
        .elementor-accordion .elementor-tab-title,
        .e-n-accordion-item-title {
            padding: 18px 22px !important;
            font-size: 17px !important;
            font-weight: 700 !important;
            color: #0f2a44 !important;
            background-color: #ffffff !important;
            cursor: pointer !important;
            transition: background-color 0.2s ease, color 0.2s ease !important;
        }

        /* Aktywne (rozwinięte) pytanie */
        .elementor-accordion .elementor-tab-title.elementor-active,
        .e-n-accordion-item[open] > .e-n-accordion-item-title {
            background-color: #f4f8fb !important;
            color: #0b6efd !important;
            border-bottom: 1px solid #e3ebf2 !important;
        }

        /* Treść odpowiedzi */
        .elementor-accordion .elementor-tab-content,
        .e-n-accordion-item > .e-con,
        .e-n-accordion-item > div[role="region"] {
            padding: 18px 22px 20px 22px !important;
            font-size: 15.5px !important;
            line-height: 1.65 !important;
            color: #3d5265 !important;
            background-color: #ffffff !important;
            border-top: none !important;
        }

        .elementor-accordion .elementor-tab-content p:last-child,
        .e-n-accordion-item p:last-child {
            margin-bottom: 0 !important;
        }

        @media (max-width: 768px) {
            .elementor-accordion .elementor-tab-title,
            .e-n-accordion-item-title {
                padding: 15px 16px !important;
                font-size: 15.5px !important;
            }
            .elementor-accordion .elementor-tab-content,
            .e-n-accordion-item > .e-con {
                padding: 15px 16px !important;
                font-size: 14.5px !important;
            }
        }
    </style>
    <?php
}, 9999);
