<?php
/**
 * به‌روزرسانی قالب فرزند از مخزن گیت‌هاب.
 *
 * تنظیمات از wp-config.php خوانده می‌شود:
 *   define( 'DLC_GITHUB_TOKEN', 'github_pat_...' ); // برای مخزن خصوصی الزامی است.
 *   define( 'DLC_GITHUB_REPO', 'lakanzino/Rdl' );   // اختیاری
 *   define( 'DLC_GITHUB_BRANCH', 'main' );          // اختیاری
 *   define( 'DLC_GITHUB_PATH', 'dlc-child' );       // اختیاری: پوشه قالب داخل مخزن
 *
 * روش کار: نسخه‌ی style.css روی گیت‌هاب با نسخه‌ی نصب‌شده مقایسه می‌شود و در صورت
 * بالاتر بودن، به‌روزرسانی به سیستم استاندارد به‌روزرسانی قالب وردپرس معرفی می‌شود.
 *
 * @package dlc-child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const DLC_UPDATER_CACHE = 'dlc_child_remote_version';
const DLC_UPDATER_PAGE  = 'dlc-child-update';

/**
 * تنظیمات اتصال به گیت‌هاب.
 *
 * @return array{repo:string,branch:string,path:string,token:string,auto:bool}
 */
function dlc_updater_config() {
	return array(
		'repo'   => trim( defined( 'DLC_GITHUB_REPO' ) ? (string) DLC_GITHUB_REPO : 'lakanzino/Rdl', "/ \t" ),
		'branch' => trim( defined( 'DLC_GITHUB_BRANCH' ) ? (string) DLC_GITHUB_BRANCH : 'main' ),
		'path'   => trim( defined( 'DLC_GITHUB_PATH' ) ? (string) DLC_GITHUB_PATH : 'dlc-child', "/ \t" ),
		'token'  => trim( defined( 'DLC_GITHUB_TOKEN' ) ? (string) DLC_GITHUB_TOKEN : '' ),
		'auto'   => ! ( defined( 'DLC_AUTO_UPDATE' ) && false === DLC_AUTO_UPDATE ),
	);
}

/**
 * آدرس پایه‌ی API مخزن.
 */
function dlc_updater_api_base() {
	$c = dlc_updater_config();
	return 'https://api.github.com/repos/' . $c['repo'] . '/';
}

/**
 * آدرس بسته‌ی zip شاخه.
 */
function dlc_updater_package_url() {
	$c = dlc_updater_config();
	return dlc_updater_api_base() . 'zipball/' . rawurlencode( $c['branch'] );
}

/**
 * نسخه‌ی نصب‌شده (مستقیم از style.css خوانده می‌شود).
 */
function dlc_updater_installed_version() {
	return (string) wp_get_theme( get_stylesheet() )->get( 'Version' );
}

/**
 * افزودن توکن به همه‌ی درخواست‌هایی که به API همین مخزن می‌روند
 * (هم بررسی نسخه و هم دانلود بسته توسط وردپرس).
 *
 * @param array  $args آرگومان‌های درخواست.
 * @param string $url  آدرس.
 * @return array
 */
function dlc_updater_http_args( $args, $url ) {
	if ( 0 !== strpos( (string) $url, dlc_updater_api_base() ) ) {
		return $args;
	}
	$c = dlc_updater_config();
	if ( ! isset( $args['headers'] ) || ! is_array( $args['headers'] ) ) {
		$args['headers'] = array();
	}
	if ( '' !== $c['token'] ) {
		$args['headers']['Authorization'] = 'Bearer ' . $c['token'];
	}
	$args['headers']['X-GitHub-Api-Version'] = '2022-11-28';
	return $args;
}
add_filter( 'http_request_args', 'dlc_updater_http_args', 10, 2 );

/**
 * گرفتن نسخه‌ی موجود روی گیت‌هاب (با کش).
 *
 * @param bool $force       نادیده گرفتن کش.
 * @param bool $allow_fetch اگر کش خالی بود درخواست جدید بزند یا نه.
 * @return array{version:string,error:string,checked:int}|null
 */
