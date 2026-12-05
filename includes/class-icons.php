<?php
declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

/**
 * Inline SVG icons used instead of emoji, which render differently on every
 * operating system and as two letters or empty boxes on some.
 *
 * Line icons are drawn on a 24 x 24 grid with a 2px round stroke in
 * currentColor, so they take the text color and size (1em) of where they sit.
 * The shapes follow Lucide (https://lucide.dev, ISC License).
 *
 * PHP: WPWAF_Icons::e_svg( 'check' ) prints an icon, WPWAF_Icons::svg( 'check' )
 * returns it (print it with wp_kses( $html, WPWAF_Icons::allowed_html() )).
 * JavaScript on the plugin screens (assets/js/icons.js): wpwafIcon( 'check' ),
 * wpwafIconText( 'check', 'Saved' ), wpwafSetText( el, 'alert', msg ).
 */
final class WPWAF_Icons {

	/** Inner markup of each icon, keyed by name. */
	private const ICONS = [
		'check'        => '<path d="M20 6 9 17l-5-5"/>',
		'circle-check' => '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>',
		'x'            => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
		'alert'        => '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
		'info'         => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>',
		'help'         => '<circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><path d="M12 17h.01"/>',
		'lock'         => '<rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
		'shield'       => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/>',
		'shield-check' => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>',
		'ban'          => '<circle cx="12" cy="12" r="10"/><path d="m4.9 4.9 14.2 14.2"/>',
		'trash'        => '<path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>',
		'clipboard'    => '<rect width="8" height="4" x="8" y="2" rx="1" ry="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M12 11h4"/><path d="M12 16h4"/><path d="M8 11h.01"/><path d="M8 16h.01"/>',
		'zap'          => '<path d="M4 14a1 1 0 0 1-.78-1.63l9.9-10.2a.5.5 0 0 1 .86.46l-1.92 6.02A1 1 0 0 0 13 10h7a1 1 0 0 1 .78 1.63l-9.9 10.2a.5.5 0 0 1-.86-.46l1.92-6.02A1 1 0 0 0 11 14z"/>',
		'search'       => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
		'cloud'        => '<path d="M17.5 19H9a7 7 0 1 1 6.71-9h1.79a4.5 4.5 0 1 1 0 9Z"/>',
		'cloud-off'    => '<path d="m2 2 20 20"/><path d="M5.782 5.782A7 7 0 0 0 9 19h8.5a4.5 4.5 0 0 0 1.307-.193"/><path d="M21.532 16.5A4.5 4.5 0 0 0 17.5 10h-1.79A7.008 7.008 0 0 0 10 5.07"/>',
		'inbox'        => '<polyline points="22 12 16 12 14 15 10 15 8 12 2 12"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/>',
		'mail'         => '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
		'hourglass'    => '<path d="M5 22h14"/><path d="M5 2h14"/><path d="M17 22v-4.172a2 2 0 0 0-.586-1.414L12 12l-4.414 4.414A2 2 0 0 0 7 17.828V22"/><path d="M7 2v4.172a2 2 0 0 0 .586 1.414L12 12l4.414-4.414A2 2 0 0 0 17 6.172V2"/>',
		'wrench'       => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>',
		'globe'        => '<circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/>',
		'bell'         => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
		'heart-pulse'  => '<path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/><path d="M3.22 12H9.5l.5-1 2 4.5 2-7 1.5 3.5h5.27"/>',
		'key'          => '<path d="m15.5 7.5 2.3 2.3a1 1 0 0 0 1.4 0l2.1-2.1a1 1 0 0 0 0-1.4L19 4"/><path d="m21 2-9.6 9.6"/><circle cx="7.5" cy="15.5" r="5.5"/>',
		'link'         => '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
		'users'        => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
		'user'         => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
		'satellite'    => '<path d="M4 10a7.31 7.31 0 0 0 10 10Z"/><path d="m9 15 3-3"/><path d="M17 13a6 6 0 0 0-6-6"/><path d="M21 13A10 10 0 0 0 11 3"/>',
		'puzzle'       => '<path d="M15.39 4.39a1 1 0 0 0 1.68-.474 2.5 2.5 0 1 1 3.014 3.015 1 1 0 0 0-.474 1.68l1.683 1.682a2.414 2.414 0 0 1 0 3.414L19.61 15.39a1 1 0 0 1-1.68-.474 2.5 2.5 0 1 0-3.014 3.015 1 1 0 0 1 .474 1.68l-1.683 1.682a2.414 2.414 0 0 1-3.414 0L8.61 19.61a1 1 0 0 0-1.68.474 2.5 2.5 0 1 1-3.014-3.015 1 1 0 0 0 .474-1.68l-1.683-1.682a2.414 2.414 0 0 1 0-3.414L4.39 8.61a1 1 0 0 1 1.68.474 2.5 2.5 0 1 0 3.014-3.015 1 1 0 0 1-.474-1.68l1.683-1.682a2.414 2.414 0 0 1 3.414 0z"/>',
		'download'     => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/>',
		'palette'      => '<circle cx="13.5" cy="6.5" r=".5" fill="currentColor"/><circle cx="17.5" cy="10.5" r=".5" fill="currentColor"/><circle cx="8.5" cy="7.5" r=".5" fill="currentColor"/><circle cx="6.5" cy="12.5" r=".5" fill="currentColor"/><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2z"/>',
		'receipt'      => '<path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"/><path d="M12 17.5v-11"/>',
		'settings'     => '<path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/>',
		'database'     => '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5V19A9 3 0 0 0 21 19V5"/><path d="M3 12A9 3 0 0 0 21 12"/>',
		'timer'        => '<path d="M10 2h4"/><path d="m12 14 3-3"/><circle cx="12" cy="14" r="8"/>',
		'rocket'       => '<path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09z"/><path d="m12 15-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2z"/><path d="M9 12H4s.55-3.03 2-4c1.62-1.08 5 0 5 0"/><path d="M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5"/>',
		'eye'          => '<path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/>',
		'eye-off'      => '<path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/><path d="m2 2 20 20"/>',
		'chart'        => '<path d="M3 3v16a2 2 0 0 0 2 2h16"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/>',
		'pencil'       => '<path d="M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497z"/><path d="m15 5 4 4"/>',
		'file-text'    => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/>',
		'undo'         => '<path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 5.5 5.5a5.5 5.5 0 0 1-5.5 5.5H11"/>',
		'refresh'      => '<path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M8 16H3v5"/>',
	];

