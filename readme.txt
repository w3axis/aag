=== AAG Content Summarizer ===
Contributors: w3axis
Donate link: https://w3axis.com/product/aag-content-summarizer-for-llms/
Tags: summary, ai, llm, openrouter, content, automation
Requires at least: 6.0
Tested up to: 6.4
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Generate AI-powered summaries for pages and posts with LLM visibility control. Powered by OpenRouter.

== Description ==

AAG Content Summarizer is a powerful tool designed to help you generate concise, professional summaries for your WordPress content using state-of-the-art LLMs via OpenRouter.

= Key Features =
* **AI-Powered Summaries**: Leverage OpenRouter models (like Gemini, GPT, Qwen) to summarize your posts.
* **Visibility Control**: Hide summaries from human readers while keeping them visible to LLMs and crawlers (perfect for SEO and AI discovery).
* **Easy Setup**: Just enter your OpenRouter API key and you're ready to go.
* **Bulk Generation**: Generate summaries for multiple posts at once.
* **Custom Templates**: Define exactly how your summaries should look.

== Installation ==

1. Upload the plugin folder to the `/wp-content/plugins/` directory.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Navigate to **AAG Summarizer > Settings** to enter your API key.

== Frequently Asked Questions ==

= What is OpenRouter? =
OpenRouter is a unified API for access to various AI models. You'll need an API key from [OpenRouter.ai](https://openrouter.ai/).

= Can I hide summaries from my site visitors? =
Yes! In the settings or on individual post pages, you can set summaries to "LLM Only".

== Screenshots ==

1. The settings page where you configure your API key and model.
2. The summary generation interface in the post list.

== Changelog ==

= 1.1.0 =
* Initial production-ready release.
* Added advanced error reporting for OpenRouter connection.
* Improved security with nonces and capability checks.
* Full internationalization support.

= 1.0.0 =
* Initial development release.
