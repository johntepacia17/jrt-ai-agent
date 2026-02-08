<?php
namespace JRT_AI_AGENT;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Plugin {

	private static $instance = null;

	private $admin;
	private $ajax;
	private $agent;
	private $policy_context;
	private $site_context;
	private $woo_context;

	private function __construct() {}

	public static function instance() : Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function init() : void {
		require_once JRT_AI_AGENT_PLUGIN_DIR . 'includes/class-jrt-ai-agent-settings.php';
		require_once JRT_AI_AGENT_PLUGIN_DIR . 'includes/class-jrt-ai-agent-admin.php';
		require_once JRT_AI_AGENT_PLUGIN_DIR . 'includes/class-jrt-ai-agent-ajax.php';
		require_once JRT_AI_AGENT_PLUGIN_DIR . 'includes/class-jrt-ai-agent-agent.php';
		require_once JRT_AI_AGENT_PLUGIN_DIR . 'includes/class-jrt-ai-agent-policy-context.php';
		require_once JRT_AI_AGENT_PLUGIN_DIR . 'includes/class-jrt-ai-agent-site-context.php';
		require_once JRT_AI_AGENT_PLUGIN_DIR . 'includes/class-jrt-ai-agent-woo-context.php';

		$this->policy_context = new Policy_Context();
		$this->site_context   = new Site_Context();
		$this->woo_context    = new Woo_Context();

		$this->agent = new Agent(
			$this->policy_context,
			$this->site_context,
			$this->woo_context
		);

		$this->ajax  = new Ajax( $this->agent );
		$this->admin = new Admin();

		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_front_assets' ) );
		add_shortcode( 'jrt_ai_agent_chat', array( $this, 'render_chat_shortcode' ) );
	}

	public function enqueue_front_assets() : void {
        // Icon settings (new)
        $icon_type = (string) get_option( Settings::OPT_UI_ICON_TYPE, 'dashicon' );

        // Dashicons are NOT loaded on frontend by default.
        if ( 'dashicon' === $icon_type ) {
            wp_enqueue_style( 'dashicons' );
        }

        wp_register_style(
            'jrt-ai-agent-chat',
            JRT_AI_AGENT_PLUGIN_URL . 'assets/css/jrt-ai-agent-chat.css',
            array(),
            JRT_AI_AGENT_VERSION
        );

        wp_register_script(
            'jrt-ai-agent-chat',
            JRT_AI_AGENT_PLUGIN_URL . 'assets/js/jrt-ai-agent-chat.js',
            array(),
            JRT_AI_AGENT_VERSION,
            true
        );

        wp_enqueue_style( 'jrt-ai-agent-chat' );
        wp_enqueue_script( 'jrt-ai-agent-chat' );

        $history_enabled = ( 'yes' === (string) get_option( Settings::OPT_HISTORY_ENABLED, 'yes' ) );
        $privacy_disable = ( 'yes' === (string) get_option( Settings::OPT_PRIVACY_DISABLE_STORAGE, 'no' ) );

        $ui_title       = (string) get_option( Settings::OPT_UI_TITLE, __( 'Chat with us', 'jrt-ai-agent' ) );
        $ui_placeholder = (string) get_option( Settings::OPT_UI_PLACEHOLDER, __( 'Type your question…', 'jrt-ai-agent' ) );

        $dashicon = (string) get_option( Settings::OPT_UI_DASHICON, 'dashicons-format-chat' );

        wp_localize_script(
            'jrt-ai-agent-chat',
            'jrtAiAgentChat',
            array(
                'ajaxUrl'               => admin_url( 'admin-ajax.php' ),
                'nonce'                 => wp_create_nonce( 'jrt_ai_agent_chat_nonce' ),
                'historyEnabled'        => $history_enabled ? 1 : 0,
                'historyMaxTurns'       => absint( get_option( Settings::OPT_HISTORY_MAX_TURNS, 10 ) ),
                'privacyDisableStorage' => $privacy_disable ? 1 : 0,

                'title'                 => $ui_title,
                'placeholder'           => $ui_placeholder,

                'iconType'              => $icon_type,
                'dashicon'              => $dashicon,
            )
        );

        $chat_color = (string) get_option( \JRT_AI_AGENT\Settings::OPT_CHAT_ACCENT_COLOR, '#2563eb' );
        $chat_color = sanitize_hex_color( $chat_color );
        if ( empty( $chat_color ) ) {
            $chat_color = '#2563eb';
        }

        wp_add_inline_style(
            'jrt-ai-agent-chat',
            ':root{--jrt-ai-agent-accent:' . $chat_color . ';}'
        );

    }

