<?php
$request_path = parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH );
$full_path    = __DIR__ . $request_path;

if ( '/' !== $request_path && file_exists( $full_path ) && ! is_dir( $full_path ) ) {
	return false;
}

require __DIR__ . '/index.php';
