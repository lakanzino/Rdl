<?php
/**
 * سئوی فنی: توضیح متا، تگ‌های اشتراک‌گذاری، داده‌ی ساختاریافته، نقشه‌ی راهنما،
 * مقالات مرتبط و صفحه‌ی ۴۰۴.
 *
 * اگر یکی از افزونه‌های سئو (Yoast، Rank Math، AIOSEO، SEOPress) فعال باشد،
 * همه‌ی این خروجی‌ها کنار می‌روند تا چیزی دوباره ساخته نشود.
 *
 * @package dlc-child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * آیا افزونه‌ی سئو فعال است؟
 */
function dlc_seo_plugin_active() {
	return defined( 'WPSEO_VERSION' )
		|| defined( 'RANK_MATH_VERSION' )
		|| defined( 'AIOSEO_VERSION' )
		|| defined( 'SEOPRESS_VERSION' );
}

/**
 * توضیح کوتاه صفحه (حدود ۱۶۰ نویسه).
 */
function dlc_seo_description() {
	$description = '';

	if ( is_singular() && has_excerpt() ) {
		$description = get_the_excerpt();
	} elseif ( is_front_page() || is_home() ) {
		$description = get_bloginfo( 'description' );
	} elseif ( is_singular() ) {
		$post        = get_queried_object();
		$description = $post instanceof WP_Post ? wp_trim_words( wp_strip_all_tags( $post->post_content ), 40, '…' ) : '';
	} elseif ( is_category() || is_tag() ) {
		$description = wp_strip_all_tags( term_description() );
	}

	$description = trim( wp_strip_all_tags( (string) $description ) );
	if ( '' === $description ) {
		$description = 'آموزشگاه زبان انگلیسی DLC در دورود، لرستان — آموزش مکالمه و آمادگی آیلتس با مسیر سطح‌بندی‌شده.';
	}
	return wp_html_excerpt( $description, 160, '…' );
}

/**
 * نشانی تصویر اشتراک‌گذاری صفحه.
 */
function dlc_seo_image() {
	if ( is_singular() && has_post_thumbnail() ) {
		$src = wp_get_attachment_image_src( get_post_thumbnail_id(), 'dlc-og' );
		if ( $src ) {
			return $src[0];
		}
	}
	return DLC_CHILD_URI . 'assets/img/og-default.jpg';
}

/**
 * اندازه‌ی تصویر اشتراک‌گذاری ۱۲۰۰×۶۳۰.
 */
function dlc_seo_image_sizes() {
	add_image_size( 'dlc-og', 1200, 630, true );
}
add_action( 'after_setup_theme', 'dlc_seo_image_sizes' );

/**
 * توضیح متا، canonical، Open Graph و Twitter Card.
 */
function dlc_seo_head() {
	$description = dlc_seo_description();
	$title       = is_front_page() ? get_bloginfo( 'name' ) . ' — ' . dlc_brand_slogan() : wp_get_document_title();
	$url         = is_singular() ? (string) get_permalink() : home_url( add_query_arg( array(), $GLOBALS['wp']->request ) );
	$image       = dlc_seo_image();

	printf( '<meta name="description" content="%s">' . "\n", esc_attr( $description ) );

	if ( dlc_seo_plugin_active() ) {
		return;
	}

	printf( '<link rel="canonical" href="%s">' . "\n", esc_url( $url ) );
	printf( '<meta property="og:locale" content="fa_IR">' . "\n" );
	printf( '<meta property="og:type" content="%s">' . "\n", is_singular( 'post' ) ? 'article' : 'website' );
	printf( '<meta property="og:site_name" content="%s">' . "\n", esc_attr( get_bloginfo( 'name' ) ) );
	printf( '<meta property="og:title" content="%s">' . "\n", esc_attr( $title ) );
	printf( '<meta property="og:description" content="%s">' . "\n", esc_attr( $description ) );
	printf( '<meta property="og:url" content="%s">' . "\n", esc_url( $url ) );
	printf( '<meta property="og:image" content="%s">' . "\n", esc_url( $image ) );
	printf( '<meta property="og:image:width" content="1200">' . "\n" );
	printf( '<meta property="og:image:height" content="630">' . "\n" );
	printf( '<meta name="twitter:card" content="summary_large_image">' . "\n" );
	printf( '<meta name="twitter:title" content="%s">' . "\n", esc_attr( $title ) );
	printf( '<meta name="twitter:description" content="%s">' . "\n", esc_attr( $description ) );
	printf( '<meta name="twitter:image" content="%s">' . "\n", esc_url( $image ) );
}
add_action( 'wp_head', 'dlc_seo_head', 2 );

