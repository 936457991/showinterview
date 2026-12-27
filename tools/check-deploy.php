<?php
// Run "php tools/check-deploy.php" on the release tree, without loading wp-config.php.
if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
	exit( 1 );
}

define( 'ABSPATH', dirname( __DIR__ ) . '/' );
$content = ABSPATH . 'wp-content/';
$mu      = $content . 'mu-plugins/';
$errors  = array();

foreach ( array(
	'mu-plugins/interviewshow.php',
	'mu-plugins/interviewshow/articles.php',
	'mu-plugins/interviewshow/reading.php',
	'mu-plugins/interviewshow/article.css',
	'mu-plugins/interviewshow/code.js',
	'themes/interviewshow/assets/dist/js/libs.min.js',
	'themes/interviewshow/assets/dist/js/prism-bundle.min.js',
	'themes/interviewshow/assets/dist/js/puock.min.js',
) as $file ) {
	$path = $content . $file;
	if ( ! is_file( $path ) || ! is_readable( $path ) || ! filesize( $path ) ) {
		$errors[] = '文件缺失、为空或不可读 ' . $file;
	}
}
foreach ( array( 'mu-plugins/csvoprep-*', 'mu-plugins/home-translations', 'plugins/csvoprep-translations' ) as $pattern ) {
	foreach ( glob( $content . $pattern ) as $path ) {
		$errors[] = '发现旧插件或资源 ' . substr( $path, strlen( ABSPATH ) );
	}
}
if ( $errors ) {
	error_log( implode( PHP_EOL, $errors ) );
	exit( 1 );
}

// Exercise the real WordPress hooks with just the target theme selected.
require ABSPATH . 'wp-includes/plugin.php';
if ( ! function_exists( 'get_template' ) ) {
	function get_template() {
		return 'interviewshow';
	}
}
require $mu . 'interviewshow.php';
do_action( 'muplugins_loaded' );
do_action( 'after_setup_theme' );
if ( ! function_exists( 'InterviewShow\Site\register_article_features' ) ) {
	error_log( '文章模块未成功加载' );
	exit( 1 );
}
echo "Interview Show 插件检查通过\n";