function dlc_updater_remote( $force = false, $allow_fetch = true ) {
	if ( ! $force ) {
		$cached = get_site_transient( DLC_UPDATER_CACHE );
		if ( is_array( $cached ) ) {
			return $cached;
		}
	}
	if ( ! $allow_fetch ) {
		return null;
	}

	$c      = dlc_updater_config();
	$result = array(
		'version' => '',
		'error'   => '',
		'checked' => time(),
	);

	$url = dlc_updater_api_base() . 'contents/' . implode( '/', array_map( 'rawurlencode', explode( '/', $c['path'] . '/style.css' ) ) )
		. '?ref=' . rawurlencode( $c['branch'] );

	$response = wp_remote_get(
		$url,
		array(
			'timeout' => 15,
			'headers' => array( 'Accept' => 'application/vnd.github.raw+json' ),
		)
	);

	if ( is_wp_error( $response ) ) {
		$result['error'] = 'ارتباط با گیت‌هاب برقرار نشد: ' . $response->get_error_message();
	} else {
		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = (string) wp_remote_retrieve_body( $response );
		if ( 200 === $code ) {
			if ( preg_match( '/^[ \t\/*#@]*Version:(.*)$/mi', $body, $m ) && '' !== trim( $m[1] ) ) {
				$result['version'] = trim( $m[1] );
			} else {
				$result['error'] = 'فایل style.css روی گیت‌هاب پیدا شد اما سطر Version ندارد.';
			}
		} elseif ( 401 === $code ) {
			$result['error'] = 'توکن گیت‌هاب نامعتبر یا منقضی است (خطای 401).';
		} elseif ( 403 === $code || 429 === $code ) {
			$result['error'] = 'گیت‌هاب درخواست را رد کرد (خطای ' . $code . '): محدودیت تعداد درخواست یا نبودِ دسترسی توکن.';
		} elseif ( 404 === $code ) {
			$result['error'] = 'فایل ' . $c['path'] . '/style.css در شاخه‌ی ' . $c['branch'] . ' مخزن ' . $c['repo'] . ' پیدا نشد، یا توکن به مخزن دسترسی ندارد (خطای 404).';
		} else {
			$result['error'] = 'پاسخ غیرمنتظره از گیت‌هاب (کد ' . $code . ').';
		}
	}

	// خطاها کوتاه‌مدت کش می‌شوند تا پیشخوان کند نشود.
	set_site_transient( DLC_UPDATER_CACHE, $result, '' === $result['error'] ? 6 * HOUR_IN_SECONDS : 10 * MINUTE_IN_SECONDS );

	return $result;
}

/**
 * آیا نسخه‌ی جدیدتری روی گیت‌هاب هست؟
 *
 * @param array|null $remote خروجی dlc_updater_remote().
 */
function dlc_updater_has_update( $remote ) {
	return is_array( $remote )
		&& '' !== $remote['version']
		&& version_compare( $remote['version'], dlc_updater_installed_version(), '>' );
}

/**
 * معرفی به‌روزرسانی به وردپرس.
 *
 * @param mixed $transient مقدار update_themes.
 * @return mixed
 */
function dlc_updater_inject( $transient ) {
	if ( ! is_object( $transient ) ) {
		return $transient;
	}

	$allow_fetch = is_admin() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI );
	$remote      = dlc_updater_remote( false, $allow_fetch );
	if ( ! is_array( $remote ) || '' === $remote['version'] ) {
		return $transient;
	}

	$slug = get_stylesheet();
	$c    = dlc_updater_config();
	$item = array(
		'theme'        => $slug,
		'new_version'  => $remote['version'],
		'url'          => 'https://github.com/' . $c['repo'],
		'package'      => dlc_updater_package_url(),
		'requires'     => '',
		'requires_php' => '',
	);

	if ( ! isset( $transient->response ) || ! is_array( $transient->response ) ) {
		$transient->response = array();
	}
	if ( ! isset( $transient->no_update ) || ! is_array( $transient->no_update ) ) {
		$transient->no_update = array();
	}

	if ( dlc_updater_has_update( $remote ) ) {
		$transient->response[ $slug ] = $item;
		unset( $transient->no_update[ $slug ] );
	} else {
		$transient->no_update[ $slug ] = $item;
		unset( $transient->response[ $slug ] );
	}

	return $transient;
}
add_filter( 'site_transient_update_themes', 'dlc_updater_inject' );