/**
 * تاریخ‌های مقاله در Open Graph.
 */
function dlc_seo_article_meta() {
	if ( dlc_seo_plugin_active() || ! is_singular( 'post' ) ) {
		return;
	}
	printf( '<meta property="article:published_time" content="%s">' . "\n", esc_attr( (string) get_the_date( 'c' ) ) );
	printf( '<meta property="article:modified_time" content="%s">' . "\n", esc_attr( (string) get_the_modified_date( 'c' ) ) );
	printf( '<meta property="article:author" content="%s">' . "\n", esc_attr( DLC_AUTHOR_NAME ) );
}
add_action( 'wp_head', 'dlc_seo_article_meta', 3 );

/**
 * داده‌ی ساختاریافته: Organization، WebSite، Article، FAQPage، Course، BreadcrumbList.
 */
function dlc_seo_json_ld() {
	if ( dlc_seo_plugin_active() ) {
		return;
	}

	$site = array(
		'@type'       => 'EducationalOrganization',
		'@id'         => home_url( '/#organization' ),
		'name'        => 'DLC — Dream Language Center',
		'alternateName' => get_bloginfo( 'name' ),
		'url'         => home_url( '/' ),
		'logo'        => DLC_CHILD_URI . 'assets/img/icon-512.png',
		'image'       => DLC_CHILD_URI . 'assets/img/og-default.jpg',
		'description' => 'آموزشگاه زبان انگلیسی در دورود، لرستان؛ آموزش مکالمه و آمادگی آزمون‌های بین‌المللی.',
		'slogan'      => dlc_brand_slogan(),
		'address'     => array(
			'@type'           => 'PostalAddress',
			'addressLocality' => 'دورود',
			'addressRegion'   => 'لرستان',
			'addressCountry'  => 'IR',
		),
		'areaServed'  => array(
			'@type' => 'City',
			'name'  => 'دورود',
		),
		'founder'     => array(
			'@type' => 'Person',
			'name'  => DLC_AUTHOR_NAME,
			'jobTitle' => DLC_AUTHOR_ROLE,
		),
	);

	$graph = array( $site );

	$graph[] = array(
		'@type'     => 'WebSite',
		'@id'       => home_url( '/#website' ),
		'url'       => home_url( '/' ),
		'name'      => get_bloginfo( 'name' ),
		'inLanguage' => 'fa-IR',
		'publisher' => array( '@id' => home_url( '/#organization' ) ),
		'potentialAction' => array(
			'@type'       => 'SearchAction',
			'target'      => home_url( '/?s={search_term_string}' ),
			'query-input' => 'required name=search_term_string',
		),
	);

	// نقشه‌ی راهنما + Article در مقاله‌ها و برگه‌ها.
	if ( is_singular() ) {
		$post  = get_queried_object();
		$title = wp_strip_all_tags( get_the_title() );
		$crumbs = array(
			array( '@type' => 'ListItem', 'position' => 1, 'name' => 'صفحه نخست', 'item' => home_url( '/' ) ),
		);
		if ( is_singular( 'post' ) ) {
			$cats = get_the_category();
			if ( $cats ) {
				$crumbs[] = array(
					'@type'    => 'ListItem',
					'position' => 2,
					'name'     => $cats[0]->name,
					'item'     => get_category_link( $cats[0] ),
				);
			}
			$crumbs[] = array( '@type' => 'ListItem', 'position' => count( $crumbs ) + 1, 'name' => $title, 'item' => get_permalink() );

			$graph[] = array(
				'@type'            => 'Article',
				'@id'              => get_permalink() . '#article',
				'headline'         => $title,
				'description'      => dlc_seo_description(),
				'image'            => array( dlc_seo_image() ),
				'datePublished'    => get_the_date( 'c' ),
				'dateModified'     => get_the_modified_date( 'c' ),
				'inLanguage'       => 'fa-IR',
				'mainEntityOfPage' => array( '@type' => 'WebPage', '@id' => get_permalink() ),
				'author'           => array(
					'@type'    => 'Person',
					'name'     => DLC_AUTHOR_NAME,
					'jobTitle' => DLC_AUTHOR_ROLE,
					'url'      => get_author_posts_url( (int) $post->post_author ),
				),
				'publisher'        => array( '@id' => home_url( '/#organization' ) ),
				'isPartOf'         => array( '@id' => home_url( '/#website' ) ),
			);
		} else {
			$crumbs[] = array( '@type' => 'ListItem', 'position' => count( $crumbs ) + 1, 'name' => $title, 'item' => get_permalink() );
		}

		$graph[] = array(
			'@type'           => 'BreadcrumbList',
			'@id'             => get_permalink() . '#breadcrumb',
			'itemListElement' => $crumbs,
		);
	}

	// پرسش‌های متداول برگه‌ی «پرسش‌های متداول» و برگه‌ی تعیین سطح.
	$faq = dlc_seo_faq_pairs();
	if ( $faq ) {
		$graph[] = array(
			'@type'      => 'FAQPage',
			'@id'        => get_permalink() . '#faq',
			'mainEntity' => array_map(
				function ( $pair ) {
					return array(
						'@type'          => 'Question',
						'name'           => $pair[0],
						'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $pair[1] ),
					);
				},
				$faq
			),
		);
	}

	$json = wp_json_encode(
		array( '@context' => 'https://schema.org', '@graph' => $graph ),
		JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
	);
	echo '<script type="application/ld+json">' . $json . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
add_action( 'wp_head', 'dlc_seo_json_ld', 20 );

/**
 * پرسش و پاسخ‌های برگه‌ی جاری (برای FAQPage).
 *
 * @return array آرایه‌ای از [پرسش، پاسخ].
 */
function dlc_seo_faq_pairs() {
	if ( ! is_singular() || ! function_exists( 'dlc_setup_find' ) ) {
		return array();
	}
	$current = get_queried_object_id();
	$faq_id  = dlc_setup_find( 'faq' );
	$level   = dlc_setup_find( 'level-test' );

	if ( $faq_id && $current === $faq_id ) {
		return array(
			array( 'آموزشگاه کجاست؟', 'دورود، لرستان. نشانی دقیق در برگه‌ی تماس با ما اعلام می‌شود.' ),
			array( 'چطور ثبت‌نام کنم؟', 'از برگه‌ی تماس با ما پیام بدهید یا در کلاس تعیین سطح شرکت کنید تا مسیر و زمان کلاس هماهنگ شود.' ),
			array( 'از کجا بدانم سطح من چیست؟', 'با آزمون آنلاین تعیین سطح، در حدود دو دقیقه سطح شما مشخص می‌شود.' ),
			array( 'هیچ پیش‌زمینه‌ای ندارم؛ می‌توانم شرکت کنم؟', 'بله. سطح Starter (A1) برای کسانی است که از پایه شروع می‌کنند.' ),
			array( 'چه دوره‌هایی برگزار می‌شود؟', 'دوره‌ها از سطح Starter (A1) تا Upper-Intermediate (B2) و کلاس آمادگی آیلتس.' ),
		);
	}

	if ( $level && $current === $level ) {
		return array(
			array( 'آزمون تعیین سطح چقدر طول می‌کشد؟', '۱۵ پرسش چهارگزینه‌ای است و حدود دو دقیقه وقت می‌گیرد؛ ثبت‌نام لازم ندارد.' ),
			array( 'آیا می‌توانم آزمون را دوباره بدهم؟', 'بله، هر وقت خواستید می‌توانید آزمون را از ابتدا تکرار کنید.' ),
			array( 'نتیجه‌ی آزمون قطعی است؟', 'نتیجه یک برآورد از سطح شماست. در جلسه‌ی اول کلاس، مدرس سطح را دقیق‌تر بررسی می‌کند.' ),
		);
	}

	return array();
}

/**
 * robots.txt: اجازه‌ی خزش برای گوگل و همه‌ی خزنده‌ها + نشانی نقشه‌ی سایت.
 *
 * اگر جایی (مثلاً تنظیمات «نمایش به موتورهای جستجو») کل سایت بسته شده باشد،
 * این فیلتر آن را باز می‌کند؛ چون هدف سایت دیده‌شدن در گوگل است.
 *
 * @param string $output خروجی پیش‌فرض وردپرس.
 * @param bool   $public آیا سایت عمومی است.
 */
function dlc_seo_robots_txt( $output, $public ) {
	$rules = array(); // قاعده‌هایی که از خروجی پیش‌فرض نگه می‌داریم (مثل قاعده‌ی افزونه‌ها).

	foreach ( preg_split( '/\\R/', (string) $output ) as $line ) {
		$trim = trim( $line );
		if ( '' === $trim || 0 === stripos( $trim, 'user-agent:' ) || 0 === stripos( $trim, 'sitemap:' ) || '#' === $trim[0] ) {
			continue;
		}
		// «Disallow: /» تنها یعنی کل سایت بسته است؛ آن را دور می‌ریزیم.
		if ( preg_match( '#^disallow:\\s*/\\s*$#i', $trim ) ) {
			continue;
		}
		if ( preg_match( '#^(allow|disallow):#i', $trim ) ) {
			$rules[ strtolower( $trim ) ] = $trim;
		}
	}

	$ours = array(
		'allow: /'                                  => 'Allow: /',
		'allow: /wp-content/uploads/'               => 'Allow: /wp-content/uploads/',
		'allow: /wp-content/themes/dlc-child/assets/' => 'Allow: /wp-content/themes/dlc-child/assets/',
		'disallow: /wp-admin/'                      => 'Disallow: /wp-admin/',
		'allow: /wp-admin/admin-ajax.php'           => 'Allow: /wp-admin/admin-ajax.php',
		'disallow: /?s='                            => 'Disallow: /?s=',
		'disallow: /*?replytocom='                  => 'Disallow: /*?replytocom=',
	);

	$group = array( 'User-agent: *' );
	foreach ( $ours as $key => $line ) {
		$group[] = $line;
		unset( $rules[ $key ] );
	}
	// قاعده‌های باقی‌مانده (معمولاً از افزونه‌ها) هم داخل همین گروه می‌آیند.
	foreach ( $rules as $line ) {
		$group[] = $line;
	}

	// گروه‌های اختصاصی خزنده‌ها: روشن‌کردن صریح index برای صفحاتی که
	// خطای «noindex detected» می‌دهند، بدون بستن مسیرهای مدیریتی.
	$crawlers = array( 'Googlebot', 'Googlebot-Image', 'Bingbot', 'YandexBot' );
	$lines    = $group;
	foreach ( $crawlers as $bot ) {
		$lines[] = '';
		$lines[] = 'User-agent: ' . $bot;
		$lines[] = 'Allow: /';
		$lines[] = 'Disallow: /wp-admin/';
	}
	$lines[] = '';
	$lines[] = 'Sitemap: ' . home_url( '/wp-sitemap.xml' );

	return implode( "\n", $lines ) . "\n";
}
add_filter( 'robots_txt', 'dlc_seo_robots_txt', 20, 2 );

/**
 * حذف noindex از برگه‌ها و مقاله‌های عمومی (اگر جایی به‌اشتباه روشن شده باشد).
 *
 * @param array $robots دستورهای robots.
 */
function dlc_seo_allow_index( $robots ) {
	if ( ! empty( $robots['index'] ) && ! empty( $robots['follow'] ) && 2 === count( $robots ) ) {
		// همین حالا index,follow است؛ دوباره‌نویسی لازم نیست.
		return $robots;
	}
	if ( is_admin() || is_search() || is_404() ) {
		// صفحه‌ی ۴۰۴ هم نباید در نتایج بیاید.
		if ( is_404() ) {
			unset( $robots['index'], $robots['follow'] );
			$robots['noindex'] = true;
			$robots['follow']  = true;
		}
		return $robots;
	}
	if ( is_singular() || is_front_page() || is_home() || is_archive() ) {
		unset( $robots['noindex'], $robots['nofollow'] );
		$robots['index']  = true;
		$robots['follow'] = true;
	}
	return $robots;
}
add_filter( 'wp_robots', 'dlc_seo_allow_index', 20 );

/**
 * حذف کلیدواژه‌های منفی که آسترا یا افزونه‌ها روی صفحه می‌گذارند
 * (مثل noindex روی برگه‌ی نخست). برای صفحه‌های عمومی فقط index,follow می‌ماند.
 *
 * @param array $robots دستورهای robots.
 * @return array
 */
function dlc_seo_clean_keywords( $robots ) {
	if ( is_admin() || is_404() || is_search() ) {
		return $robots;
	}
	if ( ! ( is_singular() || is_front_page() || is_home() || is_archive() ) ) {
		return $robots;
	}
	unset(
		$robots['noindex'],
		$robots['nofollow'],
		$robots['noarchive'],
		$robots['noimageindex'],
		$robots['nosnippet'],
		$robots['notranslate']
	);
	// پیش‌نمایش بزرگ تصویر در نتایج گوگل بماند؛ فقط دستورهای «نباش» پاک می‌شوند.
	if ( empty( $robots['max-image-preview'] ) ) {
		$robots['max-image-preview'] = 'large';
	}
	$robots['index']  = true;
	$robots['follow'] = true;
	return $robots;
}
add_filter( 'wp_robots', 'dlc_seo_clean_keywords', 21 );

/**
 * همان اصلاح برای متای robots خودِ رنک‌مث و یواست.
 *
 * این افزونه‌ها متای robots را با فیلتر خودشان و خارج از `wp_robots` چاپ می‌کنند؛
 * پس فیلتر وردپرس روی آن‌ها اثری ندارد و باید فیلتر اختصاصی خودشان را هم بگیریم.
 * رنک‌مث مقدارها را به شکل `$robots['index'] = 'noindex'` نگه می‌دارد.
 *
 * @param array $robots دستورهای robots.
 * @return array
 */
function dlc_seo_plugin_robots( $robots ) {
	if ( ! is_array( $robots ) ) {
		return $robots;
	}
	if ( is_admin() || is_404() || is_search() || is_preview() ) {
		return $robots;
	}
	if ( ! ( is_singular() || is_front_page() || is_home() || is_archive() ) ) {
		return $robots;
	}
	foreach ( array_keys( $robots ) as $key ) {
		if ( in_array( (string) $robots[ $key ], array( 'noindex', 'nofollow', 'noarchive', 'noimageindex' ), true ) ) {
			unset( $robots[ $key ] );
		}
	}
	unset( $robots['noindex'], $robots['nofollow'], $robots['noarchive'], $robots['noimageindex'] );
	// max-image-preview را دست نمی‌زنیم؛ رنک‌مث خودش بعد از این فیلتر
	// `max-image-preview:large` را در قالب درست اضافه می‌کند.
	$robots['index']  = 'index';
	$robots['follow'] = 'follow';
	return $robots;
}
add_filter( 'rank_math/frontend/robots', 'dlc_seo_plugin_robots', 99 );

/**
 * همان اصلاح برای یواست؛ ساختار آرایه‌اش فهرستی است نه کلید‑مقدار
 * (مثل array( 'noindex', 'follow' )).
 *
 * @param array $robots دستورهای robots.
 * @return array
 */
function dlc_seo_yoast_robots( $robots ) {
	if ( ! is_array( $robots ) ) {
		return $robots;
	}
	if ( is_admin() || is_404() || is_search() || is_preview() ) {
		return $robots;
	}
	if ( ! ( is_singular() || is_front_page() || is_home() || is_archive() ) ) {
		return $robots;
	}
	$clean = array();
	foreach ( $robots as $key => $value ) {
		$name = is_string( $value ) ? strtolower( $value ) : strtolower( (string) $key );
		if ( in_array( $name, array( 'noindex', 'nofollow', 'noarchive', 'noimageindex', 'nosnippet' ), true ) ) {
			continue;
		}
		$clean[] = $value;
	}
	if ( ! in_array( 'index', $clean, true ) ) {
		$clean[] = 'index';
	}
	if ( ! in_array( 'follow', $clean, true ) ) {
		$clean[] = 'follow';
	}
	return array_values( array_unique( $clean ) );
}
add_filter( 'wpseo_robots_array', 'dlc_seo_yoast_robots', 99 );

/**
 * پیام کوتاه در پیشخوان اگر «نمایش در موتورهای جستجو» خاموش باشد.
 *
 * این پیام به‌جای حدس زدن، دلیل واقعی noindex را نشان می‌دهد؛ بیشتر سایت‌هایی
 * که در ابزارها «noindex» می‌بینند، همین تیک را خاموش دارند یا ردیف
 * blog_public در دیتابیس‌شان صفر است.
 */
function dlc_seo_index_notice() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( ! function_exists( 'dlc_setup_blog_public_off' ) || ! dlc_setup_blog_public_off() ) {
		return;
	}
	echo '<div class="notice notice-warning"><p><strong>سایت برای موتورهای جستجو بسته است.</strong> ';
	echo 'تنظیمات ← خواندن ← تیک «تشویق موتورهای جستجو به ایندکس این سایت» را روشن و ذخیره کنید، یا از ';
	echo '<a href="' . esc_url( admin_url( 'themes.php?page=' . DLC_SETUP_PAGE ) ) . '">راه‌اندازی DLC</a> دکمه‌ی راه‌اندازی را بزنید ';
	echo '(این کار تیک را خودکار روشن می‌کند).</p></div>';
}
add_action( 'admin_notices', 'dlc_seo_index_notice' );