	/**
	 * Region maps for the Rule 4 Quick Pick buttons: coarse coastlines framed
	 * tightly around each region (equirectangular), and the area whose land is
	 * the region. Drawn for this plugin from public coastline coordinates.
	 */
	private const REGION_MAPS = [
		'north-america' => [ 'w' => 331, 'h' => 243,
			'land' => 'M1 38l6 -14 11 -5 15 -4 20 3 25 4 17 1 20 -4 23 3 14 4 20 1 20 2 14 -3 6 -12 11 10 17 -2 6 11 -13 1 -4 9 -7 3 -10 10 -1 9 5 6 13 3 16 5 0 9 7 6 3 -13 5 -11 -1 -12 -1 -7 11 0 8 4 5 9 7 2 7 -7 7 11 4 8 10 7 4 6 -4 3 -8 5 -17 0 -8 4 -4 8 2 -2 8 -6 6 2 -2 3 2 4 3 3 6 2 4 -2 0 1 -3 3 -7 2 -7 4 0 -4 4 -2 -7 2 -9 4 -2 4 2 4 -4 1 -7 3 -1 6 -3 3 -2 6 2 7 -7 5 -4 3 -5 5 -1 6 2 8 2 8 -1 5 -2 0 -2 -4 -3 -7 -1 -5 -3 -3 -5 -2 -6 0 -4 1 1 4 -4 0 -9 -2 -4 2 -6 6 -1 7 -1 15 5 12 5 4 7 -2 3 -4 1 -6 10 -1 -1 12 -2 8 -2 3 8 -1 7 4 0 3 -24 0 -1 -1 -5 -6 -3 -1 -8 -1 -6 -1 -6 -5 -9 -8 -1 -3 1 -3 -3 -7 -5 -9 -4 -6 -4 -4 -6 -9 -5 -6 1 5 4 6 4 11 4 8 1 5 -5 -6 -2 -5 -5 -7 -1 -5 -4 -6 -4 -9 -3 -6 -7 -3 -3 -8 -2 -4 -4 -7 -1 -10 1 -17 -2 -9 -3 -2 -7 -7 1 -7 -6 -7 -3 -4 -6 -6 -6 -4 -7 -4 -7 -4 -11 -1 -7 -3 -5 3 -10 3 -1 -6 -6 6 0 6 -7 5 -8 5 -8 1 -7 2 10 -6 9 -6 3 -5 -15 0 -5 -5 -4 -6 2 -6 10 -6 -5 0 -10 -2zM331 0l0 40 -4 -6 -1 -12 -3 -6 -3 -10 -4 -6zM295 52l-19 -3 -7 -7 -11 0 12 -11 -21 -9 -23 -4 12 -8 14 -5 17 6 17 7 6 12 8 6 3 6zM124 12l14 -9 34 -1 23 4 6 13 -17 5 -20 1 -20 -3 -17 -4zM311 109l9 4 9 0 1 -4 -3 -7 -5 -9 -7 5zM238 212l2 -3 6 -2 6 1 7 4 5 3 5 4 -9 1 -2 -3 -8 -4 -4 -2zM268 226l4 -6 8 1 5 4 -5 2 -4 2 -8 -2zM288 226l5 0 0 2 -5 0zM256 226l7 1 -2 2 -4 -2z',
			'area' => 'M-14 263l0 -283 295 0 -1 8 23 24 12 24 22 32 8 39 0 43 -36 55 -54 -6 -6 5 -9 1 -7 7 -4 17 -8 0 -4 13 -6 21z' ],
		'latin-america' => [ 'w' => 326, 'h' => 356,
			'land' => 'M0 0l149 0 -6 4 -2 6 4 8 1 8 -1 5 -2 1 -3 -4 -4 -8 -1 -4 -5 -4 -7 -2 -7 0 -6 1 1 5 -5 -1 -13 -2 -5 2 -9 7 0 6 -1 15 6 12 6 4 10 -1 5 -5 1 -5 13 -2 -2 12 -2 8 -2 3 10 -1 11 4 -1 12 -1 4 3 4 6 4 8 -2 8 4 -2 5 -6 -7 -2 6 -11 -2 -11 -8 0 -4 -8 -9 -9 -1 -6 -2 -3 -2 -7 -6 -5 -1 -11 -1 -7 -1 -8 -5 -13 -8 -1 -2 1 -4 -5 -7 -6 -9 -6 -6 -6 -4 -7 -9 -7 -6 1 5 6 6 6 11 4 8 2 5 -7 -6 -2 -4 -8 -8 -1 -4 -5 -7 -6 -9 -1 -2zM127 44l3 -3 9 -2 8 1 10 4 7 3 6 4 -11 1 -3 -3 -11 -3 -6 -3zM169 58l6 -6 11 1 7 5 -7 1 -5 3 -12 -3zM197 58l6 0 0 2 -6 0zM153 58l9 2 -3 1 -5 -2zM157 98l7 -8 6 -3 7 -4 3 5 6 -2 1 -2 7 6 4 0 12 0 8 -1 3 5 4 4 7 7 12 3 11 4 6 4 3 9 0 7 6 6 17 4 11 2 12 3 12 7 2 6 -1 8 -8 8 -5 8 -2 12 -3 14 -3 3 -6 11 -5 0 -12 4 -9 8 0 10 -7 8 -7 6 -5 7 -6 5 -5 0 -5 5 0 7 -18 3 -1 7 -10 1 2 7 -2 10 -10 6 7 5 -8 6 -5 7 2 5 0 1 13 9 -8 3 0 2 -11 -4 -8 -4 -10 -5 -3 -11 0 -12 3 -8 3 -13 1 -9 2 -9 5 -17 1 -12 4 -12 1 -14 0 -14 0 -6 -4 -4 -15 -8 -4 -7 -4 -7 -7 -14 -9 -14 0 -3 5 -5 -4 -3 3 -9 5 -6 6 -10 0 -10 -2 -3zM220 337l14 1 -2 3 -11 -1z',
			'area' => 'M-10 0l12 2 8 0 15 5 11 0 7 -2 10 9 6 -1 8 7 5 6 7 2 29 4 23 5 12 -1 8 -5 74 6 20 35 98 60 0 240 -353 0z' ],
		'europe' => [ 'w' => 207, 'h' => 150,
			'land' => 'M0 0l7 0 0 6 -7 6zM46 144l-1 -3 -3 -2 -3 1 0 -6 -2 -1 2 -7 0 -6 -1 -4 3 -3 7 1 3 0 5 0 1 -5 0 -6 -2 -4 -6 -2 -1 -3 5 -1 3 0 0 -4 4 1 4 -6 2 0 2 -2 2 -2 1 -4 3 -2 3 0 3 0 1 -4 -2 -4 0 -5 6 -4 -1 5 2 2 4 1 -1 5 -3 2 4 -2 4 2 4 -1 6 -2 0 1 3 0 3 -2 0 -3 0 -5 1 -2 3 0 3 2 1 -6 -2 -2 3 -2 8 0 5 -2 -5 -2 -7 1 -7 1 -2 -4 0 -6 2 -4 8 -6 -3 -3 -6 1 -1 3 -6 5 -3 4 -1 6 4 3 -2 4 -3 5 -1 6 -4 2 -4 2 -1 -2 -2 -7 -1 -5 -2 -1 -2 1 -4 4 -6 -4 -1 -6 0 -6 7 -5 6 -5 5 -6 5 -6 3 -4 7 -4 10 -4 7 -2 6 0 6 3 5 4 7 1 12 5 0 5 -6 2 -10 -2 -4 -2 5 10 5 2 9 -2 7 -7 1 -9 12 3 10 -3 4 0 10 0 4 -6 2 1 0 141 -62 0 0 -4 1 -3 0 -1 -2 0 -3 1 -5 0 -3 -2 -4 1 -4 -2 -1 -6 -1 -4 0 -3 0 -1 -1 -1 -4 -1 -2 3 -1 -1 -1 2 1 3 0 4 2 2 -2 1 0 4 -2 0 -1 -1 -1 -4 1 -2 -2 -1 -2 -4 -2 -4 0 -5 -1 -2 -3 -3 -3 -2 -3 -3 -2 -4 -1 -1 -4 0 0 5 3 3 3 5 3 1 2 4 4 4 -3 -2 -1 3 1 3 -2 2 -2 2 2 -3 -2 -3 0 -2 -3 -3 -2 -2 -3 -2 -2 -3 -2 -2 -2 -4 -2 -2 -3 3 -1 0 -4 2 -3 -1 -3 2 0 4 -2 2 -3 2 -2 4 -1 2 1 3 -1 2 -1 3 -3 3 -6 0 -2 3zM127 122l2 1 5 1 5 -4 5 0 3 3 4 1 5 0 3 -2 1 -4 -4 -4 -5 -4 -4 -3 -3 1 -4 2 -2 -4 2 -2 -7 -2 -2 5 -3 5 -1 3zM174 105l3 -3 6 -2 4 0 0 7 -4 3 -1 6 4 4 1 8 2 6 0 4 0 2 -7 1 -5 -3 0 -4 1 -7 -2 -6 -3 -5 0 -6zM89 137l3 -2 5 0 -1 6 -2 -1 -4 -2zM80 132l-1 -8 3 -1 1 3 0 5 -2 1zM80 122l0 -4 2 -2 1 4 -1 2zM116 147l2 -1 5 1 0 1 -4 0 -3 0zM137 149l0 -1 2 -2 4 -1 -2 3 -2 2zM2 26l5 -4 10 1 7 0 4 4 -4 4 -7 3 -7 -1 -4 -1zM46 88l5 -1 12 -4 1 -5 -3 -2 -1 -5 -4 -5 -1 -6 1 -2 -3 -4 -5 0 -2 6 1 5 1 4 4 0 1 5 -4 0 0 6 -2 1 5 1 -2 1zM45 79l0 -5 1 -3 -1 -4 -4 0 -5 4 0 4 -1 5 2 2 4 -1zM46 145l1 -1 2 3 4 0 4 0 1 -2 5 -3 4 -1 5 0 6 -1 6 -1 0 2 2 -1 -1 5 1 4 -1 1 -41 0 1 -3z',
			'area' => 'M-12 -20l0 172 57 -8 10 -1 17 -5 7 -3 8 3 6 5 15 7 15 -1 0 -19 -1 -4 1 -5 4 -1 19 -4 10 -2 8 3 6 1 6 3 3 -9 -2 -8 2 -20 27 -2 -2 -102z' ],
		'asia' => [ 'w' => 447, 'h' => 268,
			'land' => 'M0 0l417 0 -3 3 15 7 1 -2 -3 18 -9 7 -11 12 -12 3 -5 3 -3 3 -7 6 6 10 -1 10 -10 2 0 -8 0 -4 -5 -2 -3 -8 -8 -2 -4 -2 -6 4 -7 4 2 3 4 4 5 -2 7 1 -8 6 -4 6 6 10 3 3 1 2 -1 4 -4 7 -4 8 -5 6 -6 5 -9 4 -12 3 -3 5 -2 -5 -5 0 -6 3 -3 7 3 6 6 6 3 9 1 6 -2 4 -7 3 -6 8 -2 -8 -5 0 -3 -7 -6 -2 -2 -3 -2 2 -3 11 4 7 1 6 7 3 4 7 3 12 -3 1 -8 -6 -4 -11 -7 -9 1 -9 0 -12 -4 -14 -8 3 -4 -1 1 -9 -6 -6 -2 -4 -2 -6 -5 1 -6 1 -3 1 -5 4 -5 3 -5 6 -7 7 -7 4 0 10 -2 8 -2 3 -4 5 -2 4 -5 -8 -2 -5 -4 -7 -3 -10 -4 -14 -1 -9 1 -4 -7 6 -7 -6 -2 -5 -6 -5 -11 -2 -9 0 -11 -1 -5 -1 -3 -5 -7 2 -9 -5 -7 -6 -5 -5 -1 2 -2 2 -1 2 3 4 4 4 2 3 1 3 1 3 2 -5 1 3 0 3 4 1 7 -1 3 -3 2 -3 2 -2 0 4 0 2 1 3 7 3 5 4 -4 8 -4 6 -4 4 -6 4 -11 5 -11 5 -12 4 -3 3 -6 0 -3 -11 0 -5 -6 -9 -6 -10 -4 -9 -5 -7 -6 -9 -2 -1 0 -6 -2 7 -3 -3 -4 -6 -1 -5 7 0 3 -5 1 -2 1 -4 1 -6 1 -3 1 -1 -5 0 -3 1 -8 0 -5 -2 -6 1 -6 -2 -1 -6 -3 -4 1 -3 -1 -1 -1 -1 -1 0zM8 54l4 1 7 1 8 -4 8 0 5 3 5 1 8 0 6 -2 0 -4 -6 -4 -8 -4 -5 -3 -6 1 -5 2 -4 -4 4 -2 -11 -2 -3 5 -4 5 -3 3zM82 37l4 -3 10 -2 5 0 0 7 -6 3 -1 6 6 4 1 8 4 6 0 4 0 2 -11 1 -8 -3 0 -4 2 -7 -3 -6 -4 -5 0 -6zM0 79l2 0 0 1 -2 0zM24 81l0 -1 3 -2 6 -1 -2 3 -4 2zM201 196l0 -10 2 -5 4 5 2 6 -5 4zM386 87l3 8 4 -1 2 -6 4 -2 5 1 5 -1 5 -4 7 0 4 -2 3 -3 -1 -5 2 -5 4 -5 -3 -8 -5 3 0 5 -2 6 -3 2 -5 2 -2 -1 -5 7 -7 0 -8 4 -2 2zM425 54l5 -1 7 -1 9 -5 -1 -4 -13 -5 -1 9 -5 2zM433 36l5 -14 -1 -19 -2 0 -2 13 -1 18zM351 128l3 4 4 -10 -2 -3 -4 5zM308 143l7 -3 2 2 -5 5zM351 146l8 0 -1 9 8 13 -5 -2 -4 -1 -4 -3 -2 -6zM358 178l8 -7 6 4 -5 5 -5 2zM358 192l6 -6 7 -5 4 10 -4 7 -5 -4 -8 -2zM310 213l2 11 2 8 16 3 8 -3 5 -15 4 -1 -2 -16 3 -2 -8 -6 -6 8 -8 3 -9 11zM259 198l8 1 11 12 12 13 9 8 -1 11 -5 1 -11 -10 -5 -11 -6 -10zM296 247l6 -3 6 2 9 0 7 2 7 4 -1 3 -13 -2 -11 -2 -9 -3zM348 242l4 0 0 -10 6 7 4 -3 -6 -10 7 -2 6 -10 -16 2 -4 4 -3 11zM366 260l5 -4 7 -2 -2 2 -9 5zM392 226l5 -4 7 2 4 9 9 -7 12 4 15 8 3 5 0 12 -3 -4 -6 5 -5 1 -10 -5 -5 2 -1 -12 -11 -4 -6 -2 -5 -4zM394 268l4 -2 8 2 26 0 2 -5 3 5zM0 268l0 -174 5 0 10 1 4 -1 5 1 1 5 0 3 5 8 6 13 5 8 2 10 5 6 3 10 8 8 6 4 -1 4 6 4 2 0 11 -3 12 -2 -1 5 -1 6 -4 6 -6 10 -6 9 -4 3 -11 10 -5 6 -5 8 -2 11 1 5 3 10 1 6z',
			'area' => 'M2 53l-1 5 1 4 0 19 21 -3 4 6 4 11 3 7 11 30 20 38 33 10 29 88 302 0 0 -44 33 -44 0 -140 -15 2 -15 -4 -37 13 -5 -1 2 -9 7 -15 7 0 -27 -19 -25 0 -14 15 -34 -2 -37 -7 -37 10 -30 -7 -15 -12 -26 -5 -28 5 -2 10 -22 4 -17 -4 4 18 -11 21 -10 -3 -9 -1 -13 -3 -15 2 -30 4z' ],
		'oceania' => [ 'w' => 240, 'h' => 179,
			'land' => 'M0 0l0 5 5 1 8 -3 1 -3zM0 20l6 3 -1 3 -5 -1zM23 13l3 0 1 -10 6 7 3 -3 -3 -7 -12 0 0 2zM40 31l5 -4 7 -3 -2 3 -9 5zM67 0l12 0 2 4 6 -4 11 0 4 1 14 8 4 6 6 1 0 7 4 4 7 6 -6 -1 -7 -1 -8 -9 -5 5 -6 1 -9 -5 -5 1 -1 -11 -10 -4 -6 -2 -5 -5zM2 78l4 0 7 -5 7 -1 9 -3 4 -6 5 -7 4 -4 5 -5 7 1 4 2 3 -4 4 -6 6 -3 11 3 5 0 -3 4 -2 6 7 5 7 5 5 0 3 -8 0 -11 3 -7 4 7 1 8 6 3 2 8 1 7 9 5 7 9 8 11 3 12 -3 11 -6 11 -4 8 -1 7 -8 1 -5 5 -5 -3 -5 2 -10 -3 -4 -3 -5 -6 1 -4 -4 3 -7 -3 -1 -7 -4 -2 -8 -4 -11 1 -11 2 -8 6 -9 0 -12 5 -9 -3 -1 0 2 -9 -1 -8 -3 -5 -4 -9 -1 -8zM115 154l13 0 0 6 -3 5 -5 0 -3 -5zM217 128l7 6 4 6 10 2 -2 6 -4 1 -2 7 -5 0 -1 -6 -3 -2 3 -9 -6 -6zM217 153l6 5 -2 3 -4 5 -5 2 -3 6 -5 3 -10 -2 2 -3 5 -5 9 -5 3 -4 2 -4z',
			'area' => 'M-11 199l0 -160 55 -3 18 -3 40 -6 0 -26 0 -21 142 0 0 219z' ],
		'mena' => [ 'w' => 275, 'h' => 112,
			'land' => 'M26 17l-2 -3 -4 -2 -5 1 0 -6 -3 -1 2 -6 261 0 0 60 -7 0 -12 -2 -4 0 -3 -6 -7 2 -9 -4 -6 -6 -5 -5 -1 2 -2 2 -1 2 3 4 3 4 3 3 1 3 1 3 2 -6 1 4 0 3 3 1 7 -1 3 -3 2 -3 2 -2 0 3 0 2 1 4 7 2 4 5 -4 8 -3 6 -4 3 -6 5 -10 5 -11 5 -11 4 -4 3 -5 0 -3 -11 -1 -5 -5 -9 -5 -10 -5 -9 -5 -7 -5 -9 -3 -2 1 -5 -3 7 -2 -3 -4 -6 -1 -5 7 0 3 -5 0 -3 2 -3 1 -6 1 -3 0 -2 -4 0 -3 2 -8 0 -5 -2 -5 0 -7 -1 -1 -6 -2 -4 1 -3 -14 0 0 1 1 3 0 4 4 2 -4 1 0 4 -2 0 -3 -1 -1 -4 2 -2 -3 -2 -3 -3 -2 -3 -5 0 1 0 -2 0 -4 0 -1 2 2 3 -2 2 -3 2 2 -3 -2 -3 0 -3 -1 0 -54 0 -1 1 -2 2 2 3 -2 2 -1 2 -5 4 -8 0 -4 2zM237 0l0 1 3 5 0 5 0 2 -10 1 -8 -4 0 -3 2 -7zM91 10l4 -2 8 0 -2 6 -3 -1 -6 -3zM77 5l-1 -5 6 0 -1 4 -2 1zM131 20l3 -1 7 1 0 1 -6 0 -4 -1zM162 22l0 -2 3 -1 6 -1 -2 3 -4 1zM25 18l3 -1 3 3 5 0 6 0 2 -2 8 -3 5 -1 8 0 10 -1 7 -1 1 2 3 -2 -1 6 0 4 -2 4 3 2 8 1 7 3 5 4 7 3 2 1 4 -4 -1 -4 6 -3 5 1 7 4 8 1 10 1 4 -2 4 2 1 5 0 3 5 8 6 13 5 8 1 9 5 7 3 9 8 8 6 5 0 1 -202 0 0 -62 5 -2 6 -6 1 -3 -1 -4 5 -7 3 -2 3 -1 2 -5z',
			'area' => 'M-18 17l43 0 14 0 15 -5 21 -2 6 0 6 0 3 3 10 7 36 4 25 -1 9 0 0 4 2 1 3 -11 3 -3 21 -2 6 -3 2 -7 15 5 18 5 11 -4 13 6 2 4 -1 17 3 4 6 13 -6 8 1 13 -7 40 -60 -3 -19 -17 -4 -20 -21 0 -22 0 0 8 -3 2 -29 -16 -9 2 -6 -2 -22 16 -5 1 -11 -6 -22 -17 -14 -11 -33 0z' ],
		'gcc' => [ 'w' => 95, 'h' => 69,
			'land' => 'M95 0l0 29 -7 -1 -4 0 -4 -6 -6 2 -9 -4 -6 -6 -6 -5 -1 2 -2 2 0 2 2 4 4 4 2 3 2 3 0 3 2 -6 1 4 0 3 4 1 6 -1 4 -3 2 -3 2 -2 -1 3 1 2 1 4 7 2 4 5 -3 8 -4 6 -4 3 -6 5 -11 5 -2 1 -32 0 -1 -5 -5 -9 -6 -10 -4 -9 -5 -7 -6 -9 -2 -2 1 -5 -3 7 0 -15 2 -4 1 -1zM0 69l0 -43 4 9 6 8 1 9 5 7 3 9 0 1z',
			'area' => 'M3 13l4 1 6 -5 4 -7 11 4 10 8 7 0 4 -4 3 2 4 5 9 7 9 3 5 -3 3 0 3 4 3 3 13 12 -7 28 -26 0 -3 -7 4 -9 9 -4 -13 4 -11 1 -10 6 -8 -1 -3 1 -2 3 -10 -2 -7 -20 -10 -22 -2 -4z' ],
		'africa' => [ 'w' => 279, 'h' => 292,
			'land' => 'M49 7l-3 -3 -4 -2 -6 1 0 -3 243 0 0 39 -6 -5 -6 -5 -1 2 -2 2 -1 2 3 4 4 4 3 3 1 3 1 3 2 -6 1 4 0 3 1 0 0 35 -11 5 -12 4 -4 3 -6 0 -3 -11 -1 -5 -5 -9 -7 -10 -5 -9 -5 -7 -7 -9 -2 -2 1 -5 -3 7 -3 -3 -4 -6 -1 -5 8 0 2 -5 1 -3 2 -3 1 -6 1 -3 1 -2 -5 0 -4 2 -8 0 -6 -2 -6 0 -7 -1 -1 -3 -12 0 -4 1 -1 4 -2 0 -2 -1 -2 -4 -88 0 -6 4 -9 0 -4 2zM279 0l0 4 -3 0 -8 -4zM122 0l12 0 -2 4 -3 -1 -7 -3zM166 10l4 -1 7 1 0 1 -6 0 -5 -1zM201 12l0 -2 3 -1 6 -1 -2 3 -4 1zM269 199l5 14 -3 6 -5 14 -6 17 -8 3 -5 -8 -2 -7 4 -8 0 -11 8 -5 6 -9zM48 8l3 -1 3 3 6 0 7 0 2 -2 9 -3 6 -1 8 0 11 -1 8 -1 2 2 3 -2 -2 6 1 4 -3 4 4 2 9 1 7 3 6 4 7 3 3 1 4 -4 0 -4 6 -3 6 1 8 4 9 1 10 1 5 -2 5 2 1 5 0 3 5 8 7 13 5 8 2 9 5 7 4 9 9 8 6 5 -1 3 6 5 2 0 12 -3 13 -2 -1 5 -1 6 -4 5 -7 11 -6 9 -5 3 -11 9 -6 7 -5 8 -2 11 1 5 3 10 1 16 -2 8 -13 5 -6 13 1 12 -11 7 0 7 -7 9 -4 6 -9 7 -9 4 -13 0 -9 3 -6 -2 -1 -2 -2 -4 -5 -17 -5 -8 -3 -15 -6 -11 -5 -11 2 -13 4 -12 0 -9 -4 -11 -2 -5 -10 -21 2 -14 -6 -2 -8 1 -5 -6 -7 -3 -8 1 -6 3 -7 3 -8 -2 -14 3 -9 -5 -4 -2 -10 -9 -6 -8 -3 -5 -5 -3 -3 -9 4 -6 2 -8 -2 -5 -2 -6 2 -10 2 -1 5 -9 6 -7 7 -2 7 -6 0 -3 0 -4 5 -7 3 -2 4 -1 2 -5z',
			'area' => 'M-20 7l69 0 15 -1 28 -5 22 -1 4 1 14 12 40 2 20 4 17 7 2 7 34 67 33 3 21 103 0 105 -319 0z' ],
	];