/**
 * نصب خودکار نسخه‌ی تازه، بدون کلیک در پیشخوان.
 *
 * وردپرس به‌طور پیش‌فرض قالب‌های شخصی (نه از مخزن وردپرس) را خودکار به‌روز نمی‌کند؛
 * این تابع همان کار را انجام می‌دهد: بسته را می‌گیرد، بررسی می‌کند و قالب را
 * جای‌گزین می‌کند. نسخه‌ی قبلی در «قالب‌های نصب‌شده» با پسوند -backup می‌ماند.
 *
 * @param bool $force نادیده گرفتن کش نسخه.
 * @return array{ok:bool,message:string,from:string,to:string}
 */
function dlc_updater_auto_install( $force = false ) {
	$out = array( 'ok' => false, 'message' => '', 'from' => dlc_updater_installed_version(), 'to' => '' );

	$c = dlc_updater_config();
	if ( ! $c['auto'] ) {
		$out['message'] = 'به‌روزرسانی خودکار با DLC_AUTO_UPDATE خاموش شده است.';
		return $out;
	}
	if ( ! current_user_can( 'update_themes' ) && ! wp_doing_cron() && ! ( defined( 'WP_CLI' ) && WP_CLI ) ) {
		$out['message'] = 'دسترسی لازم برای به‌روزرسانی قالب نیست.';
		return $out;
	}

	// وضعیت به‌روزرسانی را تازه کن تا وردپرس بسته‌ی درست را ببیند.
	delete_site_transient( 'update_themes' );
	wp_update_themes();

	$updates = get_site_transient( 'update_themes' );
	$slug    = get_stylesheet();
	if ( ! is_object( $updates ) || empty( $updates->response[ $slug ]['new_version'] ) ) {
		$remote         = dlc_updater_remote( $force, true );
		$out['message'] = is_array( $remote ) && '' !== $remote['error']
			? $remote['error']
			: 'قالب از قبل به‌روز است.';
		return $out;
	}

	$out['to'] = (string) $updates->response[ $slug ]['new_version'];

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/misc.php';
	require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

	$skin     = new Automatic_Upgrader_Skin();
	$upgrader = new Theme_Upgrader( $skin );
	$result   = $upgrader->upgrade( $slug );

	if ( is_wp_error( $result ) ) {
		$out['message'] = 'خطا در به‌روزرسانی: ' . $result->get_error_message();
		return $out;
	}
	if ( ! $result ) {
		$out['message'] = 'به‌روزرسانی انجام نشد' . ( $skin->get_upgrade_messages() ? ': ' . implode( ' / ', (array) $skin->get_upgrade_messages() ) : '.' );
		return $out;
	}

	// نسخه‌ی نصب‌شده را از فایل تازه بخوان (کلاس قالب کش شده است).
	wp_clean_themes_cache();
	$installed = (string) wp_get_theme( $slug )->get( 'Version' );
	if ( version_compare( $installed, $out['to'], '<' ) ) {
		$out['message'] = 'به‌روزرسانی اجرا شد اما نسخه‌ی نصب‌شده هنوز ' . $installed . ' است.';
		return $out;
	}

	delete_site_transient( DLC_UPDATER_CACHE );

	// محتوا و تنظیمات تازه‌ی همین نسخه بی‌درنگ ساخته شوند، نه با اولین ورود مدیر.
	if ( function_exists( 'dlc_setup_auto_run' ) ) {
		dlc_setup_auto_run( true );
	}

	$out['ok']      = true;
	$out['message'] = 'قالب از ' . $out['from'] . ' به ' . $installed . ' به‌روز شد.';
	update_option( 'dlc_auto_update_last', array( 'time' => time(), 'version' => $installed, 'log' => $out['message'] ), false );
	return $out;
}

/**
 * اجرای خودکار روزانه.
 */
function dlc_updater_cron_run() {
	$done = dlc_updater_auto_install( true );
	update_option( 'dlc_auto_update_last', array( 'time' => time(), 'version' => dlc_updater_installed_version(), 'log' => $done['message'] ), false );
}
add_action( 'dlc_auto_update_event', 'dlc_updater_cron_run' );

/**
 * زمان‌بندی رویداد روزانه (فقط یک‌بار ثبت می‌شود).
 */
