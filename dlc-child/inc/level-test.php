<?php
/**
 * آزمون تعیین سطح آنلاین (۱۵ پرسش چهارگزینه‌ای، بدون ثبت‌نام).
 *
 * صفحه‌ی «تعیین سطح» با شورت‌کد [dlc_level_test] نمایش داده می‌شود.
 * همه‌چیز در مرورگر محاسبه می‌شود: هیچ داده‌ای به سرور فرستاده نمی‌شود.
 *
 * @package dlc-child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const DLC_LEVEL_POINTS = 5; // هر پاسخ درست ۵ نمره؛ ۱۵ پرسش = ۷۵ نمره.

/**
 * پرسش‌ها به ترتیب آسان به سخت؛ هر پرسش به یک سطح تعلق دارد.
 *
 * @return array
 */
function dlc_level_questions() {
	return array(
		array(
			'q'      => 'She ___ a teacher.',
			'options'=> array( 'am', 'is', 'are', 'be' ),
			'answer' => 1,
			'hint'   => 'با she و he و it فعل to be همیشه is است.',
			'level'  => 'A1',
		),
		array(
			'q'      => 'I have two ___.',
			'options'=> array( 'brother', 'brothers', 'a brother', 'brother’s' ),
			'answer' => 1,
			'hint'   => 'بعد از عدد، اسم جمع می‌آید.',
			'level'  => 'A1',
		),
		array(
			'q'      => '___ you like coffee?',
			'options'=> array( 'Do', 'Does', 'Are', 'Is' ),
			'answer' => 0,
			'hint'   => 'با you و I و we و they پرسش با Do ساخته می‌شود.',
			'level'  => 'A1',
		),
		array(
			'q'      => 'This is my sister. ___ name is Sara.',
			'options'=> array( 'His', 'Her', 'Their', 'Its' ),
			'answer' => 1,
			'hint'   => 'برای زن از Her استفاده می‌کنیم.',
			'level'  => 'A1',
		),
		array(
			'q'      => 'We ___ to the cinema last night.',
			'options'=> array( 'go', 'goes', 'went', 'gone' ),
			'answer' => 2,
			'hint'   => 'last night زمان گذشته است؛ گذشته‌ی go می‌شود went.',
			'level'  => 'A2',
		),
		array(
			'q'      => 'She is ___ than her brother.',
			'options'=> array( 'tall', 'taller', 'tallest', 'more tall' ),
			'answer' => 1,
			'hint'   => 'با than صفت مقایسه‌ای می‌آید: taller.',
			'level'  => 'A2',
		),
		array(
			'q'      => 'I ___ in Dorud since 2019.',
			'options'=> array( 'live', 'lived', 'have lived', 'am living' ),
			'answer' => 2,
			'hint'   => 'با since زمان حال کامل می‌آید: have lived.',
			'level'  => 'A2',
		),
		array(
			'q'      => 'There isn’t ___ milk in the fridge.',
			'options'=> array( 'many', 'some', 'much', 'a lot' ),
			'answer' => 2,
			'hint'   => 'milk غیرقابل‌شمارش است؛ با آن much می‌آید.',
			'level'  => 'A2',
		),
		array(
			'q'      => 'If it ___ tomorrow, we will stay at home.',
			'options'=> array( 'will rain', 'rains', 'rained', 'is raining' ),
			'answer' => 1,
			'hint'   => 'در شرطی نوع اول، جمله‌ی if حال ساده است.',
			'level'  => 'B1',
		),
		array(
			'q'      => 'I enjoy ___ English films without subtitles.',
			'options'=> array( 'watch', 'to watch', 'watching', 'watched' ),
			'answer' => 2,
			'hint'   => 'بعد از enjoy فعل با ing می‌آید.',
			'level'  => 'B1',
		),
		array(
			'q'      => 'The book ___ by a famous writer in 1998.',
			'options'=> array( 'wrote', 'was written', 'is writing', 'has wrote' ),
			'answer' => 1,
			'hint'   => 'جمله مجهول است: was + past participle.',
			'level'  => 'B1',
		),
		array(
			'q'      => 'She asked me where I ___.',
			'options'=> array( 'live', 'lived', 'do live', 'am living' ),
			'answer' => 1,
			'hint'   => 'در نقل قول غیرمستقیم، زمان یک پله عقب می‌رود.',
			'level'  => 'B1',
		),
		array(
			'q'      => 'By the time we arrived, the film ___.',
			'options'=> array( 'started', 'has started', 'had started', 'was starting' ),
			'answer' => 2,
			'hint'   => 'اتفاقی که پیش از اتفاق گذشته رخ داده: had + past participle.',
			'level'  => 'B2',
		),
		array(
			'q'      => 'I wish I ___ more time to practise speaking.',
			'options'=> array( 'have', 'had', 'will have', 'am having' ),
			'answer' => 1,
			'hint'   => 'بعد از wish برای آرزوی خلاف واقع، گذشته‌ی ساده می‌آید.',
			'level'  => 'B2',
		),
		array(
			'q'      => '___ having studied for months, he felt nervous before the exam.',
			'options'=> array( 'Although', 'Despite', 'However', 'Because' ),
			'answer' => 1,
			'hint'   => 'قبل از اسم مصدر (having studied) از Despite استفاده می‌کنیم.',
			'level'  => 'B2',
		),
	);
}