/**
 * پاک‌کردن هشدار اشتباهِ رنک‌مث: «سایت روی No Index است».
 *
 * ریشه‌ی مشکل در خودِ افزونه است: کلاس Watcher این هشدار را به
 * `update_option_blog_public` وصل کرده و مقدارش را «مقدار قبلی» گزینه می‌گیرد
 * (اکشن‌های update_option_* اول آرگومان قدیمی را می‌فرستند). نتیجه:
 *   – با روشن‌کردن تیک (تغییر ۰ به ۱) هشدار پاک می‌شود؛
 *   – با هر بار ذخیره‌ی صفحه‌ی «تنظیمات ← خواندن» در حالتی که تیک از قبل
 *     روشن است (قدیمی = ۱) هشدار noindex دوباره ساخته می‌شود.
 * یعنی دقیقاً همان چیزی که کاربر می‌بیند: تیک عدم ایندکس خاموش است، ولی
 * پیام «سایت ایندکس نمی‌شود» بالای پیشخوان نشسته و با هر ذخیره برمی‌گردد.
 *
 * راه‌حل: تا وقتی `blog_public` واقعاً روشن است، این هشدار را هم از حافظه‌ی
 * افزونه (تا همین صفحه هم آن را نشان ندهد) و هم از گزینه‌ی ذخیره‌شده حذف
 * می‌کنیم — بعد از نوشتن رنک‌مث، در انتهای درخواست.
 */
