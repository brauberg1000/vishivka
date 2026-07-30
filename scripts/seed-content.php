<?php
/**
 * Seed pages, products, FAQ, menu for Vishivka.
 * wp eval-file /workspace/scripts/seed-content.php --allow-root
 */

if ( ! function_exists( 'wp_insert_post' ) ) {
	WP_CLI::error( 'WordPress not loaded.' );
}

/**
 * Import theme image into media library and set as featured image.
 */
function vishivka_attach_theme_image( int $post_id, string $relative_without_ext ): void {
	$base = '/workspace/wp-content/themes/vishivka/assets/images/' . ltrim( $relative_without_ext, '/' );
	$path = null;
	foreach ( [ '.webp', '.jpg', '.jpeg', '.png' ] as $ext ) {
		if ( file_exists( $base . $ext ) ) {
			$path = $base . $ext;
			break;
		}
	}
	if ( ! $path ) {
		WP_CLI::warning( "Image not found: {$relative_without_ext}" );
		return;
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$existing = get_post_meta( $post_id, '_vishivka_demo_attachment', true );
	if ( $existing && get_post( (int) $existing ) ) {
		set_post_thumbnail( $post_id, (int) $existing );
		return;
	}

	$upload = wp_upload_bits( basename( $path ), null, file_get_contents( $path ) );
	if ( ! empty( $upload['error'] ) ) {
		WP_CLI::warning( $upload['error'] );
		return;
	}

	$filetype = wp_check_filetype( basename( $path ), null );
	$attach_id = wp_insert_attachment(
		[
			'post_mime_type' => $filetype['type'],
			'post_title'     => sanitize_file_name( basename( $path ) ),
			'post_content'   => '',
			'post_status'    => 'inherit',
		],
		$upload['file']
	);

	if ( is_wp_error( $attach_id ) ) {
		WP_CLI::warning( $attach_id->get_error_message() );
		return;
	}

	wp_generate_attachment_metadata( $attach_id, $upload['file'] );
	set_post_thumbnail( $post_id, $attach_id );
	update_post_meta( $post_id, '_vishivka_demo_attachment', $attach_id );
}

function vishivka_upsert_page( string $title, string $slug, string $content = '' ): int {
	$existing = get_page_by_path( $slug, OBJECT, 'page' );
	if ( $existing ) {
		wp_update_post(
			[
				'ID'           => $existing->ID,
				'post_title'   => $title,
				'post_content' => $content,
			]
		);
		return (int) $existing->ID;
	}
	return (int) wp_insert_post(
		[
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $title,
			'post_name'    => $slug,
			'post_content' => $content,
		]
	);
}

function vishivka_upsert_product( string $title, string $slug, string $icon, string $excerpt, string $content, int $order ): int {
	$posts = get_posts(
		[
			'post_type'      => 'vishivka_product',
			'meta_key'       => '_vishivka_product_slug',
			'meta_value'     => $slug,
			'posts_per_page' => 1,
			'post_status'    => 'any',
		]
	);
	$data = [
		'post_type'    => 'vishivka_product',
		'post_status'  => 'publish',
		'post_title'   => $title,
		'post_name'    => $slug,
		'post_excerpt' => $excerpt,
		'post_content' => $content,
		'menu_order'   => $order,
	];
	if ( $posts ) {
		$data['ID'] = $posts[0]->ID;
		$id         = wp_update_post( $data, true );
	} else {
		$id = wp_insert_post( $data, true );
	}
	if ( is_wp_error( $id ) ) {
		WP_CLI::warning( $id->get_error_message() );
		return 0;
	}
	update_post_meta( $id, '_vishivka_product_slug', $slug );
	update_post_meta( $id, '_vishivka_product_icon', $icon );
	return (int) $id;
}

function vishivka_upsert_faq( string $title, string $content, int $order ): void {
	$slug  = sanitize_title( $title );
	$posts = get_posts(
		[
			'post_type'      => 'vishivka_faq',
			'name'           => $slug,
			'posts_per_page' => 1,
			'post_status'    => 'any',
		]
	);
	$data = [
		'post_type'    => 'vishivka_faq',
		'post_status'  => 'publish',
		'post_title'   => $title,
		'post_name'    => $slug,
		'post_content' => $content,
		'menu_order'   => $order,
	];
	if ( $posts ) {
		$data['ID'] = $posts[0]->ID;
		wp_update_post( $data );
	} else {
		wp_insert_post( $data );
	}
}

// Static front page.
$home_id = vishivka_upsert_page( 'Главная', 'home', '' );
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $home_id );

vishivka_upsert_page(
	'Оптовое производство',
	'opt',
	'<p>Работаем с юридическими лицами и ИП: закрывающие документы, согласование макетов и поставка тиража.</p>' .
	do_shortcode( '[vishivka_form type="product" product="wholesale"]' )
);

vishivka_upsert_page(
	'Кейсы',
	'keisy',
	'<p>Подборка реализованных проектов. Для вашей ниши подготовим дополнительные примеры по запросу.</p>'
);

vishivka_upsert_page(
	'Контакты',
	'kontakty',
	'<p>Свяжитесь с нами удобным способом или оставьте заявку — перезвоним в рабочее время.</p>' .
	do_shortcode( '[vishivka_form type="general"]' )
);

vishivka_upsert_page(
	'Спасибо',
	'spasibo',
	'<p>Заявка принята. Менеджер свяжется с вами в ближайшее рабочее время.</p><p><a href="/">Вернуться на главную</a></p>'
);

vishivka_upsert_page(
	'Политика обработки персональных данных',
	'privacy',
	'<p>Демо-страница политики для MVP. Перед публикацией замените текст на юридически корректный документ.</p>' .
	'<p>Оператор обрабатывает имя и телефон solely для связи по заявке. Данные не передаются третьим лицам без законных оснований.</p>'
);