	/** Icons of the About page: a 24px grid with a 1.8px stroke, sized per use. */
	private const ABOUT_ICONS = [
		'refresh'  => '<path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M8 16H3v5"/>',
		'eye'      => '<path d="M2.1 12.3a1 1 0 0 1 0-.6 10.8 10.8 0 0 1 19.8 0 1 1 0 0 1 0 .6 10.8 10.8 0 0 1-19.8 0"/><circle cx="12" cy="12" r="3"/>',
		'history'  => '<path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l4 2"/>',
		'shield'   => '<path d="M12 3l7 3v5c0 4.5-3 8.5-7 10-4-1.5-7-5.5-7-10V6l7-3z"/><path d="M9 12l2 2 4-4"/>',
		'tag'      => '<path d="M3 12V5a2 2 0 012-2h7l9 9-9 9-9-9z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
		'globe'    => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18"/><path d="M12 3c2.5 2.7 3.8 5.7 3.8 9s-1.3 6.3-3.8 9c-2.5-2.7-3.8-5.7-3.8-9S9.5 5.7 12 3z"/>',
		'chart'    => '<path d="M3 20h18"/><path d="M6 20v-7"/><path d="M11 20V5"/><path d="M16 20v-10"/><path d="M21 20v-4"/>',
		'users'    => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.8-3.4 3.4-5.5 6.5-5.5s5.7 2.1 6.5 5.5"/><circle cx="17" cy="9" r="2.5"/><path d="M16.5 14.6c2.4.3 4.2 2.2 5 5.4"/>',
		'lock'     => '<rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 018 0v3"/><path d="M12 14v3"/>',
		'sliders'  => '<path d="M4 6h10"/><path d="M18 6h2"/><circle cx="16" cy="6" r="2"/><path d="M4 12h4"/><path d="M12 12h8"/><circle cx="10" cy="12" r="2"/><path d="M4 18h12"/><circle cx="18" cy="18" r="2"/>',
		'bot'      => '<rect x="4" y="8" width="16" height="12" rx="3"/><path d="M12 4v4"/><circle cx="12" cy="3.5" r="1"/><circle cx="9" cy="13.5" r="1.2"/><circle cx="15" cy="13.5" r="1.2"/><path d="M9.5 17h5"/>',
		'cert'     => '<path d="M14 3H7a2 2 0 00-2 2v14a2 2 0 002 2h10a2 2 0 002-2V8z"/><path d="M14 3v5h5"/><path d="M9 14l2 2 4-4"/>',
		'alert'    => '<path d="M12 3.5l9 16H3z"/><path d="M12 10v4"/><path d="M12 17h.01"/>',
		'bell'     => '<path d="M6 10a6 6 0 0112 0c0 5 2 6.5 2 6.5H4S6 15 6 10z"/><path d="M10 20a2 2 0 004 0"/>',
		'check-sq' => '<rect x="3" y="3" width="18" height="18" rx="4"/><path d="M8 12l3 3 5-6"/>',
		'route'    => '<path d="M3 6h5l7 12h6"/><path d="M3 18h5l2.5-4.3"/><path d="M15 6h6"/><path d="M18 3l3 3-3 3"/><path d="M18 15l3 3-3 3"/>',
		'mail'     => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3.5 6.5l8.5 6 8.5-6"/>',
		'wrench'   => '<path d="M14.5 6.5a4 4 0 00-5.3 5.2L4 16.9V20h3.1l5.2-5.2a4 4 0 005.2-5.3l-2.4 2.4-2.6-.5-.5-2.6z"/>',
		'folder'   => '<path d="M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"/>',
		'target'   => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1"/>',
		'check-ci' => '<circle cx="12" cy="12" r="9"/><path d="M8 12.5l2.5 2.5L16 9.5"/>',
		'layers'   => '<path d="M12 3l9 5-9 5-9-5z"/><path d="M3 13l9 5 9-5"/>',
		'eye-off'  => '<path d="M3 3l18 18"/><path d="M10.6 6.1A9.6 9.6 0 0112 6c5 0 9 6 9 6a17 17 0 01-2.6 3.2"/><path d="M6.6 7.6C4.4 9.2 3 12 3 12s4 6 9 6c1.6 0 3-.4 4.3-1.1"/><path d="M9.9 10a3 3 0 004.1 4.1"/>',
		'key'      => '<circle cx="8" cy="15" r="4"/><path d="M11 12l9-9"/><path d="M17 6l3 3"/><path d="M14.5 8.5l2 2"/>',
		'zap'      => '<path d="M13 2L4 14h7l-1 8 9-12h-7z"/>',
		'layout'   => '<rect x="3" y="3" width="8" height="8" rx="1.5"/><rect x="13" y="3" width="8" height="5" rx="1.5"/><rect x="13" y="10" width="8" height="11" rx="1.5"/><rect x="3" y="13" width="8" height="8" rx="1.5"/>',
		'transfer' => '<path d="M12 3v12"/><path d="M7 10l5 5 5-5"/><path d="M4 21h16"/>',
		'unlock'   => '<rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 017.6-1.8"/>',
		'star'     => '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/>',
		'list'     => '<path d="M9 6h12"/><path d="M9 12h12"/><path d="M9 18h12"/><path d="M4 6h.01"/><path d="M4 12h.01"/><path d="M4 18h.01"/>',
		'check'    => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
		'arrow'    => '<path d="M5 12h14"/><path d="M13 6l6 6-6 6"/>',
	];

