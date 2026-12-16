# WP Bonjour Hi Forms

Open-source WordPress plugin for creating and managing contact and newsletter forms with a visual field builder, anti-spam protection, submission logs, analytics dashboard, and messaging/AI integrations.

## Features

- **Multiple Forms & Visual Field Builder:** Create contact or newsletter forms with custom fields (text, email, phone, select, radio, checkbox, textarea, date, number, star rating, file upload, and LGPD consent).
- **Anti-Spam Protection:** Honeypot field, Google reCAPTCHA v3 verification, IP rate limiting, and blocked keyword filtering.
- **Submission Logs & CSV Export:** View, search, filter, reply via email, and export form submissions and newsletter leads to CSV (with formula-injection protection).
- **Analytics Dashboard & Digest:** WordPress dashboard widget, reports page with charts/heatmaps, and scheduled email digest.
- **Email & SMTP:** Built-in `wp_mail` customization and optional SMTP configuration with encrypted credential storage.
- **Integrations:**
  - Mailchimp & ActiveCampaign (newsletter lead sync)
  - Telegram Bot notifications
  - WhatsApp notifications (Evolution API, Z-API, or `wa.me` floating bubble)
  - Optional AI Chat assistant (Groq, OpenAI, Gemini, Anthropic, Cerebras, OpenRouter) with lead capture

## Installation

1. Download or clone this repository into your `wp-content/plugins/` directory:
   ```bash
   git clone https://github.com/fernandosscherer/wp-bonjour-hi-forms.git
   ```
2. Activate **WP Bonjour Hi Forms** in the WordPress **Plugins** admin screen.
3. Configure global options under **Settings → Bonjour Hi Forms** and manage forms under the plugin's **Formulários** menu.

## Usage

Embed a form in any post, page, or widget using the shortcode:

```text
[formulario_contato]
```

Or target a specific form by its ID:

```text
[formulario_contato id="1"]
```

## Author

- **Fernando Scherer** — [https://github.com/fernandosscherer/](https://github.com/fernandosscherer/)

## License

This project is open-source software licensed under the [GPL-2.0-or-later](LICENSE) license.

---

## Support this project

WP Bonjour Hi Forms is independently developed and maintained. If it helps your work, consider supporting its continued development.

☕ Buy me a coffee: https://buymeacoffee.com/fscherer