function dlc_updater_schedule() {
	if ( ! dlc_updater_config()['auto'] ) {
		return;
	}
	if ( ! wp_next_scheduled( 'dlc_auto_update_event' ) ) {
		wp_schedule_event( time() + 10 * MINUTE_IN_SECONDS, 'daily', 'dlc_auto_update_event' );
	}
}
add_action( 'init', 'dlc_updater_schedule' );

/**
 * شبکه‌ی اطمینان: اگر WP-Cron در سایت خاموش باشد (DISABLE_WP_CRON)، روزانه
 * یک‌بار در بازدید مدیر، نسخه بررسی و در صورت لزوم همین‌جا نصب می‌شود.
 */
function dlc_updater_admin_fallback() {
	if ( ! current_user_can( 'update_themes' ) || ! dlc_updater_config()['auto'] ) {
		return;
	}
	$last = (int) get_option( 'dlc_auto_update_check', 0 );
	if ( $last > time() - DAY_IN_SECONDS ) {
		return;
	}
	update_option( 'dlc_auto_update_check', time(), false );
	$done = dlc_updater_auto_install( true );
	if ( $done['ok'] ) {
		update_option( 'dlc_auto_update_last', array( 'time' => time(), 'version' => $done['to'], 'log' => $done['message'] ), false );
	}
}
add_action( 'admin_init', 'dlc_updater_admin_fallback', 20 );

/**
 * پاک‌سازی زمان‌بندی هنگام تعویض قالب (نکته‌ی سلامت وردپرس).
 */
function dlc_updater_unschedule() {
	$time = wp_next_scheduled( 'dlc_auto_update_event' );
	if ( $time ) {
		wp_unschedule_event( $time, 'dlc_auto_update_event' );
	}
}
add_action( 'switch_theme', 'dlc_updater_unschedule' );

/**
 * جابه‌جایی پوشه‌ی قالب؛ اگر move() میسر نبود، کپی و سپس پاک‌سازی مبدأ.
 *
 * روی بعضی هاست‌ها (FS_METHOD = ftp/ssh2) دسترسی rename به پوشه‌ی بالاتر رد
 * می‌شود و به‌روزرسانی الکی شکست می‌خورد؛ این تابع مسیر جای‌گزین دارد.
 *
 * @param string $from مسیر مبدأ.
 * @param string $to   مسیر مقصد.
 */
function dlc_updater_move_dir( $from, $to ) {
	global $wp_filesystem;

	// این ثابت‌ها در wp-admin/includes/file.php تعریف می‌شوند؛ برای اطمینان:
	if ( ! defined( 'FS_CHMOD_DIR' ) ) {
		define( 'FS_CHMOD_DIR', 0755 );
	}
	if ( ! defined( 'FS_CHMOD_FILE' ) ) {
		define( 'FS_CHMOD_FILE', 0644 );
	}
	if ( ! $wp_filesystem ) {
		return false;
	}
	if ( $wp_filesystem->move( $from, $to, true ) ) {
		return true;
	}
	if ( ! $wp_filesystem->exists( $to ) && ! $wp_filesystem->mkdir( $to, FS_CHMOD_DIR ) ) {
		return false;
	}

	$ok    = true;
	$items = $wp_filesystem->dirlist( $from, true, true );
	foreach ( (array) $items as $name => $item ) {
		$src = trailingslashit( $from ) . $name;
		$dst = trailingslashit( $to ) . $name;
		if ( 'd' === $item['type'] ) {
			$ok = dlc_updater_move_dir( $src, $dst ) && $ok;
			continue;
		}
		$ok = $wp_filesystem->copy( $src, $dst, true, FS_CHMOD_FILE ) && $ok;
	}

	if ( ! $ok ) {
		return false;
	}
	$wp_filesystem->delete( $from, true );
	return true;
}

/**
 * بسته‌ی گیت‌هاب کل مخزن است؛ فقط پوشه‌ی قالب فرزند را به وردپرس تحویل می‌دهیم.
 *
 * @param string|WP_Error $source        پوشه‌ی استخراج‌شده.
 * @param string          $remote_source پوشه‌ی کاری.
 * @param WP_Upgrader     $upgrader      نمونه‌ی upgrader.
 * @param array           $hook_extra    اطلاعات اضافه.
 * @return string|WP_Error
 */