	public function render_chat_shortcode( $atts ) : string {
        $title       = (string) get_option( Settings::OPT_UI_TITLE, __( 'Chat with us', 'jrt-ai-agent' ) );
        $placeholder = (string) get_option( Settings::OPT_UI_PLACEHOLDER, __( 'Type your question…', 'jrt-ai-agent' ) );

        // Icon
        $icon_type = (string) get_option( Settings::OPT_UI_ICON_TYPE, 'dashicon' );
        $dashicon  = (string) get_option( Settings::OPT_UI_DASHICON, 'dashicons-format-chat' );
        $svg_icon  = (string) get_option( Settings::OPT_UI_SVG, '' );

        // Footnote + contact page selection
        $footnote_text = (string) get_option(
            Settings::OPT_UI_FOOTNOTE_TEXT,
            __( 'Answers may be AI-generated. For complex issues, contact support.', 'jrt-ai-agent' )
        );

        $contact_page_id = absint( get_option( Settings::OPT_UI_CONTACT_PAGE_ID, 0 ) );
        $contact_url     = $contact_page_id > 0 ? get_permalink( $contact_page_id ) : '';
        $contact_label   = (string) get_option( Settings::OPT_UI_CONTACT_LABEL, __( 'Contact us', 'jrt-ai-agent' ) );

        ob_start();
        ?>
        <div class="jrt-ai-agent-chat" data-jrt-ai-agent-chat>
            <button class="jrt-ai-agent-chat__bubble" type="button" aria-label="<?php echo esc_attr__( 'Open chat', 'jrt-ai-agent' ); ?>">
                <?php if ( 'svg' === $icon_type && ! empty( $svg_icon ) ) : ?>
                    <span class="jrt-ai-agent-chat__bubble-icon jrt-ai-agent-chat__bubble-icon--svg" aria-hidden="true">
                        <?php
                        // SVG was sanitized on save; still escape again on output.
                        echo wp_kses( $svg_icon, $this->allowed_svg_for_output() );
                        ?>
                    </span>
                <?php else : ?>
                    <span class="jrt-ai-agent-chat__bubble-icon dashicons <?php echo esc_attr( $dashicon ); ?>" aria-hidden="true"></span>
                <?php endif; ?>
            </button>

            <div class="jrt-ai-agent-chat__panel" hidden>
                <div class="jrt-ai-agent-chat__header">
                    <div class="jrt-ai-agent-chat__title"><?php echo esc_html( $title ); ?></div>
                    <button class="jrt-ai-agent-chat__close" type="button" aria-label="<?php echo esc_attr__( 'Close chat', 'jrt-ai-agent' ); ?>">✕</button>
                </div>

                <div class="jrt-ai-agent-chat__messages" data-jrt-ai-agent-messages></div>

                <form class="jrt-ai-agent-chat__form" data-jrt-ai-agent-form>
                    <input class="jrt-ai-agent-chat__input" type="text" name="message" placeholder="<?php echo esc_attr( $placeholder ); ?>" required />
                    <button class="jrt-ai-agent-chat__send" type="submit"><?php echo esc_html__( 'Send', 'jrt-ai-agent' ); ?></button>
                </form>

                <div class="jrt-ai-agent-chat__footnote">
                    <span class="jrt-ai-agent-chat__footnote-text"><?php echo esc_html( $footnote_text ); ?></span>

                    <?php if ( ! empty( $contact_url ) ) : ?>
                        <span class="jrt-ai-agent-chat__footnote-sep"> · </span>
                        <a class="jrt-ai-agent-chat__footnote-link" href="<?php echo esc_url( $contact_url ); ?>">
                            <?php echo esc_html( $contact_label ); ?>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
        return (string) ob_get_clean();
    }

    /**
     * Allowed SVG tags/attributes for safe frontend output.
     *
     * @return array<string, array<string, bool>>
     */
    private function allowed_svg_for_output() : array {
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


}