	/** True when an icon with this name exists. */
	public static function has( string $name ): bool {
		return isset( self::ICONS[ $name ] );
	}

	/**
	 * The icon as an inline <svg>, 1em square, in the current text color.
	 * Decorative (aria-hidden): the text next to it says what it means.
	 * Works anywhere, including outside the plugin's own screens.
	 */
	public static function svg( string $name, string $class = '' ): string {
		if ( ! isset( self::ICONS[ $name ] ) ) return '';
		$cls = trim( 'wpwaf-ic wpwaf-ic-' . $name . ' ' . $class );
		return '<svg class="' . esc_attr( $cls ) . '" width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" style="vertical-align:-0.125em;flex-shrink:0">'
			. self::ICONS[ $name ] . '</svg>';
	}

	/**
	 * Silhouette of a Quick Pick region on a transparent background, in the
	 * highlight color (styled by .wpwaf-rg-area). 15px tall; the width follows
	 * the region's shape.
	 */
	public static function region( string $region ): string {
		if ( ! isset( self::REGION_MAPS[ $region ] ) ) return '';
		$m  = self::REGION_MAPS[ $region ];
		$id = 'wpwaf-rg-' . $region;
		$w  = round( 15 * $m['w'] / $m['h'], 1 );
		return '<svg class="wpwaf-rg" width="' . $w . '" height="15" viewBox="0 0 ' . (int) $m['w'] . ' ' . (int) $m['h'] . '" aria-hidden="true" focusable="false">'
			. '<defs><clipPath id="' . esc_attr( $id ) . '"><path d="' . esc_attr( $m['area'] ) . '"/></clipPath></defs>'
			. '<path class="wpwaf-rg-area" d="' . esc_attr( $m['land'] ) . '" fill="#FF6A00" fill-rule="evenodd" clip-path="url(#' . esc_attr( $id ) . ')"/>'
			. '</svg>';
	}

