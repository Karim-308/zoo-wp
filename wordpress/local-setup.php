<?php
$_SERVER['HTTP_HOST']       = '127.0.0.1:8000';
$_SERVER['REQUEST_URI']     = '/';
$_SERVER['SERVER_PROTOCOL'] = 'HTTP/1.1';
$_SERVER['SCRIPT_NAME']     = '/index.php';
$_SERVER['PHP_SELF']        = '/index.php';

define( 'WP_INSTALLING', true );

require __DIR__ . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/upgrade.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
require_once ABSPATH . 'wp-includes/pluggable.php';

$site_title      = 'حديقة المدينة';
$site_tagline    = 'حيوانات، زيارات، وتذاكر واضحة';
$site_url        = 'http://127.0.0.1:8000';
$admin_login     = 'admin';
$admin_password  = 'Admin@12345';
$admin_email     = 'admin@example.com';
$editor_login    = 'editor1';
$editor_password = 'Editor@12345';
$editor_email    = 'editor1@example.com';

function fail_if_wp_error( $result ) {
	if ( is_wp_error( $result ) ) {
		fwrite( STDERR, $result->get_error_message() . PHP_EOL );
		exit( 1 );
	}

	return $result;
}

function find_post_by_candidates( $slugs, $post_type ) {
	foreach ( $slugs as $slug ) {
		$post = get_page_by_path( $slug, OBJECT, $post_type );
		if ( $post ) {
			return $post;
		}
	}

	return null;
}

function upsert_content_post( $candidate_slugs, $post_type, $args ) {
	$existing = find_post_by_candidates( $candidate_slugs, $post_type );
	$payload  = array_merge(
		array(
			'post_type'      => $post_type,
			'post_status'    => 'publish',
			'comment_status' => 'closed',
			'ping_status'    => 'closed',
		),
		$args
	);

	if ( $existing ) {
		$payload['ID'] = $existing->ID;
		$post_id       = fail_if_wp_error( wp_update_post( wp_slash( $payload ), true ) );
	} else {
		$post_id = fail_if_wp_error( wp_insert_post( wp_slash( $payload ), true ) );
	}

	return get_post( $post_id );
}

function upsert_category( $candidate_slugs, $name, $slug ) {
	$term = null;

	foreach ( $candidate_slugs as $candidate_slug ) {
		$term = get_term_by( 'slug', $candidate_slug, 'category' );
		if ( $term ) {
			break;
		}
	}

	if ( ! $term ) {
		$term = get_term_by( 'name', $name, 'category' );
	}

	if ( $term ) {
		$updated = fail_if_wp_error(
			wp_update_term(
				$term->term_id,
				'category',
				array(
					'name' => $name,
					'slug' => $slug,
				)
			)
		);

		return (int) $updated['term_id'];
	}

	$created = fail_if_wp_error(
		wp_insert_term(
			$name,
			'category',
			array(
				'slug' => $slug,
			)
		)
	);

	return (int) $created['term_id'];
}

function ensure_comment_exists( $post_id, $comment_data ) {
	$existing = get_comments(
		array(
			'post_id' => $post_id,
			'search'  => $comment_data['comment_content'],
			'number'  => 1,
		)
	);

	if ( ! empty( $existing ) ) {
		return $existing[0]->comment_ID;
	}

	$comment_data['comment_post_ID'] = $post_id;
	$comment_data['comment_approved'] = 1;

	return fail_if_wp_error( wp_insert_comment( wp_slash( $comment_data ) ) );
}

if ( ! is_blog_installed() ) {
	wp_install( $site_title, $admin_login, $admin_email, true, '', $admin_password, 'ar' );
}

$admin_user = get_user_by( 'login', $admin_login );

if ( ! $admin_user ) {
	fwrite( STDERR, "Admin user was not created.\n" );
	exit( 1 );
}

wp_set_current_user( $admin_user->ID );

if ( is_plugin_inactive( 'sqlite-database-integration/load.php' ) ) {
	fail_if_wp_error( activate_plugin( 'sqlite-database-integration/load.php', '', false, true ) );
}

$editor_user = get_user_by( 'login', $editor_login );
if ( ! $editor_user ) {
	$editor_id   = fail_if_wp_error( wp_create_user( $editor_login, $editor_password, $editor_email ) );
	$editor_user = get_user_by( 'id', $editor_id );
}

$editor_user->set_role( 'editor' );
update_user_meta( $editor_user->ID, 'locale', 'en_US' );
update_user_meta( $admin_user->ID, 'locale', 'en_US' );

