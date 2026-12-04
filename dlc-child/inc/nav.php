<?php
/**
 * ناوبری: فهرست یک‌خطی دسکتاپ و کشوی شیشه‌ای موبایل.
 *
 * آسترا در موبایل منوی خودش را داخل یک نوار بازشونده می‌گذارد که با CSS و
 * بدون انیمیشن باز می‌شود. اینجا کشوی اختصاصی DLC ساخته می‌شود:
 *   • دکمه‌ی همبرگری مینیمال (دو خط) در نوار بالا
 *   • پنل شیشه‌ای تمام‌صفحه با انیمیشن نرم
 *   • همان آیتم‌های فهرست «منوی اصلی DLC»
 *
 * @package dlc-child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * آیتم‌های فهرست اصلی (با نامک، برای شماره‌گذاری و آیکن).
 *
 * @return array<int,array{title:string,url:string,slug:string,current:bool}>
 */
function dlc_nav_items() {
	$locations = get_nav_menu_locations();
	$menu_id   = isset( $locations['primary'] ) ? (int) $locations['primary'] : 0;
	if ( ! $menu_id ) {
		$menu = wp_get_nav_menu_object( 'منوی اصلی DLC' );
		if ( $menu ) {
			$menu_id = (int) $menu->term_id;
		}
	}
	if ( ! $menu_id ) {
		return array();
	}

	$items = wp_get_nav_menu_items( $menu_id );
	if ( ! $items ) {
		return array();
	}

	$out = array();
	foreach ( $items as $item ) {
		if ( (int) $item->menu_item_parent > 0 ) {
			continue; // زیرمنو در کشو لازم نیست؛ فقط لینک‌های اصلی.
		}
		$slug = '';
		if ( 'page' === $item->object && $item->object_id ) {
			$slug = (string) get_post_field( 'post_name', (int) $item->object_id );
		}
		$out[] = array(
			'title'   => wp_strip_all_tags( $item->title ),
			'url'     => $item->url,
			'slug'    => $slug,
			'current' => in_array( 'current-menu-item', (array) $item->classes, true ),
		);
	}
	return $out;
}

/**
 * دکمه‌ی همبرگری و کشوی موبایل.
 *
 * بعد از ردیف اصلی سربرگ موبایل چاپ می‌شود و با CSS روی گوشه‌ی نوار می‌نشیند
 * (در دسکتاپ پنهان است).
 */
function dlc_nav_mobile_markup() {
	$items = dlc_nav_items();
	if ( ! $items ) {
		return;
	}
	$level = function_exists( 'dlc_setup_find' ) ? dlc_setup_find( 'level-test' ) : 0;
	$cta   = $level && 'publish' === get_post_status( $level ) ? get_permalink( $level ) : '';
	?>
	<button type="button" class="dlc-burger" id="dlc-burger" aria-expanded="false" aria-controls="dlc-drawer" aria-label="باز کردن منو">
		<span class="dlc-burger__box" aria-hidden="true">
			<span class="dlc-burger__line"></span>
			<span class="dlc-burger__line"></span>
		</span>
	</button>

	<div class="dlc-drawer" id="dlc-drawer" hidden>
		<div class="dlc-drawer__scrim" data-dlc-close></div>
		<div class="dlc-drawer__panel" role="dialog" aria-modal="true" aria-label="منوی سایت">
			<div class="dlc-drawer__top">
				<span class="dlc-drawer__brand"><?php echo esc_html( dlc_brand_short() ); ?></span>
				<button type="button" class="dlc-drawer__close" data-dlc-close aria-label="بستن منو">
					<span aria-hidden="true">×</span>
				</button>
			</div>

			<nav class="dlc-drawer__nav" aria-label="منوی موبایل">
				<?php foreach ( $items as $i => $item ) : ?>
					<a
						class="dlc-drawer__link<?php echo $item['current'] ? ' is-current' : ''; ?>"
						href="<?php echo esc_url( $item['url'] ); ?>"
						style="--i:<?php echo (int) $i; ?>"
						<?php echo $item['current'] ? 'aria-current="page"' : ''; ?>
					>
						<span class="dlc-drawer__num"><?php echo esc_html( (string) ( $i + 1 ) ); ?></span>
						<span class="dlc-drawer__title"><?php echo esc_html( $item['title'] ); ?></span>
					</a>
				<?php endforeach; ?>
			</nav>

			<div class="dlc-drawer__foot">
				<?php if ( $cta ) : ?>
					<a class="dlc-drawer__cta" href="<?php echo esc_url( $cta ); ?>">تعیین سطح رایگان</a>
				<?php endif; ?>
				<p class="dlc-drawer__note"><?php echo esc_html( dlc_brand_slogan() ); ?></p>
			</div>
		</div>
	</div>
	<?php
}
// آسترا در حالت Builder این هوک را صدا نمی‌زند؛ از هوک سربرگ موبایل استفاده
// می‌کنیم که در هر دو حالت (کلاسیک و Builder) اجرا می‌شود.
add_action( 'astra_mobile_primary_header', 'dlc_nav_mobile_markup', 20 );

/**
 * آیتم «تعیین سطح» را در فهرست دسکتاپ به شکل دکمه‌ی برجسته نشان بده.
 *
 * @param array $classes کلاس‌های آیتم فهرست.
 * @param object $item   آیتم.
 * @return array
 */
function dlc_nav_cta_class( $classes, $item ) {
	$level = function_exists( 'dlc_setup_find' ) ? dlc_setup_find( 'level-test' ) : 0;
	if ( $level && isset( $item->object_id ) && (int) $item->object_id === (int) $level ) {
		$classes[] = 'dlc-nav-cta';
	}
	return $classes;
}
add_filter( 'nav_menu_css_class', 'dlc_nav_cta_class', 10, 2 );

/**
 * اسکریپت کشو: باز/بسته‌شدن نرم، Esc، قفل اسکرول و فوکوس.
 */
function dlc_nav_scripts() {
	wp_enqueue_script(
		'dlc-nav',
		DLC_CHILD_URI . 'assets/js/dlc-nav.js',
		array(),
		DLC_CHILD_VERSION,
		true
	);
}
add_action( 'wp_enqueue_scripts', 'dlc_nav_scripts', 20 );

/**
 * منوی موبایلِ خود آسترا دیگر لازم نیست (کشوی ما جای آن است).
 * با CSS پنهان می‌شود؛ اینجا فقط کلاس بدنه ست می‌شود تا استایل‌ها هدفمند باشند.
 *
 * @param array $classes کلاس‌های بدنه.
 * @return array
 */
function dlc_nav_body_class( $classes ) {
	$classes[] = 'dlc-nav';
	return $classes;
}
add_filter( 'body_class', 'dlc_nav_body_class' );