/**
 * سطح بر اساس نمره.
 *
 * @param int $score نمره (۰ تا ۷۵).
 * @return array
 */
function dlc_level_result( $score ) {
	$score = max( 0, min( 75, (int) $score ) );

	if ( $score <= 15 ) {
		return array(
			'code'  => 'A1',
			'name'  => 'Starter',
			'title' => 'سطح شما: A1 — شروع مسیر',
			'short' => 'از پایه شروع می‌کنیم و اولین جمله‌های انگلیسی را با هم می‌سازیم.',
			'text'  => 'خبر خوب این است که از صفر شروع کردن، مسیر روشنی دارد: الفبا، صداها و جمله‌های روزمره را در چند هفته یاد می‌گیرید و از همان جلسه‌ی اول انگلیسی حرف می‌زنید. برنامه‌ی ما برای شما سه ماه اول را روی شنیدن، تلفظ و ساختن جمله‌های ساده می‌گذارد تا پایه محکم شود.',
			'plan'  => array(
				'دوره‌ی پیشنهادی: Starter (A1) — دو جلسه در هفته.',
				'تمرکز: تلفظ، واژه‌های روزمره، جمله‌سازی ساده.',
				'هدف سه‌ماهه: معرفی خودتان و یک گفت‌وگوی کوتاه روزمره.',
			),
		);
	}
	if ( $score <= 30 ) {
		return array(
			'code'  => 'A2',
			'name'  => 'Elementary',
			'title' => 'سطح شما: A2 — پایه‌ای که ساخته شده',
			'short' => 'پایه‌ی خوبی دارید؛ حالا نوبت روان‌تر حرف زدن است.',
			'text'  => 'شما جمله‌های ساده را می‌فهمید و می‌سازید. قدم بعدی این است که از جمله‌های کوتاه به گفت‌وگوی واقعی برسید: زمان‌های گذشته، مقایسه و بیان نظر. با تمرین منظم در کلاس، این فاصله کوتاه‌تر از آن است که فکر می‌کنید.',
			'plan'  => array(
				'دوره‌ی پیشنهادی: Elementary (A2) — دو جلسه در هفته.',
				'تمرکز: زمان گذشته، واژگان گسترده‌تر، مکالمه‌ی روزمره.',
				'هدف سه‌ماهه: گفت‌وگوی دو دقیقه‌ای درباره‌ی تجربه‌های خودتان.',
			),
		);
	}
	if ( $score <= 45 ) {
		return array(
			'code'  => 'B1',
			'name'  => 'Intermediate',
			'title' => 'سطح شما: B1 — آماده‌ی روان‌تر شدن',
			'short' => 'می‌توانید منظورتان را برسانید؛ حالا روی روانی و دقت کار می‌کنیم.',
			'text'  => 'شما در موقعیت‌های معمول از پس گفت‌وگو برمی‌آیید. چیزی که مانده، سرعت و اعتمادبه‌نفس است. در این سطح روی ساختارهای شرطی، نقل قول غیرمستقیم و اصطلاح‌های پرکاربرد کار می‌کنیم تا جمله‌ها بدون مکث ساخته شوند.',
			'plan'  => array(
				'دوره‌ی پیشنهادی: Intermediate (B1) — دو جلسه در هفته.',
				'تمرکز: گرامر کاربردی، اصطلاح‌ها، مکالمه‌ی موضوعی.',
				'هدف سه‌ماهه: صحبت پیوسته درباره‌ی موضوع‌های روزمره و کاری.',
			),
		);
	}
	if ( $score <= 60 ) {
		return array(
			'code'  => 'B2',
			'name'  => 'Upper-Intermediate',
			'title' => 'سطح شما: B2 — نزدیک به روانی',
			'short' => 'مکالمه‌ی روان‌تری دارید؛ حالا روی دقت و دامنه‌ی واژه کار می‌کنیم.',
			'text'  => 'شما می‌توانید درباره‌ی موضوع‌های گوناگون صحبت کنید و متن‌های طولانی را بفهمید. مسیر بعدی، رفع اشتباه‌های ریز، اصطلاح‌های پیشرفته و آمادگی برای آزمون‌هایی مثل آیلتس است. با همین سطح، برنامه‌ی فشرده‌ی آزمون برای شما جواب می‌دهد.',
			'plan'  => array(
				'دوره‌ی پیشنهادی: Upper-Intermediate (B2) یا کلاس آمادگی آیلتس.',
				'تمرکز: دقت گرامری، واژگان آکادمیک، تمرین آزمون.',
				'هدف سه‌ماهه: نمره‌ی آیلتس ۶ تا ۶٫۵.',
			),
		);
	}
	return array(
		'code'  => 'C1',
		'name'  => 'Advanced',
		'title' => 'سطح شما: C1 — در آستانه‌ی تسلط',
		'short' => 'سطح شما بالاست؛ حالا روی جزئیات، لحن و آزمون کار می‌کنیم.',
		'text'  => 'شما در بیشتر موقعیت‌ها راحت صحبت می‌کنید. کاری که می‌ماند، نزدیک‌شدن به لحن طبیعی و آماده‌شدن برای نمره‌های بالای آزمون است. کلاس‌های پیشرفته و تمرین‌های تخصصی نوشتن و صحبت کردن، مسیر شما را کوتاه می‌کند.',
		'plan'  => array(
			'دوره‌ی پیشنهادی: کلاس پیشرفته و آمادگی آیلتس ۷ به بالا.',
			'تمرکز: لحن طبیعی، نوشتار آکادمیک، تمرین آزمون.',
			'هدف سه‌ماهه: نمره‌ی آیلتس ۷ یا بالاتر.',
		),
	);
}