function dlc_updater_source_selection( $source, $remote_source, $upgrader, $hook_extra = array() ) {
	global $wp_filesystem;

	if ( is_wp_error( $source ) || empty( $hook_extra['theme'] ) || get_stylesheet() !== $hook_extra['theme'] ) {
		return $source;
	}

	$slug = get_stylesheet();
	$c    = dlc_updater_config();
	$from = untrailingslashit( $source ) . '/' . $c['path'];

	if ( ! $wp_filesystem || ! $wp_filesystem->exists( $from . '/style.css' ) || ! $wp_filesystem->exists( $from . '/functions.php' ) ) {
		return new WP_Error( 'dlc_bad_package', 'پوشه‌ی «' . $c['path'] . '» با فایل‌های style.css و functions.php در بسته‌ی دریافتی از گیت‌هاب پیدا نشد. به‌روزرسانی انجام نشد.' );
	}

	$to = untrailingslashit( $remote_source ) . '/' . $slug;
	if ( untrailingslashit( $source ) === $to ) {
		return $source;
	}
	if ( $wp_filesystem->exists( $to ) ) {
		$wp_filesystem->delete( $to, true );
	}
	if ( ! dlc_updater_move_dir( $from, $to ) ) {
		return new WP_Error( 'dlc_move_failed', 'جابه‌جایی فایل‌های قالب در پوشه‌ی موقت ممکن نشد. به‌روزرسانی انجام نشد.' );
	}

	return trailingslashit( $to );
}
add_filter( 'upgrader_source_selection', 'dlc_updater_source_selection', 9, 4 );

/**
 * بعد از هر به‌روزرسانی قالب، کش نسخه پاک شود.
 *
 * @param WP_Upgrader $upgrader نمونه‌ی upgrader.
 * @param array       $extra    اطلاعات اضافه.
 */
function dlc_updater_after_upgrade( $upgrader, $extra ) {
	if ( isset( $extra['type'] ) && 'theme' === $extra['type'] ) {
		delete_site_transient( DLC_UPDATER_CACHE );
	}
}
add_action( 'upgrader_process_complete', 'dlc_updater_after_upgrade', 10, 2 );

/**
 * صفحه‌ی پیشخوان: نمایش ← به‌روزرسانی قالب DLC.
 */
function dlc_updater_menu() {
	add_theme_page(
		'به‌روزرسانی قالب DLC',
		'به‌روزرسانی قالب DLC',
		'update_themes',
		DLC_UPDATER_PAGE,
		'dlc_updater_render_page'
	);
}
add_action( 'admin_menu', 'dlc_updater_menu' );

/**
 * دکمه‌ی «بررسی نسخه‌ی جدید».
 */
function dlc_updater_handle_check() {
	if ( ! current_user_can( 'update_themes' ) ) {
		wp_die( 'شما اجازه‌ی این کار را ندارید.' );
	}
	check_admin_referer( 'dlc_check_update' );
	dlc_updater_remote( true );
	wp_safe_redirect( admin_url( 'themes.php?page=' . DLC_UPDATER_PAGE . '&checked=1' ) );
	exit;
}
add_action( 'admin_post_dlc_check_update', 'dlc_updater_handle_check' );

/**
 * دکمه‌ی «نصب خودکار همین حالا»: همان مسیری که کرون روزانه اجرا می‌کند.
 */
function dlc_updater_handle_auto() {
	if ( ! current_user_can( 'update_themes' ) ) {
		wp_die( 'شما اجازه‌ی این کار را ندارید.' );
	}
	check_admin_referer( 'dlc_auto_update' );
	$result = dlc_updater_auto_install( true );
	$key    = $result['ok'] ? 'auto_ok' : 'auto_error';
	set_transient( 'dlc_update_notice', array( $key => $result['message'] ), 5 * MINUTE_IN_SECONDS );
	wp_safe_redirect( admin_url( 'themes.php?page=' . DLC_UPDATER_PAGE ) );
	exit;
}
add_action( 'admin_post_dlc_auto_update', 'dlc_updater_handle_auto' );

/**
 * خروجی صفحه.
 */
