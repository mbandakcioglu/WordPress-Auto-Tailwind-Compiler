<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function watc_register_settings() {
	register_setting( 'watc_settings_group', 'watc_options', 'watc_sanitize_options' );

	// 1. General Compiler Section
	add_settings_section(
		'watc_main_section',
		__( '⚙️ General Compiler Settings', 'wp-auto-tailwind-compiler' ),
		'watc_main_section_cb',
		'watc-settings'
	);

	add_settings_field(
		'enabled',
		__( 'Enable Auto-Compile', 'wp-auto-tailwind-compiler' ),
		'watc_field_enabled_cb',
		'watc-settings',
		'watc_main_section'
	);

	add_settings_field(
		'input_css',
		__( 'Input CSS Path', 'wp-auto-tailwind-compiler' ),
		'watc_field_input_css_cb',
		'watc-settings',
		'watc_main_section'
	);

	add_settings_field(
		'output_css',
		__( 'Output CSS Path', 'wp-auto-tailwind-compiler' ),
		'watc_field_output_css_cb',
		'watc-settings',
		'watc_main_section'
	);

	add_settings_field(
		'minify',
		__( 'Minify Output', 'wp-auto-tailwind-compiler' ),
		'watc_field_minify_cb',
		'watc-settings',
		'watc_main_section'
	);

	// 2. Custom @theme Section
	add_settings_section(
		'watc_theme_section',
		__( '🎨 Custom @theme & Design System Config', 'wp-auto-tailwind-compiler' ),
		'watc_theme_section_cb',
		'watc-settings'
	);

	add_settings_field(
		'custom_theme_config',
		__( 'Tailwind Custom @theme Config', 'wp-auto-tailwind-compiler' ),
		'watc_field_custom_theme_config_cb',
		'watc-settings',
		'watc_theme_section'
	);

	// 3. Advanced & Executable Section
	add_settings_section(
		'watc_advanced_section',
		__( '🚀 Advanced Executable & CLI Settings', 'wp-auto-tailwind-compiler' ),
		'watc_advanced_section_cb',
		'watc-settings'
	);

	add_settings_field(
		'binary_path',
		__( 'Custom Tailwind CLI Executable Path', 'wp-auto-tailwind-compiler' ),
		'watc_field_binary_path_cb',
		'watc-settings',
		'watc_advanced_section'
	);
}
add_action( 'admin_init', 'watc_register_settings' );

function watc_sanitize_options( $input ) {
	$sanitized = array();
	$sanitized['enabled']             = ! empty( $input['enabled'] ) ? 1 : 0;
	$sanitized['input_css']           = isset( $input['input_css'] ) ? sanitize_text_field( trim( wp_unslash( $input['input_css'] ) ) ) : '';
	$sanitized['output_css']          = isset( $input['output_css'] ) ? sanitize_text_field( trim( wp_unslash( $input['output_css'] ) ) ) : '';
	$sanitized['binary_path']         = isset( $input['binary_path'] ) ? sanitize_text_field( trim( wp_unslash( $input['binary_path'] ) ) ) : '';
	$sanitized['minify']              = ! empty( $input['minify'] ) ? 1 : 0;
	$sanitized['custom_theme_config'] = isset( $input['custom_theme_config'] ) ? wp_strip_all_tags( trim( wp_unslash( $input['custom_theme_config'] ) ) ) : '';
	return $sanitized;
}

function watc_main_section_cb() {
	echo '<p>' . esc_html__( 'Configure file paths and compilation rules for your active theme.', 'wp-auto-tailwind-compiler' ) . '</p>';
}

function watc_theme_section_cb() {
	echo '<p>' . esc_html__( 'Define custom Tailwind v4 @theme CSS variables, color palettes, typography, or design tokens.', 'wp-auto-tailwind-compiler' ) . '</p>';
}

function watc_advanced_section_cb() {
	echo '<p>' . esc_html__( 'Configure custom CLI executable paths or advanced binary settings.', 'wp-auto-tailwind-compiler' ) . '</p>';
}