	/** Icon, a space and escaped text. */
	public static function text( string $name, string $text ): string {
		return self::svg( $name ) . ' ' . esc_html( $text );
	}

	/** An About page icon (shield when the name is unknown), $size px square. */
	public static function about( string $name, int $size = 20 ): string {
		$inner = self::ABOUT_ICONS[ $name ] ?? self::ABOUT_ICONS['shield'];
		return '<svg class="wpwaf-about-svg" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $inner . '</svg>';
	}

	/** Prints about(). */
	public static function e_about( string $name, int $size = 20 ): void {
		echo wp_kses( self::about( $name, $size ), self::allowed_html() );
	}

	/** Prints svg(): the markup is filtered through allowed_html(). */
	public static function e_svg( string $name, string $class = '' ): void {
		echo wp_kses( self::svg( $name, $class ), self::allowed_html() );
	}

	/** Prints text(): an icon, a space and the escaped text. */
	public static function e_text( string $name, string $text ): void {
		echo wp_kses( self::text( $name, $text ), self::allowed_html() );
	}

	/** Prints region(). */
	public static function e_region( string $region ): void {
		echo wp_kses( self::region( $region ), self::allowed_html() );
	}

	/**
	 * Tags and attributes the icon markup uses, for wp_kses(). Pass it when
	 * printing HTML that contains icons. Includes the inline text tags used next
	 * to icons (strong, em, code, span, a, br).
	 *
	 * @return array<string, array<string, bool>>
	 */
	public static function allowed_html(): array {
		$attrs = static function ( string ...$names ): array {
			return array_fill_keys( $names, true );
		};
		return [
			'svg'      => $attrs( 'class', 'width', 'height', 'viewbox', 'preserveaspectratio', 'fill', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'aria-hidden', 'aria-label', 'focusable', 'style', 'role' ),
			'defs'     => [],
			'clippath' => $attrs( 'id' ),
			'path'     => $attrs( 'class', 'd', 'fill', 'fill-rule', 'clip-path', 'stroke', 'stroke-width' ),
			'circle'   => $attrs( 'cx', 'cy', 'r', 'fill' ),
			'rect'     => $attrs( 'x', 'y', 'width', 'height', 'rx', 'ry', 'fill' ),
			'ellipse'  => $attrs( 'cx', 'cy', 'rx', 'ry' ),
			'polyline' => $attrs( 'points' ),
			'span'     => $attrs( 'class', 'style', 'title', 'role', 'aria-label', 'aria-hidden' ),
			'strong'   => $attrs( 'class' ),
			'em'       => $attrs( 'class' ),
			'code'     => $attrs( 'class' ),
			'br'       => [],
			'a'        => $attrs( 'href', 'class', 'target', 'rel', 'title' ),
		];
	}

	/**
	 * Registers the 'wpwaf-icons' script: window.wpwafIcon( name ),
	 * wpwafIconText( name, text ), wpwafSetText( el, name, text ),
	 * wpwafToastBody( msg, ok, icon ) and wpwafEsc( text ) for the screen scripts.
	 */
	public static function register_script(): void {
		if ( wp_script_is( 'wpwaf-icons', 'registered' ) ) return;
		wp_register_script( 'wpwaf-icons', WPWAF_URL . 'assets/js/icons.js', [], WPWAF_VERSION, false );
		wp_add_inline_script( 'wpwaf-icons', 'var wpwafIconShapes = ' . wp_json_encode( self::ICONS ) . ';', 'before' );
	}
}