function dlc_seo_clear_stale_index_notice() {
	// فقط وقتی سایت واقعاً بسته است، جای این هشدار است؛ در غیر این صورت کهنه است.
	if ( ! function_exists( 'dlc_setup_blog_public_off' ) || dlc_setup_blog_public_off() ) {
		return;
	}

	// ۱) حافظه‌ی افزونه (اگر در این درخواست بارگذاری شده باشد).
	if ( function_exists( 'rank_math' ) ) {
		$rank_math = rank_math();
		if ( is_object( $rank_math ) && isset( $rank_math->notification ) && is_object( $rank_math->notification ) ) {
			$rank_math->notification->remove_by_id( 'search_engine_visibility' );
		}
	}

	// ۲) گزینه‌ی ذخیره‌شده تا در درخواست بعدی هم برنگردد.
	$stored = get_option( 'rank_math_notifications' );
	if ( ! is_array( $stored ) || ! $stored ) {
		return;
	}
	$kept = array();
	foreach ( $stored as $row ) {
		$id = isset( $row['options']['id'] ) ? (string) $row['options']['id'] : '';
		if ( 'search_engine_visibility' === $id ) {
			continue;
		}
		$kept[] = $row;
	}
	if ( count( $kept ) === count( $stored ) ) {
		return;
	}
	// احتمال حلقه‌ی بازگشتی صفر نیست؛ فقط یک بار در هر درخواست بنویس.
	static $written = false;
	if ( $written ) {
		return;
	}
	$written = true;
	if ( $kept ) {
		update_option( 'rank_math_notifications', $kept );
	} else {
		delete_option( 'rank_math_notifications' );
	}
}