function watc_field_enabled_cb() {
	$options = watc_get_options();
	?>
	<label>
		<input type="checkbox" name="watc_options[enabled]" value="1" <?php checked( $options['enabled'], 1 ); ?> />
		<?php esc_html_e( 'Enable refresh-driven automatic Tailwind compilation in local development mode.', 'wp-auto-tailwind-compiler' ); ?>
	</label>
	<?php
}

function watc_field_input_css_cb() {
	$options = watc_get_options();
	$default = watc_get_default_input_css();
	$val     = ! empty( $options['input_css'] ) ? $options['input_css'] : $default;
	$scanned = watc_scan_theme_css_files();
	?>
	<div style="margin-bottom: 8px;">
		<select id="watc_input_css_select" style="max-width: 100%; font-family: monospace;">
			<option value=""><?php esc_html_e( '-- Select CSS File from Active Theme --', 'wp-auto-tailwind-compiler' ); ?></option>
			<?php foreach ( $scanned as $abs_path => $rel_path ) : ?>
				<option value="<?php echo esc_attr( $abs_path ); ?>" <?php selected( $val, $abs_path ); ?>>
					📁 <?php echo esc_html( $rel_path ); ?>
				</option>
			<?php endforeach; ?>
			<option value="custom" <?php echo ! isset( $scanned[ $val ] ) ? 'selected' : ''; ?>><?php esc_html_e( '✏️ Custom Absolute Path...', 'wp-auto-tailwind-compiler' ); ?></option>
		</select>
	</div>
	<input type="text" id="watc_input_css_field" name="watc_options[input_css]" value="<?php echo esc_attr( $val ); ?>" class="large-text code" />
	<p class="description"><?php printf( esc_html__( 'Absolute path to input CSS file. Default: %s', 'wp-auto-tailwind-compiler' ), '<code>' . esc_html( $default ) . '</code>' ); ?></p>

	<script>
	document.addEventListener('DOMContentLoaded', function() {
		var select = document.getElementById('watc_input_css_select');
		var input  = document.getElementById('watc_input_css_field');
		if (select && input) {
			select.addEventListener('change', function() {
				if (this.value && this.value !== 'custom') {
					input.value = this.value;
				}
			});
		}
	});
	</script>
	<?php
}

function watc_field_output_css_cb() {
	$options = watc_get_options();
	$default = watc_get_default_output_css();
	$val = ! empty( $options['output_css'] ) ? $options['output_css'] : $default;
	?>
	<input type="text" name="watc_options[output_css]" value="<?php echo esc_attr( $val ); ?>" class="large-text code" />
	<p class="description"><?php printf( esc_html__( 'Absolute path to compiled output CSS file. Default: %s', 'wp-auto-tailwind-compiler' ), '<code>' . esc_html( $default ) . '</code>' ); ?></p>
	<?php
}

function watc_field_minify_cb() {
	$options = watc_get_options();
	?>
	<label>
		<input type="checkbox" name="watc_options[minify]" value="1" <?php checked( $options['minify'], 1 ); ?> />
		<?php esc_html_e( 'Pass --minify flag to Tailwind CLI compiler.', 'wp-auto-tailwind-compiler' ); ?>
	</label>
	<?php
}

function watc_field_binary_path_cb() {
	$options = watc_get_options();
	$val = isset( $options['binary_path'] ) ? $options['binary_path'] : '';
	$default_binary = WATC_PLUGIN_DIR . 'bin/tailwindcss';
	$version = watc_get_cli_version();
	?>
	<input type="text" name="watc_options[binary_path]" value="<?php echo esc_attr( $val ); ?>" class="large-text code" placeholder="<?php echo esc_attr( $default_binary ); ?>" />
	<p class="description">
		<?php printf( esc_html__( 'Absolute path to a custom Standalone Tailwind CLI executable binary file. Leave empty to use default binary (%s).', 'wp-auto-tailwind-compiler' ), '<code>' . esc_html( $default_binary ) . '</code>' ); ?>
		<?php if ( $version ) : ?>
			<br /><strong><?php esc_html_e( 'Currently active Tailwind CLI Version:', 'wp-auto-tailwind-compiler' ); ?></strong> <code><?php echo esc_html( $version ); ?></code>
		<?php endif; ?>
	</p>
	<?php
}

