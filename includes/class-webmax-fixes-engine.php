<?php
/**
 * One-click changes engine: pure HTML-in, HTML-out. No WordPress calls.
 *
 * Applies up to six changes on a page, and only when it is sure:
 *  v1:
 *  - language:   <html> has no lang attribute.
 *  - icon_names: a link or button with no text and no name (icon only).
 *  - link_text:  a link that only says "Read more", "Learn more", "Click here" and so on.
 *  v2:
 *  - alt_text:   an <img> with no alt attribute when a reliable text source exists on the page.
 *  - contrast:   low-contrast text where both color and background-color are explicit inline styles.
 *  - focus:      a zero-specificity :focus-visible outline style in <head> that never weakens existing styles.
 *
 * It edits by splicing the original text, so everything it does not touch stays
 * byte for byte the same. Anything it cannot handle with confidence is reported as
 * "skipped" and left alone.
 *
 * @package Web_Accessibility_By_WebMax
 * @since   1.3.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * HTML fixing engine.
 *
 * @since 1.3.0
 */
class WebMax_Fixes_Engine {

	const FIX_LANGUAGE   = 'language';
	const FIX_ICON_NAMES = 'icon_names';
	const FIX_LINK_TEXT  = 'link_text';
	const FIX_ALT_TEXT   = 'alt_text';
	const FIX_CONTRAST   = 'contrast';
	const FIX_FOCUS      = 'focus';

	/**
	 * Ids of all changes, in run order.
	 *
	 * @return string[]
	 */
	public static function fix_ids() {
		return array(
			self::FIX_LANGUAGE,
			self::FIX_ICON_NAMES,
			self::FIX_LINK_TEXT,
			self::FIX_ALT_TEXT,
			self::FIX_CONTRAST,
			self::FIX_FOCUS,
		);
	}

	/**
	 * Default English labels. The WordPress side passes translated ones.
	 *
	 * @return array
	 */
	public static function default_labels() {
		return array(
			'menu'      => 'Menu',
			'close'     => 'Close',
			'search'    => 'Search',
			'cart'      => 'Cart',
			'next'      => 'Next',
			'previous'  => 'Previous',
			'play'      => 'Play',
			'pause'     => 'Pause',
			'email'     => 'Email',
			'phone'     => 'Phone',
			'facebook'  => 'Facebook',
			'instagram' => 'Instagram',
			'linkedin'  => 'LinkedIn',
			'youtube'   => 'YouTube',
			'x'         => 'X',
			'pinterest' => 'Pinterest',
			'tiktok'    => 'TikTok',
			'vague'     => '%1$s about %2$s',
			'vague_cta' => '%1$s to read about %2$s',
		);
	}

	/**
	 * Apply enabled changes.
	 *
	 * @param string $html Page HTML.
	 * @param array  $opts enabled (list of change ids), lang (string), labels (array).
	 * @return array { html: string, changes: array[], skipped: array[] }
	 */
	public static function apply( $html, array $opts = array() ) {
		$enabled = isset( $opts['enabled'] ) ? (array) $opts['enabled'] : self::fix_ids();
		$lang    = isset( $opts['lang'] ) ? (string) $opts['lang'] : '';
		$labels  = array_merge( self::default_labels(), isset( $opts['labels'] ) ? (array) $opts['labels'] : array() );

		$out = array(
			'html'    => $html,
			'changes' => array(),
			'skipped' => array(),
		);
		if ( '' === $html || empty( $enabled ) ) {
			return $out;
		}

		$masked  = self::mask( $html );
		$edits   = array(); // each: [ position, delete_length, replacement_text ].
		$is_utf8 = self::is_utf8_html( $html );

		if ( in_array( self::FIX_LANGUAGE, $enabled, true ) ) {
			self::fix_language( $html, $masked, $lang, $edits, $out );
		}

		// Skip text/content parsing changes on non-UTF-8 pages so /u regexes never misread visible text.
		if ( $is_utf8 ) {
			$need_elements = in_array( self::FIX_ICON_NAMES, $enabled, true )
				|| in_array( self::FIX_LINK_TEXT, $enabled, true )
				|| in_array( self::FIX_ALT_TEXT, $enabled, true );

			$elements = $need_elements ? self::find_elements( $html, $masked ) : array();

			if ( in_array( self::FIX_ICON_NAMES, $enabled, true ) ) {
				self::fix_icon_names( $elements, $labels, $edits, $out );
			}
			if ( in_array( self::FIX_LINK_TEXT, $enabled, true ) ) {
				self::fix_link_text( $html, $masked, $elements, $labels, $edits, $out );
			}
			if ( in_array( self::FIX_ALT_TEXT, $enabled, true ) ) {
				self::fix_alt_text( $html, $masked, $elements, $edits, $out );
			}
			if ( in_array( self::FIX_CONTRAST, $enabled, true ) ) {
				self::fix_contrast( $html, $masked, $edits, $out );
			}
			if ( in_array( self::FIX_FOCUS, $enabled, true ) ) {
				self::fix_focus( $html, $masked, $edits, $out );
			}
		}

		// Apply from the end so earlier positions stay valid.
		usort(
			$edits,
			static function ( $a, $b ) {
				return $b[0] <=> $a[0];
			}
		);
		$last_start = strlen( $html ) + 1;
		foreach ( $edits as $edit ) {
			$pos  = (int) $edit[0];
			$len  = (int) $edit[1];
			$text = (string) $edit[2];
			if ( $pos < 0 || $pos + $len > $last_start ) {
				continue; // Never overlap or double-edit at one spot.
			}
			$last_start = $pos;
			$html       = substr_replace( $html, $text, $pos, $len );
		}
		$out['html'] = $html;
		return $out;
	}