// پیش از نمایش اعلان‌ها (تا خودِ همین صفحه پاک شود) و بعد از ذخیره‌سازی رنک‌مث.
add_action( 'admin_init', 'dlc_seo_clear_stale_index_notice', 20 );
add_action( 'shutdown', 'dlc_seo_clear_stale_index_notice', 20 );

/**
 * نقشه‌ی راهنما (breadcrumb) بالای محتوای برگه‌ها و مقاله‌ها.
 *
 * @param string $content محتوای نوشته.
 */
function dlc_seo_breadcrumb( $content ) {
	if ( ! is_singular() || is_front_page() ) {
		return $content;
	}
	if ( ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}

	$items = array( '<a href="' . esc_url( home_url( '/' ) ) . '">صفحه نخست</a>' );
	if ( is_singular( 'post' ) ) {
		$cats = get_the_category();
		if ( $cats ) {
			$items[] = '<a href="' . esc_url( (string) get_category_link( $cats[0] ) ) . '">' . esc_html( $cats[0]->name ) . '</a>';
		}
	}
	$items[] = '<span aria-current="page">' . esc_html( wp_strip_all_tags( get_the_title() ) ) . '</span>';

	return '<nav class="dlc-breadcrumb" aria-label="مسیر صفحه">' . implode( '<span class="dlc-breadcrumb__sep" aria-hidden="true">/</span>', $items ) . '</nav>' . $content;
}
add_filter( 'the_content', 'dlc_seo_breadcrumb', 5 );

