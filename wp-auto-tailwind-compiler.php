<?php
/**
 * Plugin Name: WP Auto Tailwind Compiler
 * Plugin URI: https://github.com/muratbandakcioglu/wp-auto-tailwind-compiler
 * Description: Refresh-driven, NPM-less automatic Tailwind v4 CSS compiler for WordPress themes.
 * Version: 1.0.0
 * Author: Antigravity
 * Text Domain: wp-auto-tailwind-compiler
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WATC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WATC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once WATC_PLUGIN_DIR . 'admin/settings.php';

function watc_get_options() {
	$defaults = array(
		'enabled'    => 1,
		'input_css'  => '',
		'output_css' => '',
		'minify'     => 1,
	);
	$options = get_option( 'watc_options', array() );
	return wp_parse_args( $options, $defaults );
}

function watc_get_default_input_css() {
	$theme_src = get_stylesheet_directory() . '/assets/css/src/input.css';
	if ( file_exists( $theme_src ) ) {
		return $theme_src;
	}
	return get_template_directory() . '/assets/css/src/input.css';
}

function watc_scan_theme_css_files() {
	$theme_dir = get_stylesheet_directory();
	$css_files = array();

	if ( ! file_exists( $theme_dir ) ) {
		return $css_files;
	}

	$iterator = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $theme_dir, FilesystemIterator::SKIP_DOTS )
	);

	foreach ( $iterator as $file ) {
		$path = $file->getPathname();
		if ( strpos( $path, '/node_modules/' ) !== false || strpos( $path, '/.git/' ) !== false || strpos( $path, '/bin/' ) !== false ) {
			continue;
		}
		if ( strtolower( $file->getExtension() ) === 'css' ) {
			$rel = str_replace( str_replace( '\\', '/', $theme_dir ) . '/', '', str_replace( '\\', '/', $path ) );
			$css_files[ $path ] = $rel;
		}
	}

	ksort( $css_files );
	return $css_files;
}

function watc_get_default_output_css() {
	$theme_out = get_stylesheet_directory() . '/assets/css/main.css';
	if ( file_exists( $theme_out ) ) {
		return $theme_out;
	}
	return get_template_directory() . '/assets/css/main.css';
}

function watc_get_binary_path() {
	$options = watc_get_options();
	if ( ! empty( $options['binary_path'] ) && file_exists( $options['binary_path'] ) ) {
		return apply_filters( 'watc_binary_path', $options['binary_path'] );
	}

	$os = PHP_OS_FAMILY;
	$binary_name = 'tailwindcss';

	if ( $os === 'Windows' ) {
		$binary_name = 'tailwindcss-windows.exe';
	} elseif ( $os === 'Linux' ) {
		$binary_name = 'tailwindcss-linux';
	} elseif ( $os === 'Darwin' ) {
		$binary_name = 'tailwindcss-macos';
	}

	$os_path = WATC_PLUGIN_DIR . 'bin/' . $binary_name;
	if ( file_exists( $os_path ) && is_executable( $os_path ) ) {
		$path = $os_path;
	} else {
		$path = WATC_PLUGIN_DIR . 'bin/tailwindcss';
	}

	return apply_filters( 'watc_binary_path', $path );
}

function watc_get_download_url() {
	$os     = PHP_OS_FAMILY;
	$arch   = strtolower( php_uname( 'm' ) );
	$is_arm = ( strpos( $arch, 'arm' ) !== false || strpos( $arch, 'aarch64' ) !== false );

	$base_url = 'https://github.com/tailwindlabs/tailwindcss/releases/latest/download/';

	if ( $os === 'Darwin' ) {
		return $base_url . ( $is_arm ? 'tailwindcss-macos-arm64' : 'tailwindcss-macos-x64' );
	} elseif ( $os === 'Linux' ) {
		return $base_url . ( $is_arm ? 'tailwindcss-linux-arm64' : 'tailwindcss-linux-x64' );
	} elseif ( $os === 'Windows' ) {
		return $base_url . 'tailwindcss-windows-x64.exe';
	}

	return $base_url . 'tailwindcss-linux-x64';
}

function watc_download_cli_binary() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return new WP_Error( 'forbidden', __( 'Permission denied.', 'wp-auto-tailwind-compiler' ) );
	}

	$url         = watc_get_download_url();
	$bin_dir     = WATC_PLUGIN_DIR . 'bin/';
	$target_file = $bin_dir . 'tailwindcss';

	if ( ! file_exists( $bin_dir ) ) {
		wp_mkdir_p( $bin_dir );
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';
	$tmp_file = download_url( $url, 300 );

	if ( is_wp_error( $tmp_file ) ) {
		return $tmp_file;
	}

	if ( ! @copy( $tmp_file, $target_file ) ) {
		@unlink( $tmp_file );
		return new WP_Error( 'copy_failed', __( 'Failed to copy binary file to bin directory.', 'wp-auto-tailwind-compiler' ) );
	}

	@unlink( $tmp_file );
	@chmod( $target_file, 0755 );

	return true;
}

function watc_get_cli_version() {
	static $version = null;
	if ( $version !== null ) {
		return $version;
	}

	$bin_path = watc_get_binary_path();
	if ( ! file_exists( $bin_path ) || ! is_executable( $bin_path ) ) {
		$version = false;
		return false;
	}

	$cmd = '"' . watc_esc_cmd_path( $bin_path ) . '" --help 2>&1';
	$out = shell_exec( $cmd );

	if ( $out && preg_match( '/v\d+\.\d+\.\d+(?:\-[a-zA-Z0-9\.]+)?/', $out, $matches ) ) {
		$version = $matches[0];
	} else {
		$version = 'Unknown';
	}

	return $version;
}

function watc_get_input_css_path() {
	$options = watc_get_options();
	$path = ! empty( $options['input_css'] ) ? $options['input_css'] : watc_get_default_input_css();
	return apply_filters( 'watc_input_css_path', $path );
}

function watc_get_output_css_path() {
	$options = watc_get_options();
	$path = ! empty( $options['output_css'] ) ? $options['output_css'] : watc_get_default_output_css();
	return apply_filters( 'watc_output_css_path', $path );
}

function watc_is_local_environment() {
	$is_local = false;

	if ( function_exists( 'wp_get_environment_type' ) ) {
		$env = wp_get_environment_type();
		if ( in_array( $env, array( 'local', 'development' ), true ) ) {
			$is_local = true;
		}
	}

	if ( ( defined( 'WP_LOCAL_DEV' ) && WP_LOCAL_DEV ) || ( defined( 'LOCAL_DEV' ) && LOCAL_DEV ) ) {
		$is_local = true;
	}

	if ( isset( $_SERVER['HTTP_HOST'] ) ) {
		$host = strtolower( $_SERVER['HTTP_HOST'] );
		$local_patterns = array( '.local', '.test', '.dev', 'localhost', '127.0.0.1', '::1', '.invalid', '.example' );
		foreach ( $local_patterns as $pattern ) {
			if ( strpos( $host, $pattern ) !== false ) {
				$is_local = true;
				break;
			}
		}
	}

	return apply_filters( 'watc_is_local', $is_local );
}

function watc_is_enabled() {
	$options = watc_get_options();
	$is_debug = defined( 'WP_DEBUG' ) && WP_DEBUG;
	$enabled = $is_debug && watc_is_local_environment() && ! empty( $options['enabled'] );
	return apply_filters( 'watc_enabled', $enabled );
}

function watc_esc_cmd_path( $path ) {
	return str_replace( '"', '\\"', $path );
}

function watc_compile_tailwind() {
	$bin_path   = watc_get_binary_path();
	$input_css  = watc_get_input_css_path();
	$output_css = watc_get_output_css_path();

	if ( ! file_exists( $bin_path ) || ! file_exists( $input_css ) ) {
		return false;
	}

	$output_dir = dirname( $output_css );
	if ( ! file_exists( $output_dir ) ) {
		wp_mkdir_p( $output_dir );
	}

	$options = watc_get_options();
	$target_input = $input_css;

	if ( ! empty( $options['custom_theme_config'] ) ) {
		$temp_input_file = WATC_PLUGIN_DIR . 'bin/.watc-temp-input.css';
		$temp_content = '@import "' . str_replace( '\\', '/', $input_css ) . '";' . "\n\n"
			. "/* Injected Custom Tailwind @theme Config */\n"
			. wp_unslash( trim( $options['custom_theme_config'] ) ) . "\n";
		file_put_contents( $temp_input_file, $temp_content );
		$target_input = $temp_input_file;
	}

	$minify_flag = ! empty( $options['minify'] ) ? ' --minify' : '';
	$minify_flag = apply_filters( 'watc_minify_flag', $minify_flag );

	$start_time = microtime( true );
	$cmd = '"' . watc_esc_cmd_path( $bin_path ) . '" -i "' . watc_esc_cmd_path( $target_input ) . '" -o "' . watc_esc_cmd_path( $output_css ) . '"' . $minify_flag;
	
	shell_exec( $cmd );
	$end_time = microtime( true );

	$elapsed_ms = round( ( $end_time - $start_time ) * 1000 );
	$GLOBALS['watc_tailwind_compiled'] = $elapsed_ms;

	return $elapsed_ms;
}

