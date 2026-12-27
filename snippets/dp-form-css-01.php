<?php
add_action('wp_head', function() {
    ?>
    <style id="dentpilot-forminator-styles">
        /* 1. Kontener główny formularzy Forminator (Desktop + Mobile) */
        form.forminator-ui,
        .forminator-custom-form {
            max-width: 820px !important;
            margin: 40px auto !important;
            background-color: #f4f8fb !important;
            border: 1px solid #dce7f0 !important;
            border-radius: 20px !important;
            padding: 36px 32px !important;
            box-shadow: 0 12px 32px rgba(15, 42, 68, 0.06) !important;
        }

        /* 2. Poszczególne bloki/wiersze formularza */
        form.forminator-ui .forminator-row,
        .forminator-custom-form .forminator-row {
            background-color: #ffffff !important;
            border: 1px solid #e3ebf2 !important;
            border-radius: 14px !important;
            padding: 20px 22px !important;
            margin-bottom: 18px !important;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.02) !important;
        }

        /* 3. Większe, czytelniejsze etykiety */
        form.forminator-ui .forminator-label,
        .forminator-custom-form .forminator-label {
            font-size: 17px !important;
            font-weight: 700 !important;
            color: #0f2a44 !important;
            margin-bottom: 12px !important;
            display: block !important;
        }

        /* Nagłówki sekcji wewnątrz formularza */
        form.forminator-ui .forminator-title,
        .forminator-custom-form .forminator-title {
            font-size: 20px !important;
            font-weight: 700 !important;
            color: #0f2a44 !important;
            margin: 0 0 6px 0 !important;
        }

        /* Naprawa niewidocznej kropki w radio i ptaszka w checkboxach */
        form.forminator-ui .forminator-radio input[type="radio"],
        form.forminator-ui .forminator-checkbox input[type="checkbox"] {
            accent-color: #0b6efd !important;
        }

        form.forminator-ui .forminator-radio .forminator-radio-bullet,
        form.forminator-ui .forminator-checkbox .forminator-checkbox-box {
            border: 2px solid #8fa6bc !important;
            background-color: #ffffff !important;
        }

        form.forminator-ui .forminator-radio input[type="radio"]:checked + .forminator-radio-bullet,
        form.forminator-ui .forminator-checkbox input[type="checkbox"]:checked + .forminator-checkbox-box {
            border-color: #0b6efd !important;
            background-color: #0b6efd !important;
        }

        form.forminator-ui .forminator-radio input[type="radio"]:checked + .forminator-radio-bullet::before,
        form.forminator-ui .forminator-checkbox input[type="checkbox"]:checked + .forminator-checkbox-box::before {
            background-color: #ffffff !important;
            color: #ffffff !important;
            opacity: 1 !important;
        }

        /* Pola tekstowe, e-mail, telefon, waluta (PLN) i listy rozwijane */
        form.forminator-ui .forminator-select--field,
        form.forminator-ui .forminator-input,
        form.forminator-ui .forminator-currency--field {
            border-radius: 10px !important;
            border: 1px solid #cbd8e3 !important;
            padding: 12px 14px !important;
            font-size: 16px !important;
            background-color: #fafcfe !important;
        }

        /* Kompaktowy kontener dla pola "Liczba zębów" w kalkulatorze */
        #forminator-module-1617 .forminator-number--field {
            max-width: 110px !important;
            text-align: center !important;
            border-radius: 10px !important;
            border: 1px solid #cbd8e3 !important;
            padding: 12px 10px !important;
            font-size: 17px !important;
            font-weight: 600 !important;
            background-color: #fafcfe !important;
        }

        /* Wyrównanie kolumn z kwotami wyceny w kalkulatorze do środka */
        #forminator-module-1617 .forminator-row:has(.forminator-calculation) .forminator-col-6:first-child {
            text-align: right !important;
            padding-right: 12px !important;
        }

        #forminator-module-1617 .forminator-row:has(.forminator-calculation) .forminator-col-6:last-child {
            text-align: left !important;
            padding-left: 12px !important;
        }

        /* Kompaktowe kontenery pól wyniku w kalkulatorze */
        #forminator-module-1617 .forminator-calculation {
            max-width: 180px !important;
            width: auto !important;
            display: inline-block !important;
            text-align: center !important;
            font-size: 20px !important;
            font-weight: 600 !important;
            color: #0b6efd !important;
            background-color: #eef5ff !important;
            border: 1px solid #bfd7fe !important;
            border-radius: 10px !important;
            padding: 10px 18px !important;
        }

        /* Boks z tekstem informacyjnym (pole HTML) */
        form.forminator-ui .forminator-field-html {
            background-color: #eef6ff !important;
            border-left: 4px solid #0b6efd !important;
            border-radius: 10px !important;
            padding: 18px 20px !important;
            color: #1e3a5f !important;
            font-size: 15px !important;
            line-height: 1.6 !important;
        }

        form.forminator-ui .forminator-field-html p {
            margin-bottom: 8px !important;
        }

        form.forminator-ui .forminator-field-html p:last-child {
            margin-bottom: 0 !important;
        }

        /* Przycisk wysyłania formularza */
        form.forminator-ui .forminator-row-last {
            background: transparent !important;
            border: none !important;
            box-shadow: none !important;
            padding: 10px 0 0 0 !important;
            margin-bottom: 0 !important;
            text-align: center !important;
        }

        form.forminator-ui .forminator-button-submit {
            width: 100% !important;
            background-color: #0b6efd !important;
            color: #ffffff !important;
            font-size: 17px !important;
            font-weight: 700 !important;
            padding: 16px 28px !important;
            border-radius: 12px !important;
            border: none !important;
            cursor: pointer !important;
            transition: all 0.25s ease !important;
            box-shadow: 0 6px 18px rgba(11, 110, 253, 0.25) !important;
        }

        form.forminator-ui .forminator-button-submit:hover {
            background-color: #0856ca !important;
            transform: translateY(-2px) !important;
        }

        /* Dopasowanie na urządzeniach mobilnych */
        @media (max-width: 768px) {
            form.forminator-ui,
            .forminator-custom-form {
                padding: 20px 14px !important;
                margin: 20px 10px !important;
                border-radius: 16px !important;
                width: calc(100% - 20px) !important;
            }
            form.forminator-ui .forminator-row,
            .forminator-custom-form .forminator-row {
                padding: 16px !important;
            }
            #forminator-module-1617 .forminator-row:has(.forminator-calculation) .forminator-col-6:first-child,
            #forminator-module-1617 .forminator-row:has(.forminator-calculation) .forminator-col-6:last-child {
                text-align: center !important;
                padding-left: 0 !important;
                padding-right: 0 !important;
            }
        }
    </style>
    <?php
}, 999);
