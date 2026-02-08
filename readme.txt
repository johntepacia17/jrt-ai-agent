=== JRT AI Agent ===
Contributors: jrtwebsolutions
Tags: ai, chatbot, customer support, gemini, chatgpt
Requires at least: 6.0
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.en.html

AI support chat widget grounded by your site content, with privacy mode and optional WooCommerce product context.

== Description ==

JRT AI Agent adds a smart AI chat assistant to your WordPress website to help visitors get quick answers — without replacing real human support.

The assistant is designed to be helpful, transparent, and safe. It only answers questions using the content you allow and clearly guides visitors to contact a real person when needed.

The plugin works on any WordPress site. WooCommerce integration is optional.

⚠️ **Important:** This plugin relies on third-party AI services to generate responses. Please see the **Third-Party Services** section below for full details.

== Features ==

* AI-powered chat assistant for WordPress
* Uses selected policy pages (privacy, terms, refunds, etc.)
* Optional site-wide content search
  - Pages
  - Posts
  - Custom post types
* Optional WooCommerce product context
* Customizable chat UI:
  - Chat title
  - Input placeholder
  - Floating icon (Dashicon or SVG)
  - Footnote text
  - Contact page link
* Privacy controls:
  - Disable browser storage
  - Limit or disable conversation memory
* Built-in rate limiting
* Clean floating chat interface
* No external services required **except your chosen AI provider**

== How It Works ==

1. You provide an AI API key (for example, OpenAI or Google Gemini).
2. You choose which pages or content the AI is allowed to read.
3. Visitors open the chat and ask questions.
4. The AI responds only using the allowed content.
5. If information is missing, the assistant explains and suggests contacting support.

The AI will never invent policies, products, or site information it cannot find.

== Quick Start ==

1. Install and activate JRT AI Agent
2. Go to Settings → JRT AI Agent
3. Enter your AI API key
4. Select your policy pages (Privacy Policy, Terms, etc.)
5. (Optional) Enable site content search
6. Customize the chat title, icon, and footer text
7. Add the chat to any page using: [jrt_ai_agent_chat]

That’s it! Your AI support assistant is now live.

== Installation ==

1. Upload the `jrt-ai-agent` folder to `/wp-content/plugins/`
2. Activate the plugin through the Plugins menu
3. Go to Settings → JRT AI Agent
4. Configure your AI provider and chat settings
5. Add the chat using the shortcode

== Usage ==

Add the chat assistant anywhere using this shortcode:

[jrt_ai_agent_chat]

The chat appears as a floating button on the page.

== Settings Guide ==

=== AI Provider ===
* Enter your AI API key
* Choose the model (default works for most sites)
* Customize the system instruction if needed

=== Chat UI ===
* Chat Title – Text shown at the top of the chat
* Input Placeholder – Text inside the message field
* Floating Icon
  - Choose a WordPress Dashicon
  - Or upload a custom SVG icon
* Footnote Text
  - Example: “Answers may be AI-generated. For complex issues, contact support.”
* Contact Link
  - Select a published page (for example, Contact Us)
  - Shown below the chat so users can reach a real person

=== Content Sources ===
* Policy Pages
  - Select pages like Privacy Policy, Terms, Refunds
* Site Content Search
  - Allow the AI to search pages, posts, or custom post types
* Optional WooCommerce Products
  - Enable only if WooCommerce is installed

=== Privacy & Chat Behavior ===
* Enable or disable conversation memory
* Set how many past messages are remembered
* Privacy mode disables browser storage entirely
* Rate limit controls how many messages a visitor can send

== Third-Party Services ==

JRT AI Agent relies on external AI services to generate responses. The plugin does **not** function as an AI assistant without configuring at least one supported provider.

### OpenAI (ChatGPT)
* **Service:** OpenAI API
* **Purpose:** Generates AI-powered chat responses
* **Data Sent:**  
  - User-submitted chat messages  
  - Optional recent conversation history (if enabled)  
  - Selected site content used for grounding responses  
* **When Data Is Sent:**  
  - Only when a visitor submits a message via the chat widget
* **Terms of Service:**  
  https://openai.com/terms
* **Privacy Policy:**  
  https://openai.com/privacy

### Google Gemini
* **Service:** Google Generative Language API (Gemini)
* **Purpose:** Generates AI-powered chat responses
* **Data Sent:**  
  - User-submitted chat messages  
  - Optional recent conversation history (if enabled)  
  - Selected site content used for grounding responses  
* **When Data Is Sent:**  
  - Only when a visitor submits a message via the chat widget
* **Terms of Service:**  
  https://policies.google.com/terms
* **Privacy Policy:**  
  https://policies.google.com/privacy

⚠️ **Note:** The site owner is responsible for reviewing and complying with the terms and privacy policies of the selected AI provider.

== Privacy Policy ==

JRT AI Agent does not collect or store personal data by default.

When enabled, chat messages are sent to the configured third-party AI provider solely for the purpose of generating responses. No chat data is stored on your server unless you explicitly enable conversation memory.

Optional browser storage may be used to maintain short conversation history for a better user experience. This can be fully disabled in the plugin settings.

Site owners are responsible for updating their privacy policy to inform users about AI-generated responses and third-party data processing.

== Frequently Asked Questions ==

= Do I need WooCommerce? =
No. WooCommerce support is optional.

= Can the AI make up answers? =
No. The assistant is instructed to respond only using available site content.

= Can I disable conversation memory? =
Yes. You can disable both browser storage and conversation history.

= Does this replace human support? =
No. It assists visitors and clearly guides them to real support when needed.

== Support ==

For support, feature requests, or custom development:
https://www.jrtwebsolutions.com

If you find this plugin helpful, you can support development via PayPal from the settings page.

== Changelog ==

= 1.0.0 =
* Initial release
* AI-powered support assistant
* Customizable UI and privacy controls
* Optional WooCommerce integration