function watc_auto_compile_tailwind_hook() {
	if ( ! watc_is_enabled() ) {
		return;
	}
	watc_compile_tailwind();
}
add_action( 'wp_enqueue_scripts', 'watc_auto_compile_tailwind_hook', 5 );

function watc_tailwind_compile_toast() {
	if ( ! isset( $GLOBALS['watc_tailwind_compiled'] ) || $GLOBALS['watc_tailwind_compiled'] === false ) {
		return;
	}

	// If font subsetter plugin is also active, let font subsetter render a unified toast to avoid overlay collision
	if ( function_exists( 'wafs_is_enabled' ) && wafs_is_enabled() ) {
		return;
	}

	$css_size_kb = 0;
	$output_css  = watc_get_output_css_path();
	if ( file_exists( $output_css ) ) {
		$css_size_kb = round( filesize( $output_css ) / 1024, 1 );
	}
	$compiled_ms = intval( $GLOBALS['watc_tailwind_compiled'] );
	?>
	<div id="watc-compile-toast" style="position: fixed; top: 80px; right: 24px; background: #006c49; color: #fff; padding: 12px 18px; border-radius: 14px; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; box-shadow: 0 10px 30px rgba(0,108,73,0.35); z-index: 999999; display: flex; align-items: center; gap: 12px; transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1); opacity: 1; transform: translateY(0); letter-spacing: 0.01em;">
		<span style="display: inline-block; width: 8px; height: 8px; background: #4edea3; border-radius: 50%; box-shadow: 0 0 8px #4edea3; animation: watc_pulse 2s infinite; flex-shrink: 0;"></span>
		<div style="display: flex; flex-direction: column; gap: 2px;">
			<div style="font-size: 13px; font-weight: 800; color: #ffffff; line-height: 1.3;">Tailwind CSS (<?php echo esc_html( $css_size_kb ); ?> KB)</div>
			<div style="font-size: 10px; font-weight: 600; color: #a7f3d0; line-height: 1.2;">Compiled in <?php echo esc_html( $compiled_ms ); ?>ms</div>
		</div>
	</div>
	<style>
	@keyframes watc_pulse {
		0% { opacity: 0.6; box-shadow: 0 0 4px #4edea3; }
		50% { opacity: 1; box-shadow: 0 0 12px #4edea3; }
		100% { opacity: 0.6; box-shadow: 0 0 4px #4edea3; }
	}
	</style>
	<script>
	setTimeout(function() {
		var toast = document.getElementById('watc-compile-toast');
		if (toast) {
			toast.style.opacity = '0';
			toast.style.transform = 'translateY(-16px)';
			setTimeout(function() { toast.remove(); }, 400);
		}
	}, 3000);
	</script>
	<?php
}
add_action( 'wp_footer', 'watc_tailwind_compile_toast', 9999 );