/**
 * بازه‌های نمره (حد پایین هر سطح) برای محاسبه در مرورگر.
 *
 * @return array
 */
function dlc_level_bands() {
	$bands = array();
	foreach ( array( 0, 20, 35, 50, 65 ) as $min ) {
		$bands[] = array_merge( array( 'min' => $min ), dlc_level_result( $min ) );
	}
	return $bands;
}

/**
 * بارگذاری استایل و اسکریپت آزمون فقط در برگه‌ای که شورت‌کد دارد.
 */
function dlc_level_assets() {
	if ( ! is_singular() ) {
		return;
	}
	$post = get_queried_object();
	if ( ! $post instanceof WP_Post || ! has_shortcode( $post->post_content, 'dlc_level_test' ) ) {
		return;
	}

	wp_enqueue_style( 'dlc-level', DLC_CHILD_URI . 'assets/css/dlc-level.css', array( 'dlc-blocks' ), DLC_CHILD_VERSION );
	wp_enqueue_script( 'dlc-level', DLC_CHILD_URI . 'assets/js/dlc-level.js', array(), DLC_CHILD_VERSION, true );
	wp_localize_script(
		'dlc-level',
		'DLC_LEVEL',
		array(
			'perQuestion' => DLC_LEVEL_POINTS,
			'calcMs'      => 10000,
			'questions'   => dlc_level_questions(),
			'bands'       => dlc_level_bands(),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'dlc_level_assets' );

/**
 * نشانه‌گذاری آزمون.
 */
function dlc_level_test_shortcode() {
	$questions = dlc_level_questions();
	$fa_digits = function ( $number ) {
		return strtr( (string) $number, array( '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹' ) );
	};
	ob_start();
	?>
	<section class="dlc-quiz" id="dlc-quiz" data-total="<?php echo esc_attr( (string) count( $questions ) ); ?>">
		<div class="dlc-quiz__bar">
			<div class="dlc-quiz__bar-labels">
				<span class="dlc-quiz__step-label">پرسش <strong data-quiz-current>۱</strong> از <span data-quiz-total><?php echo esc_html( $fa_digits( count( $questions ) ) ); ?></span></span>
				<span class="dlc-quiz__time" aria-hidden="true">حدود ۲ دقیقه</span>
			</div>
			<div class="dlc-quiz__track"><span class="dlc-quiz__fill" data-quiz-fill></span></div>
		</div>

		<!-- مرحله‌ی ۰: راهنما -->
		<div class="dlc-quiz__step-step is-active" data-step="intro">
			<p class="dlc-quiz__kicker">آزمون تعیین سطح DLC</p>
			<h2 class="dlc-quiz__big">ببینید کجای مسیر هستید</h2>
			<p class="dlc-quiz__text">۱۵ پرسش چهارگزینه‌ای، بدون ثبت‌نام و بدون فرستادن اطلاعات. هر پرسش یک نکته‌ی راهنما دارد؛ اگر شک کردید، از همان راهنما استفاده کنید. در پایان، سطح شما با توضیح و برنامه‌ی پیشنهادی نمایش داده می‌شود.</p>
			<ul class="dlc-quiz__howto">
				<li><span class="dlc-dot dlc-dot--blue"></span> گزینه‌ی درست را انتخاب کنید؛ راهنما بلافاصله رنگ می‌گیرد.</li>
				<li><span class="dlc-dot dlc-dot--green"></span> پاسخ درست سبز، پاسخ نادرست قرمز می‌شود.</li>
				<li><span class="dlc-dot dlc-dot--gold"></span> در پایان، ده ثانیه محاسبه و بعد نتیجه‌ی کامل.</li>
			</ul>
			<button type="button" class="dlc-quiz__btn dlc-quiz__btn--start" data-quiz-start>شروع آزمون</button>
			<p class="dlc-quiz__micro">هیچ اطلاعاتی از شما ذخیره نمی‌شود.</p>
		</div>

		<!-- مرحله‌های پرسش -->
		<?php foreach ( $questions as $i => $item ) : ?>
			<div class="dlc-quiz__step-step" data-step="<?php echo esc_attr( (string) $i ); ?>" hidden>
				<p class="dlc-quiz__kicker">سطح تقریبی: <?php echo esc_html( $item['level'] ); ?></p>
				<h2 class="dlc-quiz__q"><span class="dlc-quiz__q-en" lang="en" dir="ltr"><?php echo esc_html( $item['q'] ); ?></span></h2>
				<div class="dlc-quiz__options" role="group" aria-label="گزینه‌ها">
					<?php foreach ( $item['options'] as $oi => $option ) : ?>
						<button type="button" class="dlc-quiz__option" data-option="<?php echo esc_attr( (string) $oi ); ?>">
							<span class="dlc-quiz__option-key"><?php echo esc_html( chr( 65 + (int) $oi ) ); ?></span>
							<span class="dlc-quiz__option-text" lang="en" dir="ltr"><?php echo esc_html( $option ); ?></span>
						</button>
					<?php endforeach; ?>
				</div>
				<p class="dlc-quiz__hint" data-hint hidden><strong>راهنما:</strong> <?php echo esc_html( $item['hint'] ); ?></p>
				<div class="dlc-quiz__actions">
					<button type="button" class="dlc-quiz__btn dlc-quiz__btn--next" data-quiz-next hidden>پرسش بعدی</button>
					<span class="dlc-quiz__score-note" data-quiz-note hidden></span>
				</div>
			</div>
		<?php endforeach; ?>

		<!-- مرحله‌ی محاسبه -->
		<div class="dlc-quiz__step-step" data-step="calc" hidden>
			<div class="dlc-quiz__calc">
				<div class="dlc-quiz__spinner" aria-hidden="true">
					<span></span><span></span><span></span><span></span><span></span><span></span><span></span><span></span>
				</div>
				<p class="dlc-quiz__calc-title">در حال محاسبه‌ی سطح شما…</p>
				<p class="dlc-quiz__calc-sub" data-quiz-calc-sub>پاسخ‌ها بررسی می‌شوند</p>
				<div class="dlc-quiz__calc-track"><span data-quiz-calc-fill></span></div>
			</div>
		</div>

		<!-- مرحله‌ی نتیجه -->
		<div class="dlc-quiz__step-step" data-step="result" hidden>
			<div class="dlc-quiz__result">
				<p class="dlc-quiz__kicker">نتیجه‌ی آزمون</p>
				<p class="dlc-quiz__code" data-result-code>A1</p>
				<h2 class="dlc-quiz__big" data-result-title></h2>
				<p class="dlc-quiz__text" data-result-text></p>
				<p class="dlc-quiz__score">پاسخ درست: <strong data-result-score>۰</strong> از <span data-result-total></span></p>
				<h3 class="dlc-quiz__sub">برنامه‌ی پیشنهادی برای شما</h3>
				<ul class="dlc-quiz__plan" data-result-plan></ul>
				<p class="dlc-quiz__pep">کافی است وارد DLC شوی؛ ما از همین‌جا مسیر را برایت می‌چینیم تا انگلیسی را راحت و طبیعی صحبت کنی.</p>
				<div class="dlc-quiz__result-actions">
					<a class="dlc-quiz__btn" href="<?php echo esc_url( (string) dlc_level_link( 'courses' ) ); ?>">دیدن دوره‌ی پیشنهادی</a>
					<a class="dlc-quiz__btn dlc-quiz__btn--ghost" href="<?php echo esc_url( (string) dlc_level_link( 'contact' ) ); ?>">مشاوره و ثبت‌نام</a>
					<button type="button" class="dlc-quiz__btn dlc-quiz__btn--ghost" data-quiz-restart>تکرار آزمون</button>
				</div>
			</div>
		</div>
	</section>
	<?php
	return (string) ob_get_clean();
}
add_shortcode( 'dlc_level_test', 'dlc_level_test_shortcode' );

/**
 * نشانی یک برگه‌ی سایت از کلید آن.
 *
 * @param string $key کلید.
 */
function dlc_level_link( $key ) {
	$id = function_exists( 'dlc_setup_find' ) ? dlc_setup_find( $key ) : 0;
	return $id ? get_permalink( $id ) : home_url( '/' );
}
