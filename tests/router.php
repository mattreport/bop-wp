<?php
$root = $_SERVER['DOCUMENT_ROOT'];
$path = '/' . ltrim( urldecode( parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH ) ), '/' );
if ( file_exists( $root . $path ) ) {
	if ( is_dir( $root . $path ) && ! str_ends_with( $path, '/' ) ) { header( "Location: $path/" ); exit; }
	if ( is_file( $root . $path ) || file_exists( $root . $path . '/index.php' ) ) {
		if ( str_ends_with( $path, '.php' ) || is_dir( $root . $path ) ) {
			$f = is_dir( $root . $path ) ? rtrim( $root . $path, '/' ) . '/index.php' : $root . $path;
			chdir( dirname( $f ) ); $_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = substr( $f, strlen( $root ) ); $_SERVER['SCRIPT_FILENAME'] = $f; require $f; return true;
		}
		return false;
	}
}
$_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = '/index.php'; chdir( $root ); require $root . '/index.php';
