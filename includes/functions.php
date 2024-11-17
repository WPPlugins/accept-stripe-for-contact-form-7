<?php

function cf7pa_sanitize_tooltip( $var ) {
	return htmlspecialchars(
		wp_kses(
			html_entity_decode( $var ?? '' ),
			array(
				'br'     => array(),
				'em'     => array(),
				'strong' => array(),
				'small'  => array(),
				'span'   => array(),
				'ul'     => array(),
				'li'     => array(),
				'ol'     => array(),
				'p'      => array(),
			)
		)
	);
}

function cf7pa_help_tip( $tip, $allow_html = false ) {
	if ( $allow_html ) {
		$sanitized_tip = cf7pa_sanitize_tooltip( $tip );
	} else {
		$sanitized_tip = esc_attr( $tip );
	}

	/**
	 * Filter the help tip.
	 *
	 * @since 7.7.0
	 *
	 * @param string $tip_html       Help tip HTML.
	 * @param string $sanitized_tip  Sanitized help tip text.
	 * @param string $tip            Original help tip text.
	 * @param bool   $allow_html     Allow sanitized HTML if true or escape.
	 *
	 * @return string
	 */
	return apply_filters( 'cf7pa_help_tip', '<span class="cf7pa-help-tip" tabindex="0" aria-label="' . $sanitized_tip . '" data-tip="' . $sanitized_tip . '"></span>', $sanitized_tip, $tip, $allow_html );
}

function cf7pa_upgrade_link() {
	echo '<section class="flex justify-center">
	<a class="font-medium text-blue-600 dark:text-blue-500 hover:underline" href="' . esc_url(cf7pa_fs()->get_upgrade_url()) . '">' . esc_html__('Upgrade to unlock this feature!', 'contact-form-7-stripe-addon') . '</a>
	</section>';
}
