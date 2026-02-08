<?php
namespace JRT_AI_AGENT;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Admin {

	const PAYPAL_DONATE_URL = 'https://www.paypal.me/johnteps';

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
	}

	public function register_menu() : void {
		add_options_page(
			__( 'JRT AI Agent', 'jrt-ai-agent' ),
			__( 'JRT AI Agent', 'jrt-ai-agent' ),
			'manage_options',
			'jrt-ai-agent-settings',
			array( $this, 'render_page' )
		);
	}

	public function enqueue_admin_assets( string $hook_suffix ) : void {
		if ( 'settings_page_jrt-ai-agent-settings' !== $hook_suffix ) {
			return;
		}

		// WP Color Picker
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );

		// Dashicons for preview
		wp_enqueue_style( 'dashicons' );

		// Admin CSS (modal + layout)
		$css = '
		.jrt-ai-agent-field-row{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
		.jrt-ai-agent-modal[hidden]{display:none}
		.jrt-ai-agent-modal{position:fixed;inset:0;z-index:100000}
		.jrt-ai-agent-modal__overlay{position:absolute;inset:0;background:rgba(0,0,0,.55)}
		.jrt-ai-agent-modal__panel{position:relative;max-width:760px;margin:6vh auto;background:#fff;border-radius:10px;box-shadow:0 10px 30px rgba(0,0,0,.25);overflow:hidden}
		.jrt-ai-agent-modal__header{display:flex;align-items:center;justify-content:space-between;padding:14px 16px;border-bottom:1px solid #e5e5e5}
		.jrt-ai-agent-modal__title{margin:0;font-size:16px}
		.jrt-ai-agent-modal__body{padding:16px}
		.jrt-ai-agent-modal__footer{padding:12px 16px;border-top:1px solid #e5e5e5;display:flex;justify-content:flex-end}
		.jrt-ai-agent-steps{margin:0;padding-left:18px}
		.jrt-ai-agent-steps li{margin:6px 0}
		.jrt-ai-agent-note{margin-top:14px;padding:10px 12px;border-left:4px solid #d63638;background:#fff5f5}
		body.jrt-ai-agent-modal-open{overflow:hidden}
		';
		wp_add_inline_style( 'wp-color-picker', $css );

		wp_enqueue_script( 'jrt-ai-agent-admin', JRT_AI_AGENT_PLUGIN_URL . 'assets/js/jrt-ai-agent-admin.js', array( 'jquery', 'wp-color-picker' ), JRT_AI_AGENT_VERSION, true);
	}


	public function register_settings() : void {
		// Provider
		register_setting( 'jrt_ai_agent_settings_group', Settings::OPT_PROVIDER,array( 'sanitize_callback' => array( $this, 'sanitize_provider' ) ));

		register_setting( 'jrt_ai_agent_settings_group', Settings::OPT_API_KEY, array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'jrt_ai_agent_settings_group', Settings::OPT_MODEL, array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'jrt_ai_agent_settings_group', Settings::OPT_SYSTEM_PROMPT, array( 'sanitize_callback' => array( $this, 'sanitize_textarea' ) ) );


		// Gemini
		register_setting( 'jrt_ai_agent_settings_group', Settings::OPT_GEMINI_API_KEY, array( 'sanitize_callback' => 'sanitize_text_field' ));
		register_setting( 'jrt_ai_agent_settings_group', Settings::OPT_GEMINI_MODEL, array( 'sanitize_callback' => 'sanitize_text_field' ));

		register_setting( 'jrt_ai_agent_settings_group', Settings::OPT_CONTEXT_MODE, array( 'sanitize_callback' => array( $this, 'sanitize_context_mode' ) ) );
		register_setting( 'jrt_ai_agent_settings_group', Settings::OPT_POLICY_PAGES, array( 'sanitize_callback' => array( $this, 'sanitize_int_array' ) ) );

		register_setting( 'jrt_ai_agent_settings_group', Settings::OPT_SITE_CONTEXT_ENABLED, array( 'sanitize_callback' => array( $this, 'sanitize_yes_no' ) ) );
		register_setting( 'jrt_ai_agent_settings_group', Settings::OPT_SITE_CONTEXT_TYPES, array( 'sanitize_callback' => array( $this, 'sanitize_key_array' ) ) );
		register_setting( 'jrt_ai_agent_settings_group', Settings::OPT_SITE_CONTEXT_LIMIT, array( 'sanitize_callback' => 'absint' ) );

		register_setting( 'jrt_ai_agent_settings_group', Settings::OPT_HISTORY_ENABLED, array( 'sanitize_callback' => array( $this, 'sanitize_yes_no' ) ) );
		register_setting( 'jrt_ai_agent_settings_group', Settings::OPT_HISTORY_MAX_TURNS, array( 'sanitize_callback' => 'absint' ) );
		register_setting( 'jrt_ai_agent_settings_group', Settings::OPT_PRIVACY_DISABLE_STORAGE, array( 'sanitize_callback' => array( $this, 'sanitize_yes_no' ) ) );

		register_setting( 'jrt_ai_agent_settings_group', Settings::OPT_RATE_LIMIT_PER_10M, array( 'sanitize_callback' => 'absint' ) );

		register_setting( 'jrt_ai_agent_settings_group', Settings::OPT_WOO_CONTEXT_ENABLED, array( 'sanitize_callback' => array( $this, 'sanitize_yes_no' ) ) );
		register_setting( 'jrt_ai_agent_settings_group', Settings::OPT_WOO_CONTEXT_LIMIT, array( 'sanitize_callback' => 'absint' ) );

		// UI
		register_setting( 'jrt_ai_agent_settings_group', Settings::OPT_UI_TITLE, array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'jrt_ai_agent_settings_group', Settings::OPT_UI_PLACEHOLDER, array( 'sanitize_callback' => 'sanitize_text_field' ) );

		register_setting( 'jrt_ai_agent_settings_group', Settings::OPT_UI_ICON_TYPE, array( 'sanitize_callback' => array( $this, 'sanitize_icon_type' ) ) );
		register_setting( 'jrt_ai_agent_settings_group', Settings::OPT_UI_DASHICON, array( 'sanitize_callback' => array( $this, 'sanitize_dashicon' ) ) );
		register_setting( 'jrt_ai_agent_settings_group', Settings::OPT_UI_SVG, array( 'sanitize_callback' => array( $this, 'sanitize_svg' ) ) );

		register_setting( 'jrt_ai_agent_settings_group', Settings::OPT_UI_FOOTNOTE_TEXT, array( 'sanitize_callback' => array( $this, 'sanitize_textarea' ) ) );

		register_setting( 'jrt_ai_agent_settings_group', Settings::OPT_UI_CONTACT_PAGE_ID, array( 'sanitize_callback' => 'absint' ) );
		register_setting( 'jrt_ai_agent_settings_group', Settings::OPT_UI_CONTACT_LABEL, array( 'sanitize_callback' => 'sanitize_text_field' ) );

		register_setting( 'jrt_ai_agent_settings_group', Settings::OPT_CHAT_ACCENT_COLOR, array( 'sanitize_callback' => 'sanitize_hex_color' ));
	}

	public function render_page() : void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Provider
		$provider = (string) get_option( Settings::OPT_PROVIDER, 'openai' );
		$api_key = (string) get_option( Settings::OPT_API_KEY, '' );
		$model   = (string) get_option( Settings::OPT_MODEL, 'gpt-4o-mini' );
		$sys     = (string) get_option( Settings::OPT_SYSTEM_PROMPT, 'You are a helpful support assistant for this website. Be concise.' );

		$gemini_key   = (string) get_option( Settings::OPT_GEMINI_API_KEY, '' );
		$gemini_model = (string) get_option( Settings::OPT_GEMINI_MODEL, 'gemini-1.5-flash-latest' );

		// Content mode
		$context_mode = (string) get_option( Settings::OPT_CONTEXT_MODE, 'policy_and_site' );

		// Policy pages
		$policy_pages = get_option( Settings::OPT_POLICY_PAGES, array() );
		if ( ! is_array( $policy_pages ) ) {
			$policy_pages = array();
		}

		// Site search
		$site_enabled = (string) get_option( Settings::OPT_SITE_CONTEXT_ENABLED, 'yes' );
		$site_types   = get_option( Settings::OPT_SITE_CONTEXT_TYPES, array( 'page', 'post' ) );
		if ( ! is_array( $site_types ) ) {
			$site_types = array( 'page', 'post' );
		}
		$site_limit = absint( get_option( Settings::OPT_SITE_CONTEXT_LIMIT, 5 ) );

		// Privacy
		$history_enabled         = (string) get_option( Settings::OPT_HISTORY_ENABLED, 'yes' );
		$history_max_turns       = absint( get_option( Settings::OPT_HISTORY_MAX_TURNS, 10 ) );
		$privacy_disable_storage = (string) get_option( Settings::OPT_PRIVACY_DISABLE_STORAGE, 'no' );

		$rate_limit = absint( get_option( Settings::OPT_RATE_LIMIT_PER_10M, 20 ) );

		// Optional Woo
		$woo_enabled = (string) get_option( Settings::OPT_WOO_CONTEXT_ENABLED, 'no' );
		$woo_limit   = absint( get_option( Settings::OPT_WOO_CONTEXT_LIMIT, 5 ) );

		// UI
		$ui_title       = (string) get_option( Settings::OPT_UI_TITLE, __( 'Chat with us', 'jrt-ai-agent' ) );
		$ui_placeholder = (string) get_option( Settings::OPT_UI_PLACEHOLDER, __( 'Type your question…', 'jrt-ai-agent' ) );

		$icon_type = (string) get_option( Settings::OPT_UI_ICON_TYPE, 'dashicon' );
		$dashicon  = (string) get_option( Settings::OPT_UI_DASHICON, 'dashicons-format-chat' );
		$svg_raw   = (string) get_option( Settings::OPT_UI_SVG, '' );

		$ui_footnote  = (string) get_option( Settings::OPT_UI_FOOTNOTE_TEXT, __( 'Answers may be AI-generated. For complex issues, contact support.', 'jrt-ai-agent' ) );
		$contact_page = absint( get_option( Settings::OPT_UI_CONTACT_PAGE_ID, 0 ) );
		$contact_lbl  = (string) get_option( Settings::OPT_UI_CONTACT_LABEL, __( 'Contact us', 'jrt-ai-agent' ) );

		$post_types = get_post_types( array( 'public' => true ), 'objects' );
		$pages      = get_pages( array( 'sort_column' => 'post_title', 'sort_order' => 'ASC' ) );

		$dashicons_list = $this->get_dashicons_list();
		$chat_color = (string) get_option( Settings::OPT_CHAT_ACCENT_COLOR, '#2563eb' ); // default blue
		if ( empty( $chat_color ) ) {
			$chat_color = '#2563eb';
		}

		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'JRT AI Agent Settings', 'jrt-ai-agent' ); ?></h1>

			<form method="post" action="options.php">
				<?php settings_fields( 'jrt_ai_agent_settings_group' ); ?>

				<h2><?php echo esc_html__( 'AI Provider', 'jrt-ai-agent' ); ?></h2>
				<table class="form-table" role="presentation">

					<!-- Provider selector -->
					<tr>
						<th scope="row">
							<label for="jrt_ai_agent_provider"><?php echo esc_html__( 'Provider', 'jrt-ai-agent' ); ?></label>
						</th>
						<td>
							<select id="jrt_ai_agent_provider" name="<?php echo esc_attr( Settings::OPT_PROVIDER ); ?>">
								<option value="openai" <?php selected( $provider, 'openai' ); ?>>
									<?php echo esc_html__( 'OpenAI (ChatGPT)', 'jrt-ai-agent' ); ?>
								</option>
								<option value="gemini" <?php selected( $provider, 'gemini' ); ?>>
									<?php echo esc_html__( 'Google Gemini', 'jrt-ai-agent' ); ?>
								</option>
							</select>
							<p class="description">
								<?php echo esc_html__( 'Choose which AI provider the chat widget will use.', 'jrt-ai-agent' ); ?>
							</p>
						</td>
					</tr>

					<!-- ✅ OpenAI fields -->
					<tbody class="jrt-ai-agent-provider-fields" data-provider="openai">
						<tr>
							<th scope="row">
								<label for="jrt_ai_agent_api_key"><?php echo esc_html__( 'OpenAI API Key', 'jrt-ai-agent' ); ?></label>
							</th>
							<td>
								<div class="jrt-ai-agent-field-row">
									<input
										type="password"
										id="jrt_ai_agent_api_key"
										name="<?php echo esc_attr( Settings::OPT_API_KEY ); ?>"
										value="<?php echo esc_attr( $api_key ); ?>"
										class="regular-text"
										autocomplete="new-password"
									/>

									<button
										type="button"
										class="button"
										data-jrt-ai-agent-modal-open="jrt-ai-agent-api-key-modal"
										aria-haspopup="dialog"
										aria-controls="jrt-ai-agent-api-key-modal"
									>
										<?php echo esc_html__( 'How to get OpenAI API key?', 'jrt-ai-agent' ); ?>
									</button>
								</div>

								<p class="description">
									<?php echo esc_html__( 'Paste your OpenAI API key here. Keep it private.', 'jrt-ai-agent' ); ?>
								</p>
							</td>
						</tr>

						<tr>
							<th scope="row">
								<label for="jrt_ai_agent_model"><?php echo esc_html__( 'OpenAI Model', 'jrt-ai-agent' ); ?></label>
							</th>
							<td>
								<input
									type="text"
									id="jrt_ai_agent_model"
									name="<?php echo esc_attr( Settings::OPT_MODEL ); ?>"
									value="<?php echo esc_attr( $model ); ?>"
									class="regular-text"
								/>
							</td>
						</tr>
					</tbody>

					<!-- ✅ Gemini fields -->
					<tbody class="jrt-ai-agent-provider-fields" data-provider="gemini">
						<tr>
							<th scope="row">
								<label for="jrt_ai_agent_gemini_api_key"><?php echo esc_html__( 'Gemini API Key', 'jrt-ai-agent' ); ?></label>
							</th>
							<td>
								<div class="jrt-ai-agent-field-row">
									<input
										type="password"
										id="jrt_ai_agent_gemini_api_key"
										name="<?php echo esc_attr( Settings::OPT_GEMINI_API_KEY ); ?>"
										value="<?php echo esc_attr( $gemini_key ); ?>"
										class="regular-text"
										autocomplete="new-password"
									/>

									<button
										type="button"
										class="button"
										data-jrt-ai-agent-modal-open="jrt-ai-agent-gemini-key-modal"
										aria-haspopup="dialog"
										aria-controls="jrt-ai-agent-gemini-key-modal"
									>
										<?php echo esc_html__( 'How to get Gemini API key?', 'jrt-ai-agent' ); ?>
									</button>
								</div>

								<p class="description">
									<?php echo esc_html__( 'Paste your Gemini API key here. Keep it private.', 'jrt-ai-agent' ); ?>
								</p>
							</td>
						</tr>

						<tr>
							<th scope="row">
								<label for="jrt_ai_agent_gemini_model"><?php echo esc_html__( 'Gemini Model', 'jrt-ai-agent' ); ?></label>
							</th>
							<td>
								<input
									type="text"
									id="jrt_ai_agent_gemini_model"
									name="<?php echo esc_attr( Settings::OPT_GEMINI_MODEL ); ?>"
									value="<?php echo esc_attr( $gemini_model ); ?>"
									class="regular-text"
								/>
								<p class="description">
									<?php echo esc_html__( 'Example: gemini-1.5-flash-latest, gemini-1.5-pro', 'jrt-ai-agent' ); ?>
								</p>
							</td>
						</tr>
					</tbody>

					<!-- Shared system prompt (applies to both providers) -->
					<tr>
						<th scope="row">
							<label for="jrt_ai_agent_system_prompt"><?php echo esc_html__( 'System Instruction', 'jrt-ai-agent' ); ?></label>
						</th>
						<td>
							<textarea
								id="jrt_ai_agent_system_prompt"
								name="<?php echo esc_attr( Settings::OPT_SYSTEM_PROMPT ); ?>"
								class="large-text"
								rows="6"
							><?php echo esc_textarea( $sys ); ?></textarea>
						</td>
					</tr>

				</table>


				<h2><?php echo esc_html__( 'Chat UI', 'jrt-ai-agent' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="jrt_ai_agent_ui_title"><?php echo esc_html__( 'Chat Title', 'jrt-ai-agent' ); ?></label></th>
						<td><input type="text" id="jrt_ai_agent_ui_title" name="<?php echo esc_attr( Settings::OPT_UI_TITLE ); ?>" value="<?php echo esc_attr( $ui_title ); ?>" class="regular-text" /></td>
					</tr>

					<tr>
						<th scope="row"><label for="jrt_ai_agent_ui_placeholder"><?php echo esc_html__( 'Input Placeholder', 'jrt-ai-agent' ); ?></label></th>
						<td><input type="text" id="jrt_ai_agent_ui_placeholder" name="<?php echo esc_attr( Settings::OPT_UI_PLACEHOLDER ); ?>" value="<?php echo esc_attr( $ui_placeholder ); ?>" class="regular-text" /></td>
					</tr>

					<tr>
						<th scope="row"><?php echo esc_html__( 'Floating Icon', 'jrt-ai-agent' ); ?></th>
						<td>
							<p>
								<label for="jrt_ai_agent_ui_icon_type"><strong><?php echo esc_html__( 'Icon Type', 'jrt-ai-agent' ); ?></strong></label><br />
								<select id="jrt_ai_agent_ui_icon_type" name="<?php echo esc_attr( Settings::OPT_UI_ICON_TYPE ); ?>">
									<option value="dashicon" <?php selected( $icon_type, 'dashicon' ); ?>><?php echo esc_html__( 'WordPress Dashicon', 'jrt-ai-agent' ); ?></option>
									<option value="svg" <?php selected( $icon_type, 'svg' ); ?>><?php echo esc_html__( 'Upload SVG', 'jrt-ai-agent' ); ?></option>
								</select>
							</p>

							<div style="margin-top:10px;">
								<label for="jrt_ai_agent_ui_dashicon"><strong><?php echo esc_html__( 'Dashicon', 'jrt-ai-agent' ); ?></strong></label><br />
								<select id="jrt_ai_agent_ui_dashicon" name="<?php echo esc_attr( Settings::OPT_UI_DASHICON ); ?>">
									<?php foreach ( $dashicons_list as $class => $label ) : ?>
										<option value="<?php echo esc_attr( $class ); ?>" <?php selected( $dashicon, $class ); ?>>
											<?php echo esc_html( $label ); ?>
										</option>
									<?php endforeach; ?>
								</select>
								<span id="jrt_ai_agent_ui_dashicon_preview" class="dashicons <?php echo esc_attr( $dashicon ); ?>" style="font-size:22px; vertical-align:middle; margin-left:10px;"></span>
							</div>

							<div style="margin-top:14px;">
								<label for="jrt_ai_agent_ui_svg_file"><strong><?php echo esc_html__( 'SVG Upload', 'jrt-ai-agent' ); ?></strong></label><br />
								<input type="file" id="jrt_ai_agent_ui_svg_file" accept=".svg" />
								<p class="description"><?php echo esc_html__( 'Choose an SVG file. The SVG code will be saved and used as the bubble icon.', 'jrt-ai-agent' ); ?></p>

								<textarea id="jrt_ai_agent_ui_svg" name="<?php echo esc_attr( Settings::OPT_UI_SVG ); ?>" class="large-text" rows="5" placeholder="<?php echo esc_attr__( '<svg ...>...</svg>', 'jrt-ai-agent' ); ?>"><?php echo esc_textarea( $svg_raw ); ?></textarea>

								<div id="jrt_ai_agent_ui_svg_preview" style="margin-top:10px; padding:10px; border:1px solid #ddd; border-radius:6px; max-width:140px;">
									<?php
									// Preview the sanitized SVG.
									$preview = $this->sanitize_svg( $svg_raw );
									echo wp_kses(
										$preview,
										$this->get_allowed_svg_tags()
									);
									?>
								</div>
							</div>
						</td>
					</tr>

					<tr>
						<th scope="row"><label for="jrt_ai_agent_ui_footnote"><?php echo esc_html__( 'Footnote Text', 'jrt-ai-agent' ); ?></label></th>
						<td><textarea id="jrt_ai_agent_ui_footnote" name="<?php echo esc_attr( Settings::OPT_UI_FOOTNOTE_TEXT ); ?>" class="large-text" rows="3"><?php echo esc_textarea( $ui_footnote ); ?></textarea></td>
					</tr>

					<tr>
						<th scope="row"><?php echo esc_html__( 'Contact Link', 'jrt-ai-agent' ); ?></th>
						<td>
							<p>
								<label for="jrt_ai_agent_ui_contact_page"><strong><?php echo esc_html__( 'Contact Page', 'jrt-ai-agent' ); ?></strong></label><br />
								<select id="jrt_ai_agent_ui_contact_page" name="<?php echo esc_attr( Settings::OPT_UI_CONTACT_PAGE_ID ); ?>">
									<option value="0" <?php selected( $contact_page, 0 ); ?>><?php echo esc_html__( '— None —', 'jrt-ai-agent' ); ?></option>
									<?php foreach ( $pages as $p ) : ?>
										<option value="<?php echo esc_attr( $p->ID ); ?>" <?php selected( $contact_page, (int) $p->ID ); ?>>
											<?php echo esc_html( $p->post_title ); ?>
										</option>
									<?php endforeach; ?>
								</select>
							</p>

							<p>
								<label for="jrt_ai_agent_ui_contact_label"><strong><?php echo esc_html__( 'Link Label', 'jrt-ai-agent' ); ?></strong></label><br />
								<input type="text" id="jrt_ai_agent_ui_contact_label" name="<?php echo esc_attr( Settings::OPT_UI_CONTACT_LABEL ); ?>" value="<?php echo esc_attr( $contact_lbl ); ?>" class="regular-text" />
							</p>

							<p class="description"><?php echo esc_html__( 'Optional: shows a link in the footnote so visitors can reach a real person.', 'jrt-ai-agent' ); ?></p>
						</td>
					</tr>
				</table>

				<h2><?php echo esc_html__( 'Content Sources Mode', 'jrt-ai-agent' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="jrt_ai_agent_context_mode"><?php echo esc_html__( 'Mode', 'jrt-ai-agent' ); ?></label></th>
						<td>
							<select id="jrt_ai_agent_context_mode" name="<?php echo esc_attr( Settings::OPT_CONTEXT_MODE ); ?>">
								<option value="policy_only" <?php selected( $context_mode, 'policy_only' ); ?>><?php echo esc_html__( 'Policy pages only (strict)', 'jrt-ai-agent' ); ?></option>
								<option value="policy_and_site" <?php selected( $context_mode, 'policy_and_site' ); ?>><?php echo esc_html__( 'Policy + Site search (recommended)', 'jrt-ai-agent' ); ?></option>
								<option value="site_wide" <?php selected( $context_mode, 'site_wide' ); ?>><?php echo esc_html__( 'Site-wide (search selected post types)', 'jrt-ai-agent' ); ?></option>
							</select>
						</td>
					</tr>
				</table>

				<h2><?php echo esc_html__( 'Grounding Context', 'jrt-ai-agent' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php echo esc_html__( 'Policy Pages', 'jrt-ai-agent' ); ?></th>
						<td>
							<select name="<?php echo esc_attr( Settings::OPT_POLICY_PAGES ); ?>[]" multiple size="8" style="min-width: 380px;">
								<?php foreach ( $pages as $p ) : ?>
									<option value="<?php echo esc_attr( $p->ID ); ?>" <?php selected( in_array( (int) $p->ID, array_map( 'intval', $policy_pages ), true ), true ); ?>>
										<?php echo esc_html( $p->post_title ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>

					<tr>
						<th scope="row"><?php echo esc_html__( 'Site Content Search', 'jrt-ai-agent' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( Settings::OPT_SITE_CONTEXT_ENABLED ); ?>" value="yes" <?php checked( 'yes', $site_enabled ); ?> />
								<?php echo esc_html__( 'Enable site content search', 'jrt-ai-agent' ); ?>
							</label>

							<p style="margin-top:10px;"><strong><?php echo esc_html__( 'Post Types', 'jrt-ai-agent' ); ?></strong></p>
							<?php foreach ( $post_types as $key => $obj ) : ?>
								<label style="display:block; margin: 2px 0;">
									<input type="checkbox" name="<?php echo esc_attr( Settings::OPT_SITE_CONTEXT_TYPES ); ?>[]" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, $site_types, true ) ); ?> />
									<?php echo esc_html( $obj->labels->singular_name ); ?>
								</label>
							<?php endforeach; ?>

							<p style="margin-top:10px;">
								<label for="jrt_ai_agent_site_limit"><strong><?php echo esc_html__( 'Max Items', 'jrt-ai-agent' ); ?></strong></label>
								<input id="jrt_ai_agent_site_limit" type="number" name="<?php echo esc_attr( Settings::OPT_SITE_CONTEXT_LIMIT ); ?>" value="<?php echo esc_attr( $site_limit ); ?>" style="width:80px;" />
							</p>
						</td>
					</tr>

					<tr>
						<th scope="row"><?php echo esc_html__( 'Optional WooCommerce Products', 'jrt-ai-agent' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( Settings::OPT_WOO_CONTEXT_ENABLED ); ?>" value="yes" <?php checked( 'yes', $woo_enabled ); ?> />
								<?php echo esc_html__( 'Enable product context if WooCommerce is active', 'jrt-ai-agent' ); ?>
							</label>

							<p style="margin-top:10px;">
								<label for="jrt_ai_agent_woo_limit"><strong><?php echo esc_html__( 'Max Products', 'jrt-ai-agent' ); ?></strong></label>
								<input id="jrt_ai_agent_woo_limit" type="number" name="<?php echo esc_attr( Settings::OPT_WOO_CONTEXT_LIMIT ); ?>" value="<?php echo esc_attr( $woo_limit ); ?>" style="width:80px;" />
							</p>
						</td>
					</tr>
				</table>

				<h2><?php echo esc_html__( 'Privacy & Chat Behavior', 'jrt-ai-agent' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php echo esc_html__( 'Conversation Memory', 'jrt-ai-agent' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( Settings::OPT_HISTORY_ENABLED ); ?>" value="yes" <?php checked( 'yes', $history_enabled ); ?> />
								<?php echo esc_html__( 'Enable memory (sends recent history to AI)', 'jrt-ai-agent' ); ?>
							</label>

							<p style="margin-top:8px;">
								<label>
									<input type="checkbox" name="<?php echo esc_attr( Settings::OPT_PRIVACY_DISABLE_STORAGE ); ?>" value="yes" <?php checked( 'yes', $privacy_disable_storage ); ?> />
									<?php echo esc_html__( 'Privacy mode: disable browser storage and do not send chat history', 'jrt-ai-agent' ); ?>
								</label>
							</p>

							<p>
								<label for="jrt_ai_agent_history_max_turns"><strong><?php echo esc_html__( 'History Max Turns', 'jrt-ai-agent' ); ?></strong></label>
								<input id="jrt_ai_agent_history_max_turns" type="number" name="<?php echo esc_attr( Settings::OPT_HISTORY_MAX_TURNS ); ?>" value="<?php echo esc_attr( $history_max_turns ); ?>" style="width:80px;" />
							</p>
						</td>
					</tr>

					<tr>
						<th scope="row"><label for="jrt_ai_agent_rate_limit"><?php echo esc_html__( 'Rate Limit (per 10 minutes)', 'jrt-ai-agent' ); ?></label></th>
						<td>
							<input id="jrt_ai_agent_rate_limit" type="number" name="<?php echo esc_attr( Settings::OPT_RATE_LIMIT_PER_10M ); ?>" value="<?php echo esc_attr( $rate_limit ); ?>" style="width:80px;" />
						</td>
					</tr>
				</table>

				<h2><?php echo esc_html__( 'Chat Appearance', 'jrt-ai-agent' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row">
							<label for="jrt_ai_agent_chat_accent_color"><?php echo esc_html__( 'Chat Accent Color', 'jrt-ai-agent' ); ?></label>
						</th>
						<td>
							<input
								type="text"
								id="jrt_ai_agent_chat_accent_color"
								name="<?php echo esc_attr( Settings::OPT_CHAT_ACCENT_COLOR ); ?>"
								value="<?php echo esc_attr( $chat_color ); ?>"
								class="jrt-ai-agent-color-field"
								data-default-color="#2563eb"
							/>
							<p class="description">
								<?php echo esc_html__( 'Used for the chat header and buttons.', 'jrt-ai-agent' ); ?>
							</p>
						</td>
					</tr>
				</table>


				<?php submit_button(); ?>
			</form>

			<hr />
			<h2><?php echo esc_html__( 'Shortcode', 'jrt-ai-agent' ); ?></h2>
			<p><code>[jrt_ai_agent_chat]</code></p>

			<h2><?php echo esc_html__( 'Support Development', 'jrt-ai-agent' ); ?></h2>
			<p class="description"><?php echo esc_html__( 'If you find this plugin helpful, you can support development via PayPal:', 'jrt-ai-agent' ); ?></p>
			<p>
				<a class="button button-primary" href="<?php echo esc_url( self::PAYPAL_DONATE_URL ); ?>" target="_blank" rel="noopener noreferrer">
					<?php echo esc_html__( 'Donate via PayPal', 'jrt-ai-agent' ); ?>
				</a>
			</p>

			<div
				id="jrt-ai-agent-api-key-modal"
				class="jrt-ai-agent-modal"
				hidden
				role="dialog"
				aria-modal="true"
				aria-hidden="true"
				aria-labelledby="jrt-ai-agent-api-key-modal-title"
				>
				<div class="jrt-ai-agent-modal__overlay"></div>

				<div class="jrt-ai-agent-modal__panel" role="document">
					<div class="jrt-ai-agent-modal__header">
					<h2 id="jrt-ai-agent-api-key-modal-title" class="jrt-ai-agent-modal__title">
						<?php echo esc_html__( 'How to get an OpenAI API key', 'jrt-ai-agent' ); ?>
					</h2>

					<button
						type="button"
						class="button"
						data-jrt-ai-agent-modal-close="jrt-ai-agent-api-key-modal"
						aria-label="<?php echo esc_attr__( 'Close', 'jrt-ai-agent' ); ?>"
					>
						<?php echo esc_html__( 'Close', 'jrt-ai-agent' ); ?>
					</button>
					</div>

					<div class="jrt-ai-agent-modal__body">
					<ol class="jrt-ai-agent-steps">
						<li><?php echo esc_html__( 'Open the OpenAI Platform and log in to your account.', 'jrt-ai-agent' ); ?></li>
						<li><?php echo esc_html__( 'Go to Settings → API keys (or API Keys page in the dashboard).', 'jrt-ai-agent' ); ?></li>
						<li><?php echo esc_html__( 'Click “Create new secret key”.', 'jrt-ai-agent' ); ?></li>
						<li><?php echo esc_html__( 'Copy the key (you may not be able to view it again later).', 'jrt-ai-agent' ); ?></li>
						<li><?php echo esc_html__( 'Paste it into the API Key field here, then Save Changes.', 'jrt-ai-agent' ); ?></li>
					</ol>

					<div class="jrt-ai-agent-note">
						<strong><?php echo esc_html__( 'Important:', 'jrt-ai-agent' ); ?></strong>
						<?php echo esc_html__( 'Never expose your API key in public code, client-side scripts, or screenshots. Treat it like a password.', 'jrt-ai-agent' ); ?>
					</div>
					</div>

					<div class="jrt-ai-agent-modal__footer">
					<button
						type="button"
						class="button button-primary"
						data-jrt-ai-agent-modal-close="jrt-ai-agent-api-key-modal"
					>
						<?php echo esc_html__( 'Got it', 'jrt-ai-agent' ); ?>
					</button>
					</div>
				</div>
			</div>

			<div
				id="jrt-ai-agent-gemini-key-modal"
				class="jrt-ai-agent-modal"
				hidden
				role="dialog"
				aria-modal="true"
				aria-hidden="true"
				aria-labelledby="jrt-ai-agent-gemini-key-modal-title"
			>
				<div class="jrt-ai-agent-modal__overlay"></div>

				<div class="jrt-ai-agent-modal__panel" role="document">
					<div class="jrt-ai-agent-modal__header">
						<h2 id="jrt-ai-agent-gemini-key-modal-title" class="jrt-ai-agent-modal__title">
							<?php echo esc_html__( 'How to get a Gemini API key', 'jrt-ai-agent' ); ?>
						</h2>

						<button
							type="button"
							class="button"
							data-jrt-ai-agent-modal-close="jrt-ai-agent-gemini-key-modal"
							aria-label="<?php echo esc_attr__( 'Close', 'jrt-ai-agent' ); ?>"
						>
							<?php echo esc_html__( 'Close', 'jrt-ai-agent' ); ?>
						</button>
					</div>

					<div class="jrt-ai-agent-modal__body">
						<ol class="jrt-ai-agent-steps">
							<li><?php echo esc_html__( 'Open Google AI Studio and sign in with your Google account.', 'jrt-ai-agent' ); ?></li>
							<li><?php echo esc_html__( 'Go to the API Keys page.', 'jrt-ai-agent' ); ?></li>
							<li><?php echo esc_html__( 'Create a new API key (select or create a project if asked).', 'jrt-ai-agent' ); ?></li>
							<li><?php echo esc_html__( 'Copy the key and paste it into the Gemini API Key field here, then Save Changes.', 'jrt-ai-agent' ); ?></li>
						</ol>

						<div class="jrt-ai-agent-note">
							<strong><?php echo esc_html__( 'Important:', 'jrt-ai-agent' ); ?></strong>
							<?php echo esc_html__( 'Never expose your API key in public code, client-side scripts, or screenshots. Treat it like a password.', 'jrt-ai-agent' ); ?>
						</div>
					</div>

					<div class="jrt-ai-agent-modal__footer">
						<button
							type="button"
							class="button button-primary"
							data-jrt-ai-agent-modal-close="jrt-ai-agent-gemini-key-modal"
						>
							<?php echo esc_html__( 'Got it', 'jrt-ai-agent' ); ?>
						</button>
					</div>
				</div>
			</div>

		</div>
		<?php
	}

	/* ---------------- Sanitizers ---------------- */

	public function sanitize_textarea( string $value ) : string {
		$value = wp_unslash( $value );
		return sanitize_textarea_field( $value );
	}

	public function sanitize_yes_no( $value ) : string {
		return ( 'yes' === (string) $value ) ? 'yes' : 'no';
	}

	public function sanitize_context_mode( $value ) : string {
		$value   = sanitize_key( (string) $value );
		$allowed = array( 'policy_only', 'policy_and_site', 'site_wide' );
		return in_array( $value, $allowed, true ) ? $value : 'policy_and_site';
	}

	public function sanitize_icon_type( $value ) : string {
		$value   = sanitize_key( (string) $value );
		$allowed = array( 'dashicon', 'svg' );
		return in_array( $value, $allowed, true ) ? $value : 'dashicon';
	}

	public function sanitize_dashicon( $value ) : string {
		$value = sanitize_text_field( (string) $value );
		// dashicons-... only
		if ( 0 !== strpos( $value, 'dashicons-' ) ) {
			return 'dashicons-format-chat';
		}
		// Keep it short.
		if ( strlen( $value ) > 60 ) {
			return 'dashicons-format-chat';
		}
		return $value;
	}

	/**
	 * Store sanitized SVG markup.
	 */
	public function sanitize_svg( $value ) : string {
		$svg = (string) wp_unslash( (string) $value );
		$svg = trim( $svg );

		if ( '' === $svg ) {
			return '';
		}

		// Must contain <svg
		if ( false === stripos( $svg, '<svg' ) ) {
			return '';
		}

		$svg = wp_kses( $svg, $this->get_allowed_svg_tags() );

		// Final trim.
		return trim( $svg );
	}

	/**
	 * @param mixed $value
	 * @return int[]
	 */
	public function sanitize_int_array( $value ) : array {
		if ( ! is_array( $value ) ) {
			return array();
		}
		return array_values( array_filter( array_map( 'absint', $value ) ) );
	}

	/**
	 * @param mixed $value
	 * @return string[]
	 */
	public function sanitize_key_array( $value ) : array {
		if ( ! is_array( $value ) ) {
			return array();
		}
		$out = array();
		foreach ( $value as $v ) {
			$k = sanitize_key( (string) $v );
			if ( '' !== $k ) {
				$out[] = $k;
			}
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * Keep a small curated list (you can add more).
	 */
	private function get_dashicons_list() : array {
		return array(
			'dashicons-format-chat'    => 'Chat',
			'dashicons-sos'            => 'Support',
			'dashicons-admin-comments' => 'Comments',
			'dashicons-megaphone'      => 'Megaphone',
			'dashicons-admin-site'     => 'Site',
			'dashicons-editor-help'    => 'Help',
			'dashicons-smiley'         => 'Smiley',
			'dashicons-admin-users'    => 'Users',
			'dashicons-email'          => 'Email',
			'dashicons-format-status'  => 'Status',
		);
	}

	/**
	 * Allowed tags/attrs for SVG sanitization.
	 */
	private function get_allowed_svg_tags() : array {
		return array(
			'svg' => array(
				'xmlns'       => true,
				'viewBox'     => true,
				'width'       => true,
				'height'      => true,
				'fill'        => true,
				'stroke'      => true,
				'stroke-width'=> true,
				'aria-hidden' => true,
				'role'        => true,
				'class'       => true,
			),
			'g' => array(
				'fill'        => true,
				'stroke'      => true,
				'stroke-width'=> true,
				'transform'   => true,
				'class'       => true,
			),
			'path' => array(
				'd'           => true,
				'fill'        => true,
				'stroke'      => true,
				'stroke-width'=> true,
				'transform'   => true,
				'class'       => true,
			),
			'circle' => array(
				'cx'          => true,
				'cy'          => true,
				'r'           => true,
				'fill'        => true,
				'stroke'      => true,
				'stroke-width'=> true,
			),
			'rect' => array(
				'x'           => true,
				'y'           => true,
				'width'       => true,
				'height'      => true,
				'rx'          => true,
				'ry'          => true,
				'fill'        => true,
				'stroke'      => true,
				'stroke-width'=> true,
			),
			'line' => array(
				'x1'          => true,
				'y1'          => true,
				'x2'          => true,
				'y2'          => true,
				'stroke'      => true,
				'stroke-width'=> true,
			),
			'polyline' => array(
				'points'      => true,
				'fill'        => true,
				'stroke'      => true,
				'stroke-width'=> true,
			),
			'polygon' => array(
				'points'      => true,
				'fill'        => true,
				'stroke'      => true,
				'stroke-width'=> true,
			),
		);
	}

	public function sanitize_provider( $value ) : string {
		$value   = sanitize_key( (string) $value );
		$allowed = array( 'openai', 'gemini' );
		return in_array( $value, $allowed, true ) ? $value : 'openai';
	}
}
