<?php
/**
 * DP-CORE-SPECS: Wspólny słownik specjalizacji i usług dla DentPilot.pl
 * Status docelowy: ACTIVE
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'dp_get_specs_catalog' ) ) {
	function dp_get_specs_catalog() {
		return array(
			'stomatologia_ogolna'     => 'Stomatologia ogólna',
			'ortodoncja'              => 'Ortodoncja',
			'ortodoncja_nakladkowa'   => 'Ortodoncja nakładkowa (alignery)',
			'chirurgia'               => 'Chirurgia stomatologiczna',
			'implantologia'           => 'Implantologia',
			'protetyka'               => 'Protetyka',
			'endodoncja'              => 'Endodoncja (kanałowe)',
			'endodoncja_mikroskopowa' => 'Endodoncja mikroskopowa',
			'periodontologia'         => 'Periodontologia',
			'stomatologia_dziecieca'  => 'Stomatologia dziecięca',
			'higienizacja'            => 'Higienizacja i profilaktyka',
			'wybielanie'              => 'Wybielanie zębów',
			'estetyka_licowki'        => 'Stomatologia estetyczna / licówki',
			'diagnostyka_rtg_cbct'    => 'RTG / pantomogram / CBCT na miejscu',
			'sedacja_podtlenek'       => 'Sedacja / leczenie w znieczuleniu',
			'nagly_bol_dyzur'         => 'Nagły ból / wizyty awaryjne',
		);
	}
}