$products = [
	[ 'Халат', 'robe', '🥼', 'Уютные халаты для гостей, персонала и подарков.', 'Вышивка логотипа, монограммы или текста на груди и карманах.', 1 ],
	[ 'Кепка', 'cap', '🧢', 'Бейсболки и кепки с вышивкой для промо и команды.', 'Подберём размер поля вышивки и тип стежка под ваш макет.', 2 ],
	[ 'Футболка и поло', 'tshirt', '👕', 'Повседневный текстиль с фирменной вышивкой.', 'От единичных подарков до тиража для мероприятий.', 3 ],
	[ 'Фартук', 'apron', '👨‍🍳', 'Фартуки для кухни, мастеров и промо.', 'Стойкая вышивка с учётом зоны эксплуатации.', 4 ],
	[ 'Шеврон и нашивка', 'chevron', '🎖️', 'Патчи, шевроны, нашивки на форму.', 'Поможем с формой, размером и креплением.', 5 ],
	[ 'Оптовое производство', 'wholesale', '🏭', 'Крупные тиражи и работа с вашим кроем.', 'Персональный менеджер и график отгрузок.', 6 ],
];

foreach ( $products as $p ) {
	$pid = vishivka_upsert_product( $p[0], $p[1], $p[2], $p[3], '<p>' . $p[4] . '</p>', $p[5] );
	if ( $pid ) {
		vishivka_attach_theme_image( $pid, 'products/' . $p[1] );
	}
}

// Hero image for theme mod (optional attachment).
$hero_path = '/workspace/wp-content/themes/vishivka/assets/images/hero';
foreach ( [ '.webp', '.jpg', '.jpeg' ] as $ext ) {
	if ( ! file_exists( $hero_path . $ext ) ) {
		continue;
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	$upload = wp_upload_bits( 'vishivka-hero' . $ext, null, file_get_contents( $hero_path . $ext ) );
	if ( empty( $upload['error'] ) ) {
		$filetype  = wp_check_filetype( basename( $hero_path . $ext ), null );
		$hero_att  = wp_insert_attachment(
			[
				'post_mime_type' => $filetype['type'],
				'post_title'     => 'Vishivka Hero',
				'post_status'    => 'inherit',
			],
			$upload['file']
		);
		if ( ! is_wp_error( $hero_att ) ) {
			require_once ABSPATH . 'wp-admin/includes/image.php';
			wp_generate_attachment_metadata( $hero_att, $upload['file'] );
			set_theme_mod( 'vishivka_hero_attachment_id', (int) $hero_att );
		}
	}
	break;
}

$faqs = [
	[
		'Как формируется цена?',
		'<p>Стоимость зависит от тиража, размера вышивки в сантиметрах, сложности дизайна и типа изделия. Отправьте эскиз — подготовим несколько вариантов расчёта.</p>',
	],
	[
		'Можно заказать одну вещь?',
		'<p>Да, принимаем единичные заказы. Срок обычно от 1–2 рабочих дней после согласования макета.</p>',
	],
	[
		'Есть ли доставка?',
		'<p>Отправляем по России службами доставки и транспортными компаниями. Стоимость и срок уточняем при оформлении.</p>',
	],
	[
		'Как оплатить?',
		'<p>Доступны перевод на счёт для юрлиц, оплата картой и наличные при самовывозе (в демо-режиме уточняйте у менеджера).</p>',
	],
	[
		'Сколько длится производство?',
		'<p>От 1 рабочего дня для простых срочных заказов до нескольких дней на крупный тираж. Точный срок сообщим после согласования макета.</p>',
	],
	[
		'Можно вышить по фотографии?',
		'<p>Да, но фото требует подготовки: упрощаем детали под возможности вышивки и согласовываем макет до запуска в работу.</p>',
	],
];

$i = 0;
foreach ( $faqs as $faq ) {
	vishivka_upsert_faq( $faq[0], $faq[1], $i++ );
}

// Primary menu.
$menu_name = 'Главное меню';
$menu      = wp_get_nav_menu_object( $menu_name );
if ( ! $menu ) {
	$menu_id = wp_create_nav_menu( $menu_name );
} else {
	$menu_id = $menu->term_id;
}

$items = [
	[ 'Главная', home_url( '/' ) ],
	[ 'Изделия', home_url( '/#products' ) ],
	[ 'Опт', home_url( '/opt/' ) ],
	[ 'Кейсы', home_url( '/keisy/' ) ],
	[ 'Контакты', home_url( '/kontakty/' ) ],
];

$existing_items = wp_get_nav_menu_items( $menu_id );
if ( empty( $existing_items ) ) {
	foreach ( $items as $item ) {
		wp_update_nav_menu_item(
			$menu_id,
			0,
			[
				'menu-item-title'  => $item[0],
				'menu-item-url'    => $item[1],
				'menu-item-status' => 'publish',
			]
		);
	}
}

$locations           = get_theme_mod( 'nav_menu_locations', [] );
$locations['primary'] = $menu_id;
set_theme_mod( 'nav_menu_locations', $locations );

update_option(
	'vishivka_settings',
	[
		'phone'        => '+7 (900) 123-45-67',
		'email'        => get_option( 'admin_email' ),
		'address'      => 'г. Демо, ул. Примерная, 1',
		'telegram_url' => 'https://t.me/',
		'whatsapp_url' => 'https://wa.me/',
		'work_hours'   => '09:00–18:00, пн–пт',
	],
	false
);

WP_CLI::success( 'Vishivka content seeded. Front page ID: ' . $home_id );
