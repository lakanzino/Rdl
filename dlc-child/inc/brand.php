<?php
/**
 * هویت بصری: لوگو، شعار، آیکن سایت و بلوک معرفی در پاورقی.
 *
 * فایل‌های تصویری از `tools/make-logo.cjs` ساخته می‌شوند:
 *   logo-mark.png / logo-mark@2x.webp  (نشان DLC، زمینه‌ی شفاف)
 *   icon-*.png, apple-touch-icon.png, favicon-32.png
 *   og-default.jpg  (تصویر اشتراک‌گذاری ۱۲۰۰×۶۳۰)
 *
 * @package dlc-child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * نام کامل برند و شعارها.
 */
function dlc_brand_name() {
	return 'Dream Language Center';
}

function dlc_brand_short() {
	return 'DLC';
}

/**
 * شعار سایت (زیرنویس برند).
 */
function dlc_brand_slogan() {
	return 'انگلیسی را مثل زبان مادری صحبت کن';
}

/**
 * شعار سه‌کلمه‌ای لوگو.
 */
function dlc_brand_motto() {
	return 'Learn · Communicate · Grow';
}

/**
 * آدرس یک فایل تصویری داخل قالب.
 *
 * @param string $file نام فایل.
 */
function dlc_brand_asset( $file ) {
	return DLC_CHILD_URI . 'assets/img/' . $file;
}

/**
 * نسخه‌ی متنی شعار برای عنوان و توضیح سایت.
 */
function dlc_brand_title_suffix() {
	return 'آموزشگاه زبان انگلیسی در دورود، لرستان';
}

/**
 * نشان DLC (بدون نوشته) به‌شکل تصویر واکنش‌گرا.
 *
 * در سربرگ و پاورقی، نشان در کنار متن HTML می‌آید تا در اندازه‌های کوچک
 * خوانا بماند؛ متنِ داخل فایل تصویری در ارتفاع کم ناخوانا می‌شود.
 *
 * @param int  $height ارتفاع نمایش (پیکسل).
 * @param bool $lazy   بارگذاری تنبل.
 * @param bool $deco   تزئینی است (alt خالی).
 */
function dlc_brand_mark_img( $height = 46, $lazy = false, $deco = false ) {
	$width   = (int) round( $height * 1.537 ); // نسبت تصویر برش‌خورده: ۸۸۲×۵۷۴.
	$loading = $lazy ? ' loading="lazy"' : '';
	$alt     = $deco ? '' : 'DLC — ' . dlc_brand_name();
	$aria    = $deco ? ' aria-hidden="true"' : '';

	return sprintf(
		'<picture class="dlc-logo__img"><source type="image/webp" srcset="%1$s"><img src="%2$s" width="%3$d" height="%4$d" alt="%5$s" decoding="async"%6$s%7$s></picture>',
		esc_url( dlc_brand_asset( 'logo-mark@2x.webp' ) ),
		esc_url( dlc_brand_asset( 'logo-mark.png' ) ),
		$width,
		$height,
		esc_attr( $alt ),
		$aria,
		$loading
	);
}

/**
 * جایگزینی لوگوی آسترا با نشان DLC در سربرگ سایت.
 *
 * فقط نشان می‌آید؛ نام و شعار در سربرگ تکرار نمی‌شوند تا نوار بالا مینیمال و
 * همیشه یک‌خطی بماند (شعار در پاورقی و توضیح سایت هست).
 *
 * @param string $html نشانه‌گذاری فعلی آسترا.
 */
function dlc_brand_header_logo( $html ) {
	if ( is_customize_preview() ) {
		return $html;
	}
	return sprintf(
		'<a href="%1$s" class="dlc-logo" rel="home" aria-label="%2$s">%3$s</a>',
		esc_url( home_url( '/' ) ),
		esc_attr( get_bloginfo( 'name' ) . ' — ' . dlc_brand_slogan() ),
		dlc_brand_mark_img( 44 )
	);
}
add_filter( 'astra_logo', 'dlc_brand_header_logo' );

