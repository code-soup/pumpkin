<?php

defined( 'ABSPATH' ) || die;

use function CodeSoup\Pumpkin\Utils\pumpkin_fragment_cache;

$cache = pumpkin_fragment_cache();
$parts = [
	'fragment' => 'footer',
	'theme'    => wp_get_theme()->get( 'Version' ),
	'locale'   => determine_locale(),
];
$key = $cache->build_key( 'footer', $parts );

$cache->render(
	$key,
	static function (): void {
		?>
		<footer class="site-footer">
			<div class="container">
				<p class="site-footer__credit"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></p>
			</div>
		</footer>
		<?php
	}
);