/**
 * بلوک «مقالات مرتبط» در پایان مقاله.
 *
 * @param string $content محتوای نوشته.
 */
function dlc_seo_related( $content ) {
	if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}

	$cats = wp_get_post_categories( get_the_ID() );
	$args = array(
		'post__not_in'        => array( get_the_ID() ),
		'posts_per_page'      => 3,
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	);
	if ( $cats ) {
		$args['category__in'] = $cats;
	}
	$related = new WP_Query( $args );
	if ( ! $related->have_posts() ) {
		return $content;
	}

	$html = '<nav class="dlc-related" aria-label="مقالات مرتبط"><p class="dlc-related__title">ادامه‌ی خواندن</p><ul class="dlc-related__list">';
	while ( $related->have_posts() ) {
		$related->the_post();
		$html .= '<li><a href="' . esc_url( (string) get_permalink() ) . '">' . esc_html( get_the_title() ) . '</a></li>';
	}
	wp_reset_postdata();
	$html .= '</ul>';

	$blog = function_exists( 'dlc_setup_find' ) ? dlc_setup_find( 'blog' ) : 0;
	if ( $blog ) {
		$html .= '<p class="dlc-related__all"><a href="' . esc_url( (string) get_permalink( $blog ) ) . '">همه‌ی مقالات</a></p>';
	}
	$html .= '</nav>';

	return $content . $html;
}
add_filter( 'the_content', 'dlc_seo_related', 15 );