function watc_field_custom_theme_config_cb() {
	$options = watc_get_options();
	$val = isset( $options['custom_theme_config'] ) ? $options['custom_theme_config'] : '';
	?>
	<textarea name="watc_options[custom_theme_config]" rows="8" class="large-text code" placeholder="@theme {&#10;  --color-primary: #006c49;&#10;  --font-sans: 'Inter', sans-serif;&#10;}"><?php echo esc_textarea( $val ); ?></textarea>
	<p class="description"><?php esc_html_e( 'Tailwind v4 custom @theme rules or CSS variables. This block will be automatically injected into the compilation pipeline.', 'wp-auto-tailwind-compiler' ); ?></p>
	<?php
}

function watc_add_admin_menu() {
	add_options_page(
		__( 'Tailwind Compiler', 'wp-auto-tailwind-compiler' ),
		__( 'Tailwind Compiler', 'wp-auto-tailwind-compiler' ),
		'manage_options',
		'watc-settings',
		'watc_render_admin_page'
	);
}
add_action( 'admin_menu', 'watc_add_admin_menu' );

function watc_render_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'wp-auto-tailwind-compiler' ) );
	}

	if ( isset( $_POST['watc_download_binary'] ) && check_admin_referer( 'watc_download_action', 'watc_download_nonce' ) ) {
		$download_res = watc_download_cli_binary();
		if ( is_wp_error( $download_res ) ) {
			echo '<div class="notice notice-error is-dismissible"><p>' . sprintf( esc_html__( 'Failed to download binary: %s', 'wp-auto-tailwind-compiler' ), esc_html( $download_res->get_error_message() ) ) . '</p></div>';
		} else {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Tailwind CLI binary downloaded and configured successfully!', 'wp-auto-tailwind-compiler' ) . '</p></div>';
		}
	}

	if ( isset( $_POST['watc_compile_now'] ) && check_admin_referer( 'watc_compile_action', 'watc_compile_nonce' ) ) {
		$result = watc_compile_tailwind();
		if ( $result !== false ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . sprintf( esc_html__( 'Tailwind CSS compiled successfully in %d ms!', 'wp-auto-tailwind-compiler' ), esc_html( $result ) ) . '</p></div>';
		} else {
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Tailwind CSS compilation failed or is disabled.', 'wp-auto-tailwind-compiler' ) . '</p></div>';
		}
	}

	$bin_path   = watc_get_binary_path();
	$input_css  = watc_get_input_css_path();
	$output_css = watc_get_output_css_path();
	$is_local   = watc_is_local_environment();
	$is_debug   = defined( 'WP_DEBUG' ) && WP_DEBUG;
	$bin_exists = file_exists( $bin_path ) && is_executable( $bin_path );

	if ( ! $bin_exists ) :
		?>
		<div class="notice notice-warning" style="padding: 12px; margin-top: 15px; border-left-color: #f59e0b;">
			<form method="post" style="display: flex; align-items: center; justify-content: space-between; gap: 15px;">
				<?php wp_nonce_field( 'watc_download_action', 'watc_download_nonce' ); ?>
				<div>
					<strong><?php esc_html_e( '⚠️ Standalone Tailwind CLI Binary Executable Missing', 'wp-auto-tailwind-compiler' ); ?></strong>
					<p style="margin: 4px 0 0 0;"><?php esc_html_e( 'The compiler binary file was not found in your plugin bin/ directory. Click below to automatically download the official Tailwind CLI binary for your operating system.', 'wp-auto-tailwind-compiler' ); ?></p>
				</div>
				<button type="submit" name="watc_download_binary" class="button button-primary" style="white-space: nowrap;">
					⬇️ <?php esc_html_e( 'Download Tailwind CLI Binary Now', 'wp-auto-tailwind-compiler' ); ?>
				</button>
			</form>
		</div>
		<?php
	endif;
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Tailwind CSS Auto-Compiler Settings', 'wp-auto-tailwind-compiler' ); ?></h1>
		
		<div class="card" style="max-width: 800px; margin-top: 20px;">
			<h2><?php esc_html_e( 'System Status', 'wp-auto-tailwind-compiler' ); ?></h2>
			<table class="widefat striped">
				<tbody>
					<tr>
						<td><strong><?php esc_html_e( 'Local Environment', 'wp-auto-tailwind-compiler' ); ?></strong></td>
						<td><?php echo wp_kses_post( $is_local ? '✅ <span style="color:green;">Yes</span>' : '❌ <span style="color:red;">No (Production mode)</span>' ); ?></td>
					</tr>
					<tr>
						<td><strong><?php esc_html_e( 'WP_DEBUG Enabled', 'wp-auto-tailwind-compiler' ); ?></strong></td>
						<td><?php echo wp_kses_post( $is_debug ? '✅ <span style="color:green;">Yes</span>' : 'ℹ️ <span style="color:gray;">No</span>' ); ?></td>
					</tr>
					<tr>
						<td><strong><?php esc_html_e( 'Tailwind Binary Executable', 'wp-auto-tailwind-compiler' ); ?></strong></td>
						<td>
							<?php if ( file_exists( $bin_path ) && is_executable( $bin_path ) ) : ?>
								✅ <span style="color:green;"><?php echo esc_html( $bin_path ); ?></span>
								<?php
								$cli_ver = watc_get_cli_version();
								if ( $cli_ver ) :
									?>
									<span class="badge" style="background: #e0e7ff; color: #3730a3; padding: 2px 8px; border-radius: 6px; font-weight: 600; font-size: 11px; margin-left: 6px;"><?php echo esc_html( $cli_ver ); ?></span>
								<?php endif; ?>
							<?php else : ?>
								❌ <span style="color:red;"><?php esc_html_e( 'Binary not found', 'wp-auto-tailwind-compiler' ); ?></span>
								<form method="post" style="display:inline-block; margin-left: 10px;">
									<?php wp_nonce_field( 'watc_download_action', 'watc_download_nonce' ); ?>
									<button type="submit" name="watc_download_binary" class="button button-small button-primary">
										⬇️ <?php esc_html_e( 'Download Binary Now', 'wp-auto-tailwind-compiler' ); ?>
									</button>
								</form>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<td><strong><?php esc_html_e( 'Input CSS File', 'wp-auto-tailwind-compiler' ); ?></strong></td>
						<td>
							<?php if ( file_exists( $input_css ) ) : ?>
								✅ <span style="color:green;"><?php echo esc_html( $input_css ); ?></span>
							<?php else : ?>
								❌ <span style="color:red;"><?php esc_html_e( 'Input file missing', 'wp-auto-tailwind-compiler' ); ?> (<?php echo esc_html( $input_css ); ?>)</span>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<td><strong><?php esc_html_e( 'Output CSS File', 'wp-auto-tailwind-compiler' ); ?></strong></td>
						<td>
							<?php if ( file_exists( $output_css ) ) : ?>
								✅ <span style="color:green;"><?php echo esc_html( $output_css ); ?> (<?php echo esc_html( round( filesize( $output_css ) / 1024, 1 ) ); ?> KB)</span>
							<?php else : ?>
								⚠️ <span style="color:orange;"><?php esc_html_e( 'Output file will be created on first compilation', 'wp-auto-tailwind-compiler' ); ?></span>
							<?php endif; ?>
						</td>
					</tr>
				</tbody>
			</table>

			<form method="post" style="margin-top: 15px;">
				<?php wp_nonce_field( 'watc_compile_action', 'watc_compile_nonce' ); ?>
				<input type="submit" name="watc_compile_now" class="button button-secondary" value="<?php esc_attr_e( 'Compile Tailwind CSS Now', 'wp-auto-tailwind-compiler' ); ?>" />
			</form>
		</div>

		<form method="post" action="options.php" style="margin-top: 20px;">
			<?php
			settings_fields( 'watc_settings_group' );
			do_settings_sections( 'watc-settings' );
			submit_button();
			?>
		</form>
	</div>
	<?php
}