wp_update_user(
	array(
		'ID'           => $admin_user->ID,
		'display_name' => 'Zoo Admin',
	)
);

wp_update_user(
	array(
		'ID'           => $editor_user->ID,
		'display_name' => 'Zoo Editor',
	)
);

update_option( 'blogname', $site_title );
update_option( 'blogdescription', $site_tagline );
update_option( 'admin_email', $admin_email );
update_option( 'home', $site_url );
update_option( 'siteurl', $site_url );
update_option( 'WPLANG', 'ar' );
update_option( 'posts_per_page', 6 );
update_option( 'timezone_string', 'Africa/Cairo' );

$home_content = <<<HTML
<!-- wp:group {"align":"full","style":{"color":{"background":"#edf4e7"},"spacing":{"padding":{"top":"48px","bottom":"48px","left":"32px","right":"32px"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull has-background" style="background-color:#edf4e7;padding-top:48px;padding-right:32px;padding-bottom:48px;padding-left:32px">
<!-- wp:paragraph {"fontSize":"small","style":{"typography":{"letterSpacing":"1px","textTransform":"uppercase"}}} -->
<p class="has-small-font-size" style="letter-spacing:1px;text-transform:uppercase">حديقة المدينة</p>
<!-- /wp:paragraph -->
<!-- wp:heading {"level":1} -->
<h1>اكتشف عالم الحيوانات</h1>
<!-- /wp:heading -->
<!-- wp:buttons -->
<div class="wp-block-buttons">
<!-- wp:button {"backgroundColor":"contrast","textColor":"base"} -->
<div class="wp-block-button"><a class="wp-block-button__link has-base-color has-contrast-background-color has-text-color has-background wp-element-button" href="{$site_url}/animals/">الحيوانات</a></div>
<!-- /wp:button -->
<!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="{$site_url}/tickets/">التذاكر</a></div>
<!-- /wp:button -->
</div>
<!-- /wp:buttons -->
</div>
<!-- /wp:group -->

<!-- wp:columns {"align":"wide","verticalAlignment":"top"} -->
<div class="wp-block-columns alignwide are-vertically-aligned-top">
<!-- wp:column {"verticalAlignment":"top"} -->
<div class="wp-block-column is-vertically-aligned-top">
<!-- wp:group {"style":{"color":{"background":"#fff7ec"},"spacing":{"padding":{"top":"24px","bottom":"24px","left":"24px","right":"24px"}},"border":{"radius":"18px"}}} -->
<div class="wp-block-group has-background" style="border-radius:18px;background-color:#fff7ec;padding-top:24px;padding-right:24px;padding-bottom:24px;padding-left:24px">
<!-- wp:heading {"level":3} -->
<h3>الأسد الإفريقي</h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>قوي وسريع ويقضي ساعات طويلة في الراحة.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p><a href="{$site_url}/african-lion/">اقرأ المزيد</a></p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:column -->
<!-- wp:column {"verticalAlignment":"top"} -->
<div class="wp-block-column is-vertically-aligned-top">
<!-- wp:group {"style":{"color":{"background":"#eef6fb"},"spacing":{"padding":{"top":"24px","bottom":"24px","left":"24px","right":"24px"}},"border":{"radius":"18px"}}} -->
<div class="wp-block-group has-background" style="border-radius:18px;background-color:#eef6fb;padding-top:24px;padding-right:24px;padding-bottom:24px;padding-left:24px">
<!-- wp:heading {"level":3} -->
<h3>الفيل الآسيوي</h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>ذكي واجتماعي ويستخدم الخرطوم بدقة كبيرة.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p><a href="{$site_url}/asian-elephant/">اقرأ المزيد</a></p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:column -->
<!-- wp:column {"verticalAlignment":"top"} -->
<div class="wp-block-column is-vertically-aligned-top">
<!-- wp:group {"style":{"color":{"background":"#edf0ff"},"spacing":{"padding":{"top":"24px","bottom":"24px","left":"24px","right":"24px"}},"border":{"radius":"18px"}}} -->
<div class="wp-block-group has-background" style="border-radius:18px;background-color:#edf0ff;padding-top:24px;padding-right:24px;padding-bottom:24px;padding-left:24px">
<!-- wp:heading {"level":3} -->
<h3>البطريق الإفريقي</h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>سباح ممتاز ويحب العيش في مجموعات.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p><a href="{$site_url}/african-penguin/">اقرأ المزيد</a></p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:column -->
</div>
<!-- /wp:columns -->

<!-- wp:columns {"align":"wide","verticalAlignment":"top"} -->
<div class="wp-block-columns alignwide are-vertically-aligned-top">
<!-- wp:column {"verticalAlignment":"top"} -->
<div class="wp-block-column is-vertically-aligned-top">
<!-- wp:group {"style":{"color":{"background":"#f8f8f1"},"spacing":{"padding":{"top":"28px","bottom":"28px","left":"24px","right":"24px"}},"border":{"radius":"18px"}}} -->
<div class="wp-block-group has-background" style="border-radius:18px;background-color:#f8f8f1;padding-top:28px;padding-right:24px;padding-bottom:28px;padding-left:24px">
<!-- wp:heading {"level":3} -->
<h3>معلومات الزيارة</h3>
<!-- /wp:heading -->
<!-- wp:list -->
<ul>
<li>يومياً: 9 ص - 6 م</li>
<li>آخر دخول: 5 م</li>
<li>إطعام الحيوانات: 11 ص و 4 م</li>
</ul>
<!-- /wp:list -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:column -->
<!-- wp:column {"verticalAlignment":"top"} -->
<div class="wp-block-column is-vertically-aligned-top">
<!-- wp:group {"style":{"color":{"background":"#fff7ec"},"spacing":{"padding":{"top":"28px","bottom":"28px","left":"24px","right":"24px"}},"border":{"radius":"18px"}}} -->
<div class="wp-block-group has-background" style="border-radius:18px;background-color:#fff7ec;padding-top:28px;padding-right:24px;padding-bottom:28px;padding-left:24px">
<!-- wp:heading {"level":3} -->
<h3>أسعار التذاكر</h3>
<!-- /wp:heading -->
<!-- wp:list -->
<ul>
<li>الكبار: 120 جنيه</li>
<li>الأطفال: 70 جنيه</li>
<li>العائلة: 320 جنيه</li>
</ul>
<!-- /wp:list -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:column -->
</div>
<!-- /wp:columns -->

<!-- wp:group {"align":"wide","style":{"color":{"background":"#111111","text":"#ffffff"},"spacing":{"padding":{"top":"32px","bottom":"32px","left":"24px","right":"24px"}},"border":{"radius":"18px"}}} -->
<div class="wp-block-group alignwide has-text-color has-background" style="border-radius:18px;color:#ffffff;background-color:#111111;padding-top:32px;padding-right:24px;padding-bottom:32px;padding-left:24px">
<!-- wp:heading {"level":3,"textColor":"base"} -->
<h3 class="has-base-color has-text-color">خطط لزيارتك</h3>
<!-- /wp:heading -->
<!-- wp:paragraph {"textColor":"base"} -->
<p class="has-base-color has-text-color">المكان مناسب للعائلات والرحلات المدرسية.</p>
<!-- /wp:paragraph -->
<!-- wp:buttons -->
<div class="wp-block-buttons">
<!-- wp:button {"backgroundColor":"base","textColor":"contrast"} -->
<div class="wp-block-button"><a class="wp-block-button__link has-contrast-color has-base-background-color has-text-color has-background wp-element-button" href="{$site_url}/visit/">الزيارة</a></div>
<!-- /wp:button -->
<!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="{$site_url}/contact/">تواصل معنا</a></div>
<!-- /wp:button -->
</div>
<!-- /wp:buttons -->
</div>
<!-- /wp:group -->
HTML;

$about_content = <<<HTML
<p>حديقة المدينة مكان صغير للعائلات والطلاب. تضم ثدييات وطيور وزواحف في مسارات سهلة وواضحة.</p>
<p>نقدم معلومات قصيرة عن كل حيوان ونحافظ على تجربة زيارة هادئة.</p>
HTML;

$visit_content = <<<HTML
<p>الحديقة مفتوحة يومياً من 9 صباحاً إلى 6 مساءً.</p>
<ul>
	<li>آخر دخول: 5 مساءً</li>
	<li>إطعام الحيوانات: 11 صباحاً و 4 مساءً</li>
	<li>الزيارة الأفضل: من 10 صباحاً إلى 1 ظهراً</li>
</ul>
HTML;

$tickets_content = <<<HTML
<p>أسعار بسيطة وواضحة:</p>
<ul>
	<li>الكبار: 120 جنيه</li>
	<li>الأطفال: 70 جنيه</li>
	<li>الطلاب: 90 جنيه</li>
	<li>العائلة: 320 جنيه</li>
</ul>
HTML;

$contact_content = <<<HTML
<p>الهاتف: +20 100 000 0000</p>
<p>البريد: info@cityzoo.local</p>
<p>العنوان: شارع الحديقة، القاهرة</p>
HTML;

$home_page = upsert_content_post(
	array( 'home' ),
	'page',
	array(
		'post_title'   => 'الرئيسية',
		'post_name'    => 'home',
		'post_content' => $home_content,
		'post_author'  => $admin_user->ID,
		'menu_order'   => 1,
	)
);

$animals_page = upsert_content_post(
	array( 'animals', 'blog' ),
	'page',
	array(
		'post_title'   => 'الحيوانات',
		'post_name'    => 'animals',
		'post_content' => '<p>صفحة أرشيف تعرض الحيوانات الموجودة في الحديقة.</p>',
		'post_author'  => $admin_user->ID,
		'menu_order'   => 2,
	)
);

$visit_page = upsert_content_post(
	array( 'visit', 'services' ),
	'page',
	array(
		'post_title'   => 'الزيارة',
		'post_name'    => 'visit',
		'post_content' => $visit_content,
		'post_author'  => $admin_user->ID,
		'menu_order'   => 3,
	)
);

$tickets_page = upsert_content_post(
	array( 'tickets', 'faq' ),
	'page',
	array(
		'post_title'   => 'التذاكر',
		'post_name'    => 'tickets',
		'post_content' => $tickets_content,
		'post_author'  => $admin_user->ID,
		'menu_order'   => 4,
	)
);

$about_page = upsert_content_post(
	array( 'about', 'about-us' ),
	'page',
	array(
		'post_title'   => 'من نحن',
		'post_name'    => 'about',
		'post_content' => $about_content,
		'post_author'  => $admin_user->ID,
		'menu_order'   => 5,
	)
);

$contact_page = upsert_content_post(
	array( 'contact' ),
	'page',
	array(
		'post_title'   => 'تواصل معنا',
		'post_name'    => 'contact',
		'post_content' => $contact_content,
		'post_author'  => $admin_user->ID,
		'menu_order'   => 6,
	)
);

update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $home_page->ID );
update_option( 'page_for_posts', $animals_page->ID );
update_post_meta( $home_page->ID, '_wp_page_template', 'page-no-title' );

$mammals_id = upsert_category( array( 'mammals', 'news' ), 'الثدييات', 'mammals' );
$birds_id   = upsert_category( array( 'birds', 'tutorials' ), 'الطيور', 'birds' );
$reptiles_id = upsert_category( array( 'reptiles', 'plugins' ), 'الزواحف', 'reptiles' );

$unused_category = get_term_by( 'slug', 'tips', 'category' );
if ( $unused_category ) {
	wp_delete_term( (int) $unused_category->term_id, 'category' );
}

update_option( 'default_category', $mammals_id );

$uncategorized = get_term_by( 'slug', 'uncategorized', 'category' );
if ( $uncategorized && (int) $uncategorized->term_id !== $mammals_id ) {
	wp_delete_term( (int) $uncategorized->term_id, 'category' );
}

$posts = array(
	array(
		'candidates'   => array( 'african-lion', 'first-post' ),
		'slug'         => 'african-lion',
		'title'        => 'الأسد الإفريقي',
		'excerpt'      => 'حيوان قوي يحب الظل والراحة في معظم النهار.',
		'content'      => "<p>الأسد الإفريقي من أشهر الحيوانات في الحديقة. يعيش في مجموعات صغيرة ويعتمد على القوة والسرعة عند الصيد.</p><p>يحب الراحة في النهار ويزداد نشاطه مع اعتدال الجو.</p>",
		'categories'   => array( $mammals_id ),
		'tags'         => array( 'أسد', 'ثدييات' ),
		'author_id'    => $admin_user->ID,
	),
	array(
		'candidates'   => array( 'asian-elephant', 'launching-the-local-site' ),
		'slug'         => 'asian-elephant',
		'title'        => 'الفيل الآسيوي',
		'excerpt'      => 'ضخم وذكي ويستخدم الخرطوم في الأكل والشرب.',
		'content'      => "<p>الفيل الآسيوي حيوان اجتماعي يعرف بقوة الذاكرة وحب العيش مع القطيع.</p><p>يستخدم الخرطوم لالتقاط الطعام، شرب الماء، والتواصل مع بقية المجموعة.</p>",
		'categories'   => array( $mammals_id ),
		'tags'         => array( 'فيل', 'ذكاء' ),
		'author_id'    => $editor_user->ID,
	),
	array(
		'candidates'   => array( 'reticulated-giraffe', 'building-a-strong-homepage' ),
		'slug'         => 'reticulated-giraffe',
		'title'        => 'الزرافة',
		'excerpt'      => 'أطول حيوان بري وتفضل أوراق الأشجار العالية.',
		'content'      => "<p>تتميز الزرافة برقبتها الطويلة ونقوشها المميزة. طولها يساعدها على الوصول إلى أوراق لا تصل إليها حيوانات أخرى.</p><p>هي هادئة في أغلب الوقت وتتحرك بخطوات ثابتة وسريعة عند الحاجة.</p>",
		'categories'   => array( $mammals_id ),
		'tags'         => array( 'زرافة', 'أشجار' ),
		'author_id'    => $admin_user->ID,
	),
	array(
		'candidates'   => array( 'african-penguin', 'best-plugins-for-a-fast-start' ),
		'slug'         => 'african-penguin',
		'title'        => 'البطريق الإفريقي',
		'excerpt'      => 'سباح سريع يعيش في مجموعات ويحب الماء البارد.',
		'content'      => "<p>البطريق الإفريقي طائر لا يطير، لكنه يتحرك بسرعة داخل الماء ويعتمد على السباحة للبحث عن الطعام.</p><p>يعيش في مجموعات، وصوته يساعده على التعرف على أفراده بسهولة.</p>",
		'categories'   => array( $birds_id ),
		'tags'         => array( 'بطريق', 'ماء' ),
		'author_id'    => $editor_user->ID,
	),
	array(
		'candidates'   => array( 'macaw-parrot', 'why-permalinks-matter' ),
		'slug'         => 'macaw-parrot',
		'title'        => 'ببغاء المكاو',
		'excerpt'      => 'ألوانه قوية وصوته واضح ويحب التفاعل.',
		'content'      => "<p>ببغاء المكاو من أكثر الطيور لفتاً للنظر بسبب ألوانه الزاهية وريشه الطويل.</p><p>يتميز بصوت قوي وفضول واضح، ويحتاج إلى نشاط يومي حتى يبقى في حالة جيدة.</p>",
		'categories'   => array( $birds_id ),
		'tags'         => array( 'ببغاء', 'ألوان' ),
		'author_id'    => $admin_user->ID,
	),
	array(
		'candidates'   => array( 'nile-crocodile', 'managing-users-in-wordpress' ),
		'slug'         => 'nile-crocodile',
		'title'        => 'التمساح النيلي',
		'excerpt'      => 'هادئ في الماء وسريع عند الانقضاض.',
		'content'      => "<p>التمساح النيلي من الزواحف القوية ويقضي وقتاً طويلاً قريباً من الماء أو داخله.</p><p>حركته قد تبدو بطيئة، لكنه سريع جداً عندما يقترب منه الطعام.</p>",
		'categories'   => array( $reptiles_id ),
		'tags'         => array( 'تمساح', 'زواحف' ),
		'author_id'    => $admin_user->ID,
	),
);

$created_posts = array();

foreach ( $posts as $post_data ) {
	$post = upsert_content_post(
		$post_data['candidates'],
		'post',
		array(
			'post_title'     => $post_data['title'],
			'post_name'      => $post_data['slug'],
			'post_excerpt'   => $post_data['excerpt'],
			'post_content'   => $post_data['content'],
			'post_author'    => $post_data['author_id'],
			'comment_status' => 'open',
		)
	);

	wp_set_post_categories( $post->ID, $post_data['categories'], false );
	wp_set_post_terms( $post->ID, $post_data['tags'], 'post_tag', false );

	$created_posts[] = $post;
}

ensure_comment_exists(
	$created_posts[0]->ID,
	array(
		'user_id'              => $editor_user->ID,
		'comment_author'       => 'Zoo Editor',
		'comment_author_email' => $editor_email,
		'comment_content'      => 'المعلومة واضحة وسهلة.',
	)
);

ensure_comment_exists(
	$created_posts[3]->ID,
	array(
		'user_id'              => 0,
		'comment_author'       => 'Visitor Demo',
		'comment_author_email' => 'visitor@example.com',
		'comment_content'      => 'أحببت وصف البطريق.',
	)
);

global $wp_rewrite;
$wp_rewrite->set_permalink_structure( '/%postname%/' );
flush_rewrite_rules();

$summary = array(
	'site_title'         => get_option( 'blogname' ),
	'site_url'           => $site_url,
	'home_template'      => get_page_template_slug( $home_page->ID ),
	'page_for_posts'     => get_option( 'page_for_posts' ),
	'admin_user_locale'  => get_user_meta( $admin_user->ID, 'locale', true ),
	'site_language'      => get_option( 'WPLANG' ),
	'post_count'         => count( $posts ),
	'category_count'     => 3,
);

echo wp_json_encode( $summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) . PHP_EOL;