function dlc_updater_render_page() {
	if ( ! current_user_can( 'update_themes' ) ) {
		return;
	}

	$c         = dlc_updater_config();
	$slug      = get_stylesheet();
	$installed = dlc_updater_installed_version();
	$remote    = dlc_updater_remote();
	$has       = dlc_updater_has_update( $remote );

	$update_url = wp_nonce_url(
		self_admin_url( 'update.php?action=upgrade-theme&theme=' . rawurlencode( $slug ) ),
		'upgrade-theme_' . $slug
	);
	?>
	<div class="wrap">
		<h1>به‌روزرسانی قالب DLC</h1>

		<?php
		$notice = get_transient( 'dlc_update_notice' );
		if ( is_array( $notice ) ) {
			delete_transient( 'dlc_update_notice' );
			$is_ok = isset( $notice['auto_ok'] );
			echo '<div class="notice ' . ( $is_ok ? 'notice-success' : 'notice-error' ) . ' is-dismissible"><p>' . esc_html( (string) reset( $notice ) ) . '</p></div>';
		}
		?>
		<?php if ( isset( $_GET['checked'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
			<div class="notice notice-info is-dismissible"><p>بررسی انجام شد.</p></div>
		<?php endif; ?>

		<?php if ( '' !== $remote['error'] ) : ?>
			<div class="notice notice-error"><p><?php echo esc_html( $remote['error'] ); ?></p></div>
		<?php elseif ( $has ) : ?>
			<div class="notice notice-warning"><p>نسخه‌ی جدید <strong dir="ltr"><?php echo esc_html( $remote['version'] ); ?></strong> آماده‌ی نصب است.</p></div>
		<?php else : ?>
			<div class="notice notice-success"><p>قالب به‌روز است.</p></div>
		<?php endif; ?>

		<table class="widefat striped" style="max-width:720px;margin-top:16px">
			<tbody>
				<tr><th scope="row">نسخه‌ی نصب‌شده</th><td dir="ltr" style="text-align:right"><?php echo esc_html( $installed ); ?></td></tr>
				<tr><th scope="row">نسخه‌ی روی گیت‌هاب</th><td dir="ltr" style="text-align:right"><?php echo esc_html( '' !== $remote['version'] ? $remote['version'] : '—' ); ?></td></tr>
				<tr><th scope="row">آخرین بررسی</th><td><?php echo esc_html( wp_date( 'Y/m/d H:i', $remote['checked'] ) ); ?></td></tr>
				<tr><th scope="row">مخزن</th><td dir="ltr" style="text-align:right"><?php echo esc_html( $c['repo'] . ' @ ' . $c['branch'] . ' / ' . $c['path'] ); ?></td></tr>
				<tr><th scope="row">توکن (wp-config.php)</th><td><?php echo '' !== $c['token'] ? 'تنظیم شده ✔' : 'تنظیم نشده (فقط برای مخزن عمومی کار می‌کند)'; ?></td></tr>
				<tr>
					<th scope="row">به‌روزرسانی خودکار</th>
					<td>
						<?php echo $c['auto'] ? 'روشن — روزانه، بدون نیاز به کلیک ✔' : 'خاموش (DLC_AUTO_UPDATE)'; ?>
						<?php
						$last = get_option( 'dlc_auto_update_last' );
						if ( is_array( $last ) && ! empty( $last['time'] ) ) {
							echo '<br><small>آخرین اجرا: ' . esc_html( wp_date( 'Y/m/d H:i', (int) $last['time'] ) ) . ' — ' . esc_html( (string) $last['log'] ) . '</small>';
						}
						?>
					</td>
				</tr>
			</tbody>
		</table>

		<p style="margin-top:20px">
			<?php if ( $has ) : ?>
				<a class="button button-primary button-hero" href="<?php echo esc_url( $update_url ); ?>">
					به‌روزرسانی به نسخه‌ی <span dir="ltr"><?php echo esc_html( $remote['version'] ); ?></span>
				</a>
			<?php endif; ?>
		</p>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin-inline-end:8px">
			<input type="hidden" name="action" value="dlc_auto_update">
			<?php wp_nonce_field( 'dlc_auto_update' ); ?>
			<button type="submit" class="button button-secondary">نصب خودکار همین حالا</button>
		</form>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block">
			<input type="hidden" name="action" value="dlc_check_update">
			<?php wp_nonce_field( 'dlc_check_update' ); ?>
			<button type="submit" class="button">بررسی نسخه‌ی جدید</button>
		</form>
	</div>
	<?php
}