/**
 * صفحه‌ی ۴۰۴ دوستانه: جستجو، دوره‌ها، مقالات و تعیین سطح.
 */
function dlc_seo_404_content() {
	if ( ! is_404() ) {
		return;
	}
	$courses = function_exists( 'dlc_setup_find' ) ? dlc_setup_find( 'courses' ) : 0;
	$blog    = function_exists( 'dlc_setup_find' ) ? dlc_setup_find( 'blog' ) : 0;
	$level   = function_exists( 'dlc_setup_find' ) ? dlc_setup_find( 'level-test' ) : 0;
	?>
	<div class="dlc-404">
		<p class="dlc-eyebrow">Error 404</p>
		<h1>این صفحه پیدا نشد</h1>
		<p class="dlc-lead">شاید نشانی عوض شده باشد. از این‌جا ادامه بدهید:</p>
		<div class="dlc-404__search"><?php get_search_form(); ?></div>
		<ul class="dlc-404__links">
			<?php if ( $courses ) : ?>
				<li><a href="<?php echo esc_url( (string) get_permalink( $courses ) ); ?>">دوره‌ها و برنامه‌ی آموزشی</a></li>
			<?php endif; ?>
			<?php if ( $level ) : ?>
				<li><a href="<?php echo esc_url( (string) get_permalink( $level ) ); ?>">آزمون تعیین سطح (۲ دقیقه)</a></li>
			<?php endif; ?>
			<?php if ( $blog ) : ?>
				<li><a href="<?php echo esc_url( (string) get_permalink( $blog ) ); ?>">مقالات آموزشی</a></li>
			<?php endif; ?>
			<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>">صفحه نخست</a></li>
		</ul>
	</div>
	<?php
}

/**
 * وقتی برگه‌ی «مقالات» به‌عنوان برگه‌ی نوشته‌ها تنظیم شده، آسترا عنوان برگه را
 * بالای محتوا چاپ می‌کند؛ اگر پیدا نبود، یک h1 پنهانِ خوانا با همان عنوان لازم است
 * تا هر صفحه یک h1 داشته باشد.
 */
function dlc_seo_blog_heading() {
	if ( (int) get_option( 'page_for_posts' ) === 0 || ! is_home() ) {
		return;
	}
	$id    = (int) get_option( 'page_for_posts' );
	$title = get_the_title( $id );
	if ( '' === trim( (string) $title ) ) {
		return;
	}
	echo '<header class="dlc-blog-title"><h1>' . esc_html( $title ) . '</h1></header>';
}
add_action( 'astra_primary_content_top', 'dlc_seo_blog_heading', 5 );