/**
 * آیکن سایت و رنگ نوار مرورگر.
 */
function dlc_brand_head() {
	printf(
		'<link rel="icon" href="%1$s" sizes="any">' . "\n"
		. '<link rel="icon" type="image/png" sizes="32x32" href="%2$s">' . "\n"
		. '<link rel="apple-touch-icon" href="%3$s">' . "\n"
		. '<meta name="theme-color" content="%4$s">' . "\n",
		esc_url( dlc_brand_asset( 'icon-512.png' ) ),
		esc_url( dlc_brand_asset( 'favicon-32.png' ) ),
		esc_url( dlc_brand_asset( 'apple-touch-icon.png' ) ),
		'#14243A'
	);
}
add_action( 'wp_head', 'dlc_brand_head', 3 );

/**
 * لینک‌های ضروری پاورقی.
 *
 * @return array<string,string> عنوان => نشانی.
 */
function dlc_brand_footer_links() {
	$out  = array();
	$keys = array(
		'courses'    => 'دوره‌ها',
		'level-test' => 'تعیین سطح',
		'blog'       => 'مقالات',
		'about'      => 'درباره ما',
		'contact'    => 'تماس با ما',
		'faq'        => 'پرسش‌های متداول',
	);
	foreach ( $keys as $key => $label ) {
		$id = function_exists( 'dlc_setup_find' ) ? dlc_setup_find( $key ) : 0;
		if ( $id && 'publish' === get_post_status( $id ) ) {
			$out[ $label ] = get_permalink( $id );
		}
	}
	return $out;
}

/**
 * پاورقی مینیمال و تیره: نشان، معرفی کوتاه، لینک‌های ضروری و کارت تعیین سطح.
 */
function dlc_brand_footer_block() {
	$level = function_exists( 'dlc_setup_find' ) ? dlc_setup_find( 'level-test' ) : 0;
	$cta   = $level && 'publish' === get_post_status( $level ) ? get_permalink( $level ) : '';
	$links = dlc_brand_footer_links();
	?>
	<div class="dlc-footer">
		<div class="dlc-footer__inner">
			<div class="dlc-footer__brand">
				<a class="dlc-footer__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
					<?php echo dlc_brand_mark_img( 54, true, true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</a>
				<p class="dlc-footer__name"><?php echo esc_html( dlc_brand_name() ); ?></p>
				<p class="dlc-footer__about">
					آموزشگاه زبان انگلیسی در دورود، لرستان. کلاس‌های سطح‌بندی‌شده با تمرکز بر مکالمه،
					برای کسانی که می‌خواهند انگلیسی را واقعاً حرف بزنند.
				</p>
				<p class="dlc-footer__motto"><?php echo esc_html( dlc_brand_motto() ); ?></p>
			</div>

			<div class="dlc-footer__aside">
				<?php if ( $links ) : ?>
					<nav class="dlc-footer__links" aria-label="لینک‌های پاورقی">
						<?php foreach ( $links as $label => $url ) : ?>
							<a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a>
						<?php endforeach; ?>
					</nav>
				<?php endif; ?>

				<?php if ( $cta ) : ?>
					<div class="dlc-footer__card">
						<p class="dlc-footer__card-title">تعیین سطح آنلاین</p>
						<p class="dlc-footer__card-text">
							در حدود دو دقیقه و با ۱۵ پرسش کوتاه، سطح تقریبی‌تان (A1 تا C1) مشخص می‌شود
							و مسیر پیشنهادی همان‌جا نمایش داده می‌شود. <strong>کاملاً رایگان</strong> است،
							بدون ثبت‌نام و بدون فرستادن هیچ اطلاعاتی.
						</p>
						<a class="dlc-footer__card-cta" href="<?php echo esc_url( $cta ); ?>">شروع تعیین سطح رایگان</a>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</div>
	<?php
}
add_action( 'astra_footer_content_top', 'dlc_brand_footer_block' );