	/**
	 * Check whether HTML is valid UTF-8 and does not declare a non-UTF-8 charset.
	 *
	 * @param string $html Page HTML.
	 * @return bool
	 */
	private static function is_utf8_html( $html ) {
		$head = substr( $html, 0, 4096 );
		if ( preg_match( '~<meta\b[^>]*\bcharset\s*=\s*["\']?\s*([A-Za-z0-9._-]+)~i', $head, $m ) ) {
			$charset = strtolower( trim( $m[1] ) );
			if ( 'utf-8' !== $charset && 'utf8' !== $charset ) {
				return false;
			}
		}
		if ( function_exists( 'mb_check_encoding' ) ) {
			return mb_check_encoding( $html, 'UTF-8' );
		}
		// Fallback without mbstring: validate in 64 KiB chunks.
		$len = strlen( $html );
		for ( $i = 0; $i < $len; $i += 65536 ) {
			if ( 1 !== preg_match( '//u', substr( $html, $i, 65536 ) ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Blank out regions we must never scan (comments, script, style, textarea, template,
	 * noscript, svg, xmp, iframe, select, title), keeping string length identical so offsets match.
	 *
	 * @param string $html Page HTML.
	 * @return string
	 */
	private static function mask( $html ) {
		$pattern = '~<!--.*?-->|<(script|style|textarea|template|noscript|svg|xmp|iframe|select|title)\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*(?<!/)>.*?</\1\s*>~is';
		$masked  = preg_replace_callback(
			$pattern,
			static function ( $m ) {
				return str_repeat( ' ', strlen( $m[0] ) );
			},
			$html
		);
		return is_string( $masked ) ? $masked : $html;
	}

	/**
	 * Read one attribute from an attribute string. Returns null when absent.
	 *
	 * @param string $attrs Attribute text of a tag.
	 * @param string $name  Attribute name.
	 * @return string|null
	 */
	private static function attr( $attrs, $name ) {
		$re = '~(?<![\w:-])' . preg_quote( $name, '~' ) . '\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'>]+))~i';
		if ( ! preg_match( $re, $attrs, $m ) ) {
			return null;
		}
		foreach ( array( 1, 2, 3 ) as $i ) {
			if ( isset( $m[ $i ] ) && '' !== $m[ $i ] ) {
				return html_entity_decode( $m[ $i ], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			}
		}
		return '';
	}

	/**
	 * Language fix.
	 *
	 * @param string $html   Original.
	 * @param string $masked Masked.
	 * @param string $lang   Language tag to use.
	 * @param array  $edits  Edits (by reference).
	 * @param array  $out    Result (by reference).
	 * @return void
	 */
	private static function fix_language( $html, $masked, $lang, array &$edits, array &$out ) {
		if ( ! preg_match( '~<html\b((?:"[^"]*"|\'[^\']*\'|[^>"\'])*)>~i', $masked, $m, PREG_OFFSET_CAPTURE ) ) {
			return;
		}
		$existing = self::attr( $m[1][0], 'lang' );
		if ( null !== $existing && '' !== trim( $existing ) ) {
			return;
		}
		if ( ! preg_match( '~^[A-Za-z]{2,3}(?:-[A-Za-z0-9]{2,8})*$~', $lang ) ) {
			$out['skipped'][] = array(
				'fix'    => self::FIX_LANGUAGE,
				'reason' => 'no valid site language to use',
				'detail' => '<html>',
			);
			return;
		}
		if ( null !== $existing ) {
			// Empty lang="" present: leave it to the person, it may be deliberate markup we do not understand.
			$out['skipped'][] = array(
				'fix'    => self::FIX_LANGUAGE,
				'reason' => 'html has an empty lang attribute',
				'detail' => '<html>',
			);
			return;
		}
		$pos     = $m[1][1] + strlen( $m[1][0] );
		$edits[] = array( $pos, 0, ' lang="' . htmlspecialchars( $lang, ENT_QUOTES, 'UTF-8' ) . '"' );

		$out['changes'][] = array(
			'fix'    => self::FIX_LANGUAGE,
			'before' => '<html> (no language)',
			'after'  => 'lang="' . $lang . '"',
			'detail' => 'Page language set',
		);
	}

	/**
	 * Find every link and button with its opening tag, attributes and inner HTML.
	 *
	 * @param string $html   Original.
	 * @param string $masked Masked.
	 * @return array[]
	 */
	private static function find_elements( $html, $masked ) {
		$attrs_re = '((?:"[^"]*"|\'[^\']*\'|[^>"\'])*)';
		$re       = '~<(a|button)\b' . $attrs_re . '>(.*?)</\1\s*>~is';
		if ( ! preg_match_all( $re, $masked, $m, PREG_OFFSET_CAPTURE ) ) {
			return array();
		}
		$list = array();
		foreach ( $m[0] as $i => $whole ) {
			$tag      = strtolower( $m[1][ $i ][0] );
			$attrs    = $m[2][ $i ][0];
			$open_end = $m[2][ $i ][1] + strlen( $attrs ); // Position of the ">" closing the opening tag.
			$inner_at = $m[3][ $i ][1];
			$inner    = substr( $html, $inner_at, strlen( $m[3][ $i ][0] ) );
			$list[]   = array(
				'tag'      => $tag,
				'attrs'    => substr( $html, $m[2][ $i ][1], strlen( $attrs ) ),
				'open_end' => $open_end,
				'inner'    => $inner,
				'start'    => $whole[1],
				'end'      => $whole[1] + strlen( $whole[0] ),
			);
		}
		return $list;
	}

	/**
	 * Plain visible text of some HTML. SVG blocks are dropped (their title is not a reliable name).
	 *
	 * @param string $inner Inner HTML.
	 * @return string
	 */
	private static function visible_text( $inner ) {
		$inner = preg_replace( '~<svg\b.*?</svg\s*>~is', ' ', $inner );
		$inner = preg_replace( '~<(script|style)\b.*?</\1\s*>~is', ' ', $inner );
		$text  = html_entity_decode( wp_strip_all_tags( $inner ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$text  = preg_replace( '~[\s\x{00A0}\x{200B}]+~u', ' ', $text );
		return trim( (string) $text );
	}

	/**
	 * Does the element already have an accessible name from its own attributes or an image?
	 *
	 * @param array $el Element.
	 * @return bool
	 */
	private static function has_name( array $el ) {
		foreach ( array( 'aria-label', 'aria-labelledby', 'title' ) as $a ) {
			$v = self::attr( $el['attrs'], $a );
			if ( null !== $v && '' !== trim( $v ) ) {
				return true;
			}
		}
		if ( preg_match_all( '~<img\b((?:"[^"]*"|\'[^\']*\'|[^>"\'])*)>~i', $el['inner'], $imgs ) ) {
			foreach ( $imgs[1] as $img_attrs ) {
				$alt = self::attr( $img_attrs, 'alt' );
				if ( null !== $alt && '' !== trim( $alt ) ) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * Is the element hidden from assistive tech on purpose?
	 *
	 * @param array $el Element (needs 'attrs' key).
	 * @return bool
	 */
	private static function is_hidden( array $el ) {
		return self::is_hidden_attrs( $el['attrs'] );
	}

	/**
	 * Is a tag hidden from assistive tech on purpose based on its attributes?
	 *
	 * @param string $attrs Raw tag attributes.
	 * @return bool
	 */
	private static function is_hidden_attrs( $attrs ) {
		$hidden = self::attr( $attrs, 'aria-hidden' );
		if ( null !== $hidden && 'true' === strtolower( trim( $hidden ) ) ) {
			return true;
		}
		$role = self::attr( $attrs, 'role' );
		if ( null !== $role && in_array( strtolower( trim( $role ) ), array( 'presentation', 'none' ), true ) ) {
			return true;
		}
		return (bool) preg_match( '~\shidden(?:\s|=|/|$)~i', $attrs );
	}

	/**
	 * Icon-only link/button fix.
	 *
	 * @param array $elements Elements.
	 * @param array $labels   Labels.
	 * @param array $edits    Edits (by reference).
	 * @param array $out      Result (by reference).
	 * @return void
	 */
	private static function fix_icon_names( array $elements, array $labels, array &$edits, array &$out ) {
		foreach ( $elements as $el ) {
			if ( 'a' === $el['tag'] && null === self::attr( $el['attrs'], 'href' ) ) {
				continue; // Not a real link.
			}
			if ( self::is_hidden( $el ) || self::has_name( $el ) || '' !== self::visible_text( $el['inner'] ) ) {
				continue;
			}
			$name = self::guess_icon_name( $el, $labels );
			$what = '<' . $el['tag'] . '> ' . self::short( $el['attrs'] );
			if ( '' === $name ) {
				$out['skipped'][] = array(
					'fix'    => self::FIX_ICON_NAMES,
					'reason' => 'could not tell what this icon is for',
					'detail' => $what,
				);
				continue;
			}
			$edits[]          = array( $el['open_end'], 0, ' aria-label="' . htmlspecialchars( $name, ENT_QUOTES, 'UTF-8' ) . '"' );
			$out['changes'][] = array(
				'fix'    => self::FIX_ICON_NAMES,
				'before' => $what . ' (no name)',
				'after'  => 'aria-label="' . $name . '"',
				'detail' => 'Icon ' . ( 'a' === $el['tag'] ? 'link' : 'button' ) . ' named',
			);
		}
	}

	/**
	 * Work out an icon's purpose from its own clues. Returns '' when unsure.
	 *
	 * @param array $el     Element.
	 * @param array $labels Labels.
	 * @return string
	 */
	private static function guess_icon_name( array $el, array $labels ) {
		// 1) A mail or phone link says what it is.
		$href = self::attr( $el['attrs'], 'href' );
		$host = '';
		if ( null !== $href ) {
			if ( 0 === stripos( trim( $href ), 'mailto:' ) ) {
				return $labels['email'];
			}
			if ( 0 === stripos( trim( $href ), 'tel:' ) ) {
				return $labels['phone'];
			}
			$host = strtolower( (string) self::url_part( $href, 'host' ) );
			$host = preg_replace( '~^www\.~', '', $host );
			$map  = array(
				'facebook.com'  => 'facebook',
				'instagram.com' => 'instagram',
				'linkedin.com'  => 'linkedin',
				'youtube.com'   => 'youtube',
				'youtu.be'      => 'youtube',
				'twitter.com'   => 'x',
				'x.com'         => 'x',
				'pinterest.com' => 'pinterest',
				'tiktok.com'    => 'tiktok',
			);
			if ( isset( $map[ $host ] ) ) {
				return $labels[ $map[ $host ] ];
			}
		}

		// 2) Clues in class / id / data attributes of the element and of its icon children.
		$clues = $el['attrs'];
		if ( preg_match_all( '~<(?:svg|i|span|use)\b((?:"[^"]*"|\'[^\']*\'|[^>"\'])*)>~i', $el['inner'], $kids ) ) {
			$clues .= ' ' . implode( ' ', $kids[1] );
		}
		$tokens = array();
		if ( preg_match_all( '~(?:class|id|data-[\w-]+|href|xlink:href)\s*=\s*(?:"([^"]*)"|\'([^\']*)\')~i', $clues, $c ) ) {
			$joined = strtolower( implode( ' ', array_filter( array_merge( $c[1], $c[2] ) ) ) );
			$tokens = preg_split( '~[^a-z0-9]+~', $joined, -1, PREG_SPLIT_NO_EMPTY );
		}
		$is_app_store = in_array( $host, array( 'play.google.com', 'apps.apple.com', 'itunes.apple.com', 'apps.microsoft.com' ), true )
			|| (bool) array_intersect( array( 'badge', 'store', 'google', 'appstore', 'download' ), $tokens );

		// Distinct, ordered rules. First rule with a hit wins; two different hits = unsure.
		// Note: "back" is intentionally excluded from "previous" (e.g. back-to-top is not "Previous").
		$rules = array(
			'menu'      => array( 'menu', 'hamburger', 'burger', 'navicon', 'bars' ),
			'close'     => array( 'close', 'dismiss', 'xmark' ),
			'search'    => array( 'search', 'magnifier', 'magnify' ),
			'cart'      => array( 'cart', 'basket', 'bag' ),
			'next'      => array( 'next', 'forward' ),
			'previous'  => array( 'prev', 'previous' ),
			'play'      => array( 'play' ),
			'pause'     => array( 'pause' ),
			'facebook'  => array( 'facebook' ),
			'instagram' => array( 'instagram' ),
			'linkedin'  => array( 'linkedin' ),
			'youtube'   => array( 'youtube' ),
			'x'         => array( 'twitter' ),
			'pinterest' => array( 'pinterest' ),
			'tiktok'    => array( 'tiktok' ),
		);
		$hits = array();
		foreach ( $rules as $key => $words ) {
			if ( 'play' === $key && $is_app_store ) {
				continue; // Do not name an app-store badge "Play".
			}
			if ( array_intersect( $words, $tokens ) ) {
				$hits[] = $key;
			}
		}
		if ( 1 === count( $hits ) ) {
			return $labels[ $hits[0] ];
		}
		if ( count( $hits ) > 1 ) {
			return ''; // Mixed clues: do not guess.
		}

		// 3) A title inside the svg, if short and plain.
		if ( preg_match( '~<svg\b[^>]*>.*?<title\b[^>]*>(.*?)</title>~is', $el['inner'], $t ) ) {
			$title = trim( html_entity_decode( wp_strip_all_tags( $t[1] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
			if ( '' !== $title && strlen( $title ) <= 40 ) {
				return $title;
			}
		}
		return '';
	}

	/**
	 * Vague link text fix.
	 *
	 * @param string $html     Original.
	 * @param string $masked   Masked.
	 * @param array  $elements Elements.
	 * @param array  $labels   Labels.
	 * @param array  $edits    Edits (by reference).
	 * @param array  $out      Result (by reference).
	 * @return void
	 */
	private static function fix_link_text( $html, $masked, array $elements, array $labels, array &$edits, array &$out ) {
		// Text of every normal link by href, so a "Read more" can borrow its post title.
		$by_href = array();
		foreach ( $elements as $el ) {
			if ( 'a' !== $el['tag'] ) {
				continue;
			}
			$href = self::attr( $el['attrs'], 'href' );
			$text = self::visible_text( $el['inner'] );
			if ( null === $href || '' === $text || self::is_vague( $text ) ) {
				continue;
			}
			$len = strlen( $text );
			if ( $len >= 3 && $len <= 120 && ! isset( $by_href[ $href ] ) ) {
				$by_href[ $href ] = $text;
			}
		}

		foreach ( $elements as $el ) {
			if ( 'a' !== $el['tag'] || self::is_hidden( $el ) ) {
				continue;
			}
			$href = self::attr( $el['attrs'], 'href' );
			if ( null === $href ) {
				continue;
			}
			$label_now = self::attr( $el['attrs'], 'aria-label' );
			$by_now    = self::attr( $el['attrs'], 'aria-labelledby' );
			if ( ( null !== $label_now && '' !== trim( $label_now ) ) || ( null !== $by_now && '' !== trim( $by_now ) ) ) {
				continue;
			}
			$text = self::visible_text( $el['inner'] );
			if ( '' === $text || ! self::is_vague( $text ) || preg_match( '~<img\b~i', $el['inner'] ) ) {
				continue;
			}
			$shown   = self::clean_edges( $text );
			$context = isset( $by_href[ $href ] ) ? $by_href[ $href ] : self::heading_before( $masked, $html, $el['start'] );
			$what    = '"' . $text . '" link';
			if ( '' === $context ) {
				$out['skipped'][] = array(
					'fix'    => self::FIX_LINK_TEXT,
					'reason' => 'no nearby title to say where this link goes',
					'detail' => $what . ' ' . self::short( $el['attrs'] ),
				);
				continue;
			}
			$cta   = (bool) preg_match( '~^(click|tap)?\s*here$|^click~i', $shown );
			$label = sprintf( $cta ? $labels['vague_cta'] : $labels['vague'], $shown, $context );

			$edits[]          = array( $el['open_end'], 0, ' aria-label="' . htmlspecialchars( $label, ENT_QUOTES, 'UTF-8' ) . '"' );
			$out['changes'][] = array(
				'fix'    => self::FIX_LINK_TEXT,
				'before' => $what,
				'after'  => 'aria-label="' . $label . '"',
				'detail' => 'Vague link text given a clear name (the words on screen are unchanged)',
			);
		}
	}

	/**
	 * Is this link text one of the vague phrases?
	 *
	 * @param string $text Visible text.
	 * @return bool
	 */
	private static function is_vague( $text ) {
		$t = strtolower( self::clean_edges( $text ) );
		$t = preg_replace( '~\s+~', ' ', $t );
		return in_array(
			$t,
			array(
				'read more',
				'learn more',
				'click here',
				'here',
				'more',
				'more info',
				'more information',
				'more details',
				'details',
				'continue reading',
				'read on',
				'view more',
				'see more',
				'find out more',
				'read the full article',
				'read full article',
			),
			true
		);
	}

	/**
	 * Trim arrows, dots, quotes and spaces from both ends.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function clean_edges( $text ) {
		$t = preg_replace( '~^[^\p{L}\p{N}]+|[^\p{L}\p{N}]+$~u', '', $text );
		return trim( (string) $t );
	}

	/**
	 * Nearest heading before a link, inside the same block container:
	 * look back at most 1500 characters and stop at any closing block container
	 * (article, li, section, div, aside, header, footer, nav, main).
	 *
	 * @param string $masked Masked page.
	 * @param string $html   Original page.
	 * @param int    $pos    Link start offset.
	 * @return string
	 */
	private static function heading_before( $masked, $html, $pos ) {
		$from   = max( 0, $pos - 1500 );
		$window = substr( $masked, $from, $pos - $from );
		// Cut at the last container boundary so we never borrow a heading from a previous card.
		if ( preg_match_all( '~</(?:article|li|section|div|aside|header|footer|nav|main)\s*>~i', $window, $b, PREG_OFFSET_CAPTURE ) ) {
			$last   = end( $b[0] );
			$cut    = $last[1] + strlen( $last[0] );
			$from  += $cut;
			$window = substr( $window, $cut );
		}
		if ( ! preg_match_all( '~<h([1-6])\b[^>]*>(.*?)</h\1\s*>~is', $window, $h, PREG_OFFSET_CAPTURE ) || empty( $h[0] ) ) {
			return '';
		}
		$i    = count( $h[0] ) - 1;
		$raw  = substr( $html, $from + $h[2][ $i ][1], strlen( $h[2][ $i ][0] ) );
		$text = self::visible_text( $raw );
		$len  = strlen( $text );
		return ( $len >= 3 && $len <= 120 ) ? $text : '';
	}

	/**
	 * v2: Alt text fix.
	 * Adds alt="..." to <img> tags that have NO alt attribute, only when a reliable text
	 * source exists on the page (same-figure figcaption, image-only link label, or non-filename img title).
	 * Never touches existing alt attributes (including alt=""), never invents or guesses from filenames.
	 *
	 * @param string $html     Original.
	 * @param string $masked   Masked.
	 * @param array  $elements Link/button elements.
	 * @param array  $edits    Edits (by reference).
	 * @param array  $out      Result (by reference).
	 * @return void
	 */
	private static function fix_alt_text( $html, $masked, array $elements, array &$edits, array &$out ) {
		if ( false === stripos( $masked, '<img' ) ) {
			return;
		}
		if ( ! preg_match_all( '~<img\b((?:"[^"]*"|\'[^\']*\'|[^>"\'])*)>~i', $masked, $imgs, PREG_OFFSET_CAPTURE ) ) {
			return;
		}

		// Pre-index <figure>...</figure> blocks with a single <img> and a non-empty <figcaption>.
		$figures = array();
		if ( preg_match_all( '~<figure\b[^>]*>(.*?)</figure\s*>~is', $masked, $figs, PREG_OFFSET_CAPTURE ) ) {
			foreach ( $figs[0] as $i => $whole ) {
				$fig_start = $whole[1];
				$fig_end   = $fig_start + strlen( $whole[0] );
				$fig_inner = substr( $html, $figs[1][ $i ][1], strlen( $figs[1][ $i ][0] ) );
				$img_count = preg_match_all( '~<img\b~i', $figs[1][ $i ][0] );
				if ( 1 !== $img_count ) {
					continue; // Multi-image figure: do not guess which image matches the caption.
				}
				if ( preg_match( '~<figcaption\b[^>]*>(.*?)</figcaption\s*>~is', $fig_inner, $cap ) ) {
					$cap_text = self::visible_text( $cap[1] );
					$len      = strlen( $cap_text );
					if ( $len >= 2 && $len <= 150 ) {
						$figures[] = array(
							'start'   => $fig_start,
							'end'     => $fig_end,
							'caption' => $cap_text,
						);
					}
				}
			}
		}

		// Pre-index image-only <a> links that carry a clear aria-label or title.
		$named_links = array();
		foreach ( $elements as $el ) {
			if ( 'a' !== $el['tag'] || self::is_hidden( $el ) ) {
				continue;
			}
			if ( '' !== self::visible_text( $el['inner'] ) ) {
				continue; // Link already has visible text alongside the image.
			}
			$link_name = '';
			foreach ( array( 'aria-label', 'title' ) as $a ) {
				$v = self::attr( $el['attrs'], $a );
				if ( null !== $v && '' !== trim( $v ) ) {
					$link_name = trim( $v );
					break;
				}
			}
			$len = strlen( $link_name );
			if ( $len >= 2 && $len <= 150 && ! self::is_vague( $link_name ) ) {
				$named_links[] = array(
					'start' => $el['start'],
					'end'   => $el['end'],
					'name'  => $link_name,
				);
			}
		}

		foreach ( $imgs[0] as $i => $whole ) {
			$img_start = $whole[1];
			$attrs_pos = $imgs[1][ $i ][1];
			$attrs_len = strlen( $imgs[1][ $i ][0] );
			$raw_attrs = substr( $html, $attrs_pos, $attrs_len );

			// Never touch an image that already has an alt attribute (including alt="").
			if ( null !== self::attr( $raw_attrs, 'alt' ) ) {
				continue;
			}
			if ( self::is_hidden_attrs( $raw_attrs ) ) {
				continue;
			}
			$aria_label = self::attr( $raw_attrs, 'aria-label' );
			$aria_by    = self::attr( $raw_attrs, 'aria-labelledby' );
			if ( ( null !== $aria_label && '' !== trim( $aria_label ) ) || ( null !== $aria_by && '' !== trim( $aria_by ) ) ) {
				continue;
			}

			$alt    = '';
			$source = '';

			// Source 1: <figcaption> inside the same single-image <figure>.
			foreach ( $figures as $fig ) {
				if ( $img_start > $fig['start'] && $img_start < $fig['end'] ) {
					$alt    = $fig['caption'];
					$source = 'figure caption';
					break;
				}
			}

			// Source 2: Enclosing image-only <a> with a clear aria-label or title.
			if ( '' === $alt ) {
				foreach ( $named_links as $lnk ) {
					if ( $img_start > $lnk['start'] && $img_start < $lnk['end'] ) {
						$alt    = $lnk['name'];
						$source = 'link label';
						break;
					}
				}
			}

			// Source 3: Non-filename title attribute on the <img> itself.
			if ( '' === $alt ) {
				$img_title = self::attr( $raw_attrs, 'title' );
				if ( null !== $img_title ) {
					$img_title = trim( $img_title );
					$len       = strlen( $img_title );
					if ( $len >= 2 && $len <= 150 && ! self::looks_like_filename( $img_title ) ) {
						$alt    = $img_title;
						$source = 'image title';
					}
				}
			}

			$what = '<img> ' . self::short( $raw_attrs );
			if ( '' === $alt ) {
				if ( count( $out['skipped'] ) < 500 ) {
				$out['skipped'][] = array(
					'fix'    => self::FIX_ALT_TEXT,
					'reason' => 'no reliable text source on the page for this image',
					'detail' => $what,
				);
				}
				continue;
			}

			// Insert before trailing "/" on self-closing <img ... /> tags.
			$insert_pos = $attrs_pos + $attrs_len;
			if ( preg_match( '~(\s*/\s*)$~', $raw_attrs, $slash_m ) ) {
				$insert_pos -= strlen( $slash_m[1] );
			}
			$edits[]          = array( $insert_pos, 0, ' alt="' . htmlspecialchars( $alt, ENT_QUOTES, 'UTF-8' ) . '"' );
			$out['changes'][] = array(
				'fix'    => self::FIX_ALT_TEXT,
				'before' => $what . ' (no alt)',
				'after'  => 'alt="' . $alt . '"',
				'detail' => 'Image alt text added from ' . $source,
			);
		}
	}

	/**
	 * Reject raw filenames or camera codes as alt text.
	 *
	 * @param string $text Candidate text.
	 * @return bool
	 */
	private static function looks_like_filename( $text ) {
		if ( preg_match( '~\.(?:jpe?g|png|gif|webp|svg|bmp|avif|ico|tiff?)$~i', $text ) ) {
			return true;
		}
		if ( preg_match( '~^(?:img|dsc|photo|image|pic|screenshot|untitled)[_\-\s]*\d*$~i', $text ) ) {
			return true;
		}
		return false;
	}

	/**
	 * v2: Contrast fix.
	 * Adjusts low-contrast text only where BOTH text color and solid background color
	 * are explicitly set in the element's inline style attribute.
	 * Leaves stylesheet/class/image/gradient/var/transparent cases alone and lists them.
	 *
	 * @param string $html   Original.
	 * @param string $masked Masked.
	 * @param array  $edits  Edits (by reference).
	 * @param array  $out    Result (by reference).
	 * @return void
	 */
	private static function fix_contrast( $html, $masked, array &$edits, array &$out ) {
		if ( false === stripos( $masked, 'style' ) ) {
			return;
		}
		$tags = 'p|span|a|div|li|td|th|h[1-6]|label|button|strong|em|small|blockquote|figcaption|dt|dd|caption|b|i|u|mark|cite|code|pre|article|section|header|footer|aside|main|nav';
		// Match only tags that carry a style attribute, avoiding memory bloat on large style-free pages.
		$re   = '~<(' . $tags . ')\b([^>]*\bstyle\s*=[^>]*)>~i';
		if ( ! preg_match_all( $re, $masked, $matches, PREG_OFFSET_CAPTURE ) ) {
			return;
		}

		foreach ( $matches[0] as $i => $whole ) {
			$tag       = strtolower( $matches[1][ $i ][0] );
			$attrs_pos = $matches[2][ $i ][1];
			$attrs_len = strlen( $matches[2][ $i ][0] );
			$raw_attrs = substr( $html, $attrs_pos, $attrs_len );

			if ( false === stripos( $raw_attrs, 'style' ) || self::is_hidden_attrs( $raw_attrs ) ) {
				continue;
			}

			// Locate the style attribute value and its exact byte offset inside $html.
			if ( ! preg_match( '~(?<![\w:-])style\s*=\s*(?:"([^"]*)"|\'([^\']*)\')~i', $raw_attrs, $sm, PREG_OFFSET_CAPTURE ) ) {
				continue;
			}
			$style_val = '';
			$style_off = 0;
			if ( isset( $sm[1] ) && -1 !== $sm[1][1] ) {
				$style_val = $sm[1][0];
				$style_off = $attrs_pos + $sm[1][1];
			} elseif ( isset( $sm[2] ) && -1 !== $sm[2][1] ) {
				$style_val = $sm[2][0];
				$style_off = $attrs_pos + $sm[2][1];
			} else {
				continue;
			}

			// Parse declarations with offsets.
			$decls = self::parse_inline_style( $style_val );
			$has_c = isset( $decls['color'] );
			$has_b = isset( $decls['background-color'] ) || isset( $decls['background'] );
			if ( ! $has_c && ! $has_b ) {
				continue; // No inline color properties on this element.
			}

			$what = '<' . $tag . '> ' . self::short( $raw_attrs );
			if ( ! $has_c || ! $has_b ) {
				$out['skipped'][] = array(
					'fix'    => self::FIX_CONTRAST,
					'reason' => 'colors could not be read with certainty from inline styles',
					'detail' => $what,
				);
				continue;
			}

			$bg_decl = isset( $decls['background-color'] ) ? $decls['background-color'] : $decls['background'];
			$fg_rgb  = self::parse_css_color( $decls['color']['value'] );
			$bg_rgb  = self::parse_css_color( $bg_decl['value'] );
			if ( null === $fg_rgb || null === $bg_rgb ) {
				$out['skipped'][] = array(
					'fix'    => self::FIX_CONTRAST,
					'reason' => 'colors could not be read with certainty from inline styles',
					'detail' => $what,
				);
				continue;
			}

			$target = self::is_large_text_style( $decls ) ? 3.0 : 4.5;
			$ratio  = self::contrast_ratio( $fg_rgb, $bg_rgb );
			if ( $ratio >= $target ) {
				continue; // Already meets WCAG AA.
			}

			$new_rgb = self::adjust_color_for_contrast( $fg_rgb, $bg_rgb, $target );
			if ( null === $new_rgb ) {
				$out['skipped'][] = array(
					'fix'    => self::FIX_CONTRAST,
					'reason' => 'could not compute a WCAG AA replacement color',
					'detail' => $what,
				);
				continue;
			}

			$new_hex   = sprintf( '#%02x%02x%02x', $new_rgb[0], $new_rgb[1], $new_rgb[2] );
			$new_ratio = self::contrast_ratio( $new_rgb, $bg_rgb );
			$val_pos   = $style_off + $decls['color']['val_offset'];
			$val_len   = $decls['color']['val_len'];

			$edits[]          = array( $val_pos, $val_len, $new_hex );
			$out['changes'][] = array(
				'fix'    => self::FIX_CONTRAST,
				'before' => '<' . $tag . '> color:' . $decls['color']['value'] . ' on ' . $bg_decl['value'] . ' (' . number_format( $ratio, 2 ) . ':1)',
				'after'  => 'color:' . $new_hex . ' (' . number_format( $new_ratio, 2 ) . ':1)',
				'detail' => 'Text contrast adjusted',
			);
		}
	}

	/**
	 * Parse inline CSS declarations with exact byte offsets of each property's core value
	 * (excluding trailing !important so !important is preserved if present).
	 *
	 * @param string $style Raw style attribute content.
	 * @return array prop_name => [ 'value' => string, 'val_offset' => int, 'val_len' => int ]
	 */
	private static function parse_inline_style( $style ) {
		$out = array();
		if ( ! preg_match_all( '~(?:^|;)\s*([a-z-]+)\s*:\s*([^;]+)~i', $style, $m, PREG_OFFSET_CAPTURE ) ) {
			return $out;
		}
		foreach ( $m[1] as $i => $prop_match ) {
			$prop    = strtolower( $prop_match[0] );
			$raw_val = $m[2][ $i ][0];
			$raw_off = $m[2][ $i ][1];
			// Strip trailing whitespace and optional !important from the replaceable span.
			$clean = preg_replace( '~\s*!important\s*$~i', '', rtrim( $raw_val ) );
			$lead  = strlen( $clean ) - strlen( ltrim( $clean ) );
			$val   = ltrim( $clean );
			$out[ $prop ] = array(
				'value'      => $val,
				'val_offset' => $raw_off + $lead,
				'val_len'    => strlen( $val ),
			);
		}
		return $out;
	}

	/**
	 * Parse a solid CSS color (#rgb, #rrggbb, rgb(), opaque rgba(), or standard named color).
	 * Returns [r, g, b] (0..255) or null if uncomputable / transparent / gradient / image / var().
	 *
	 * @param string $val CSS color string.
	 * @return int[]|null
	 */
	private static function parse_css_color( $val ) {
		$v = strtolower( trim( $val ) );
		if ( '' === $v || false !== strpos( $v, 'var(' ) || false !== strpos( $v, 'url(' ) || false !== strpos( $v, 'gradient(' ) ) {
			return null;
		}
		if ( preg_match( '~^#([0-9a-f]{3})$~', $v, $m ) ) {
			return array(
				hexdec( $m[1][0] . $m[1][0] ),
				hexdec( $m[1][1] . $m[1][1] ),
				hexdec( $m[1][2] . $m[1][2] ),
			);
		}
		if ( preg_match( '~^#([0-9a-f]{6})$~', $v, $m ) ) {
			return array(
				hexdec( substr( $m[1], 0, 2 ) ),
				hexdec( substr( $m[1], 2, 2 ) ),
				hexdec( substr( $m[1], 4, 2 ) ),
			);
		}
		if ( preg_match( '~^rgb\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})\s*\)$~', $v, $m ) ) {
			$r = (int) $m[1];
			$g = (int) $m[2];
			$b = (int) $m[3];
			if ( $r <= 255 && $g <= 255 && $b <= 255 ) {
				return array( $r, $g, $b );
			}
			return null;
		}
		if ( preg_match( '~^rgba\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(1(?:\.0+)?)\s*\)$~', $v, $m ) ) {
			$r = (int) $m[1];
			$g = (int) $m[2];
			$b = (int) $m[3];
			if ( $r <= 255 && $g <= 255 && $b <= 255 ) {
				return array( $r, $g, $b );
			}
			return null;
		}
		$named = array(
			'black'     => array( 0, 0, 0 ),
			'white'     => array( 255, 255, 255 ),
			'gray'      => array( 128, 128, 128 ),
			'grey'      => array( 128, 128, 128 ),
			'silver'    => array( 192, 192, 192 ),
			'lightgray' => array( 211, 211, 211 ),
			'lightgrey' => array( 211, 211, 211 ),
			'darkgray'  => array( 169, 169, 169 ),
			'darkgrey'  => array( 169, 169, 169 ),
			'red'       => array( 255, 0, 0 ),
			'green'     => array( 0, 128, 0 ),
			'blue'      => array( 0, 0, 255 ),
			'yellow'    => array( 255, 255, 0 ),
			'navy'      => array( 0, 0, 128 ),
			'teal'      => array( 0, 128, 128 ),
			'maroon'    => array( 128, 0, 0 ),
			'purple'    => array( 128, 0, 128 ),
			'olive'     => array( 128, 128, 0 ),
			'lime'      => array( 0, 255, 0 ),
			'aqua'      => array( 0, 255, 255 ),
			'cyan'      => array( 0, 255, 255 ),
			'fuchsia'   => array( 255, 0, 255 ),
			'magenta'   => array( 255, 0, 255 ),
			'orange'    => array( 255, 165, 0 ),
		);
		return isset( $named[ $v ] ) ? $named[ $v ] : null;
	}

	/**
	 * Determine whether inline style explicitly qualifies as WCAG large text
	 * (>= 24px / 18pt, or >= 18.66px / 14pt and bold).
	 *
	 * @param array $decls Parsed inline style declarations.
	 * @return bool
	 */
	private static function is_large_text_style( array $decls ) {
		if ( ! isset( $decls['font-size'] ) ) {
			return false;
		}
		$fs = strtolower( trim( $decls['font-size']['value'] ) );
		$px = null;
		if ( preg_match( '~^(\d+(?:\.\d+)?)px$~', $fs, $m ) ) {
			$px = (float) $m[1];
		} elseif ( preg_match( '~^(\d+(?:\.\d+)?)pt$~', $fs, $m ) ) {
			$px = (float) $m[1] * ( 4.0 / 3.0 );
		}
		if ( null === $px ) {
			return false;
		}
		if ( $px >= 24.0 ) {
			return true;
		}
		$is_bold = false;
		if ( isset( $decls['font-weight'] ) ) {
			$fw = strtolower( trim( $decls['font-weight']['value'] ) );
			if ( 'bold' === $fw || 'bolder' === $fw || ( is_numeric( $fw ) && (int) $fw >= 700 ) ) {
				$is_bold = true;
			}
		}
		return $is_bold && $px >= 18.66;
	}

	/**
	 * WCAG 2.1 relative luminance for an RGB triple.
	 *
	 * @param int[] $rgb [r, g, b].
	 * @return float
	 */
	private static function relative_luminance( array $rgb ) {
		$lin = array();
		foreach ( $rgb as $c ) {
			$s     = $c / 255.0;
			$lin[] = ( $s <= 0.04045 ) ? ( $s / 12.92 ) : pow( ( $s + 0.055 ) / 1.055, 2.4 );
		}
		return 0.2126 * $lin[0] + 0.7152 * $lin[1] + 0.0722 * $lin[2];
	}

	/**
	 * WCAG 2.1 contrast ratio between two RGB triples.
	 *
	 * @param int[] $c1 [r, g, b].
	 * @param int[] $c2 [r, g, b].
	 * @return float
	 */
	public static function contrast_ratio( array $c1, array $c2 ) {
		$l1 = self::relative_luminance( $c1 );
		$l2 = self::relative_luminance( $c2 );
		$hi = max( $l1, $l2 );
		$lo = min( $l1, $l2 );
		return ( $hi + 0.05 ) / ( $lo + 0.05 );
	}

	/**
	 * Move foreground color minimally toward black or white until contrast_ratio >= target.
	 *
	 * @param int[] $fg     Original foreground [r, g, b].
	 * @param int[] $bg     Background [r, g, b].
	 * @param float $target Target WCAG AA ratio (4.5 or 3.0).
	 * @return int[]|null
	 */
	private static function adjust_color_for_contrast( array $fg, array $bg, $target ) {
		$candidates = array();
		foreach ( array( array( 0, 0, 0 ), array( 255, 255, 255 ) ) as $endpoint ) {
			if ( self::contrast_ratio( $endpoint, $bg ) < $target ) {
				continue;
			}
			$lo   = 0.0;
			$hi   = 1.0;
			$best = $endpoint;
			for ( $step = 0; $step < 24; $step++ ) {
				$mid = ( $lo + $hi ) / 2.0;
				$try = array(
					(int) round( $fg[0] + ( $endpoint[0] - $fg[0] ) * $mid ),
					(int) round( $fg[1] + ( $endpoint[1] - $fg[1] ) * $mid ),
					(int) round( $fg[2] + ( $endpoint[2] - $fg[2] ) * $mid ),
				);
				if ( self::contrast_ratio( $try, $bg ) >= $target ) {
					$best = $try;
					$hi   = $mid;
				} else {
					$lo = $mid;
				}
			}
			$dist         = ( $best[0] - $fg[0] ) ** 2 + ( $best[1] - $fg[1] ) ** 2 + ( $best[2] - $fg[2] ) ** 2;
			$candidates[] = array( 'rgb' => $best, 'dist' => $dist );
		}
		if ( empty( $candidates ) ) {
			return null;
		}
		usort(
			$candidates,
			static function ( $a, $b ) {
				return $a['dist'] <=> $b['dist'];
			}
		);
		return $candidates[0]['rgb'];
	}

	/**
	 * v2: Focus outline fix.
	 * Injects a zero-specificity :where(...:focus-visible) outline style before </head>.
	 * Because :where() has (0,0,0) specificity and uses no !important, it never removes or
	 * weakens any existing focus style, works with keyboard Tab, and does not change layout.
	 *
	 * @param string $html   Original.
	 * @param string $masked Masked.
	 * @param array  $edits  Edits (by reference).
	 * @param array  $out    Result (by reference).
	 * @return void
	 */
	private static function fix_focus( $html, $masked, array &$edits, array &$out ) {
		if ( false !== stripos( $html, 'id="webmax-one-click-focus"' ) ) {
			return; // Already present; safe to repeat.
		}
		if ( ! preg_match( '~</head\s*>~i', $masked, $m, PREG_OFFSET_CAPTURE ) ) {
			$out['skipped'][] = array(
				'fix'    => self::FIX_FOCUS,
				'reason' => 'no </head> tag to add focus style',
				'detail' => 'document',
			);
			return;
		}
		$style_tag = '<style id="webmax-one-click-focus">:where(a:focus-visible,button:focus-visible,input:focus-visible,select:focus-visible,textarea:focus-visible,summary:focus-visible,[tabindex]:not([tabindex="-1"]):focus-visible){outline:3px solid #005fcc;outline-offset:2px;}</style>';
		$edits[]   = array( $m[0][1], 0, $style_tag );

		$out['changes'][] = array(
			'fix'    => self::FIX_FOCUS,
			'before' => '</head> (no WebMax focus outline)',
			'after'  => '<style id="webmax-one-click-focus">…</style>',
			'detail' => 'Keyboard focus outline style added',
		);
	}

	/**
	 * Short, safe description of a tag's attributes for logs.
	 *
	 * @param string $attrs Attribute text.
	 * @return string
	 */
	private static function short( $attrs ) {
		$s = trim( preg_replace( '~\s+~', ' ', $attrs ) );
		return strlen( $s ) > 120 ? substr( $s, 0, 117 ) . '...' : $s;
	}

	/**
	 * One part of a URL without needing WordPress.
	 *
	 * @param string $url  URL.
	 * @param string $part Part name.
	 * @return string
	 */
	private static function url_part( $url, $part ) {
		$p = parse_url( trim( $url ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- engine must run without WordPress.
		return ( is_array( $p ) && isset( $p[ $part ] ) ) ? (string) $p[ $part ] : '';
	}
}
