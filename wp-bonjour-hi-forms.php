<?php
/**
 * Plugin Name: WP Bonjour Hi Forms
 * Plugin URI: https://github.com/fernandosscherer/wp-bonjour-hi-forms
 * Description: Professional WordPress form plugin with multiple forms, custom field builder, logs, CSV export, redirects, anti-spam protection, SMTP support, Telegram/WhatsApp/AI chat integrations, and analytics dashboard.
 * Version: 8.2
 * Author: Fernando Scherer
 * Author URI: https://github.com/fernandosscherer/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wp-bonjour-hi-forms
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/* Prevent duplicate loading */
if ( class_exists( 'WP_Bonjour_Hi_Forms' ) ) return;

/* Load plugin text domain */
add_action( 'init', function () {
    load_plugin_textdomain(
        'wp-bonjour-hi-forms',
        false,
        dirname( plugin_basename( __FILE__ ) ) . '/languages/'
    );
} );

/* Helper functions — guarded against redeclaration */
if ( ! function_exists( 'mif__' ) ) {
    function mif__( $str ) { return __( $str, 'wp-bonjour-hi-forms' ); }
}
if ( ! function_exists( 'mif_e' ) ) {
    function mif_e( $str ) { echo esc_html( __( $str, 'wp-bonjour-hi-forms' ) ); }
}


/* ══════════════════════════════════════════════════════════════════
   1. CONSTANTES
══════════════════════════════════════════════════════════════════ */
if ( ! defined('MIF_OPTION') ) define( 'MIF_OPTION', 'mif_settings' );
if ( ! defined('MIF_VERSION') )     define( 'MIF_VERSION',      '8.2' );
if ( ! defined('MIF_TABLE') )       define( 'MIF_TABLE',        'mif_logs' );
if ( ! defined('MIF_FORMS_TABLE') ) define( 'MIF_FORMS_TABLE',  'mif_forms' );
if ( ! defined('MIF_LEADS_TABLE') )  define( 'MIF_LEADS_TABLE',   'mif_leads' );

/* ══════════════════════════════════════════════════════════════════
   2. VALORES PADRÃO
══════════════════════════════════════════════════════════════════ */
/* ── Encrypt/decrypt sensitive values (SMTP/API passwords) ────── */
if ( ! function_exists( 'mif_encrypt' ) ) {
function mif_encrypt( $value ) {
    if ( empty($value) ) return '';
    if ( ! function_exists('openssl_encrypt') ) return base64_encode( $value );
    $key    = substr( hash( 'sha256', AUTH_KEY . SECURE_AUTH_KEY ), 0, 32 );
    $iv_len = openssl_cipher_iv_length('AES-256-CBC');
    $iv     = openssl_random_pseudo_bytes( $iv_len );
    $enc    = openssl_encrypt( $value, 'AES-256-CBC', $key, 0, $iv );
    return base64_encode( $iv . $enc );
}
}
if ( ! function_exists( 'mif_decrypt' ) ) {
function mif_decrypt( $value ) {
    if ( empty($value) ) return '';
    if ( ! function_exists('openssl_decrypt') ) return base64_decode( $value );
    $key    = substr( hash( 'sha256', AUTH_KEY . SECURE_AUTH_KEY ), 0, 32 );
    $raw    = base64_decode( $value );
    $iv_len = openssl_cipher_iv_length('AES-256-CBC');
    $iv     = substr( $raw, 0, $iv_len );
    $enc    = substr( $raw, $iv_len );
    $dec    = openssl_decrypt( $enc, 'AES-256-CBC', $key, 0, $iv );
    // If decryption fails, the value may have been stored in plain text
    // (saved before encryption was implemented) — return it as-is
    return $dec !== false ? $dec : $value;
}
}


if ( ! function_exists( 'mif_defaults' ) ) {
function mif_defaults() {
    return [
        // Email
        'email_destino'    => 'email@domain.com',
        'email_remetente'  => 'email@domain.com',
        'nome_remetente'   => get_bloginfo('name'),
        'assunto_prefixo'  => __( '[Contact Form]', 'wp-bonjour-hi-forms' ),
        'notif_remetente'  => '1',
        // SMTP
        'smtp_ativo'       => '0',
        'smtp_host'        => '',
        'smtp_port'        => '587',
        'smtp_auth'        => '1',
        'smtp_secure'      => 'tls',
        'smtp_user'        => '',
        'smtp_pass'        => '',
        // Texts
        'titulo_form'      => __( 'Contact Us', 'wp-bonjour-hi-forms' ),
        'subtitulo_form'   => __( 'We will get back to you as soon as possible.', 'wp-bonjour-hi-forms' ),
        'msg_sucesso'      => __( '✅ Message sent successfully! We will get back to you soon.', 'wp-bonjour-hi-forms' ),
        'msg_erro'         => __( '❌ Failed to send. Please check that you have filled in all form fields.', 'wp-bonjour-hi-forms' ),
        // Colors
        'cor_acento'       => '#0072ff',
        'cor_label'        => '#555555',
        'cor_texto_campo'  => '#222222',
        'cor_borda_campo'  => '#cccccc',
        'cor_fundo_campo'  => '#ffffff',
        'cor_btn_fundo'    => '#0072ff',
        'cor_btn_texto'    => '#ffffff',
        'cor_rodape_texto' => '#888888',
        // Anti-spam
        'recaptcha_ativo'  => '0',
        'recaptcha_site'   => '',
        'recaptcha_secret' => '',
        'recaptcha_score'  => '0.5',
        'honeypot_ativo'   => '1',
        'ratelimit_ativo'  => '1',
        'ratelimit_max'    => '5',
        'ratelimit_min'    => '10',
        'block_keywords'   => '',
        // Email Digest
        'digest_ativo'     => '0',
        'digest_periodo'   => '7',
        'digest_hora'      => '08',
        'digest_destinat'  => '',
        'digest_last_sent' => '',
        // Phase 1 — Logs & Redirect
        'logs_ativo'       => '1',
        'logs_retencao'    => '365',
        'redirect_url'     => '',
        // Newsletter integrations
        'mc_ativo'         => '0',
        'mc_api_key'       => '',
        'mc_list_id'       => '',
        'ac_ativo'         => '0',
        'ac_api_key'       => '',
        'ac_api_url'       => '',
        'ac_list_id'       => '',
        // Telegram
        'tg_ativo'         => '0',
        'tg_bot_token'     => '',
        'tg_chat_id'       => '',
        'tg_notif_admin'   => '1',
        'tg_notif_visitor' => '0',
        // WhatsApp
        'wa_ativo'         => '0',
        // AI Chat
        'ai_chat_ativo'       => '0',
        'ai_provider'         => 'groq',  // groq | cerebras | openrouter | gemini | openai | anthropic
        'ai_groq_key'         => '',
        'ai_cerebras_key'     => '',
        'ai_openrouter_key'   => '',
        'ai_gemini_key'       => '',
        'ai_openai_key'       => '',
        'ai_anthropic_key'    => '',
        'ai_model_groq'       => 'llama-3.3-70b-versatile',
        'ai_model_cerebras'   => 'llama-3.3-70b',
        'ai_model_openrouter' => '',  // set dynamically
        'ai_model_gemini'     => 'gemini-2.5-flash',
        'ai_model_openai'     => 'gpt-4o-mini',
        'ai_model_anthropic'  => 'claude-haiku-4-5',
        'ai_temperature'      => '40',   // stored as int × 100 (0–100)
        'ai_max_tokens'       => '600',
        'ai_training'         => __( 'You are a virtual assistant for the company. Be polite, brief, and direct. Answer only about the company\'s products and services. If you do not know something, say you will forward it to a human agent.', 'wp-bonjour-hi-forms' ),
        'ai_nome_bot'         => __( 'Virtual Assistant', 'wp-bonjour-hi-forms' ),
        'ai_msg_inicial'      => __( 'Hello! 👋 I am the virtual assistant. How can I help you?', 'wp-bonjour-hi-forms' ),
        'ai_pedir_lead'       => '1',
        'ai_oferecer_wa'      => '1',
        'ai_bubble_cor'       => '#7c3aed',
        'ai_bubble_pos'       => 'right',
        // WhatsApp Bubble
        'wa_bubble_ativo'  => '0',
        'wa_bubble_numero' => '',
        'wa_bubble_msg'    => __( 'Hello! Can you help me?', 'wp-bonjour-hi-forms' ),
        'wa_bubble_label'  => __( 'Contact us', 'wp-bonjour-hi-forms' ),
        'wa_bubble_nome'   => '',
        'wa_bubble_cargo'  => __( 'Support', 'wp-bonjour-hi-forms' ),
        'wa_bubble_pos'    => 'right',
        'wa_bubble_cor'    => '#25d366',
        'wa_bubble_cor_txt'=> '#ffffff',
        'wa_metodo'        => 'evolution', // wame | zapi | evolution
        'wa_numero_admin'  => '',       // número do admin (com DDI, ex: 5551999990000)
        'wa_notif_admin'   => '1',      // notificar admin no novo contato
        'wa_notif_visitor' => '1',      // enviar confirmação ao visitante
        // Z-API
        'wa_zapi_instance' => '',
        'wa_zapi_token'    => '',
        'wa_zapi_client'   => '',
        // Evolution API
        'wa_evo_url'       => '',
        'wa_evo_key'       => '',
        'wa_evo_instance'  => '',
    ];
}
}

if ( ! function_exists( 'mif_get' ) ) {
function mif_get( $key ) {
    $opts = get_option( MIF_OPTION, [] );
    $defs = mif_defaults();
    return isset( $opts[$key] ) ? $opts[$key] : ( $defs[$key] ?? '' );
}
}

if ( ! function_exists( 'mif_csv_cell' ) ) {
function mif_csv_cell( $value ) {
    $value = (string) $value;
    if ( $value !== '' && strpbrk( $value[0], "=+-@\t\r" ) !== false ) {
        return "'" . $value;
    }
    return $value;
}
}

/* ══════════════════════════════════════════════════════════════════
   3. MENU ADMIN
══════════════════════════════════════════════════════════════════ */
add_action( 'admin_menu', function () {
    add_options_page(
        'WP Bonjour Hi Forms',
        'Bonjour Hi Forms',
        'manage_options',
        'wp-bonjour-hi-forms',
        'mif_settings_page'
    );
} );

add_filter( 'plugin_action_links_' . plugin_basename(__FILE__), function ( $links ) {
    $url = admin_url( 'options-general.php?page=wp-bonjour-hi-forms' );
    array_unshift( $links, '<a href="' . esc_url( $url ) . '">⚙️ ' . esc_html__( 'Settings', 'wp-bonjour-hi-forms' ) . '</a>' );
    $url2 = admin_url( 'admin.php?page=mif-reports' );
    array_unshift( $links, '<a href="' . esc_url( $url2 ) . '">' . esc_html__( 'Reports', 'wp-bonjour-hi-forms' ) . '</a>' );
    $url3 = admin_url( 'admin.php?page=mif-forms' );
    array_unshift( $links, '<a href="' . esc_url( $url3 ) . '">' . esc_html__( 'Forms', 'wp-bonjour-hi-forms' ) . '</a>' );
    $url5 = admin_url( 'admin.php?page=mif-leads' );
    array_unshift( $links, '<a href="' . esc_url( $url5 ) . '">' . esc_html__( 'Leads', 'wp-bonjour-hi-forms' ) . '</a>' );
    return $links;
} );

/* Logs submenu */
add_action( 'admin_menu', function () {
    add_menu_page(
        'WP Bonjour Hi Forms',
        'Bonjour Hi Forms',
        'manage_options',
        'mif-reports',
        'mif_reports_page',
        'dashicons-chart-bar',
        58
    );
    add_submenu_page(
        'mif-reports',
        __( 'Reports & Logs', 'wp-bonjour-hi-forms' ),
        __( 'Reports & Logs', 'wp-bonjour-hi-forms' ),
        'manage_options',
        'mif-reports',
        'mif_reports_page'
    );
    add_submenu_page(
        'mif-reports',
        __( 'Forms', 'wp-bonjour-hi-forms' ),
        __( 'Forms', 'wp-bonjour-hi-forms' ),
        'manage_options',
        'mif-forms',
        'mif_forms_page'
    );
    add_submenu_page(
        'mif-reports',
        __( 'Contact Logs', 'wp-bonjour-hi-forms' ),
        __( 'Contact Logs', 'wp-bonjour-hi-forms' ),
        'manage_options',
        'mif-logs',
        'mif_logs_page'
    );
    add_submenu_page(
        'mif-reports',
        __( 'Leads & Newsletter', 'wp-bonjour-hi-forms' ),
        __( 'Leads & Newsletter', 'wp-bonjour-hi-forms' ),
        'manage_options',
        'mif-leads',
        'mif_leads_page'
    );
} );

/* ══════════════════════════════════════════════════════════════════
   FASE 1-A: BANCO DE DADOS — TABELA DE LOGS
══════════════════════════════════════════════════════════════════ */
register_activation_hook( __FILE__, 'mif_install_db' );

if ( ! function_exists( 'mif_install_db' ) ) {
function mif_install_db() {
    global $wpdb;
    $charset = $wpdb->get_charset_collate();
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    /* Logs table */
    $table = $wpdb->prefix . MIF_TABLE;
    dbDelta( "CREATE TABLE IF NOT EXISTS {$table} (
        id          BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        form_id     BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
        data_envio  DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
        nome        VARCHAR(200)        NOT NULL DEFAULT '',
        email       VARCHAR(200)        NOT NULL DEFAULT '',
        telefone    VARCHAR(60)         NOT NULL DEFAULT '',
        assunto     VARCHAR(200)        NOT NULL DEFAULT '',
        mensagem    TEXT                NOT NULL,
        status      VARCHAR(20)         NOT NULL DEFAULT 'sent',
        ip          VARCHAR(45)         NOT NULL DEFAULT '',
        pagina      VARCHAR(500)        NOT NULL DEFAULT '',
        spam_reason VARCHAR(100)        NOT NULL DEFAULT '',
        PRIMARY KEY (id),
        KEY idx_form   (form_id),
        KEY idx_data   (data_envio),
        KEY idx_status (status),
        KEY idx_email  (email(50))
    ) {$charset};" );

    /* Forms table */
    $ftable = $wpdb->prefix . MIF_FORMS_TABLE;
    dbDelta( "CREATE TABLE IF NOT EXISTS {$ftable} (
        id           BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        nome         VARCHAR(200)        NOT NULL DEFAULT 'Formulário',
        ativo        TINYINT(1)          NOT NULL DEFAULT 1,
        criado_em    DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
        configuracao LONGTEXT            NOT NULL,
        PRIMARY KEY (id)
    ) {$charset};" );

    /* Create default form if none exists */
    $ftable = $wpdb->prefix . MIF_FORMS_TABLE;
    if ( ! $wpdb->get_var("SELECT id FROM {$ftable} LIMIT 1") ) {
        $wpdb->insert( $ftable, [
            'nome'         => 'Formulário Padrão',
            'ativo'        => 1,
            'configuracao' => json_encode( mif_form_defaults() ),
        ], ['%s','%d','%s'] );
    }

    /* Leads table for newsletter */
    $ltable = $wpdb->prefix . MIF_LEADS_TABLE;
    dbDelta( "CREATE TABLE IF NOT EXISTS {$ltable} (
        id         BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        form_id    BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
        nome       VARCHAR(200)        NOT NULL DEFAULT '',
        email      VARCHAR(200)        NOT NULL DEFAULT '',
        telefone   VARCHAR(60)         NOT NULL DEFAULT '',
        status     VARCHAR(20)         NOT NULL DEFAULT 'active',
        origem     VARCHAR(500)        NOT NULL DEFAULT '',
        criado_em  DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
        campos     LONGTEXT            NOT NULL,
        PRIMARY KEY (id),
        KEY idx_email  (email(50)),
        KEY idx_status (status),
        KEY idx_form   (form_id)
    ) {$charset};" );

    /* Add fields column to forms table if missing */
    $cols = $wpdb->get_col("SHOW COLUMNS FROM {$wpdb->prefix}" . MIF_FORMS_TABLE);
    if ( ! in_array('fields', $cols) ) {
        $wpdb->query("ALTER TABLE {$wpdb->prefix}" . MIF_FORMS_TABLE . " ADD COLUMN fields LONGTEXT NOT NULL AFTER configuracao");
    }
    if ( ! in_array('tipo', $cols) ) {
        $wpdb->query("ALTER TABLE {$wpdb->prefix}" . MIF_FORMS_TABLE . " ADD COLUMN tipo VARCHAR(20) NOT NULL DEFAULT 'contato' AFTER nome");
    }

    update_option( 'mif_db_version', '3.0' );
}
}

/* Ensure table exists even without plugin reactivation (updates) */
add_action( 'plugins_loaded', function () {
    if ( get_option('mif_db_version') !== '3.0' ) mif_install_db();
} );



/* ══════════════════════════════════════════════════════════════════
   NEWSLETTER INTEGRATIONS — Mailchimp & ActiveCampaign
══════════════════════════════════════════════════════════════════ */

if ( ! function_exists( 'mif_mailchimp_subscribe' ) ) {
function mif_mailchimp_subscribe( $email, $nome = '' ) {
    $api_key = mif_decrypt( mif_get('mc_api_key') );
    $list_id = mif_get('mc_list_id');
    if ( empty($api_key) || empty($list_id) ) return false;

    $dc      = substr($api_key, strpos($api_key,'-')+1);
    $url     = "https://{$dc}.api.mailchimp.com/3.0/lists/{$list_id}/members";
    $parts   = explode(' ', trim($nome), 2);

    $response = wp_remote_post( $url, [
        'headers'   => [
            'Content-Type'  => 'application/json',
            'Authorization' => 'Basic ' . base64_encode('anystring:'.$api_key),
        ],
        'body'      => wp_json_encode([
            'email_address' => $email,
            'status'        => 'subscribed',
            'merge_fields'  => [
                'FNAME' => $parts[0] ?? '',
                'LNAME' => $parts[1] ?? '',
            ],
        ]),
        'timeout'   => 10,
        'sslverify' => true,
    ]);

    if ( is_wp_error($response) ) {
        error_log('WP Bonjour Hi Forms — Mailchimp error: ' . $response->get_error_message());
        return false;
    }
    $code = wp_remote_retrieve_response_code($response);
    return in_array($code, [200, 201]);
}
}

if ( ! function_exists( 'mif_activecampaign_subscribe' ) ) {
function mif_activecampaign_subscribe( $email, $nome = '', $telefone = '' ) {
    $api_key  = mif_decrypt( mif_get('ac_api_key') );
    $api_url  = rtrim( mif_get('ac_api_url'), '/' );
    $list_id  = mif_get('ac_list_id');
    if ( empty($api_key) || empty($api_url) ) return false;

    $parts    = explode(' ', trim($nome), 2);
    $url      = "{$api_url}/api/3/contact/sync";

    $response = wp_remote_post( $url, [
        'headers'   => [
            'Content-Type' => 'application/json',
            'Api-Token'    => $api_key,
        ],
        'body'      => wp_json_encode([
            'contact' => [
                'email'     => $email,
                'firstName' => $parts[0] ?? '',
                'lastName'  => $parts[1] ?? '',
                'phone'     => $telefone,
            ],
        ]),
        'timeout'   => 10,
        'sslverify' => true,
    ]);

    if ( is_wp_error($response) ) {
        error_log('WP Bonjour Hi Forms — ActiveCampaign error: ' . $response->get_error_message());
        return false;
    }
    $code = wp_remote_retrieve_response_code($response);
    if ( $code < 200 || $code >= 300 ) return false;

    // Add to list if configured
    if ( ! empty($list_id) ) {
        $body = json_decode(wp_remote_retrieve_body($response), true);
        $cid  = $body['contact']['id'] ?? null;
        if ( $cid ) {
            wp_remote_post( "{$api_url}/api/3/contactLists", [
                'headers'   => ['Content-Type'=>'application/json','Api-Token'=>$api_key],
                'body'      => wp_json_encode(['contactList'=>['list'=>(int)$list_id,'contact'=>(int)$cid,'status'=>1]]),
                'timeout'   => 8,
                'sslverify' => true,
            ]);
        }
    }
    return true;
}
}

/* ══════════════════════════════════════════════════════════════════
   TELEGRAM — CORE FUNCTIONS
══════════════════════════════════════════════════════════════════ */

if ( ! function_exists( 'mif_tg_send' ) ) {
function mif_tg_send( $chat_id, $message ) {
    $token = mif_decrypt( mif_get('tg_bot_token') );
    if ( empty($token) || empty($chat_id) ) return false;

    $url  = "https://api.telegram.org/bot{$token}/sendMessage";
    $body = wp_json_encode([
        'chat_id'                  => $chat_id,
        'text'                     => $message,
        'parse_mode'               => 'HTML',
        'disable_web_page_preview' => true,
    ]);

    $response = wp_remote_post( $url, [
        'headers'   => ['Content-Type' => 'application/json'],
        'body'      => $body,
        'timeout'   => 10,
        'sslverify' => true,
    ]);

    if ( is_wp_error($response) ) {
        error_log('WP Bonjour Hi Forms — Telegram error: ' . $response->get_error_message());
        return false;
    }
    $code = wp_remote_retrieve_response_code($response);
    if ( $code !== 200 ) {
        error_log('WP Bonjour Hi Forms — Telegram HTTP ' . $code . ': ' . wp_remote_retrieve_body($response));
        return false;
    }
    return true;
}
}

if ( ! function_exists( 'mif_tg_format_admin' ) ) {
function mif_tg_format_admin( $nome, $email, $telefone, $assunto, $mensagem ) {
    $site = get_bloginfo('name');
    $data = date_i18n( get_option('date_format') . ' ' . get_option('time_format') );

    $msg  = "🔔 <b>" . __( 'NEW CONTACT RECEIVED', 'wp-bonjour-hi-forms' ) . "</b>\n";
    $msg .= "━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
    $msg .= "🏢 <b>" . __( 'Company:', 'wp-bonjour-hi-forms' ) . "</b> " . htmlspecialchars($site) . "\n";
    $msg .= "📅 <b>" . __( 'Date:', 'wp-bonjour-hi-forms' ) . "</b> " . htmlspecialchars($data) . "\n\n";
    $msg .= "────────────────────────\n";
    $msg .= "👤 <b>" . __( 'CLIENT DETAILS', 'wp-bonjour-hi-forms' ) . "</b>\n";
    $msg .= "────────────────────────\n";
    $msg .= "• <b>" . __( 'Name:', 'wp-bonjour-hi-forms' ) . "</b> " . htmlspecialchars($nome) . "\n";
    $msg .= "• <b>" . __( 'Email:', 'wp-bonjour-hi-forms' ) . "</b> " . htmlspecialchars($email) . "\n";
    if ( ! empty($telefone) ) $msg .= "• <b>" . __( 'Phone:', 'wp-bonjour-hi-forms' ) . "</b> " . htmlspecialchars($telefone) . "\n";
    if ( ! empty($assunto)  ) $msg .= "• <b>" . __( 'Subject:', 'wp-bonjour-hi-forms' ) . "</b> " . htmlspecialchars($assunto) . "\n";
    $msg .= "\n────────────────────────\n";
    $msg .= "💬 <b>" . __( 'MESSAGE', 'wp-bonjour-hi-forms' ) . "</b>\n";
    $msg .= "────────────────────────\n";
    $msg .= "<i>" . htmlspecialchars($mensagem) . "</i>\n\n";
    $msg .= "━━━━━━━━━━━━━━━━━━━━━━━━\n";
    $msg .= "🌐 " . get_bloginfo('url');
    return $msg;
}
}

if ( ! function_exists( 'mif_tg_format_visitor' ) ) {
function mif_tg_format_visitor( $nome, $assunto, $site_name ) {
    $msg  = "✅ <b>" . __( 'MESSAGE RECEIVED', 'wp-bonjour-hi-forms' ) . "</b>\n";
    $msg .= "━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
    $msg .= sprintf( __( 'Hello, <b>%s</b>! 👋', 'wp-bonjour-hi-forms' ), htmlspecialchars($nome) ) . "\n\n";
    $msg .= sprintf( __( 'Your message was successfully received by the <b>%s</b> team.', 'wp-bonjour-hi-forms' ), htmlspecialchars($site_name) ) . "\n\n";
    if ( ! empty($assunto) ) $msg .= "📋 <b>" . __( 'Subject:', 'wp-bonjour-hi-forms' ) . "</b> " . htmlspecialchars($assunto) . "\n\n";
    $msg .= __( 'Our team will review it carefully and get back to you soon.', 'wp-bonjour-hi-forms' ) . "\n\n";
    $msg .= "━━━━━━━━━━━━━━━━━━━━━━━━\n";
    $msg .= __( 'Best regards,', 'wp-bonjour-hi-forms' ) . "\n<b>" . htmlspecialchars($site_name) . "</b>\n";
    $msg .= "🌐 " . get_bloginfo('url');
    return $msg;
}
}

/* Telegram test send handler */
add_action( 'admin_init', function () {
    if ( ! isset($_GET['mif_test_tg']) || ! current_user_can('manage_options') ) return;
    if ( ! check_admin_referer('mif_test_tg') ) return;

    $chat_id = mif_get('tg_chat_id');
    $token   = mif_decrypt( mif_get('tg_bot_token') );

    if ( empty($token) ) {
        wp_redirect( admin_url('options-general.php?page=wp-bonjour-hi-forms&tg_test=no_token') );
        exit;
    }
    if ( empty($chat_id) ) {
        wp_redirect( admin_url('options-general.php?page=wp-bonjour-hi-forms&tg_test=no_chat') );
        exit;
    }

    $site = get_bloginfo('name');
    $msg  = "✅ <b>" . __( 'WP Bonjour Hi Forms Test', 'wp-bonjour-hi-forms' ) . "</b>\n\n" . __( 'The Telegram integration is working properly!', 'wp-bonjour-hi-forms' ) . "\n\n🌐 <i>{$site}</i>";
    $ok   = mif_tg_send( $chat_id, $msg );

    wp_redirect( admin_url('options-general.php?page=wp-bonjour-hi-forms&tg_test=' . ($ok ? 'ok' : 'fail')) );
    exit;
} );

/* ══════════════════════════════════════════════════════════════════
   WHATSAPP — CORE FUNCTIONS
══════════════════════════════════════════════════════════════════ */

/** Format admin notification message */
if ( ! function_exists( 'mif_wa_format_admin' ) ) {
function mif_wa_format_admin( $nome, $email, $telefone, $assunto, $mensagem ) {
    $site     = get_bloginfo('name');
    $data     = date_i18n( get_option('date_format') . ' ' . get_option('time_format') );
    $site_url = get_bloginfo('url');

    $msg  = "━━━━━━━━━━━━━━━━━━━━━━━━\n";
    $msg .= "🔔 *" . __( 'NEW CONTACT RECEIVED', 'wp-bonjour-hi-forms' ) . "*\n";
    $msg .= "━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
    $msg .= "🏢 *" . __( 'Company:', 'wp-bonjour-hi-forms' ) . "* {$site}\n";
    $msg .= "📅 *" . __( 'Date:', 'wp-bonjour-hi-forms' ) . "* {$data}\n\n";
    $msg .= "────────────────────────\n";
    $msg .= "👤 *" . __( 'CLIENT DETAILS', 'wp-bonjour-hi-forms' ) . "*\n";
    $msg .= "────────────────────────\n";
    $msg .= "• *" . __( 'Name:', 'wp-bonjour-hi-forms' ) . "* {$nome}\n";
    $msg .= "• *" . __( 'Email:', 'wp-bonjour-hi-forms' ) . "* {$email}\n";
    if ( ! empty($telefone) ) $msg .= "• *" . __( 'Phone:', 'wp-bonjour-hi-forms' ) . "* {$telefone}\n";
    if ( ! empty($assunto)  ) $msg .= "• *" . __( 'Subject:', 'wp-bonjour-hi-forms' ) . "* {$assunto}\n";
    $msg .= "\n────────────────────────\n";
    $msg .= "💬 *" . __( 'MESSAGE', 'wp-bonjour-hi-forms' ) . "*\n";
    $msg .= "────────────────────────\n";
    $msg .= "_{$mensagem}_\n\n";
    $msg .= "━━━━━━━━━━━━━━━━━━━━━━━━\n";
    $msg .= "🌐 {$site_url}";
    return $msg;
}
}

/** Format visitor confirmation message */
if ( ! function_exists( 'mif_wa_format_visitor' ) ) {
function mif_wa_format_visitor( $nome, $assunto, $site_name ) {
    $site_url = get_bloginfo('url');

    $msg  = "━━━━━━━━━━━━━━━━━━━━━━━━\n";
    $msg .= "✅ *" . __( 'MESSAGE RECEIVED', 'wp-bonjour-hi-forms' ) . "*\n";
    $msg .= "━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
    $msg .= sprintf( __( 'Hello, *%s*! 👋', 'wp-bonjour-hi-forms' ), $nome ) . "\n\n";
    $msg .= sprintf( __( 'Your message was successfully received by the *%s* team.', 'wp-bonjour-hi-forms' ), $site_name ) . "\n\n";
    if ( ! empty($assunto) ) {
        $msg .= "📋 *" . __( 'Subject:', 'wp-bonjour-hi-forms' ) . "* {$assunto}\n\n";
    }
    $msg .= __( 'Our team will review it carefully and get back to you soon.', 'wp-bonjour-hi-forms' ) . "\n\n";
    $msg .= "────────────────────────\n";
    $msg .= __( 'Best regards,', 'wp-bonjour-hi-forms' ) . "\n";
    $msg .= "*{$site_name}*\n";
    $msg .= "🌐 {$site_url}\n";
    $msg .= "━━━━━━━━━━━━━━━━━━━━━━━━";
    return $msg;
}
}

/** Send a WhatsApp message via the configured method */
if ( ! function_exists( 'mif_wa_send' ) ) {
function mif_wa_send( $phone, $message ) {
    $method = mif_get('wa_metodo');

    if ( $method === 'zapi' ) {
        return mif_wa_send_zapi( $phone, $message );
    } elseif ( $method === 'evolution' ) {
        return mif_wa_send_evolution( $phone, $message );
    }
    // 'wame' — no server-side send; link is shown in logs panel
    return false;
}
}

/** Send via Z-API */
if ( ! function_exists( 'mif_wa_send_zapi' ) ) {
function mif_wa_send_zapi( $phone, $message ) {
    $instance = mif_get('wa_zapi_instance');
    $token    = mif_decrypt( mif_get('wa_zapi_token') );
    $client   = mif_get('wa_zapi_client');
    if ( ! $instance || ! $token ) return false;

    $url      = "https://api.z-api.io/instances/{$instance}/token/{$token}/send-text";
    $body     = wp_json_encode(['phone' => $phone, 'message' => $message]);
    $headers  = ['Content-Type' => 'application/json'];
    if ( $client ) $headers['Client-Token'] = $client;

    $response = wp_remote_post( $url, [
        'headers'   => $headers,
        'body'      => $body,
        'timeout'   => 10,
        'sslverify' => true,
    ]);

    if ( is_wp_error($response) ) {
        error_log('WP Bonjour Hi Forms — Z-API error: ' . $response->get_error_message());
        return false;
    }
    $code = wp_remote_retrieve_response_code($response);
    if ( $code !== 200 && $code !== 201 ) {
        error_log('WP Bonjour Hi Forms — Z-API HTTP ' . $code . ': ' . wp_remote_retrieve_body($response));
        return false;
    }
    return true;
}
}

/** Send via Evolution API */
if ( ! function_exists( 'mif_wa_send_evolution' ) ) {
function mif_wa_send_evolution( $phone, $message ) {
    $base_url = rtrim( mif_get('wa_evo_url'), '/' );
    $api_key  = mif_decrypt( mif_get('wa_evo_key') );
    $instance = mif_get('wa_evo_instance');
    if ( ! $base_url || ! $api_key || ! $instance ) return false;

    $url  = "{$base_url}/message/sendText/{$instance}";
    $body = wp_json_encode([
        'number'  => $phone . '@s.whatsapp.net',
        'options' => ['delay' => 0, 'presence' => 'composing'],
        'textMessage' => ['text' => $message],
    ]);

    $response = wp_remote_post( $url, [
        'headers'   => [
            'Content-Type' => 'application/json',
            'apikey'       => $api_key,
        ],
        'body'      => $body,
        'timeout'   => 10,
        'sslverify' => true,
    ]);

    if ( is_wp_error($response) ) {
        error_log('WP Bonjour Hi Forms — Evolution API error: ' . $response->get_error_message());
        return false;
    }
    $code = wp_remote_retrieve_response_code($response);
    if ( $code !== 200 && $code !== 201 ) {
        error_log('WP Bonjour Hi Forms — Evolution API HTTP ' . $code . ': ' . wp_remote_retrieve_body($response));
        return false;
    }
    return true;
}
}

/** WhatsApp test send handler */
add_action( 'admin_init', function () {
    if ( ! isset($_GET['mif_test_wa']) || ! current_user_can('manage_options') ) return;
    if ( ! check_admin_referer('mif_test_wa') ) return;

    $phone  = preg_replace('/\D/', '', mif_get('wa_numero_admin'));
    $method = mif_get('wa_metodo');

    if ( $method === 'wame' ) {
        $text    = urlencode( __( '✅ WP Bonjour Hi Forms Test — WhatsApp integration is working!', 'wp-bonjour-hi-forms' ) );
        $wa_link = "https://wa.me/{$phone}?text={$text}";
        wp_redirect( $wa_link );
        exit;
    }

    if ( empty($phone) ) {
        wp_redirect( admin_url('options-general.php?page=wp-bonjour-hi-forms&wa_test=no_phone') );
        exit;
    }

    $site     = get_bloginfo('name');
    $site_url = get_bloginfo('url');
    $data     = date_i18n( get_option('date_format') . ' ' . get_option('time_format') );
    $msg  = "━━━━━━━━━━━━━━━━━━━━━━━━\n";
    $msg .= "✅ *" . __( 'INTEGRATION TEST', 'wp-bonjour-hi-forms' ) . "*\n";
    $msg .= "━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
    $msg .= "🏢 *" . __( 'Plugin:', 'wp-bonjour-hi-forms' ) . "* WP Bonjour Hi Forms\n";
    $msg .= "🔧 *" . __( 'Method:', 'wp-bonjour-hi-forms' ) . "* Evolution API\n";
    $msg .= "📅 *" . __( 'Date:', 'wp-bonjour-hi-forms' ) . "* {$data}\n\n";
    $msg .= __( 'The WhatsApp integration is working properly!', 'wp-bonjour-hi-forms' ) . "\n\n";
    $msg .= "🌐 {$site} — {$site_url}\n";
    $msg .= "━━━━━━━━━━━━━━━━━━━━━━━━";
    $ok  = mif_wa_send( $phone, $msg );
    wp_redirect( admin_url('options-general.php?page=wp-bonjour-hi-forms&wa_test=' . ($ok ? 'ok' : 'fail')) );
    exit;
} );


if ( ! function_exists( 'mif_reports_page' ) ) {
function mif_reports_page() {
    if ( ! current_user_can('manage_options') ) return;
    global $wpdb;
    $table  = $wpdb->prefix . MIF_TABLE;
    $ftable = $wpdb->prefix . MIF_FORMS_TABLE;

    /* ── Period filter ─────────────────────────────────────────── */
    $period = sanitize_text_field( $_GET['mif_period'] ?? '30' );
    if ( ! in_array($period, ['7','30','90','365']) ) $period = '30';
    $fid_filter = (int)($_GET['mif_fid'] ?? 0);

    $where_base = $wpdb->prepare( "WHERE data_envio >= DATE_SUB(NOW(), INTERVAL %d DAY)", (int)$period );
    if ( $fid_filter ) $where_base .= $wpdb->prepare( " AND form_id = %d", $fid_filter );

    /* ── KPI cards ─────────────────────────────────────────────── */
    $total     = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} {$where_base}" );
    $sent      = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} {$where_base} AND status='sent'" );
    $spam      = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} {$where_base} AND status IN ('spam','blocked')" );
    $error     = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} {$where_base} AND status='error'" );
    $spam_rate = $total > 0 ? round( $spam / $total * 100, 1 ) : 0;
    $deliv_rate= $total > 0 ? round( $sent / $total * 100, 1 ) : 0;

    /* Previous period for trend */
    $where_prev = $wpdb->prepare(
        "WHERE data_envio >= DATE_SUB(NOW(), INTERVAL %d DAY) AND data_envio < DATE_SUB(NOW(), INTERVAL %d DAY)",
        (int)$period * 2, (int)$period
    );
    if ( $fid_filter ) $where_prev .= $wpdb->prepare( " AND form_id = %d", $fid_filter );
    $prev_total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} {$where_prev}" );
    $trend      = $prev_total > 0 ? round( ($total - $prev_total) / $prev_total * 100, 1 ) : 0;

    /* ── Daily volume (last N days) ────────────────────────────── */
    $daily_raw = $wpdb->get_results( $wpdb->prepare(
        "SELECT DATE(data_envio) as dia,
                SUM(status='sent') as enviados,
                SUM(status IN ('spam','blocked')) as spam
         FROM {$table}
         WHERE data_envio >= DATE_SUB(NOW(), INTERVAL %d DAY)
         " . ( $fid_filter ? $wpdb->prepare("AND form_id=%d", $fid_filter) : "" ) . "
         GROUP BY DATE(data_envio)
         ORDER BY dia ASC",
        (int)$period
    ) );

    $daily_labels  = wp_json_encode( array_map( fn($r) => $r->dia,      $daily_raw ) );
    $daily_sent    = wp_json_encode( array_map( fn($r) => (int)$r->enviados, $daily_raw ) );
    $daily_spam    = wp_json_encode( array_map( fn($r) => (int)$r->spam,     $daily_raw ) );

    /* ── Subject distribution ──────────────────────────────────── */
    $subjects_raw = $wpdb->get_results(
        "SELECT assunto, COUNT(*) as total FROM {$table} {$where_base} AND status='sent'
         GROUP BY assunto ORDER BY total DESC LIMIT 8"
    );
    $subj_labels = wp_json_encode( array_map( fn($r) => $r->assunto ?: 'N/A', $subjects_raw ) );
    $subj_data   = wp_json_encode( array_map( fn($r) => (int)$r->total, $subjects_raw ) );

    /* ── Top forms ─────────────────────────────────────────────── */
    $forms_raw = $wpdb->get_results(
        "SELECT f.nome, COUNT(l.id) as total,
                SUM(l.status='sent') as sent,
                SUM(l.status IN ('spam','blocked')) as spam
         FROM {$table} l
         LEFT JOIN {$ftable} f ON f.id = l.form_id
         {$where_base}
         GROUP BY l.form_id ORDER BY total DESC LIMIT 10"
    );

    /* ── Hourly heatmap (hour of day vs day of week) ───────────── */
    $hourly_raw = $wpdb->get_results( $wpdb->prepare(
        "SELECT HOUR(data_envio) as hora, DAYOFWEEK(data_envio) as dia_semana, COUNT(*) as total
         FROM {$table} {$where_base} AND status='sent'
         GROUP BY hora, dia_semana",
        []
    ) );
    $heatmap = array_fill(0, 7, array_fill(0, 24, 0));
    foreach ( $hourly_raw as $h ) {
        $d = ((int)$h->dia_semana - 1) % 7;
        $heatmap[$d][(int)$h->hora] = (int)$h->total;
    }
    $heatmap_json = wp_json_encode( $heatmap );

    /* ── Spam reasons breakdown ────────────────────────────────── */
    $spam_reasons = $wpdb->get_results(
        "SELECT spam_reason, COUNT(*) as total FROM {$table} {$where_base}
         AND status IN ('spam','blocked') AND spam_reason != ''
         GROUP BY spam_reason ORDER BY total DESC"
    );

    /* ── All forms for filter dropdown ────────────────────────── */
    $all_forms = mif_list_forms();

    ?>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Sora:wght@300;400;600;700&display=swap');
        #mif-rep{font-family:'Sora',sans-serif;max-width:1140px;margin:24px auto 56px;}
        #mif-rep *{box-sizing:border-box;}
        #mif-rep h1{font-size:1.3rem;color:#1e2937;margin:0 0 4px;display:flex;align-items:center;gap:10px;}
        .mif-rep-toolbar{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin-bottom:22px;}
        .mif-rep-toolbar select{border:1.5px solid #e2e8f0;border-radius:8px;padding:7px 12px;font-family:'Sora',sans-serif;font-size:.83rem;color:#1e2937;outline:none;background:#fff;cursor:pointer;}
        .mif-rep-toolbar select:focus{border-color:#0072ff;}
        .mif-rep-toolbar button{background:linear-gradient(135deg,#00c6ff,#0072ff);color:#fff;border:none;padding:8px 20px;border-radius:8px;font-family:'Sora',sans-serif;font-size:.83rem;font-weight:700;cursor:pointer;}
        /* KPIs */
        .mif-kpi-grid{display:grid;grid-template-columns:repeat(5,1fr);gap:14px;margin-bottom:22px;}
        .mif-kpi{background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:16px 18px;box-shadow:0 2px 8px rgba(0,0,0,.04);}
        .mif-kpi .num{font-size:1.9rem;font-weight:700;line-height:1;color:#0072ff;}
        .mif-kpi .num.green{color:#10b981;}
        .mif-kpi .num.red{color:#ef4444;}
        .mif-kpi .num.amber{color:#f59e0b;}
        .mif-kpi .lbl{font-size:.72rem;color:#64748b;text-transform:uppercase;letter-spacing:.07em;margin-top:5px;}
        .mif-kpi .trend{font-size:.72rem;margin-top:4px;font-weight:600;}
        .mif-kpi .trend.up{color:#10b981;}
        .mif-kpi .trend.down{color:#ef4444;}
        /* Charts grid */
        .mif-charts-grid{display:grid;grid-template-columns:2fr 1fr;gap:18px;margin-bottom:18px;}
        .mif-chart-card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:20px 22px;box-shadow:0 2px 8px rgba(0,0,0,.04);}
        .mif-chart-card h3{font-size:.83rem;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:#64748b;margin:0 0 16px;}
        .mif-chart-card canvas{max-height:260px;}
        /* Heatmap */
        .mif-heatmap-wrap{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:20px 22px;box-shadow:0 2px 8px rgba(0,0,0,.04);margin-bottom:18px;overflow-x:auto;}
        .mif-heatmap-wrap h3{font-size:.83rem;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:#64748b;margin:0 0 14px;}
        .mif-hm-table{border-collapse:collapse;min-width:620px;}
        .mif-hm-table th{font-size:.65rem;color:#94a3b8;text-transform:uppercase;padding:2px 4px;text-align:center;font-weight:600;}
        .mif-hm-table td{width:24px;height:22px;border-radius:3px;text-align:center;font-size:.6rem;font-weight:600;transition:opacity .15s;}
        .mif-hm-table td:hover{opacity:.75;cursor:default;}
        /* Forms table */
        .mif-rep-table-wrap{background:#fff;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.04);margin-bottom:18px;}
        .mif-rep-table-wrap table{width:100%;border-collapse:collapse;font-size:.83rem;}
        .mif-rep-table-wrap thead{background:linear-gradient(135deg,#00c6ff,#0072ff);}
        .mif-rep-table-wrap thead th{color:#fff;padding:10px 16px;text-align:left;font-weight:700;font-size:.72rem;text-transform:uppercase;letter-spacing:.06em;}
        .mif-rep-table-wrap tbody tr{border-bottom:1px solid #f1f5f9;}
        .mif-rep-table-wrap tbody tr:hover{background:#f8fafc;}
        .mif-rep-table-wrap td{padding:10px 16px;color:#374151;}
        .mif-bar-cell{display:flex;align-items:center;gap:8px;}
        .mif-bar{height:8px;border-radius:4px;background:linear-gradient(90deg,#00c6ff,#0072ff);min-width:3px;}
        /* Spam reasons */
        .mif-two-col{display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-bottom:18px;}
        .mif-reason-item{display:flex;align-items:center;justify-content:space-between;padding:8px 0;border-bottom:1px solid #f1f5f9;font-size:.83rem;}
        .mif-reason-item:last-child{border-bottom:none;}
        .mif-reason-badge{background:#fef3c7;color:#92400e;padding:2px 9px;border-radius:10px;font-size:.7rem;font-weight:700;}
        @media(max-width:900px){.mif-kpi-grid{grid-template-columns:repeat(2,1fr);}.mif-charts-grid,.mif-two-col{grid-template-columns:1fr;}}
    </style>

    <div id="mif-rep">
        <h1><?php esc_html_e( 'Reports & Logs', 'wp-bonjour-hi-forms' ); ?> <span style="font-size:.68rem;background:#dbeafe;color:#1d4ed8;padding:2px 9px;border-radius:20px;font-weight:700;">v<?php echo MIF_VERSION; ?></span></h1>
        <p style="font-size:.82rem;color:#64748b;margin:0 0 20px;"><?php esc_html_e( 'Contact form performance analytics.', 'wp-bonjour-hi-forms' ); ?></p>

        <!-- Toolbar -->
        <form method="get" class="mif-rep-toolbar">
            <input type="hidden" name="page" value="mif-reports">
            <select name="mif_period">
                <?php foreach([
                    '7'   => __( 'Last 7 days', 'wp-bonjour-hi-forms' ),
                    '30'  => __( 'Last 30 days', 'wp-bonjour-hi-forms' ),
                    '90'  => __( 'Last 90 days', 'wp-bonjour-hi-forms' ),
                    '365' => __( 'Last year', 'wp-bonjour-hi-forms' ),
                ] as $v=>$l): ?>
                    <option value="<?php echo $v; ?>" <?php selected($period,$v); ?>><?php echo esc_html($l); ?></option>
                <?php endforeach; ?>
            </select>
            <select name="mif_fid">
                <option value="0"><?php esc_html_e( 'All forms', 'wp-bonjour-hi-forms' ); ?></option>
                <?php foreach($all_forms as $f): ?>
                    <option value="<?php echo (int)$f->id; ?>" <?php selected($fid_filter,$f->id); ?>><?php echo esc_html($f->nome); ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit"><?php esc_html_e( 'Filter', 'wp-bonjour-hi-forms' ); ?></button>
        </form>

        <!-- KPI Cards -->
        <div class="mif-kpi-grid">
            <div class="mif-kpi">
                <div class="num"><?php echo number_format($total); ?></div>
                <div class="lbl"><?php esc_html_e( 'Total contacts', 'wp-bonjour-hi-forms' ); ?></div>
                <?php if($trend != 0): ?>
                <div class="trend <?php echo $trend > 0 ? 'up' : 'down'; ?>">
                    <?php echo $trend > 0 ? '▲' : '▼'; ?> <?php echo sprintf( esc_html__( '%s%% vs previous period', 'wp-bonjour-hi-forms' ), abs($trend) ); ?>
                </div>
                <?php endif; ?>
            </div>
            <div class="mif-kpi">
                <div class="num green"><?php echo number_format($sent); ?></div>
                <div class="lbl"><?php esc_html_e( 'Successfully sent', 'wp-bonjour-hi-forms' ); ?></div>
                <div class="trend up"><?php echo sprintf( esc_html__( '%s%% delivery rate', 'wp-bonjour-hi-forms' ), $deliv_rate ); ?></div>
            </div>
            <div class="mif-kpi">
                <div class="num amber"><?php echo number_format($spam); ?></div>
                <div class="lbl"><?php esc_html_e( 'Blocked (spam)', 'wp-bonjour-hi-forms' ); ?></div>
                <div class="trend <?php echo $spam_rate > 20 ? 'down' : 'up'; ?>"><?php echo sprintf( esc_html__( '%s%% of total', 'wp-bonjour-hi-forms' ), $spam_rate ); ?></div>
            </div>
            <div class="mif-kpi">
                <div class="num red"><?php echo number_format($error); ?></div>
                <div class="lbl"><?php esc_html_e( 'Send errors', 'wp-bonjour-hi-forms' ); ?></div>
                <div class="trend" style="color:#94a3b8;"><?php esc_html_e( 'SMTP server failure', 'wp-bonjour-hi-forms' ); ?></div>
            </div>
            <div class="mif-kpi">
                <div class="num" style="color:#8b5cf6;"><?php echo count($all_forms); ?></div>
                <div class="lbl"><?php esc_html_e( 'Active forms', 'wp-bonjour-hi-forms' ); ?></div>
                <div class="trend" style="color:#94a3b8;"><?php esc_html_e( 'in selected period', 'wp-bonjour-hi-forms' ); ?></div>
            </div>
        </div>

        <!-- Daily Volume + Subject Donut -->
        <div class="mif-charts-grid">
            <div class="mif-chart-card">
                <h3><?php esc_html_e( 'Daily contact volume', 'wp-bonjour-hi-forms' ); ?></h3>
                <canvas id="mif-daily-chart"></canvas>
            </div>
            <div class="mif-chart-card">
                <h3><?php esc_html_e( 'Top subjects', 'wp-bonjour-hi-forms' ); ?></h3>
                <canvas id="mif-subj-chart"></canvas>
            </div>
        </div>

        <!-- Heatmap -->
        <div class="mif-heatmap-wrap">
            <h3><?php esc_html_e( 'Peak hours', 'wp-bonjour-hi-forms' ); ?> <span style="font-weight:400;text-transform:none;font-size:.75rem;color:#94a3b8;"><?php esc_html_e( '(hour × day of week — successful sends)', 'wp-bonjour-hi-forms' ); ?></span></h3>
            <?php
            $days_labels = [
                __( 'Sun', 'wp-bonjour-hi-forms' ),
                __( 'Mon', 'wp-bonjour-hi-forms' ),
                __( 'Tue', 'wp-bonjour-hi-forms' ),
                __( 'Wed', 'wp-bonjour-hi-forms' ),
                __( 'Thu', 'wp-bonjour-hi-forms' ),
                __( 'Fri', 'wp-bonjour-hi-forms' ),
                __( 'Sat', 'wp-bonjour-hi-forms' ),
            ];
            $max_val = 0;
            foreach ($heatmap as $drow) foreach ($drow as $v) if ($v > $max_val) $max_val = $v;
            ?>
            <table class="mif-hm-table">
                <thead>
                    <tr>
                        <th style="width:32px;text-align:left;"></th>
                        <?php for($h=0;$h<24;$h++) echo "<th>{$h}h</th>"; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($heatmap as $di => $hours): ?>
                    <tr>
                        <th style="text-align:left;font-size:.65rem;color:#94a3b8;padding-right:6px;white-space:nowrap;"><?php echo $days_labels[$di]; ?></th>
                        <?php foreach($hours as $h => $val):
                            $intensity = $max_val > 0 ? $val / $max_val : 0;
                            $alpha     = round($intensity * 0.85 + ($val > 0 ? 0.08 : 0), 2);
                            $bg        = $val > 0 ? "rgba(0,114,255,{$alpha})" : '#f8fafc';
                            $color     = $intensity > 0.5 ? '#fff' : ($val > 0 ? '#0072ff' : '#e2e8f0');
                        ?>
                        <td style="background:<?php echo $bg; ?>;color:<?php echo $color; ?>;" title="<?php echo "{$days_labels[$di]} {$h}h: {$val} envios"; ?>">
                            <?php echo $val > 0 ? $val : ''; ?>
                        </td>
                        <?php endforeach; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Per-form table + Spam reasons -->
        <div class="mif-two-col">
            <div>
                <div class="mif-rep-table-wrap">
                    <table>
                        <thead><tr>
                            <th><?php esc_html_e( 'Form', 'wp-bonjour-hi-forms' ); ?></th>
                            <th><?php esc_html_e( 'Total', 'wp-bonjour-hi-forms' ); ?></th>
                            <th><?php esc_html_e( 'Sent', 'wp-bonjour-hi-forms' ); ?></th>
                            <th><?php esc_html_e( 'Spam', 'wp-bonjour-hi-forms' ); ?></th>
                            <th style="width:120px;"><?php esc_html_e( 'Volume', 'wp-bonjour-hi-forms' ); ?></th>
                        </tr></thead>
                        <tbody>
                        <?php if(empty($forms_raw)): ?>
                            <tr><td colspan="5" style="text-align:center;padding:32px;color:#94a3b8;"><?php esc_html_e( 'No data for this period.', 'wp-bonjour-hi-forms' ); ?></td></tr>
                        <?php else:
                            $max_f = max(array_map(fn($r)=>(int)$r->total, $forms_raw));
                            foreach($forms_raw as $r):
                                $pct = $max_f > 0 ? round((int)$r->total / $max_f * 100) : 0;
                        ?>
                        <tr>
                            <td><?php echo esc_html($r->nome ?: __( 'Form #', 'wp-bonjour-hi-forms' ) . ($r->form_id??'-')); ?></td>
                            <td><strong><?php echo (int)$r->total; ?></strong></td>
                            <td style="color:#10b981;font-weight:600;"><?php echo (int)$r->sent; ?></td>
                            <td style="color:#f59e0b;font-weight:600;"><?php echo (int)$r->spam; ?></td>
                            <td>
                                <div class="mif-bar-cell">
                                    <div class="mif-bar" style="width:<?php echo $pct; ?>px;"></div>
                                    <span style="font-size:.72rem;color:#94a3b8;"><?php echo $pct; ?>%</span>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mif-chart-card">
                <h3><?php esc_html_e( 'Block reasons (spam)', 'wp-bonjour-hi-forms' ); ?></h3>
                <?php if(empty($spam_reasons)): ?>
                    <p style="color:#94a3b8;font-size:.83rem;text-align:center;padding:24px 0;"><?php esc_html_e( 'No blocks in this period. 🎉', 'wp-bonjour-hi-forms' ); ?></p>
                <?php else: ?>
                    <?php
                    $reason_labels = [
                        'honeypot'   => __( 'Honeypot (bot)', 'wp-bonjour-hi-forms' ),
                        'recaptcha'  => 'reCAPTCHA',
                        'keyword'    => __( 'Blocked keyword', 'wp-bonjour-hi-forms' ),
                        'rate_limit' => __( 'Rate limit (IP)', 'wp-bonjour-hi-forms' ),
                    ];
                    $reason_total = array_sum(array_column($spam_reasons,'total'));
                    foreach($spam_reasons as $sr):
                        $pct = $reason_total > 0 ? round($sr->total/$reason_total*100) : 0;
                        $lbl = $reason_labels[$sr->spam_reason] ?? $sr->spam_reason;
                    ?>
                    <div class="mif-reason-item">
                        <span><?php echo esc_html($lbl); ?></span>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <div style="width:<?php echo max(20,$pct); ?>px;height:6px;border-radius:3px;background:#fde68a;"></div>
                            <span class="mif-reason-badge"><?php echo (int)$sr->total; ?></span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                <canvas id="mif-status-chart" style="margin-top:20px;max-height:180px;"></canvas>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
    <script>
    (function(){
        var isDark = document.documentElement.classList.contains('dark') ||
                     window.matchMedia('(prefers-color-scheme:dark)').matches;
        var gridColor  = isDark ? 'rgba(255,255,255,.08)' : 'rgba(0,0,0,.06)';
        var textColor  = isDark ? '#94a3b8' : '#64748b';
        var fontFamily = "'Sora', sans-serif";

        Chart.defaults.font.family = fontFamily;
        Chart.defaults.font.size   = 12;
        Chart.defaults.color       = textColor;

        /* Daily volume bar chart */
        var dCtx = document.getElementById('mif-daily-chart');
        if(dCtx){
            new Chart(dCtx,{
                type:'bar',
                data:{
                    labels: <?php echo $daily_labels; ?>,
                    datasets:[
                        {
                            label:'<?php echo esc_js( __( 'Sent', 'wp-bonjour-hi-forms' ) ); ?>',
                            data: <?php echo $daily_sent; ?>,
                            backgroundColor:'rgba(0,114,255,.75)',
                            borderRadius:4,
                            borderSkipped:false
                        },
                        {
                            label:'<?php echo esc_js( __( 'Spam/Blocked', 'wp-bonjour-hi-forms' ) ); ?>',
                            data: <?php echo $daily_spam; ?>,
                            backgroundColor:'rgba(245,158,11,.65)',
                            borderRadius:4,
                            borderSkipped:false
                        }
                    ]
                },
                options:{
                    responsive:true,
                    maintainAspectRatio:true,
                    interaction:{mode:'index',intersect:false},
                    plugins:{
                        legend:{position:'bottom',labels:{boxWidth:12,padding:16,font:{size:11}}},
                        tooltip:{cornerRadius:8}
                    },
                    scales:{
                        x:{grid:{color:gridColor},ticks:{maxTicksLimit:14,font:{size:10}}},
                        y:{grid:{color:gridColor},beginAtZero:true,ticks:{precision:0}}
                    }
                }
            });
        }

        /* Subject doughnut */
        var sCtx = document.getElementById('mif-subj-chart');
        if(sCtx){
            var palette = [
                'rgba(0,114,255,.85)','rgba(16,185,129,.85)','rgba(139,92,246,.85)',
                'rgba(245,158,11,.85)','rgba(239,68,68,.85)','rgba(20,184,166,.85)',
                'rgba(249,115,22,.85)','rgba(99,102,241,.85)'
            ];
            new Chart(sCtx,{
                type:'doughnut',
                data:{
                    labels: <?php echo $subj_labels; ?>,
                    datasets:[{data: <?php echo $subj_data; ?>, backgroundColor:palette, borderWidth:0, hoverOffset:6}]
                },
                options:{
                    responsive:true,
                    maintainAspectRatio:true,
                    cutout:'62%',
                    plugins:{
                        legend:{position:'bottom',labels:{boxWidth:10,padding:10,font:{size:10}}},
                        tooltip:{cornerRadius:8}
                    }
                }
            });
        }

        /* Status pie (sent / spam / error) */
        var stCtx = document.getElementById('mif-status-chart');
        if(stCtx){
            new Chart(stCtx,{
                type:'doughnut',
                data:{
                    labels:['<?php echo esc_js( __( 'Sent', 'wp-bonjour-hi-forms' ) ); ?>','<?php echo esc_js( __( 'Spam/Blocked', 'wp-bonjour-hi-forms' ) ); ?>','<?php echo esc_js( __( 'Error', 'wp-bonjour-hi-forms' ) ); ?>'],
                    datasets:[{
                        data:[<?php echo $sent; ?>,<?php echo $spam; ?>,<?php echo $error; ?>],
                        backgroundColor:['rgba(16,185,129,.85)','rgba(245,158,11,.85)','rgba(239,68,68,.85)'],
                        borderWidth:0,hoverOffset:4
                    }]
                },
                options:{
                    responsive:true,
                    maintainAspectRatio:true,
                    cutout:'60%',
                    plugins:{
                        legend:{position:'bottom',labels:{boxWidth:10,padding:8,font:{size:10}}},
                        tooltip:{cornerRadius:8}
                    }
                }
            });
        }
    })();
    </script>
    <?php
}
}



/** Default values for an individual form */
if ( ! function_exists( 'mif_form_defaults' ) ) {
function mif_form_defaults() {
    return [
        // Form type: 'contato' | 'newsletter'
        'tipo'             => 'contato',
        // Identity
        'titulo'           => __( 'Contact Us', 'wp-bonjour-hi-forms' ),
        // Email
        'email_destino'    => mif_get('email_destino'),
        'notif_remetente'  => '1',
        'assunto_prefixo'  => __( '[Contact Form]', 'wp-bonjour-hi-forms' ),
        // Subjects
        'assuntos'         => implode( "\n", [
            __( 'Information', 'wp-bonjour-hi-forms' ),
            __( 'Enrollment', 'wp-bonjour-hi-forms' ),
            __( 'Complaint', 'wp-bonjour-hi-forms' ),
            __( 'Suggestion', 'wp-bonjour-hi-forms' ),
            __( 'Other', 'wp-bonjour-hi-forms' ),
        ] ),
        // Active fields
        'campo_telefone'   => '1',
        'campo_assunto'    => '1',
        'campo_mensagem'   => '1',
        // Messages
        'msg_sucesso'      => __( '✅ Message sent successfully! We will get back to you soon.', 'wp-bonjour-hi-forms' ),
        'msg_erro'         => __( '❌ Failed to send. Please check that you have filled in all form fields.', 'wp-bonjour-hi-forms' ),
        // Redirect
        'redirect_url'     => '',
        // Colors (inherit from global by default — empty = use global)
        'cor_acento'       => '',
        'cor_label'        => '',
        'cor_texto_campo'  => '',
        'cor_borda_campo'  => '',
        'cor_fundo_campo'  => '',
        'cor_btn_fundo'    => '',
        'cor_btn_texto'    => '',
        'cor_rodape_texto' => '',
    ];
}
}

/** Fetches a form by ID. Returns decoded config array or false. */
if ( ! function_exists( 'mif_get_form' ) ) {
function mif_get_form( $id ) {
    global $wpdb;
    $row = $wpdb->get_row( $wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}" . MIF_FORMS_TABLE . " WHERE id=%d AND ativo=1",
        (int)$id
    ) );
    if ( ! $row ) return false;
    $cfg = json_decode( $row->configuracao, true ) ?: [];
    $fields_raw = $row->fields ?? '[]';
    $fields_arr = json_decode($fields_raw, true) ?: [];
    $tipo = $row->tipo ?? 'contato';
    return array_merge( mif_form_defaults(), $cfg, ['_id' => $row->id, '_nome' => $row->nome, '_fields' => $fields_raw, '_fields_arr' => $fields_arr, '_tipo' => $tipo] );
}
}

/** Returns a form field value with fallback to global setting */
if ( ! function_exists( 'mif_fg' ) ) {
function mif_fg( array $form, string $key ) {
    $val = $form[$key] ?? '';
    // Blank colors fall back to global settings
    if ( $val === '' && strpos($key,'cor_') === 0 ) {
        return mif_get($key);
    }
    return $val;
}
}

/** Returns all registered forms */
if ( ! function_exists( 'mif_list_forms' ) ) {
function mif_list_forms() {
    global $wpdb;
    return $wpdb->get_results(
        "SELECT id, nome, ativo, criado_em,
                (SELECT COUNT(*) FROM {$wpdb->prefix}" . MIF_TABLE . " l WHERE l.form_id = f.id) AS total_envios
         FROM {$wpdb->prefix}" . MIF_FORMS_TABLE . " f ORDER BY id ASC"
    );
}
}

/* ── SAVE FORM (AJAX + POST handler) ────────────────────────────── */
add_action( 'admin_init', function () {
    if ( ! isset($_POST['mif_save_form']) || ! current_user_can('manage_options') ) return;
    if ( ! check_admin_referer('mif_save_form_nonce') ) return;

    global $wpdb;
    $ftable = $wpdb->prefix . MIF_FORMS_TABLE;
    $fid    = (int)($_POST['mif_form_id'] ?? 0);

    $cfg = [];
    $cfg['tipo'] = ( isset($_POST['mif_tipo']) && in_array(wp_unslash($_POST['mif_tipo']), ['contato','newsletter'], true) )
        ? sanitize_key(wp_unslash($_POST['mif_tipo'])) : 'contato';
    $text_fields = ['titulo','email_destino','assunto_prefixo','assuntos','msg_sucesso','msg_erro'];
    foreach ( $text_fields as $f ) $cfg[$f] = sanitize_text_field( wp_unslash($_POST[$f] ?? '') );
    $cfg['redirect_url'] = esc_url_raw( wp_unslash($_POST['redirect_url'] ?? '') );
    $cfg['assuntos'] = sanitize_textarea_field( wp_unslash($_POST['assuntos'] ?? '') );
    foreach ( ['notif_remetente','campo_telefone','campo_assunto','campo_mensagem'] as $cb ) {
        $cfg[$cb] = isset($_POST[$cb]) ? '1' : '0';
    }
    $color_keys = ['cor_acento','cor_label','cor_texto_campo','cor_borda_campo','cor_fundo_campo','cor_btn_fundo','cor_btn_texto','cor_rodape_texto'];
    foreach ( $color_keys as $ck ) {
        $hex = sanitize_text_field( wp_unslash($_POST[$ck.'_hex'] ?? '') );
        $cfg[$ck] = preg_match('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $hex) ? $hex : '';
    }

    $nome_form = sanitize_text_field( wp_unslash($_POST['nome_form'] ?? 'Formulário') );

    if ( $fid > 0 ) {
        $wpdb->update( $ftable, ['nome'=>$nome_form,'tipo'=>$cfg['tipo'],'configuracao'=>json_encode($cfg)], ['id'=>$fid], ['%s','%s','%s'], ['%d'] );
    } else {
        $default_fields = json_encode( mif_default_fields( $cfg['tipo'] ?? 'contato' ) );
        $wpdb->insert( $ftable, ['nome'=>$nome_form,'ativo'=>1,'tipo'=>$cfg['tipo']??'contato','configuracao'=>json_encode($cfg),'fields'=>$default_fields], ['%s','%d','%s','%s','%s'] );
        $fid = $wpdb->insert_id;
    }
    wp_redirect( admin_url("admin.php?page=mif-forms&mif_form_saved={$fid}") );
    exit;
} );

/* ── DELETE FORM ─────────────────────────────────────────────────── */
add_action( 'admin_init', function () {
    if ( ! isset($_GET['mif_del_form']) || ! current_user_can('manage_options') ) return;
    if ( ! check_admin_referer('mif_del_form') ) return;
    global $wpdb;
    $id = (int)$_GET['mif_del_form'];
    // Prevent deleting the last remaining form
    $count = (int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}" . MIF_FORMS_TABLE);
    if ( $count > 1 ) {
        $wpdb->delete( $wpdb->prefix . MIF_FORMS_TABLE, ['id'=>$id], ['%d'] );
    }
    wp_redirect( admin_url('admin.php?page=mif-forms&mif_form_deleted=1') );
    exit;
} );

/* ── DUPLICATE FORM ─────────────────────────────────────────────── */
add_action( 'admin_init', function () {
    if ( ! isset($_GET['mif_dup_form']) || ! current_user_can('manage_options') ) return;
    if ( ! check_admin_referer('mif_dup_form') ) return;
    global $wpdb;
    $ftable = $wpdb->prefix . MIF_FORMS_TABLE;
    $orig = $wpdb->get_row( $wpdb->prepare("SELECT * FROM {$ftable} WHERE id=%d", (int)$_GET['mif_dup_form']) );
    if ( $orig ) {
        $wpdb->insert( $ftable, [
            'nome'         => $orig->nome . ' (cópia)',
            'ativo'        => 1,
            'tipo'         => $orig->tipo ?? 'contato',
            'configuracao' => $orig->configuracao,
            'fields'       => $orig->fields ?? '[]',
        ], ['%s','%d','%s','%s','%s'] );
    }
    wp_redirect( admin_url('admin.php?page=mif-forms&mif_form_duped=1') );
    exit;
} );

/* ══════════════════════════════════════════════════════════════════
   PÁGINA DE FORMULÁRIOS
══════════════════════════════════════════════════════════════════ */
if ( ! function_exists( 'mif_forms_page' ) ) {
function mif_forms_page() {
    if ( ! current_user_can('manage_options') ) return;

    $forms   = mif_list_forms();
    $edit_id = isset($_GET['mif_edit']) ? (int)$_GET['mif_edit'] : 0;
    $editing = $edit_id ? mif_get_form($edit_id) : null;
    // New form
    if ( isset($_GET['mif_new']) ) { $editing = mif_form_defaults(); $editing['_id'] = 0; $editing['_nome'] = __( 'New Form', 'wp-bonjour-hi-forms' ); $editing['_tipo'] = $editing['tipo'] ?? 'contato'; }

    $saved  = isset($_GET['mif_form_saved']);
    $duped  = isset($_GET['mif_form_duped']);
    $deleted= isset($_GET['mif_form_deleted']);

    $e = fn($k) => esc_attr($editing[$k] ?? '');
    $ec= fn($k) => esc_attr( mif_fg($editing ?? [], $k) );
    ?>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Sora:wght@300;400;600;700&display=swap');
        #mif-forms *{box-sizing:border-box;}
        #mif-forms{font-family:'Sora',sans-serif;max-width:1060px;margin:24px auto 48px;}
        #mif-forms h1{font-size:1.3rem;color:#1e2937;margin-bottom:20px;display:flex;align-items:center;gap:10px;}
        .mif-forms-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px;margin-bottom:24px;}
        .mif-form-card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:18px 20px;box-shadow:0 2px 8px rgba(0,0,0,.04);display:flex;flex-direction:column;gap:10px;}
        .mif-form-card .card-top{display:flex;align-items:flex-start;justify-content:space-between;gap:8px;}
        .mif-form-card h3{font-size:.95rem;color:#1e2937;margin:0;font-weight:700;}
        .mif-form-card .card-id{font-size:.65rem;background:#f1f5f9;color:#94a3b8;padding:2px 7px;border-radius:10px;font-weight:600;white-space:nowrap;}
        .mif-form-card .card-meta{font-size:.75rem;color:#94a3b8;}
        .mif-form-card .card-shortcode{background:#f8fafc;border:1px solid #e2e8f0;border-radius:6px;padding:7px 10px;font-family:monospace;font-size:.8rem;color:#374151;cursor:pointer;transition:background .15s;}
        .mif-form-card .card-shortcode:hover{background:#e8f0fe;}
        .mif-form-card .card-actions{display:flex;gap:6px;flex-wrap:wrap;}
        .mif-form-card .card-actions a,.mif-form-card .card-actions button{font-size:.75rem;padding:5px 12px;border-radius:6px;text-decoration:none;font-family:'Sora',sans-serif;font-weight:600;cursor:pointer;border:none;}
        .btn-edit{background:#dbeafe;color:#1d4ed8;}
        .btn-dup {background:#f0fdf4;color:#166534;}
        .btn-del {background:#fee2e2;color:#991b1b;}
        .btn-new{background:linear-gradient(135deg,#00c6ff,#0072ff);color:#fff;border:none;padding:9px 22px;border-radius:9px;font-family:'Sora',sans-serif;font-size:.875rem;font-weight:700;cursor:pointer;text-decoration:none;display:inline-block;}
        /* Form editor */
        .mif-editor{background:#fff;border:1px solid #e2e8f0;border-radius:16px;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,.045);}
        .mif-editor-head{background:linear-gradient(135deg,#00c6ff,#0072ff);padding:14px 22px;display:flex;align-items:center;justify-content:space-between;}
        .mif-editor-head h2{color:#fff;font-size:.95rem;margin:0;font-weight:700;}
        .mif-editor-head a{color:rgba(255,255,255,.8);font-size:.8rem;text-decoration:none;}
        .mif-editor-body{padding:24px;}
        .mif-er{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px;}
        .mif-er.single{grid-template-columns:1fr;}
        .mif-er.tri{grid-template-columns:1fr 1fr 1fr;}
        .mif-ef{display:flex;flex-direction:column;gap:5px;}
        .mif-ef label{font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#64748b;}
        .mif-ef input[type=text],.mif-ef input[type=email],.mif-ef input[type=url],.mif-ef select,.mif-ef textarea{border:1.5px solid #e2e8f0;border-radius:8px;padding:8px 12px;font-family:'Sora',sans-serif;font-size:.875rem;color:#1e2937;outline:none;width:100%;transition:border-color .2s;}
        .mif-ef input:focus,.mif-ef select:focus,.mif-ef textarea:focus{border-color:#0072ff;}
        .mif-ef textarea{min-height:80px;resize:vertical;}
        .mif-hint{font-size:.71rem;color:#94a3b8;line-height:1.5;}
        .mif-etoggle{display:flex;align-items:center;gap:8px;padding:9px 12px;background:#f8fafc;border:1.5px solid #e2e8f0;border-radius:8px;cursor:pointer;user-select:none;}
        .mif-etoggle input{width:16px;height:16px;accent-color:#0072ff;cursor:pointer;flex-shrink:0;}
        .mif-etoggle span{font-size:.84rem;color:#374151;font-weight:500;}
        .mif-section-title{font-size:.78rem;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:#374151;margin:18px 0 10px;padding-bottom:6px;border-bottom:1px solid #f1f5f9;}
        .mif-save-btn{background:linear-gradient(135deg,#00c6ff,#0072ff);color:#fff;border:none;padding:10px 28px;border-radius:9px;font-family:'Sora',sans-serif;font-size:.9rem;font-weight:700;cursor:pointer;box-shadow:0 4px 14px rgba(0,114,255,.3);}
        .mif-notice{padding:11px 16px;border-radius:9px;margin-bottom:18px;font-size:.85rem;font-weight:500;}
        .mif-notice.ok{background:#d1fae5;border:1px solid #6ee7b7;color:#065f46;}
        .mif-colorpair{display:flex;gap:8px;align-items:center;}
        .mif-colorpair input[type=color]{width:42px;height:36px;padding:2px;border-radius:6px;border:1.5px solid #e2e8f0;cursor:pointer;flex-shrink:0;}
        @media(max-width:600px){.mif-er,.mif-er.tri{grid-template-columns:1fr;}}
    </style>

    <div id="mif-forms">
        <h1><?php esc_html_e( 'Forms', 'wp-bonjour-hi-forms' ); ?></h1>

        <?php if($saved): ?><div class="mif-notice ok"><?php esc_html_e( '✅ Form saved! Use the shortcode below to embed it on your site.', 'wp-bonjour-hi-forms' ); ?></div><?php endif; ?>
        <?php if($duped): ?><div class="mif-notice ok"><?php esc_html_e( '✅ Form duplicated successfully.', 'wp-bonjour-hi-forms' ); ?></div><?php endif; ?>
        <?php if($deleted): ?><div class="mif-notice ok"><?php esc_html_e( '🗑️ Form removed.', 'wp-bonjour-hi-forms' ); ?></div><?php endif; ?>

        <?php if ( ! $editing ): ?>
        <!-- FORMS LIST -->
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
            <span style="font-size:.82rem;color:#64748b;"><?php echo sprintf( esc_html( _n( '%d form registered', '%d forms registered', count($forms), 'wp-bonjour-hi-forms' ) ), count($forms) ); ?></span>
            <a href="<?php echo admin_url('admin.php?page=mif-forms&mif_new=1'); ?>" class="btn-new">+ <?php esc_html_e( 'New Form', 'wp-bonjour-hi-forms' ); ?></a>
        </div>
        <div class="mif-forms-grid">
            <?php foreach ( $forms as $f ):
                $shortcode = '[formulario_contato id=' . $f->id . ']';
                $edit_url  = admin_url('admin.php?page=mif-forms&mif_edit='.$f->id);
                $dup_url   = wp_nonce_url(admin_url('admin.php?page=mif-forms&mif_dup_form='.$f->id),'mif_dup_form');
                $del_url   = wp_nonce_url(admin_url('admin.php?page=mif-forms&mif_del_form='.$f->id),'mif_del_form');
            ?>
            <div class="mif-form-card">
                <div class="card-top">
                    <h3><?php echo esc_html($f->nome); ?></h3>
                    <span class="card-id">ID <?php echo (int)$f->id; ?></span>
                </div>
                <div class="card-meta">
                    <?php echo sprintf( esc_html( _n( '%s submission', '%s submissions', (int)$f->total_envios, 'wp-bonjour-hi-forms' ) ), number_format((int)$f->total_envios) ); ?>
                    &nbsp;·&nbsp; <?php echo sprintf( esc_html__( 'created on %s', 'wp-bonjour-hi-forms' ), date('Y-m-d', strtotime($f->criado_em)) ); ?>
                </div>
                <div class="card-shortcode" onclick="navigator.clipboard.writeText('<?php echo esc_js($shortcode); ?>');this.textContent='<?php echo esc_js( __( 'Copied ✓', 'wp-bonjour-hi-forms' ) ); ?>';setTimeout(()=>this.textContent='<?php echo esc_js($shortcode); ?>',2000)">
                    <?php echo esc_html($shortcode); ?>
                </div>
                <div class="card-actions">
                    <a href="<?php echo esc_url($edit_url); ?>" class="btn-edit">✏️ <?php esc_html_e( 'Edit', 'wp-bonjour-hi-forms' ); ?></a>
                    <a href="<?php echo esc_url($dup_url); ?>" class="btn-dup">⧉ <?php esc_html_e( 'Duplicate', 'wp-bonjour-hi-forms' ); ?></a>
                    <?php if(count($forms)>1): ?>
                    <a href="<?php echo esc_url($del_url); ?>" class="btn-del" onclick="return confirm('<?php echo esc_js( __( 'Remove this form?', 'wp-bonjour-hi-forms' ) ); ?>')">🗑️ <?php esc_html_e( 'Delete', 'wp-bonjour-hi-forms' ); ?></a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <?php else: ?>
        <!-- EDITOR DE FORMULÁRIO -->
        <div class="mif-editor">
            <div class="mif-editor-head">
                <h2><?php echo $editing['_id'] ? sprintf( esc_html__( 'Edit: %s', 'wp-bonjour-hi-forms' ), esc_html($editing['_nome']) ) : esc_html__( 'New Form', 'wp-bonjour-hi-forms' ); ?></h2>
                <a href="<?php echo admin_url('admin.php?page=mif-forms'); ?>">← <?php esc_html_e( 'Back to list', 'wp-bonjour-hi-forms' ); ?></a>
            </div>
            <div class="mif-editor-body">
                <form method="post">
                    <?php wp_nonce_field('mif_save_form_nonce'); ?>
                    <input type="hidden" name="mif_form_id" value="<?php echo (int)$editing['_id']; ?>">
                    <input type="hidden" name="mif_tipo" id="mif_tipo" value="<?php echo esc_attr($editing['_tipo'] ?? ($editing['tipo'] ?? 'contato')); ?>">

                    <!-- IDENTITY -->
                    <div class="mif-section-title">🏷️ <?php esc_html_e( 'Identity', 'wp-bonjour-hi-forms' ); ?></div>
                    <div class="mif-er">
                        <div class="mif-ef">
                            <label><?php esc_html_e( 'Internal name (admin only)', 'wp-bonjour-hi-forms' ); ?></label>
                            <input type="text" name="nome_form" value="<?php echo esc_attr($editing['_nome']); ?>" required>
                        </div>
                        <div class="mif-ef">
                            <label><?php esc_html_e( 'Form title (visible on site)', 'wp-bonjour-hi-forms' ); ?></label>
                            <input type="text" name="titulo" value="<?php echo $e('titulo'); ?>">
                            <span class="mif-hint"><?php esc_html_e( 'Leave blank to hide the title.', 'wp-bonjour-hi-forms' ); ?></span>
                        </div>
                    </div>

                    <!-- EMAIL -->
                    <div class="mif-section-title">✉️ <?php esc_html_e( 'Email', 'wp-bonjour-hi-forms' ); ?></div>
                    <div class="mif-er">
                        <div class="mif-ef">
                            <label><?php esc_html_e( 'Recipient email', 'wp-bonjour-hi-forms' ); ?></label>
                            <input type="email" name="email_destino" value="<?php echo $e('email_destino'); ?>" required>
                            <span class="mif-hint"><?php esc_html_e( 'Where messages from this form will be sent.', 'wp-bonjour-hi-forms' ); ?></span>
                        </div>
                        <div class="mif-ef">
                            <label><?php esc_html_e( 'Subject prefix', 'wp-bonjour-hi-forms' ); ?></label>
                            <input type="text" name="assunto_prefixo" value="<?php echo $e('assunto_prefixo'); ?>">
                        </div>
                    </div>
                    <div class="mif-er single">
                        <label class="mif-etoggle">
                            <input type="checkbox" name="notif_remetente" value="1" <?php checked($editing['notif_remetente']??'1','1'); ?>>
                            <span><?php esc_html_e( 'Send automatic confirmation email to visitor', 'wp-bonjour-hi-forms' ); ?></span>
                        </label>
                    </div>

                    <!-- ACTIVE FIELDS -->
                    <div class="mif-section-title">🔧 <?php esc_html_e( 'Form Fields', 'wp-bonjour-hi-forms' ); ?></div>
                    <div class="mif-er tri">
                        <label class="mif-etoggle">
                            <input type="checkbox" name="campo_telefone" value="1" <?php checked($editing['campo_telefone']??'1','1'); ?>>
                            <span><?php esc_html_e( 'Show Phone field', 'wp-bonjour-hi-forms' ); ?></span>
                        </label>
                        <label class="mif-etoggle">
                            <input type="checkbox" name="campo_assunto" value="1" <?php checked($editing['campo_assunto']??'1','1'); ?>>
                            <span><?php esc_html_e( 'Show Subject field', 'wp-bonjour-hi-forms' ); ?></span>
                        </label>
                        <label class="mif-etoggle">
                            <input type="checkbox" name="campo_mensagem" value="1" <?php checked($editing['campo_mensagem']??'1','1'); ?>>
                            <span><?php esc_html_e( 'Show Message field', 'wp-bonjour-hi-forms' ); ?></span>
                        </label>
                    </div>

                    <!-- SUBJECTS -->
                    <div class="mif-section-title">📋 <?php esc_html_e( 'Subject Options', 'wp-bonjour-hi-forms' ); ?></div>
                    <div class="mif-er single">
                        <div class="mif-ef">
                            <label><?php esc_html_e( 'Subject options (one per line)', 'wp-bonjour-hi-forms' ); ?></label>
                            <textarea name="assuntos"><?php echo esc_textarea($editing['assuntos']??''); ?></textarea>
                            <span class="mif-hint"><?php esc_html_e( 'Each line becomes an option in the dropdown. Blank lines are ignored.', 'wp-bonjour-hi-forms' ); ?></span>
                        </div>
                    </div>

                    <!-- MESSAGES & REDIRECT -->
                    <div class="mif-section-title">💬 <?php esc_html_e( 'Messages & Redirect', 'wp-bonjour-hi-forms' ); ?></div>
                    <div class="mif-er">
                        <div class="mif-ef">
                            <label><?php esc_html_e( 'Success message', 'wp-bonjour-hi-forms' ); ?></label>
                            <input type="text" name="msg_sucesso" value="<?php echo $e('msg_sucesso'); ?>">
                        </div>
                        <div class="mif-ef">
                            <label><?php esc_html_e( 'Error message', 'wp-bonjour-hi-forms' ); ?></label>
                            <input type="text" name="msg_erro" value="<?php echo $e('msg_erro'); ?>">
                        </div>
                    </div>
                    <div class="mif-er single">
                        <div class="mif-ef">
                            <label><?php esc_html_e( 'Post-submission redirect URL', 'wp-bonjour-hi-forms' ); ?></label>
                            <input type="url" name="redirect_url" value="<?php echo $e('redirect_url'); ?>" placeholder="https://yoursite.com/thank-you">
                            <span class="mif-hint"><?php esc_html_e( 'Leave blank to show the success message within the form.', 'wp-bonjour-hi-forms' ); ?></span>
                        </div>
                    </div>

                    <!-- COLORS -->
                    <div class="mif-section-title">🎨 <?php esc_html_e( 'Colors (leave blank to inherit from global)', 'wp-bonjour-hi-forms' ); ?></div>
                    <div class="mif-er">
                        <?php
                        $color_pairs = [
                            'cor_acento'      => __( 'Accent / Focus', 'wp-bonjour-hi-forms' ),
                            'cor_label'       => __( 'Labels', 'wp-bonjour-hi-forms' ),
                            'cor_texto_campo' => __( 'Field Text', 'wp-bonjour-hi-forms' ),
                            'cor_borda_campo' => __( 'Field Border', 'wp-bonjour-hi-forms' ),
                            'cor_fundo_campo' => __( 'Field Background', 'wp-bonjour-hi-forms' ),
                            'cor_btn_fundo'   => __( 'Button — Background', 'wp-bonjour-hi-forms' ),
                            'cor_btn_texto'   => __( 'Button — Text', 'wp-bonjour-hi-forms' ),
                            'cor_rodape_texto'=> __( 'Footer', 'wp-bonjour-hi-forms' ),
                        ];
                        foreach ( $color_pairs as $ck => $cl ):
                            $val        = $editing[$ck] ?? '';
                            $picker_val = $val ?: '#0072ff';
                        ?>
                        <div class="mif-ef">
                            <label><?php echo esc_html($cl); ?></label>
                            <div class="mif-colorpair">
                                <input type="color"
                                       class="mif-cp"
                                       data-target="fh_<?php echo esc_attr($ck); ?>"
                                       value="<?php echo esc_attr($picker_val); ?>">
                                <input type="text"
                                       id="fh_<?php echo esc_attr($ck); ?>"
                                       class="mif-ch"
                                       data-picker="<?php echo esc_attr($ck); ?>"
                                       name="<?php echo esc_attr($ck); ?>_hex"
                                       value="<?php echo esc_attr($val); ?>"
                                       placeholder="<?php echo esc_attr__( '(inherit global)', 'wp-bonjour-hi-forms' ); ?>"
                                       pattern="^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$">
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- FIELD BUILDER -->
                    <div class="mif-section-title">🧱 <?php esc_html_e( 'Form Fields (drag & drop)', 'wp-bonjour-hi-forms' ); ?></div>
                    <input type="hidden" id="mif-existing-fields" value="<?php echo esc_attr( $editing['_fields'] ?? '[]' ); ?>">

                    <!-- Form type selector -->
                    <div class="mif-form-tipo-wrap">
                        <?php $tipo = $editing['_tipo'] ?? 'contato'; ?>
                        <button type="button" class="mif-tipo-btn <?php echo $tipo==='contato'?'active':''; ?>" data-tipo="contato">📋 <?php esc_html_e( 'Contact Form', 'wp-bonjour-hi-forms' ); ?></button>
                        <button type="button" class="mif-tipo-btn <?php echo $tipo==='newsletter'?'active':''; ?>" data-tipo="newsletter">📧 <?php esc_html_e( 'Newsletter / Lead Capture', 'wp-bonjour-hi-forms' ); ?></button>
                    </div>

                    <div class="mif-fb-wrap" id="mif-field-builder">
                        <!-- Field type palette -->
                        <div class="mif-fb-panel">
                            <h4><?php esc_html_e( 'Field types', 'wp-bonjour-hi-forms' ); ?></h4>
                            <?php foreach( mif_field_types() as $type => $def ): ?>
                            <button type="button" class="mif-field-type-btn" data-type="<?php echo esc_attr($type); ?>">
                                <span><?php echo $def['icon']; ?></span> <?php echo esc_html($def['label']); ?>
                            </button>
                            <?php endforeach; ?>
                        </div>
                        <!-- Drop area -->
                        <div class="mif-fb-panel">
                            <h4><?php esc_html_e( 'Form fields', 'wp-bonjour-hi-forms' ); ?></h4>
                            <div id="mif-fields-area" class="mif-fields-area empty"></div>
                            <div style="margin-top:12px;display:flex;align-items:center;">
                                <button type="button" id="mif-fb-save" class="mif-fb-save">💾 <?php esc_html_e( 'Save fields', 'wp-bonjour-hi-forms' ); ?></button>
                                <span id="mif-fb-status" class="mif-fb-status"></span>
                            </div>
                        </div>
                    </div>

                    <div style="margin-top:20px;">
                        <button type="submit" name="mif_save_form" class="mif-save-btn">💾 <?php esc_html_e( 'Save Form', 'wp-bonjour-hi-forms' ); ?></button>
                    </div>
                </form>

                <?php if($editing['_id']): ?>
                <div style="margin-top:20px;padding-top:16px;border-top:1px solid #f1f5f9;">
                    <p style="font-size:.8rem;color:#64748b;margin-bottom:8px;"><?php esc_html_e( 'Shortcode to embed this form in any page or post:', 'wp-bonjour-hi-forms' ); ?></p>
                    <div style="background:#1e2937;border-radius:8px;padding:11px 16px;display:flex;align-items:center;justify-content:space-between;">
                        <code style="color:#00c6ff;font-size:.95rem;">[formulario_contato id=<?php echo (int)$editing['_id']; ?>]</code>
                        <button onclick="navigator.clipboard.writeText('[formulario_contato id=<?php echo (int)$editing['_id']; ?>]');this.textContent='<?php echo esc_js( __( 'Copied ✓', 'wp-bonjour-hi-forms' ) ); ?>'" style="background:#0072ff;color:#fff;border:none;padding:5px 12px;border-radius:5px;font-size:.75rem;cursor:pointer;font-family:'Sora',sans-serif;font-weight:600;"><?php esc_html_e( 'Copy', 'wp-bonjour-hi-forms' ); ?></button>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <?php
}
}

if ( ! function_exists( 'mif_save_log' ) ) {
function mif_save_log( array $data ) {
    if ( mif_get('logs_ativo') !== '1' ) return;
    global $wpdb;
    $wpdb->insert(
        $wpdb->prefix . MIF_TABLE,
        [
            'form_id'     => (int)($data['form_id']    ?? 0),
            'nome'        => $data['nome']        ?? '',
            'email'       => $data['email']       ?? '',
            'telefone'    => $data['telefone']    ?? '',
            'assunto'     => $data['assunto']      ?? '',
            'mensagem'    => $data['mensagem']    ?? '',
            'status'      => ( in_array($data['status'] ?? '', ['sent','error','spam','blocked'], true) ? $data['status'] : 'sent' ),
            'ip'          => $data['ip']           ?? '',
            'pagina'      => $data['pagina']       ?? '',
            'spam_reason' => $data['spam_reason']  ?? '',
        ],
        [ '%d','%s','%s','%s','%s','%s','%s','%s','%s','%s' ]
    );
}
}

/* Automatic cleanup based on configured retention period */
add_action( 'mif_cleanup_logs', function () {
    $days = max(1, (int) mif_get('logs_retencao'));
    global $wpdb;
    $wpdb->query( $wpdb->prepare(
        "DELETE FROM {$wpdb->prefix}" . MIF_TABLE . " WHERE data_envio < DATE_SUB(NOW(), INTERVAL %d DAY)",
        $days
    ) );
} );
if ( ! wp_next_scheduled('mif_cleanup_logs') ) {
    wp_schedule_event( time(), 'daily', 'mif_cleanup_logs' );
}

/* ══════════════════════════════════════════════════════════════════
   FASE 1-C: EXPORTAR CSV
══════════════════════════════════════════════════════════════════ */
add_action( 'admin_init', function () {
    if (
        ! isset($_GET['mif_export_csv']) ||
        ! current_user_can('manage_options') ||
        ! check_admin_referer('mif_export_csv')
    ) return;

    global $wpdb;
    $table = $wpdb->prefix . MIF_TABLE;

    $where = '1=1';
    $vals  = [];
    if ( ! empty($_GET['mif_de']) ) {
        $where .= ' AND DATE(data_envio) >= %s';
        $vals[] = sanitize_text_field($_GET['mif_de']);
    }
    if ( ! empty($_GET['mif_ate']) ) {
        $where .= ' AND DATE(data_envio) <= %s';
        $vals[] = sanitize_text_field($_GET['mif_ate']);
    }
    if ( ! empty($_GET['mif_assunto']) ) {
        $where .= ' AND assunto = %s';
        $vals[] = sanitize_text_field($_GET['mif_assunto']);
    }
    if ( ! empty($_GET['mif_status']) ) {
        $where .= ' AND status = %s';
        $vals[] = sanitize_text_field($_GET['mif_status']);
    }

    $sql  = "SELECT * FROM {$table} WHERE {$where} ORDER BY data_envio DESC";
    $rows = $vals ? $wpdb->get_results( $wpdb->prepare($sql, ...$vals) ) : $wpdb->get_results($sql);

    $filename = 'logs-contato-' . date('Y-m-d') . '.csv';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    echo "\xEF\xBB\xBF"; // UTF-8 BOM for Excel compatibility

    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID','Data','Nome','E-mail','Telefone','Assunto','Mensagem','Status','IP','Página','Razão Spam'], ';');
    foreach ( $rows as $r ) {
        fputcsv($out, array_map('mif_csv_cell', [
            $r->id, $r->data_envio, $r->nome, $r->email, $r->telefone,
            $r->assunto, $r->mensagem, $r->status, $r->ip, $r->pagina, $r->spam_reason
        ]), ';');
    }
    fclose($out);
    exit;
} );

/* ══════════════════════════════════════════════════════════════════
   FASE 1-D: PÁGINA DE LOGS
══════════════════════════════════════════════════════════════════ */

/* ── REPLY TO LOG ENTRY ─────────────────────────────────────── */
add_action( 'admin_init', function () {
    if ( ! isset($_POST['mif_reply_submit']) || ! current_user_can('manage_options') ) return;
    if ( ! check_admin_referer('mif_reply_nonce') ) return;

    $to       = sanitize_email( wp_unslash($_POST['mif_reply_to'] ?? '') );
    $subject  = sanitize_text_field( wp_unslash($_POST['mif_reply_subject'] ?? '') );
    $message  = sanitize_textarea_field( wp_unslash($_POST['mif_reply_message'] ?? '') );
    $log_id   = (int)( $_POST['mif_reply_log_id'] ?? 0 );

    if ( ! $to || ! $subject || ! $message ) {
        wp_redirect( admin_url("admin.php?page=mif-logs&mif_reply_error=1&reply_id={$log_id}") );
        exit;
    }

    $from_name  = mif_get('nome_remetente') ?: get_bloginfo('name');
    $from_email = mif_get('email_remetente') ?: mif_get('email_destino');
    $headers    = [
        'Content-Type: text/plain; charset=UTF-8',
        "From: {$from_name} <{$from_email}>",
    ];

    $ok = wp_mail( $to, $subject, $message, $headers );
    $status = $ok ? 'reply_ok' : 'reply_fail';
    wp_redirect( admin_url("admin.php?page=mif-logs&{$status}=1&reply_id={$log_id}") );
    exit;
} );

if ( ! function_exists( 'mif_logs_page' ) ) {
function mif_logs_page() {
    if ( ! current_user_can('manage_options') ) return;
    global $wpdb;
    $table = $wpdb->prefix . MIF_TABLE;

    /* Action: reply notices */
    $reply_ok_id   = (int)($_GET['reply_id'] ?? 0);
    if ( isset($_GET['mif_reply_error']) )
        echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Error: please fill in all fields before sending.', 'wp-bonjour-hi-forms' ) . '</p></div>';
    if ( isset($_GET['reply_ok']) )
        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( '✅ Reply sent successfully!', 'wp-bonjour-hi-forms' ) . '</p></div>';
    if ( isset($_GET['reply_fail']) )
        echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( '❌ Failed to send reply. Please check your email settings.', 'wp-bonjour-hi-forms' ) . '</p></div>';

    /* Action: delete single log entry */
    if ( isset($_GET['mif_del']) && check_admin_referer('mif_del_log') ) {
        $wpdb->delete( $table, ['id' => (int)$_GET['mif_del']], ['%d'] );
        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Record removed.', 'wp-bonjour-hi-forms' ) . '</p></div>';
    }
    /* Action: delete all entries */
    if ( isset($_POST['mif_del_all']) && check_admin_referer('mif_del_all') ) {
        $wpdb->query("TRUNCATE TABLE {$table}");
        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'All records have been removed.', 'wp-bonjour-hi-forms' ) . '</p></div>';
    }

    /* Filters */
    $f_de      = sanitize_text_field($_GET['mif_de']      ?? '');
    $f_ate     = sanitize_text_field($_GET['mif_ate']     ?? '');
    $f_assunto = sanitize_text_field($_GET['mif_assunto'] ?? '');
    $f_status  = sanitize_text_field($_GET['mif_status']  ?? '');
    $f_busca   = sanitize_text_field($_GET['mif_busca']   ?? '');

    $where = '1=1'; $vals = [];
    if ($f_de)      { $where .= ' AND DATE(data_envio) >= %s'; $vals[] = $f_de; }
    if ($f_ate)     { $where .= ' AND DATE(data_envio) <= %s'; $vals[] = $f_ate; }
    if ($f_assunto) { $where .= ' AND assunto = %s';           $vals[] = $f_assunto; }
    if ($f_status)  { $where .= ' AND status = %s';            $vals[] = $f_status; }
    if ($f_busca)   { $where .= ' AND (nome LIKE %s OR email LIKE %s OR mensagem LIKE %s)';
                      $like = '%' . $wpdb->esc_like($f_busca) . '%';
                      $vals[] = $like; $vals[] = $like; $vals[] = $like; }

    /* Pagination */
    $per_page    = 25;
    $paged       = max(1, (int)($_GET['paged'] ?? 1));
    $offset      = ($paged - 1) * $per_page;
    $count_sql   = "SELECT COUNT(*) FROM {$table} WHERE {$where}";
    $total       = (int)( $vals ? $wpdb->get_var($wpdb->prepare($count_sql,...$vals)) : $wpdb->get_var($count_sql) );
    $total_pages = max(1, ceil($total / $per_page));

    $sql  = "SELECT * FROM {$table} WHERE {$where} ORDER BY data_envio DESC LIMIT %d OFFSET %d";
    $vals2 = array_merge($vals, [$per_page, $offset]);
    $rows = $wpdb->get_results( $wpdb->prepare($sql, ...$vals2) );

    /* Header counters */
    $total_geral = (int)$wpdb->get_var("SELECT COUNT(*) FROM {$table}");
    $total_hoje  = (int)$wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE DATE(data_envio)=CURDATE()");
    $total_spam  = (int)$wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE status='spam'");

    /* Base URL for export with active filters */
    $export_args = array_filter(['mif_de'=>$f_de,'mif_ate'=>$f_ate,'mif_assunto'=>$f_assunto,'mif_status'=>$f_status]);
    $export_url  = wp_nonce_url( add_query_arg(array_merge(['page'=>'mif-logs','mif_export_csv'=>'1'], $export_args), admin_url('admin.php')), 'mif_export_csv' );

    /* Subject options for filter dropdown */
    $assuntos_db = $wpdb->get_col("SELECT DISTINCT assunto FROM {$table} ORDER BY assunto");
    ?>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Sora:wght@300;400;600;700&display=swap');
        #mif-logs *{box-sizing:border-box;}
        #mif-logs{font-family:'Sora',sans-serif;max-width:1100px;margin:24px auto 48px;}
        #mif-logs h1{font-size:1.35rem;color:#1e2937;margin-bottom:20px;display:flex;align-items:center;gap:10px;}
        .mif-stat-row{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:22px;}
        .mif-stat{background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:16px 20px;box-shadow:0 2px 8px rgba(0,0,0,.04);}
        .mif-stat .num{font-size:1.8rem;font-weight:700;color:#0072ff;line-height:1;}
        .mif-stat .lbl{font-size:.75rem;color:#64748b;text-transform:uppercase;letter-spacing:.07em;margin-top:4px;}
        .mif-filter-bar{background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:16px 20px;margin-bottom:18px;display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end;}
        .mif-filter-bar label{font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:#64748b;display:flex;flex-direction:column;gap:4px;}
        .mif-filter-bar input,.mif-filter-bar select{border:1.5px solid #e2e8f0;border-radius:7px;padding:6px 10px;font-size:.83rem;font-family:'Sora',sans-serif;color:#1e2937;outline:none;}
        .mif-filter-bar input:focus,.mif-filter-bar select:focus{border-color:#0072ff;}
        .mif-filter-btn{background:linear-gradient(135deg,#00c6ff,#0072ff);color:#fff;border:none;padding:7px 18px;border-radius:7px;font-family:'Sora',sans-serif;font-size:.83rem;font-weight:700;cursor:pointer;}
        .mif-filter-reset{background:#fff;color:#64748b;border:1.5px solid #e2e8f0;padding:7px 14px;border-radius:7px;font-family:'Sora',sans-serif;font-size:.83rem;cursor:pointer;text-decoration:none;display:inline-block;}
        .mif-export-btn{background:#fff;color:#0072ff;border:1.5px solid #0072ff;padding:7px 16px;border-radius:7px;font-family:'Sora',sans-serif;font-size:.83rem;font-weight:700;cursor:pointer;text-decoration:none;display:inline-block;}
        .mif-table-wrap{background:#fff;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.04);}
        .mif-table-wrap table{width:100%;border-collapse:collapse;font-size:.82rem;}
        .mif-table-wrap thead{background:linear-gradient(135deg,#00c6ff,#0072ff);}
        .mif-table-wrap thead th{color:#fff;padding:11px 14px;text-align:left;font-weight:700;font-size:.72rem;text-transform:uppercase;letter-spacing:.06em;white-space:nowrap;}
        .mif-table-wrap tbody tr{border-bottom:1px solid #f1f5f9;}
        .mif-table-wrap tbody tr:hover{background:#f8fafc;}
        .mif-table-wrap td{padding:10px 14px;color:#374151;vertical-align:top;}
        .mif-table-wrap td.muted{color:#94a3b8;font-size:.75rem;}
        .mif-pill{display:inline-block;padding:2px 9px;border-radius:20px;font-size:.7rem;font-weight:700;}
        .mif-pill.sent {background:#d1fae5;color:#065f46;}
        .mif-pill.error  {background:#fee2e2;color:#991b1b;}
        .mif-pill.spam    {background:#fef3c7;color:#92400e;}
        .mif-pill.blocked{background:#ede9fe;color:#5b21b6;}
        .mif-msg-preview{max-width:260px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:#64748b;font-size:.77rem;}
        .mif-del-link{color:#ef4444;font-size:.72rem;text-decoration:none;}
        .mif-del-link:hover{text-decoration:underline;}
        .mif-pagination{display:flex;gap:6px;align-items:center;padding:14px 20px;background:#fff;border-top:1px solid #f1f5f9;}
        .mif-pagination a,.mif-pagination span{padding:5px 11px;border-radius:6px;font-size:.8rem;text-decoration:none;border:1px solid #e2e8f0;color:#374151;}
        .mif-pagination .current{background:#0072ff;color:#fff;border-color:#0072ff;}
        .mif-actions-bar{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;}
        .mif-del-all-btn{background:#fff;color:#ef4444;border:1.5px solid #ef4444;padding:7px 14px;border-radius:7px;font-family:'Sora',sans-serif;font-size:.8rem;cursor:pointer;}
        .mif-modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:9999;align-items:center;justify-content:center;}
        .mif-modal-overlay.open{display:flex;}
        .mif-modal{background:#fff;border-radius:14px;padding:28px 32px;max-width:500px;width:90%;box-shadow:0 20px 60px rgba(0,0,0,.3);}
        .mif-modal h3{margin:0 0 10px;font-size:1rem;}
        .mif-modal p{font-size:.875rem;color:#64748b;margin:0 0 20px;}
        .mif-modal-btns{display:flex;gap:10px;}
        @media(max-width:700px){.mif-stat-row{grid-template-columns:1fr 1fr;}.mif-table-wrap{overflow-x:auto;}}
        .mif-btn-reply{background:#dbeafe;color:#1d4ed8;border:none;padding:5px 11px;border-radius:6px;font-size:.72rem;font-weight:700;cursor:pointer;font-family:'Sora',sans-serif;}
        .mif-btn-reply:hover{background:#bfdbfe;}
        .mif-reply-modal{display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:99999;align-items:center;justify-content:center;}
        .mif-reply-modal.open{display:flex;}
        .mif-reply-box{background:#fff;border-radius:14px;padding:28px 30px;width:520px;max-width:94vw;box-shadow:0 20px 60px rgba(0,0,0,.25);font-family:'Sora',sans-serif;}
        .mif-reply-box h3{font-size:.95rem;margin:0 0 16px;color:#1e2937;}
        .mif-reply-box label{font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:#64748b;display:block;margin-bottom:4px;}
        .mif-reply-box input,.mif-reply-box textarea{width:100%;border:1.5px solid #e2e8f0;border-radius:8px;padding:8px 12px;font-family:'Sora',sans-serif;font-size:.875rem;color:#1e2937;outline:none;margin-bottom:14px;}
        .mif-reply-box input:focus,.mif-reply-box textarea:focus{border-color:#0072ff;}
        .mif-reply-box textarea{min-height:120px;resize:vertical;}
        .mif-reply-send{background:linear-gradient(135deg,#00c6ff,#0072ff);color:#fff;border:none;padding:9px 24px;border-radius:8px;font-family:'Sora',sans-serif;font-weight:700;font-size:.875rem;cursor:pointer;}
        .mif-reply-cancel{background:#f1f5f9;border:none;padding:9px 18px;border-radius:8px;font-family:'Sora',sans-serif;font-size:.875rem;cursor:pointer;margin-left:8px;}
        .mif-reply-quote{background:#f8fafc;border-left:3px solid #0072ff;padding:8px 12px;font-size:.78rem;color:#64748b;border-radius:0 6px 6px 0;margin-bottom:14px;white-space:pre-wrap;max-height:80px;overflow:auto;}
    </style>

    <div id="mif-logs">
        <h1><?php esc_html_e( 'Contact Logs', 'wp-bonjour-hi-forms' ); ?> <span style="font-size:.68rem;background:#dbeafe;color:#1d4ed8;padding:2px 9px;border-radius:20px;font-weight:700;">v<?php echo MIF_VERSION; ?></span></h1>

        <!-- Stats -->
        <div class="mif-stat-row">
            <div class="mif-stat"><div class="num"><?php echo number_format($total_geral); ?></div><div class="lbl"><?php esc_html_e( 'Total contacts', 'wp-bonjour-hi-forms' ); ?></div></div>
            <div class="mif-stat"><div class="num" style="color:#10b981;"><?php echo number_format($total_hoje); ?></div><div class="lbl"><?php esc_html_e( 'Received today', 'wp-bonjour-hi-forms' ); ?></div></div>
            <div class="mif-stat"><div class="num" style="color:#f59e0b;"><?php echo number_format($total_spam); ?></div><div class="lbl"><?php esc_html_e( 'Blocked as spam', 'wp-bonjour-hi-forms' ); ?></div></div>
        </div>

        <!-- Filters -->
        <form method="get" action="">
            <input type="hidden" name="page" value="mif-logs">
            <div class="mif-filter-bar">
                <label><?php esc_html_e( 'From', 'wp-bonjour-hi-forms' ); ?> <input type="date" name="mif_de" value="<?php echo esc_attr($f_de); ?>"></label>
                <label><?php esc_html_e( 'To', 'wp-bonjour-hi-forms' ); ?> <input type="date" name="mif_ate" value="<?php echo esc_attr($f_ate); ?>"></label>
                <label><?php esc_html_e( 'Subject', 'wp-bonjour-hi-forms' ); ?>
                    <select name="mif_assunto">
                        <option value=""><?php esc_html_e( 'All', 'wp-bonjour-hi-forms' ); ?></option>
                        <?php foreach($assuntos_db as $a) echo '<option value="'.esc_attr($a).'"'.selected($f_assunto,$a,false).'>'.esc_html($a).'</option>'; ?>
                    </select>
                </label>
                <label><?php esc_html_e( 'Status', 'wp-bonjour-hi-forms' ); ?>
                    <select name="mif_status">
                        <option value=""><?php esc_html_e( 'All', 'wp-bonjour-hi-forms' ); ?></option>
                        <?php foreach(['sent','error','spam','blocked'] as $s) echo '<option value="'.$s.'"'.selected($f_status,$s,false).'>'.ucfirst($s).'</option>'; ?>
                    </select>
                </label>
                <label><?php esc_html_e( 'Search', 'wp-bonjour-hi-forms' ); ?> <input type="text" name="mif_busca" value="<?php echo esc_attr($f_busca); ?>" placeholder="<?php echo esc_attr__( 'Name, email, or message…', 'wp-bonjour-hi-forms' ); ?>" style="min-width:200px;"></label>
                <button type="submit" class="mif-filter-btn">🔍 <?php esc_html_e( 'Filter', 'wp-bonjour-hi-forms' ); ?></button>
                <a href="<?php echo admin_url('admin.php?page=mif-logs'); ?>" class="mif-filter-reset"><?php esc_html_e( 'Clear', 'wp-bonjour-hi-forms' ); ?></a>
            </div>
        </form>

        <!-- Actions -->
        <div class="mif-actions-bar">
            <span style="font-size:.82rem;color:#64748b;">
                <?php echo sprintf( esc_html( _n( '%s record', '%s records', $total, 'wp-bonjour-hi-forms' ) ), number_format($total) ); ?>
                <?php if($total > $per_page) echo '— ' . sprintf( esc_html__( 'page %1$d of %2$d', 'wp-bonjour-hi-forms' ), $paged, $total_pages ); ?>
            </span>
            <div style="display:flex;gap:8px;">
                <a href="<?php echo esc_url($export_url); ?>" class="mif-export-btn">⬇️ <?php esc_html_e( 'Export CSV', 'wp-bonjour-hi-forms' ); ?></a>
                <button type="button" class="mif-del-all-btn" onclick="document.getElementById('mif-modal-delall').classList.add('open')">🗑️ <?php esc_html_e( 'Delete all', 'wp-bonjour-hi-forms' ); ?></button>
            </div>
        </div>

        <!-- Table -->
        <div class="mif-table-wrap">
            <?php if ( empty($rows) ): ?>
                <p style="text-align:center;padding:40px;color:#94a3b8;"><?php esc_html_e( 'No records found.', 'wp-bonjour-hi-forms' ); ?></p>
            <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th><?php esc_html_e( 'Date', 'wp-bonjour-hi-forms' ); ?></th>
                        <th><?php esc_html_e( 'Form', 'wp-bonjour-hi-forms' ); ?></th>
                        <th><?php esc_html_e( 'Name', 'wp-bonjour-hi-forms' ); ?></th>
                        <th><?php esc_html_e( 'WhatsApp', 'wp-bonjour-hi-forms' ); ?></th>
                        <th><?php esc_html_e( 'Email', 'wp-bonjour-hi-forms' ); ?></th>
                        <th><?php esc_html_e( 'Phone', 'wp-bonjour-hi-forms' ); ?></th>
                        <th><?php esc_html_e( 'Subject', 'wp-bonjour-hi-forms' ); ?></th>
                        <th><?php esc_html_e( 'Message', 'wp-bonjour-hi-forms' ); ?></th>
                        <th><?php esc_html_e( 'Status', 'wp-bonjour-hi-forms' ); ?></th>
                        <th>IP</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ( $rows as $r ):
                    $del_url = wp_nonce_url( add_query_arg(['page'=>'mif-logs','mif_del'=>$r->id], admin_url('admin.php')), 'mif_del_log' );
                    $status_class = in_array($r->status, ['sent','error','spam','blocked']) ? $r->status : 'sent';
                ?>
                <tr>
                    <td class="muted"><?php echo (int)$r->id; ?></td>
                    <td class="muted" style="white-space:nowrap;"><?php echo esc_html(date('d/m/y H:i', strtotime($r->data_envio))); ?></td>
                    <td class="muted" style="font-size:.72rem;"><?php
                        if($r->form_id) {
                            global $wpdb;
                            $fn = $wpdb->get_var($wpdb->prepare("SELECT nome FROM {$wpdb->prefix}".MIF_FORMS_TABLE." WHERE id=%d",(int)$r->form_id));
                            echo $fn ? '<span style="background:#dbeafe;color:#1d4ed8;padding:2px 7px;border-radius:10px;font-weight:600;font-size:.68rem;">'.esc_html($fn).'</span>' : '#'.(int)$r->form_id;
                        } else { echo '—'; }
                    ?></td>
                    <td><?php echo esc_html($r->nome); ?></td>
                    <td><?php
                        $tel_log = preg_replace('/\D/', '', $r->telefone ?? '');
                        if ( strlen($tel_log) >= 10 ) {
                            if ( strlen($tel_log) <= 11 ) $tel_log = '55'.$tel_log;
                            $wa_text = urlencode( sprintf( __( 'Hello, %1$s! We received your message about "%2$s" and are getting in touch.', 'wp-bonjour-hi-forms' ), $r->nome, $r->assunto ) );
                            $wa_link = "https://wa.me/{$tel_log}?text={$wa_text}";
                            echo '<a href="'.esc_url($wa_link).'" target="_blank" style="background:#25d366;color:#fff;padding:3px 9px;border-radius:6px;font-size:.7rem;font-weight:700;text-decoration:none;white-space:nowrap;">💬 ' . esc_html__( 'Open', 'wp-bonjour-hi-forms' ) . '</a>';
                        } else {
                            echo '<span style="color:#cbd5e1;font-size:.72rem;">—</span>';
                        }
                    ?></td>
                    <td><a href="mailto:<?php echo esc_attr($r->email); ?>" style="color:#0072ff;text-decoration:none;"><?php echo esc_html($r->email); ?></a></td>
                    <td class="muted"><?php echo esc_html($r->telefone); ?></td>
                    <td><?php echo esc_html($r->assunto); ?></td>
                    <td><div class="mif-msg-preview" title="<?php echo esc_attr($r->mensagem); ?>"><?php echo esc_html($r->mensagem); ?></div></td>
                    <td><span class="mif-pill <?php echo esc_attr($status_class); ?>"><?php echo esc_html($r->status); ?></span>
                        <?php if($r->spam_reason) echo '<div style="font-size:.67rem;color:#94a3b8;margin-top:2px;">'.esc_html($r->spam_reason).'</div>'; ?>
                    </td>
                    <td class="muted"><?php echo esc_html($r->ip); ?></td>
                    <td style="white-space:nowrap;">
                        <button type="button" class="mif-btn-reply"
                            onclick="mifOpenReply(<?php echo (int)$r->id; ?>, '<?php echo esc_js($r->email); ?>', '<?php echo esc_js($r->nome); ?>', '<?php echo esc_js($r->assunto); ?>', '<?php echo esc_js($r->mensagem); ?>')">
                            ↩ <?php esc_html_e( 'Reply', 'wp-bonjour-hi-forms' ); ?>
                        </button>
                        &nbsp;
                        <a href="<?php echo esc_url($del_url); ?>" class="mif-del-link" onclick="return confirm('<?php echo esc_js( __( 'Remove this record?', 'wp-bonjour-hi-forms' ) ); ?>')">✕</a>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

            <!-- Pagination -->
            <?php if ( $total_pages > 1 ): ?>
            <div class="mif-pagination">
                <?php
                $base_url = add_query_arg(array_filter(['page'=>'mif-logs','mif_de'=>$f_de,'mif_ate'=>$f_ate,'mif_assunto'=>$f_assunto,'mif_status'=>$f_status,'mif_busca'=>$f_busca]), admin_url('admin.php'));
                for ( $p = 1; $p <= $total_pages; $p++ ) {
                    if ( $p == $paged ) {
                        echo "<span class='current'>$p</span>";
                    } else {
                        $url = add_query_arg('paged', $p, $base_url);
                        echo "<a href='".esc_url($url)."'>$p</a>";
                    }
                }
                ?>
            </div>
            <?php endif; ?>
            <?php endif; ?>
        </div>

        <!-- Modal confirm delete all -->
        <div class="mif-modal-overlay" id="mif-modal-delall" onclick="if(event.target===this)this.classList.remove('open')">
            <div class="mif-modal">
                <h3>⚠️ <?php esc_html_e( 'Delete all records?', 'wp-bonjour-hi-forms' ); ?></h3>
                <p><?php echo sprintf( esc_html__( 'This action is irreversible. All %s records will be permanently removed.', 'wp-bonjour-hi-forms' ), number_format($total_geral) ); ?></p>
                <div class="mif-modal-btns">
                    <form method="post"><?php wp_nonce_field('mif_del_all'); ?>
                        <button type="submit" name="mif_del_all" style="background:#ef4444;color:#fff;border:none;padding:9px 20px;border-radius:7px;font-family:'Sora',sans-serif;font-weight:700;cursor:pointer;"><?php esc_html_e( 'Yes, delete all', 'wp-bonjour-hi-forms' ); ?></button>
                    </form>
                    <button onclick="document.getElementById('mif-modal-delall').classList.remove('open')" style="background:#f1f5f9;border:none;padding:9px 20px;border-radius:7px;cursor:pointer;font-family:'Sora',sans-serif;"><?php esc_html_e( 'Cancel', 'wp-bonjour-hi-forms' ); ?></button>
                </div>
            </div>
        </div>

        <!-- Reply modal -->
        <div class="mif-reply-modal" id="mif-reply-modal" onclick="if(event.target===this)this.classList.remove('open')">
            <div class="mif-reply-box">
                <h3>↩ <?php esc_html_e( 'Reply to contact', 'wp-bonjour-hi-forms' ); ?></h3>
                <form method="post" id="mif-reply-form">
                    <?php wp_nonce_field('mif_reply_nonce'); ?>
                    <input type="hidden" name="mif_reply_log_id" id="mif_reply_log_id" value="">
                    <label><?php esc_html_e( 'To', 'wp-bonjour-hi-forms' ); ?></label>
                    <input type="email" name="mif_reply_to" id="mif_reply_to" readonly style="background:#f8fafc;">
                    <label><?php esc_html_e( 'Subject', 'wp-bonjour-hi-forms' ); ?></label>
                    <input type="text" name="mif_reply_subject" id="mif_reply_subject">
                    <label><?php esc_html_e( 'Original message', 'wp-bonjour-hi-forms' ); ?></label>
                    <div class="mif-reply-quote" id="mif_reply_quote"></div>
                    <label><?php esc_html_e( 'Your reply', 'wp-bonjour-hi-forms' ); ?></label>
                    <textarea name="mif_reply_message" id="mif_reply_message" placeholder="<?php echo esc_attr__( 'Write your reply here…', 'wp-bonjour-hi-forms' ); ?>"></textarea>
                    <div>
                        <button type="submit" name="mif_reply_submit" class="mif-reply-send"><?php esc_html_e( 'Send Reply', 'wp-bonjour-hi-forms' ); ?></button>
                        <button type="button" class="mif-reply-cancel" onclick="document.getElementById('mif-reply-modal').classList.remove('open')"><?php esc_html_e( 'Cancel', 'wp-bonjour-hi-forms' ); ?></button>
                    </div>
                </form>
            </div>
        </div>

        <script>
        function mifOpenReply(id, email, nome, assunto, mensagem) {
            document.getElementById('mif_reply_log_id').value  = id;
            document.getElementById('mif_reply_to').value      = email;
            document.getElementById('mif_reply_subject').value = 'Re: ' + assunto + ' – ' + nome;
            document.getElementById('mif_reply_quote').textContent = mensagem;
            document.getElementById('mif_reply_message').value = '';
            document.getElementById('mif-reply-modal').classList.add('open');
            setTimeout(function(){ document.getElementById('mif_reply_message').focus(); }, 150);
        }
        </script>
    </div>
    <?php
}
}


/* ══════════════════════════════════════════════════════════════════
   4. SALVAR CONFIGURAÇÕES
══════════════════════════════════════════════════════════════════ */
add_action( 'admin_init', function () {
    if (
        ! isset( $_POST['mif_save_settings'] ) ||
        ! current_user_can('manage_options') ||
        ! check_admin_referer('mif_save_nonce')
    ) return;

    $fields = [
        'email_destino','email_remetente','nome_remetente','assunto_prefixo','notif_remetente',
        'smtp_ativo','smtp_host','smtp_port','smtp_auth','smtp_secure','smtp_user','smtp_pass',
        'titulo_form','subtitulo_form','msg_sucesso','msg_erro',
        'cor_acento','cor_label','cor_texto_campo','cor_borda_campo',
        'cor_fundo_campo','cor_btn_fundo','cor_btn_texto','cor_rodape_texto',
        'recaptcha_ativo','recaptcha_site','recaptcha_secret','recaptcha_score',
        'honeypot_ativo','ratelimit_ativo','ratelimit_max','ratelimit_min','block_keywords',
        'digest_ativo','digest_periodo','digest_hora','digest_destinat',
        'logs_ativo','logs_retencao','redirect_url',
        'mc_ativo','mc_api_key','mc_list_id','ac_ativo','ac_api_key','ac_api_url','ac_list_id',
        'tg_ativo','tg_bot_token','tg_chat_id','tg_notif_admin','tg_notif_visitor',
        'wa_ativo','wa_metodo','wa_numero_admin','wa_notif_admin','wa_notif_visitor',
        'ai_chat_ativo','ai_provider',
        'ai_groq_key','ai_cerebras_key','ai_openrouter_key','ai_gemini_key','ai_openai_key','ai_anthropic_key',
        'ai_model_groq','ai_model_cerebras','ai_model_openrouter','ai_model_gemini','ai_model_openai','ai_model_anthropic',
        'ai_temperature','ai_max_tokens',
        'ai_training','ai_nome_bot','ai_msg_inicial','ai_pedir_lead','ai_oferecer_wa','ai_bubble_cor','ai_bubble_pos',
        'wa_bubble_ativo','wa_bubble_numero','wa_bubble_msg','wa_bubble_label','wa_bubble_nome','wa_bubble_cargo','wa_bubble_pos','wa_bubble_cor','wa_bubble_cor_txt',
        'wa_zapi_instance','wa_zapi_token','wa_zapi_client','wa_evo_url','wa_evo_key','wa_evo_instance',
    ];

    $saved = [];
    foreach ( $fields as $f ) {
        $val = isset($_POST[$f]) ? wp_unslash($_POST[$f]) : '';
        if ( $f === 'smtp_pass' && $val === '' ) {
            $saved[$f] = mif_get('smtp_pass'); // keep existing encrypted value
        } elseif ( $f === 'recaptcha_secret' && $val === '' ) {
            $saved[$f] = mif_get('recaptcha_secret');
        } elseif ( $f === 'recaptcha_secret' && $val !== '' ) {
            $saved[$f] = mif_encrypt( $val );
        } elseif ( $f === 'smtp_pass' && $val !== '' ) {
            $saved[$f] = mif_encrypt( $val );
        } elseif ( in_array($f, ['email_destino','email_remetente'], true) ) {
            $saved[$f] = sanitize_email($val);
        } elseif ( $f === 'redirect_url' ) {
            $saved[$f] = esc_url_raw($val);
        } elseif ( in_array($f, ['block_keywords','ai_training'], true) ) {
            $saved[$f] = sanitize_textarea_field($val);
        } else {
            $saved[$f] = sanitize_text_field($val);
        }
    }
    // Checkboxes
    foreach ( ['smtp_ativo','smtp_auth','notif_remetente','recaptcha_ativo','honeypot_ativo','ratelimit_ativo','logs_ativo','digest_ativo','mc_ativo','ac_ativo','tg_ativo','tg_notif_admin','tg_notif_visitor','wa_ativo','wa_notif_admin','wa_notif_visitor','wa_bubble_ativo','ai_chat_ativo','ai_pedir_lead','ai_oferecer_wa'] as $cb ) {
        if ( ! isset($_POST[$cb]) ) $saved[$cb] = '0';
    }
    // Colors via hex text field
    $color_keys = ['cor_acento','cor_label','cor_texto_campo','cor_borda_campo','cor_fundo_campo','cor_btn_fundo','cor_btn_texto','cor_rodape_texto'];
    foreach ( $color_keys as $ck ) {
        $hex = sanitize_text_field( wp_unslash($_POST[$ck.'_hex'] ?? '') );
        if ( preg_match('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $hex) ) {
            $saved[$ck] = $hex;
        }
    }
    // Encrypt sensitive API keys/tokens before storing
    $sensitive_keys = [
        'tg_bot_token','wa_zapi_token','wa_evo_key','mc_api_key','ac_api_key',
        'ai_groq_key','ai_cerebras_key','ai_openrouter_key',
        'ai_gemini_key','ai_openai_key','ai_anthropic_key',
    ];
    foreach ( $sensitive_keys as $sensitive ) {
        if ( ! empty($saved[$sensitive]) ) {
            $saved[$sensitive] = mif_encrypt( $saved[$sensitive] );
        } else {
            // Keep existing encrypted value if field was left blank
            $saved[$sensitive] = mif_get($sensitive);
        }
    }

    update_option( MIF_OPTION, $saved );

    // Reschedule digest cron whenever settings change
    $ts = wp_next_scheduled('mif_send_digest');
    if ( $ts ) wp_unschedule_event( $ts, 'mif_send_digest' );
    if ( ($saved['digest_ativo'] ?? '0') === '1' ) {
        $hour = (int)($saved['digest_hora'] ?? 8);
        // Next Monday at configured hour
        $next = new DateTime('next monday', wp_timezone());
        $next->setTime($hour, 0, 0);
        wp_schedule_event( $next->getTimestamp(), 'weekly', 'mif_send_digest' );
    }

    wp_redirect( admin_url('options-general.php?page=wp-bonjour-hi-forms&saved=1') );
    exit;
} );

/* ══════════════════════════════════════════════════════════════════
   5. PÁGINA DE CONFIGURAÇÕES
══════════════════════════════════════════════════════════════════ */
if ( ! function_exists( 'mif_settings_page' ) ) {
function mif_settings_page() {
    if ( ! current_user_can('manage_options') ) return;
    $saved = isset($_GET['saved']);
    $e = function($k){ return esc_attr(mif_get($k)); };
    ?>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Sora:wght@300;400;600;700&display=swap');
        #mif-admin *{box-sizing:border-box;}
        #mif-admin{font-family:'Sora',sans-serif;max-width:860px;margin:24px auto 48px;}
        #mif-admin h1{display:flex;align-items:center;gap:10px;font-size:1.45rem;color:#1e2937;margin-bottom:4px;}
        #mif-admin .mif-sub{font-size:.82rem;color:#64748b;margin-bottom:22px;}
        .mif-version{font-size:.68rem;background:#dbeafe;color:#1d4ed8;padding:2px 9px;border-radius:20px;font-weight:700;}
        .mif-notice{padding:11px 16px;border-radius:9px;margin-bottom:20px;font-size:.85rem;font-weight:500;}
        .mif-notice.ok{background:#d1fae5;border:1px solid #6ee7b7;color:#065f46;}
        .mif-notice.err{background:#fee2e2;border:1px solid #fca5a5;color:#991b1b;}
        .mif-card{background:#fff;border:1px solid #e2e8f0;border-radius:16px;margin-bottom:22px;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,.045);}
        .mif-card-head{background:linear-gradient(135deg,#00c6ff,#0072ff);padding:13px 22px;display:flex;align-items:center;gap:10px;}
        .mif-card-head h2{color:#fff;font-size:.95rem;margin:0;font-weight:700;}
        .mif-badge{background:rgba(255,255,255,.28);color:#fff;font-size:.62rem;padding:2px 9px;border-radius:20px;font-weight:700;text-transform:uppercase;letter-spacing:.07em;}
        .mif-badge.warn{background:rgba(255,200,0,.35);color:#fff;}
        .mif-card-body{padding:22px;}
        .mif-row{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px;}
        .mif-row.single{grid-template-columns:1fr;}
        .mif-row.tri{grid-template-columns:1fr 1fr 1fr;}
        .mif-row:last-child{margin-bottom:0;}
        .mif-f{display:flex;flex-direction:column;gap:5px;}
        .mif-f label{font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#64748b;}
        .mif-hint{font-size:.71rem;color:#94a3b8;line-height:1.5;}
        .mif-f input[type=text],.mif-f input[type=email],.mif-f input[type=number],
        .mif-f input[type=password],.mif-f select,.mif-f textarea{
            border:1.5px solid #e2e8f0;border-radius:8px;padding:8px 13px;font-family:'Sora',sans-serif;
            font-size:.875rem;color:#1e2937;transition:border-color .2s,box-shadow .2s;outline:none;width:100%;
        }
        .mif-f textarea{min-height:70px;resize:vertical;}
        .mif-f input:focus,.mif-f select:focus,.mif-f textarea:focus{border-color:#0072ff;box-shadow:0 0 0 3px rgba(0,114,255,.1);}
        .mif-toggle{display:flex;align-items:center;gap:9px;padding:10px 13px;background:#f8fafc;border:1.5px solid #e2e8f0;border-radius:8px;cursor:pointer;user-select:none;}
        .mif-toggle input[type=checkbox]{width:17px;height:17px;accent-color:#0072ff;cursor:pointer;flex-shrink:0;}
        .mif-toggle span{font-size:.85rem;color:#374151;font-weight:500;}
        .mif-sub-box{margin-top:14px;padding:16px;background:#f8fafc;border:1px dashed #cbd5e1;border-radius:10px;}
        .mif-sub-box.hidden{display:none;}
        .mif-tip{background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:11px 15px;font-size:.76rem;color:#92400e;margin-top:12px;line-height:1.65;}
        .mif-tip code{background:#fef3c7;padding:1px 5px;border-radius:4px;font-size:.74rem;}
        .mif-info{background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;padding:11px 15px;font-size:.76rem;color:#1e40af;margin-top:12px;line-height:1.65;}
        .mif-shortcode-row{background:#1e2937;border-radius:10px;padding:13px 18px;display:flex;align-items:center;justify-content:space-between;gap:12px;}
        .mif-shortcode-row code{color:#00c6ff;font-size:1rem;font-weight:700;}
        .mif-shortcode-row button{background:#0072ff;color:#fff;border:none;padding:6px 14px;border-radius:6px;font-size:.78rem;cursor:pointer;font-family:'Sora',sans-serif;font-weight:600;transition:opacity .2s;}
        .mif-shortcode-row button:hover{opacity:.85;}
        .mif-actions{display:flex;gap:12px;align-items:center;flex-wrap:wrap;margin-top:4px;}
        .mif-btn-save{background:linear-gradient(135deg,#00c6ff,#0072ff);color:#fff;border:none;padding:10px 28px;border-radius:9px;font-family:'Sora',sans-serif;font-size:.9rem;font-weight:700;cursor:pointer;box-shadow:0 4px 14px rgba(0,114,255,.3);transition:opacity .2s,box-shadow .2s;}
        .mif-btn-save:hover{opacity:.9;box-shadow:0 6px 20px rgba(0,114,255,.4);}
        .mif-btn-test{background:#fff;color:#0072ff;border:1.5px solid #0072ff;padding:9px 20px;border-radius:9px;font-family:'Sora',sans-serif;font-size:.875rem;font-weight:600;cursor:pointer;text-decoration:none;display:inline-block;transition:background .2s;}
        .mif-btn-test:hover{background:#f0f7ff;}
        .mif-spam-status{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:16px;}
        .mif-spam-pill{display:flex;align-items:center;gap:6px;padding:6px 12px;border-radius:20px;font-size:.75rem;font-weight:600;}
        .mif-spam-pill.on {background:#d1fae5;color:#065f46;border:1px solid #6ee7b7;}
        .mif-spam-pill.off{background:#f1f5f9;color:#94a3b8;border:1px solid #e2e8f0;}
        .mif-credit{font-size:.7rem;color:#cbd5e1;text-align:right;margin-top:24px;}
        @media(max-width:600px){.mif-row,.mif-row.tri{grid-template-columns:1fr;}}
    </style>

    <div id="mif-admin">
        <h1>WP Bonjour Hi Forms <span class="mif-version">v<?php echo MIF_VERSION; ?></span></h1>
        <p class="mif-sub"><?php esc_html_e( 'Developed by', 'wp-bonjour-hi-forms' ); ?> <a href="https://github.com/fernandosscherer" target="_blank" rel="noopener"><strong>Fernando Scherer</strong></a></p>

        <?php if ( $saved ): ?>
            <div class="mif-notice ok"><?php esc_html_e( '✅ Settings saved successfully!', 'wp-bonjour-hi-forms' ); ?></div>
        <?php endif; ?>
        <?php mif_handle_test_mail(); ?>

        <?php
        // AI test notice
        if ( isset($_GET['ai_test']) ) {
            if ( $_GET['ai_test'] === 'ok' ) {
                echo '<div class="mif-notice ok">' . esc_html__( '🤖 AI responded successfully! The integration is working.', 'wp-bonjour-hi-forms' ) . '</div>';
            } else {
                $err = sanitize_text_field( $_GET['ai_err'] ?? __( 'Unknown error', 'wp-bonjour-hi-forms' ) );
                echo '<div class="mif-notice err">' . sprintf( esc_html__( '❌ Failed to test AI: %s', 'wp-bonjour-hi-forms' ), esc_html($err) ) . '</div>';
            }
        }
        ?>
        <?php
        // Digest test notice
        if ( isset($_GET['digest_test']) ) {
            echo '<div class="mif-notice ok">' . esc_html__( '📊 Digest sent successfully! Check your inbox.', 'wp-bonjour-hi-forms' ) . '</div>';
        }
        ?>
        <?php
        // Telegram test notices
        if ( isset($_GET['tg_test']) ) {
            $tt = $_GET['tg_test'];
            if ( $tt === 'ok' )
                echo '<div class="mif-notice ok">' . esc_html__( '✅ Test message sent successfully on Telegram!', 'wp-bonjour-hi-forms' ) . '</div>';
            elseif ( $tt === 'fail' )
                echo '<div class="mif-notice err">' . esc_html__( '❌ Failed to send via Telegram. Check your Bot Token and Chat ID.', 'wp-bonjour-hi-forms' ) . '</div>';
            elseif ( $tt === 'no_token' )
                echo '<div class="mif-notice err">' . esc_html__( '⚠️ Please enter the Bot Token before testing.', 'wp-bonjour-hi-forms' ) . '</div>';
            elseif ( $tt === 'no_chat' )
                echo '<div class="mif-notice err">' . esc_html__( '⚠️ Please enter the Chat ID before testing.', 'wp-bonjour-hi-forms' ) . '</div>';
        }
        ?>

        <?php
        // WhatsApp test notices
        if ( isset($_GET['wa_test']) ) {
            $wt = $_GET['wa_test'];
            if ( $wt === 'ok' )
                echo '<div class="mif-notice ok">' . esc_html__( '💬 Test message sent successfully on WhatsApp!', 'wp-bonjour-hi-forms' ) . '</div>';
            elseif ( $wt === 'fail' )
                echo '<div class="mif-notice err">' . esc_html__( '❌ Failed to send via WhatsApp. Check your API credentials and whether the instance is connected.', 'wp-bonjour-hi-forms' ) . '</div>';
            elseif ( $wt === 'no_phone' )
                echo '<div class="mif-notice err">' . esc_html__( '⚠️ Please enter the admin WhatsApp number before testing.', 'wp-bonjour-hi-forms' ) . '</div>';
        }
        ?>

        <form method="post">
            <?php wp_nonce_field('mif_save_nonce'); ?>

            <!-- SHORTCODE -->
            <div class="mif-card">
                <div class="mif-card-head"><h2>🔖 <?php esc_html_e( 'Shortcode', 'wp-bonjour-hi-forms' ); ?></h2></div>
                <div class="mif-card-body">
                    <div class="mif-shortcode-row">
                        <code>[formulario_contato]</code>
                        <button type="button" onclick="navigator.clipboard.writeText('[formulario_contato]');this.textContent='<?php echo esc_js( __( 'Copied ✓', 'wp-bonjour-hi-forms' ) ); ?>'"><?php esc_html_e( 'Copy', 'wp-bonjour-hi-forms' ); ?></button>
                    </div>
                    <p class="mif-hint" style="margin-top:10px;"><?php esc_html_e( 'Paste into any WordPress page, post, or text widget.', 'wp-bonjour-hi-forms' ); ?></p>
                </div>
            </div>

            <!-- ANTI-SPAM -->
            <div class="mif-card">
                <div class="mif-card-head">
                    <h2>🛡️ <?php esc_html_e( 'Anti-Spam Protection', 'wp-bonjour-hi-forms' ); ?></h2>
                    <span class="mif-badge warn"><?php esc_html_e( 'Security', 'wp-bonjour-hi-forms' ); ?></span>
                </div>
                <div class="mif-card-body">

                    <!-- Status pills -->
                    <div class="mif-spam-status">
                        <div class="mif-spam-pill <?php echo mif_get('honeypot_ativo')==='1'?'on':'off'; ?>">
                            <?php echo mif_get('honeypot_ativo')==='1'?'✅':'⭕'; ?> <?php esc_html_e( 'Honeypot', 'wp-bonjour-hi-forms' ); ?>
                        </div>
                        <div class="mif-spam-pill <?php echo mif_get('ratelimit_ativo')==='1'?'on':'off'; ?>">
                            <?php echo mif_get('ratelimit_ativo')==='1'?'✅':'⭕'; ?> <?php esc_html_e( 'Rate Limit', 'wp-bonjour-hi-forms' ); ?>
                        </div>
                        <div class="mif-spam-pill <?php echo mif_get('recaptcha_ativo')==='1'?'on':'off'; ?>">
                            <?php echo mif_get('recaptcha_ativo')==='1'?'✅':'⭕'; ?> reCAPTCHA v3
                        </div>
                        <div class="mif-spam-pill <?php echo mif_get('block_keywords')!==''?'on':'off'; ?>">
                            <?php echo mif_get('block_keywords')!==''?'✅':'⭕'; ?> <?php esc_html_e( 'Blocked Keywords', 'wp-bonjour-hi-forms' ); ?>
                        </div>
                    </div>

                    <!-- Honeypot -->
                    <p style="font-size:.8rem;font-weight:700;color:#374151;margin-bottom:6px;text-transform:uppercase;letter-spacing:.06em;">🍯 <?php esc_html_e( 'Honeypot Field', 'wp-bonjour-hi-forms' ); ?></p>
                    <div class="mif-row single" style="margin-bottom:14px;">
                        <label class="mif-toggle">
                            <input type="checkbox" name="honeypot_ativo" value="1" <?php checked(mif_get('honeypot_ativo'),'1'); ?>>
                            <span><?php esc_html_e( 'Enable hidden honeypot field (invisible to humans, filled by bots and blocked)', 'wp-bonjour-hi-forms' ); ?></span>
                        </label>
                    </div>

                    <!-- Rate Limit -->
                    <p style="font-size:.8rem;font-weight:700;color:#374151;margin-bottom:6px;text-transform:uppercase;letter-spacing:.06em;">⏱️ <?php esc_html_e( 'Submission Limit (Rate Limit)', 'wp-bonjour-hi-forms' ); ?></p>
                    <div class="mif-row single" style="margin-bottom:10px;">
                        <label class="mif-toggle">
                            <input type="checkbox" id="mif_ratelimit_ativo" name="ratelimit_ativo" value="1" <?php checked(mif_get('ratelimit_ativo'),'1'); ?>>
                            <span><?php esc_html_e( 'Limit number of submissions per IP to prevent flooding', 'wp-bonjour-hi-forms' ); ?></span>
                        </label>
                    </div>
                    <div class="mif-sub-box <?php echo mif_get('ratelimit_ativo')==='1'?'':'hidden'; ?>" id="mif-ratelimit-box">
                        <div class="mif-row">
                            <div class="mif-f">
                                <label for="ratelimit_max"><?php esc_html_e( 'Max submissions', 'wp-bonjour-hi-forms' ); ?></label>
                                <input type="number" id="ratelimit_max" name="ratelimit_max" value="<?php echo $e('ratelimit_max'); ?>" min="1" max="100">
                                <span class="mif-hint"><?php esc_html_e( 'Maximum number of submissions allowed per IP within the window below.', 'wp-bonjour-hi-forms' ); ?></span>
                            </div>
                            <div class="mif-f">
                                <label for="ratelimit_min"><?php esc_html_e( 'Time window (minutes)', 'wp-bonjour-hi-forms' ); ?></label>
                                <input type="number" id="ratelimit_min" name="ratelimit_min" value="<?php echo $e('ratelimit_min'); ?>" min="1" max="1440">
                                <span class="mif-hint"><?php esc_html_e( 'Default: 5 submissions every 10 minutes per IP.', 'wp-bonjour-hi-forms' ); ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- reCAPTCHA v3 -->
                    <p style="font-size:.8rem;font-weight:700;color:#374151;margin:14px 0 6px;text-transform:uppercase;letter-spacing:.06em;">🤖 <?php esc_html_e( 'Google reCAPTCHA v3 (Invisible)', 'wp-bonjour-hi-forms' ); ?></p>
                    <div class="mif-row single" style="margin-bottom:10px;">
                        <label class="mif-toggle">
                            <input type="checkbox" id="mif_recaptcha_ativo" name="recaptcha_ativo" value="1" <?php checked(mif_get('recaptcha_ativo'),'1'); ?>>
                            <span><?php esc_html_e( 'Enable reCAPTCHA v3 — automatic validation with no visitor interaction', 'wp-bonjour-hi-forms' ); ?></span>
                        </label>
                    </div>
                    <div class="mif-sub-box <?php echo mif_get('recaptcha_ativo')==='1'?'':'hidden'; ?>" id="mif-recaptcha-box">
                        <div class="mif-row">
                            <div class="mif-f">
                                <label for="recaptcha_site"><?php esc_html_e( 'Site Key', 'wp-bonjour-hi-forms' ); ?></label>
                                <input type="text" id="recaptcha_site" name="recaptcha_site" value="<?php echo $e('recaptcha_site'); ?>" placeholder="6LeXXXXX...">
                            </div>
                            <div class="mif-f">
                                <label for="recaptcha_secret"><?php esc_html_e( 'Secret Key', 'wp-bonjour-hi-forms' ); ?></label>
                                <input type="password" id="recaptcha_secret" name="recaptcha_secret" placeholder="<?php echo esc_attr__( 'Leave blank to keep current', 'wp-bonjour-hi-forms' ); ?>" autocomplete="new-password">
                                <span class="mif-hint"><?php esc_html_e( 'Stored securely. Leave blank to keep unchanged.', 'wp-bonjour-hi-forms' ); ?></span>
                            </div>
                        </div>
                        <div class="mif-f" style="margin-top:12px;">
                            <label for="recaptcha_score"><?php esc_html_e( 'Minimum accepted score (0.0 = allow all · 1.0 = strict human)', 'wp-bonjour-hi-forms' ); ?></label>
                            <input type="number" id="recaptcha_score" name="recaptcha_score" value="<?php echo $e('recaptcha_score'); ?>" min="0" max="1" step="0.1">
                            <span class="mif-hint"><?php echo wp_kses( __( 'Recommended: <strong>0.5</strong>. Higher values block more (may affect legitimate users).', 'wp-bonjour-hi-forms' ), ['strong'=>[]] ); ?></span>
                        </div>
                        <div class="mif-tip">
                            💡 <?php echo wp_kses( __( 'Create your free keys at <a href="https://www.google.com/recaptcha/admin/create" target="_blank">google.com/recaptcha</a>.<br>Select <strong>reCAPTCHA v3</strong>, enter your domain, and copy both generated keys.', 'wp-bonjour-hi-forms' ), ['a'=>['href'=>[],'target'=>[]],'br'=>[],'strong'=>[]] ); ?>
                        </div>
                    </div>

                    <!-- Blocked keywords -->
                    <p style="font-size:.8rem;font-weight:700;color:#374151;margin:14px 0 6px;text-transform:uppercase;letter-spacing:.06em;">🚫 <?php esc_html_e( 'Blocked Keywords & Domains', 'wp-bonjour-hi-forms' ); ?></p>
                    <div class="mif-f">
                        <label for="block_keywords"><?php esc_html_e( 'Blocklist (one per line)', 'wp-bonjour-hi-forms' ); ?></label>
                        <textarea id="block_keywords" name="block_keywords" placeholder="casino&#10;viagra&#10;spamsite.com&#10;@temporarymail.net"><?php echo esc_textarea(mif_get('block_keywords')); ?></textarea>
                        <span class="mif-hint"><?php esc_html_e( 'If any form field contains one of these words or domains, the submission is silently rejected.', 'wp-bonjour-hi-forms' ); ?></span>
                    </div>

                    <div class="mif-info" style="margin-top:14px;">
                        ℹ️ <strong><?php esc_html_e( 'How layered protection works:', 'wp-bonjour-hi-forms' ); ?></strong><br>
                        1. <strong>WordPress Nonce</strong> — <?php esc_html_e( 'verifies the form was generated by your site.', 'wp-bonjour-hi-forms' ); ?><br>
                        2. <strong>Honeypot</strong> — <?php esc_html_e( 'hidden field: humans leave it blank, bots fill it and get blocked.', 'wp-bonjour-hi-forms' ); ?><br>
                        3. <strong>Rate Limit</strong> — <?php esc_html_e( 'blocks IPs trying to send too many messages in a short period.', 'wp-bonjour-hi-forms' ); ?><br>
                        4. <strong>reCAPTCHA v3</strong> — <?php esc_html_e( 'analyzes user behavior in the background and assigns a score.', 'wp-bonjour-hi-forms' ); ?><br>
                        5. <strong><?php esc_html_e( 'Blocked keywords', 'wp-bonjour-hi-forms' ); ?></strong> — <?php esc_html_e( 'rejects messages containing known spam terms or domains.', 'wp-bonjour-hi-forms' ); ?><br>
                        6. <strong><?php esc_html_e( 'Server-side validation', 'wp-bonjour-hi-forms' ); ?></strong> — <?php esc_html_e( 'all fields are validated and sanitized on the server.', 'wp-bonjour-hi-forms' ); ?>
                    </div>
                </div>
            </div>

            <!-- EMAIL -->
            <div class="mif-card">
                <div class="mif-card-head"><h2>✉️ <?php esc_html_e( 'Email Settings', 'wp-bonjour-hi-forms' ); ?></h2></div>
                <div class="mif-card-body">
                    <div class="mif-row">
                        <div class="mif-f">
                            <label for="email_destino"><?php esc_html_e( 'Recipient Email', 'wp-bonjour-hi-forms' ); ?></label>
                            <input type="email" id="email_destino" name="email_destino" value="<?php echo $e('email_destino'); ?>" required>
                            <span class="mif-hint"><?php esc_html_e( 'Where form messages will be sent.', 'wp-bonjour-hi-forms' ); ?></span>
                        </div>
                        <div class="mif-f">
                            <label for="email_remetente"><?php esc_html_e( 'Sender Email (From)', 'wp-bonjour-hi-forms' ); ?></label>
                            <input type="email" id="email_remetente" name="email_remetente" value="<?php echo $e('email_remetente'); ?>">
                        </div>
                    </div>
                    <div class="mif-row">
                        <div class="mif-f">
                            <label for="nome_remetente"><?php esc_html_e( 'Sender Name', 'wp-bonjour-hi-forms' ); ?></label>
                            <input type="text" id="nome_remetente" name="nome_remetente" value="<?php echo $e('nome_remetente'); ?>">
                        </div>
                        <div class="mif-f">
                            <label for="assunto_prefixo"><?php esc_html_e( 'Subject Prefix', 'wp-bonjour-hi-forms' ); ?></label>
                            <input type="text" id="assunto_prefixo" name="assunto_prefixo" value="<?php echo $e('assunto_prefixo'); ?>">
                            <span class="mif-hint"><?php esc_html_e( 'Ex:', 'wp-bonjour-hi-forms' ); ?> <code>[Contact Form]</code> → "[Contact Form] Enrollment – John"</span>
                        </div>
                    </div>
                    <div class="mif-row single">
                        <label class="mif-toggle">
                            <input type="checkbox" name="notif_remetente" value="1" <?php checked(mif_get('notif_remetente'),'1'); ?>>
                            <span><?php esc_html_e( 'Send automatic confirmation email to visitor after submission', 'wp-bonjour-hi-forms' ); ?></span>
                        </label>
                    </div>
                </div>
            </div>

            <!-- SMTP -->
            <div class="mif-card">
                <div class="mif-card-head">
                    <h2>🔧 <?php esc_html_e( 'SMTP Settings', 'wp-bonjour-hi-forms' ); ?></h2>
                    <span class="mif-badge"><?php esc_html_e( 'Optional', 'wp-bonjour-hi-forms' ); ?></span>
                </div>
                <div class="mif-card-body">
                    <p style="font-size:.82rem;color:#64748b;margin-bottom:14px;">
                        <?php echo wp_kses( __( 'By default WordPress uses the server <code>mail()</code> function, which often lands in spam. Enable SMTP for reliable delivery.', 'wp-bonjour-hi-forms' ), ['code'=>[]] ); ?>
                    </p>
                    <label class="mif-toggle">
                        <input type="checkbox" id="mif_smtp_ativo" name="smtp_ativo" value="1" <?php checked(mif_get('smtp_ativo'),'1'); ?>>
                        <span><?php esc_html_e( 'Enable SMTP delivery', 'wp-bonjour-hi-forms' ); ?></span>
                    </label>
                    <div class="mif-sub-box <?php echo mif_get('smtp_ativo')==='1'?'':'hidden'; ?>" id="mif-smtp-box">
                        <div class="mif-row">
                            <div class="mif-f">
                                <label for="smtp_host"><?php esc_html_e( 'SMTP Server (Host)', 'wp-bonjour-hi-forms' ); ?></label>
                                <input type="text" id="smtp_host" name="smtp_host" value="<?php echo $e('smtp_host'); ?>" placeholder="smtp.gmail.com">
                            </div>
                            <div class="mif-f">
                                <label for="smtp_port"><?php esc_html_e( 'Port', 'wp-bonjour-hi-forms' ); ?></label>
                                <input type="number" id="smtp_port" name="smtp_port" value="<?php echo $e('smtp_port'); ?>" placeholder="587">
                                <span class="mif-hint"><?php esc_html_e( 'TLS → 587 | SSL → 465 | No encryption → 25', 'wp-bonjour-hi-forms' ); ?></span>
                            </div>
                        </div>
                        <div class="mif-row">
                            <div class="mif-f">
                                <label for="smtp_secure"><?php esc_html_e( 'Encryption', 'wp-bonjour-hi-forms' ); ?></label>
                                <select id="smtp_secure" name="smtp_secure">
                                    <option value="tls" <?php selected(mif_get('smtp_secure'),'tls'); ?>><?php esc_html_e( 'TLS (recommended)', 'wp-bonjour-hi-forms' ); ?></option>
                                    <option value="ssl" <?php selected(mif_get('smtp_secure'),'ssl'); ?>>SSL</option>
                                    <option value=""    <?php selected(mif_get('smtp_secure'),'');    ?>><?php esc_html_e( 'None', 'wp-bonjour-hi-forms' ); ?></option>
                                </select>
                            </div>
                            <div class="mif-f">
                                <label><?php esc_html_e( 'Authentication', 'wp-bonjour-hi-forms' ); ?></label>
                                <label class="mif-toggle" style="margin-top:3px;">
                                    <input type="checkbox" name="smtp_auth" value="1" <?php checked(mif_get('smtp_auth'),'1'); ?>>
                                    <span><?php esc_html_e( 'Require username and password', 'wp-bonjour-hi-forms' ); ?></span>
                                </label>
                            </div>
                        </div>
                        <div class="mif-row">
                            <div class="mif-f">
                                <label for="smtp_user"><?php esc_html_e( 'SMTP Username', 'wp-bonjour-hi-forms' ); ?></label>
                                <input type="text" id="smtp_user" name="smtp_user" value="<?php echo $e('smtp_user'); ?>" placeholder="<?php echo esc_attr__( 'your@email.com', 'wp-bonjour-hi-forms' ); ?>" autocomplete="off">
                            </div>
                            <div class="mif-f">
                                <label for="smtp_pass"><?php esc_html_e( 'SMTP Password', 'wp-bonjour-hi-forms' ); ?></label>
                                <input type="password" id="smtp_pass" name="smtp_pass" placeholder="<?php echo esc_attr__( 'Leave blank to keep current', 'wp-bonjour-hi-forms' ); ?>" autocomplete="new-password">
                            </div>
                        </div>
                        <div class="mif-tip">
                            💡 <strong>Gmail:</strong> <?php echo wp_kses( __( 'Use an <a href="https://myaccount.google.com/apppasswords" target="_blank">App Password</a>. Host: <code>smtp.gmail.com</code> · Port: <code>587</code> · TLS.', 'wp-bonjour-hi-forms' ), ['a'=>['href'=>[],'target'=>[]],'code'=>[]] ); ?><br>
                            💡 <strong>Outlook:</strong> Host: <code>smtp.office365.com</code> · <?php esc_html_e( 'Port:', 'wp-bonjour-hi-forms' ); ?> <code>587</code> · TLS.<br>
                            💡 <strong>SendGrid:</strong> Host: <code>smtp.sendgrid.net</code> · <?php esc_html_e( 'Port:', 'wp-bonjour-hi-forms' ); ?> <code>587</code> · <?php esc_html_e( 'Username:', 'wp-bonjour-hi-forms' ); ?> <code>apikey</code> · <?php esc_html_e( 'Password: API Key.', 'wp-bonjour-hi-forms' ); ?><br>
                            💡 <strong>Hostinger:</strong> Host: <code>smtp.hostinger.com</code> · <?php esc_html_e( 'Port:', 'wp-bonjour-hi-forms' ); ?> <code>465</code> · SSL.
                        </div>
                    </div>
                </div>
            </div>

            <!-- TEXTS -->
            <div class="mif-card">
                <div class="mif-card-head"><h2>✏️ <?php esc_html_e( 'Form Texts', 'wp-bonjour-hi-forms' ); ?></h2></div>
                <div class="mif-card-body">
                    <div class="mif-row">
                        <div class="mif-f">
                            <label for="msg_sucesso"><?php esc_html_e( 'Success Message', 'wp-bonjour-hi-forms' ); ?></label>
                            <input type="text" id="msg_sucesso" name="msg_sucesso" value="<?php echo $e('msg_sucesso'); ?>">
                        </div>
                        <div class="mif-f">
                            <label for="msg_erro"><?php esc_html_e( 'Error Message', 'wp-bonjour-hi-forms' ); ?></label>
                            <input type="text" id="msg_erro" name="msg_erro" value="<?php echo $e('msg_erro'); ?>">
                        </div>
                    </div>
                </div>
            </div>

            <!-- COLORS -->
            <div class="mif-card">
                <div class="mif-card-head"><h2>🎨 <?php esc_html_e( 'Form Colors', 'wp-bonjour-hi-forms' ); ?></h2></div>
                <div class="mif-card-body">
                    <p style="font-size:.82rem;color:#64748b;margin-bottom:16px;">
                        <?php esc_html_e( "The form is transparent and inherits your theme's look. Adjust only the elements below.", 'wp-bonjour-hi-forms' ); ?>
                    </p>
                    <?php
                    $cores = [
                        ['cor_acento',      __( 'Accent Color (focus)', 'wp-bonjour-hi-forms' )],
                        ['cor_label',       __( 'Label Color', 'wp-bonjour-hi-forms' )],
                        ['cor_texto_campo', __( 'Field Text', 'wp-bonjour-hi-forms' )],
                        ['cor_borda_campo', __( 'Field Border', 'wp-bonjour-hi-forms' )],
                        ['cor_fundo_campo', __( 'Field Background', 'wp-bonjour-hi-forms' )],
                        ['cor_btn_fundo',   __( 'Button Background', 'wp-bonjour-hi-forms' )],
                        ['cor_btn_texto',   __( 'Button Text', 'wp-bonjour-hi-forms' )],
                        ['cor_rodape_texto',__( 'Footer Color', 'wp-bonjour-hi-forms' )],
                    ];
                    echo '<div class="mif-row" style="grid-template-columns:repeat(2,1fr)">';
                    foreach ($cores as [$key, $label]):
                        $val = esc_attr(mif_get($key));
                    ?>
                        <div class="mif-f">
                            <label><?php echo esc_html($label); ?></label>
                            <div style="display:flex;gap:8px;align-items:center;">
                                <input type="color" id="<?php echo $key; ?>" name="<?php echo $key; ?>" value="<?php echo $val; ?>"
                                    style="width:44px;height:38px;padding:2px;border-radius:6px;border:1.5px solid #e2e8f0;cursor:pointer;flex-shrink:0;">
                                <input type="text" name="<?php echo $key; ?>_hex" value="<?php echo $val; ?>"
                                    oninput="document.getElementById('<?php echo $key; ?>').value=this.value"
                                    placeholder="#000000">
                            </div>
                        </div>
                    <?php endforeach;
                    echo '</div>'; ?>
                </div>
            </div>

            <!-- LOGS & REDIRECT -->
            <div class="mif-card">
                <div class="mif-card-head"><h2>📋 <?php esc_html_e( 'Submission Logs & Redirect', 'wp-bonjour-hi-forms' ); ?></h2></div>
                <div class="mif-card-body">
                    <div class="mif-row">
                        <div class="mif-f">
                            <label><?php esc_html_e( 'Contact logging', 'wp-bonjour-hi-forms' ); ?></label>
                            <label class="mif-toggle">
                                <input type="checkbox" name="logs_ativo" value="1" <?php checked(mif_get('logs_ativo'),'1'); ?>>
                                <span><?php esc_html_e( 'Save all submissions in the WordPress database', 'wp-bonjour-hi-forms' ); ?></span>
                            </label>
                            <span class="mif-hint" style="margin-top:4px;"><?php echo sprintf( wp_kses( __( 'View records under <a href="%s">Contact Logs</a> in the sidebar menu.', 'wp-bonjour-hi-forms' ), ['a'=>['href'=>[]]] ), esc_url(admin_url('admin.php?page=mif-logs')) ); ?></span>
                        </div>
                        <div class="mif-f">
                            <label for="logs_retencao"><?php esc_html_e( 'Log retention (days)', 'wp-bonjour-hi-forms' ); ?></label>
                            <input type="number" id="logs_retencao" name="logs_retencao" value="<?php echo $e('logs_retencao'); ?>" min="1" max="3650">
                            <span class="mif-hint"><?php esc_html_e( 'Records older than this period are automatically deleted. Default: 365 days.', 'wp-bonjour-hi-forms' ); ?></span>
                        </div>
                    </div>
                    <div class="mif-row single">
                        <div class="mif-f">
                            <label for="redirect_url"><?php esc_html_e( 'Post-submission redirect URL', 'wp-bonjour-hi-forms' ); ?></label>
                            <input type="text" id="redirect_url" name="redirect_url" value="<?php echo $e('redirect_url'); ?>" placeholder="https://yoursite.com/thank-you">
                            <span class="mif-hint"><?php esc_html_e( 'After a successful submission, the visitor is redirected to this URL. Useful for tracking conversions in Google Analytics or Meta Pixel. Leave blank to show the default message within the form.', 'wp-bonjour-hi-forms' ); ?></span>
                        </div>
                    </div>
                </div>
            </div>





            <!-- EMAIL DIGEST -->
            <div class="mif-card">
                <div class="mif-card-head">
                    <h2>📊 <?php esc_html_e( 'Weekly Email Digest', 'wp-bonjour-hi-forms' ); ?></h2>
                    <span class="mif-badge"><?php esc_html_e( 'Automatic', 'wp-bonjour-hi-forms' ); ?></span>
                </div>
                <div class="mif-card-body">
                    <p style="font-size:.82rem;color:#64748b;margin-bottom:14px;">
                        <?php echo wp_kses( __( 'Receive an automatic report every <strong>Monday morning</strong> summarizing form activity — total contacts, per form, top subjects, and comparison with the previous period.', 'wp-bonjour-hi-forms' ), ['strong'=>[]] ); ?>
                    </p>
                    <div class="mif-row single">
                        <label class="mif-toggle">
                            <input type="checkbox" id="mif_digest_ativo" name="digest_ativo" value="1" <?php checked(mif_get('digest_ativo'),'1'); ?>>
                            <span><?php esc_html_e( 'Enable automatic weekly digest', 'wp-bonjour-hi-forms' ); ?></span>
                        </label>
                    </div>

                    <div id="mif-digest-fields" class="<?php echo mif_get('digest_ativo')==='1' ? '' : 'hidden'; ?>" style="margin-top:14px;">
                        <div class="mif-row">
                            <div class="mif-f">
                                <label for="digest_periodo"><?php esc_html_e( 'Report period', 'wp-bonjour-hi-forms' ); ?></label>
                                <select id="digest_periodo" name="digest_periodo">
                                    <option value="7"  <?php selected(mif_get('digest_periodo'),'7');  ?>><?php esc_html_e( 'Last 7 days', 'wp-bonjour-hi-forms' ); ?></option>
                                    <option value="15" <?php selected(mif_get('digest_periodo'),'15'); ?>><?php esc_html_e( 'Last 15 days', 'wp-bonjour-hi-forms' ); ?></option>
                                    <option value="30" <?php selected(mif_get('digest_periodo'),'30'); ?>><?php esc_html_e( 'Last 30 days', 'wp-bonjour-hi-forms' ); ?></option>
                                </select>
                                <span class="mif-hint"><?php esc_html_e( 'Data range covered by each email sent.', 'wp-bonjour-hi-forms' ); ?></span>
                            </div>
                            <div class="mif-f">
                                <label for="digest_hora"><?php esc_html_e( 'Send time (Monday)', 'wp-bonjour-hi-forms' ); ?></label>
                                <select id="digest_hora" name="digest_hora">
                                    <?php for($h=6;$h<=12;$h++): ?>
                                    <option value="<?php echo $h; ?>" <?php selected((int)mif_get('digest_hora'),$h); ?>><?php echo sprintf('%02d:00', $h); ?></option>
                                    <?php endfor; ?>
                                </select>
                                <span class="mif-hint"><?php esc_html_e( 'Time in your WordPress timezone.', 'wp-bonjour-hi-forms' ); ?></span>
                            </div>
                        </div>
                        <div class="mif-row single">
                            <div class="mif-f">
                                <label for="digest_destinat"><?php esc_html_e( 'Recipients', 'wp-bonjour-hi-forms' ); ?></label>
                                <input type="text" id="digest_destinat" name="digest_destinat"
                                       value="<?php echo $e('digest_destinat'); ?>"
                                       placeholder="email1@site.com, email2@site.com">
                                <span class="mif-hint"><?php esc_html_e( 'Separate multiple emails with commas. If blank, uses the recipient email configured above.', 'wp-bonjour-hi-forms' ); ?></span>
                            </div>
                        </div>

                        <?php
                        // Show last sent info
                        $last = get_option('mif_digest_last_sent');
                        if ( $last ) {
                            $ts   = date_i18n( get_option('date_format').' '.get_option('time_format'), strtotime($last['timestamp']) );
                            $stat = $last['status'] === 'sent' ? '✅' : '❌';
                            echo '<div class="mif-hint" style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:10px 14px;margin-top:4px;">';
                            echo sprintf( wp_kses( __( 'Last sent: <strong>%1$s</strong> — %2$s %3$d recipient(s) · %4$d contacts · %5$d-day period', 'wp-bonjour-hi-forms' ), ['strong'=>[]] ), esc_html($ts), $stat, (int)$last['recipients'], (int)$last['total'], (int)$last['period'] ) . '</div>';
                        }
                        ?>

                        <!-- Next scheduled -->
                        <?php
                        $next_ts = wp_next_scheduled('mif_send_digest');
                        if ( $next_ts ) {
                            $next_dt = date_i18n( get_option('date_format').' '.get_option('time_format'), $next_ts );
                            echo '<div class="mif-hint" style="margin-top:6px;">⏰ ' . sprintf( wp_kses( __( 'Next scheduled send: <strong>%s</strong>', 'wp-bonjour-hi-forms' ), ['strong'=>[]] ), esc_html($next_dt) ) . '</div>';
                        }
                        ?>

                        <div style="margin-top:12px;">
                            <a href="<?php echo wp_nonce_url(admin_url('options-general.php?page=wp-bonjour-hi-forms&mif_test_digest=1'),'mif_test_digest'); ?>"
                               class="mif-btn-test">📊 <?php esc_html_e( 'Send summary now (test)', 'wp-bonjour-hi-forms' ); ?></a>
                            <span class="mif-hint" style="margin-left:8px;"><?php esc_html_e( 'Sends immediately with data from the configured period.', 'wp-bonjour-hi-forms' ); ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- NEWSLETTER INTEGRATIONS -->
            <div class="mif-card">
                <div class="mif-card-head">
                    <h2>📧 <?php esc_html_e( 'Newsletter — Mailchimp & ActiveCampaign', 'wp-bonjour-hi-forms' ); ?></h2>
                    <span class="mif-badge"><?php esc_html_e( 'Optional', 'wp-bonjour-hi-forms' ); ?></span>
                </div>
                <div class="mif-card-body">
                    <p style="font-size:.82rem;color:#64748b;margin-bottom:14px;">
                        <?php echo sprintf( wp_kses( __( 'When a <strong>Newsletter</strong> form is submitted, the lead is automatically saved under <a href="%s">Leads &amp; Newsletter</a> and synced to the tools below (if configured).', 'wp-bonjour-hi-forms' ), ['strong'=>[],'a'=>['href'=>[]]] ), esc_url(admin_url('admin.php?page=mif-leads')) ); ?>
                    </p>

                    <!-- Mailchimp -->
                    <div style="margin-bottom:16px;">
                        <label class="mif-toggle" style="margin-bottom:12px;">
                            <input type="checkbox" id="mif_mc_ativo" name="mc_ativo" value="1" <?php checked(mif_get('mc_ativo'),'1'); ?>>
                            <span><?php esc_html_e( 'Enable Mailchimp sync', 'wp-bonjour-hi-forms' ); ?></span>
                        </label>
                        <div id="mif-mc-fields" class="<?php echo mif_get('mc_ativo')==='1' ? '' : 'hidden'; ?>">
                            <div class="mif-row">
                                <div class="mif-f">
                                    <label for="mc_api_key"><?php esc_html_e( 'Mailchimp API Key', 'wp-bonjour-hi-forms' ); ?></label>
                                    <input type="password" id="mc_api_key" name="mc_api_key" value="<?php echo $e('mc_api_key'); ?>" placeholder="••••••••">
                                    <span class="mif-hint">Mailchimp → Account → Extras → API Keys.</span>
                                </div>
                                <div class="mif-f">
                                    <label for="mc_list_id"><?php esc_html_e( 'Audience (List) ID', 'wp-bonjour-hi-forms' ); ?></label>
                                    <input type="text" id="mc_list_id" name="mc_list_id" value="<?php echo $e('mc_list_id'); ?>" placeholder="abc123def">
                                    <span class="mif-hint">Audience → Settings → Audience name and defaults → Audience ID.</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ActiveCampaign -->
                    <div>
                        <label class="mif-toggle" style="margin-bottom:12px;">
                            <input type="checkbox" id="mif_ac_ativo" name="ac_ativo" value="1" <?php checked(mif_get('ac_ativo'),'1'); ?>>
                            <span><?php esc_html_e( 'Enable ActiveCampaign sync', 'wp-bonjour-hi-forms' ); ?></span>
                        </label>
                        <div id="mif-ac-fields" class="<?php echo mif_get('ac_ativo')==='1' ? '' : 'hidden'; ?>">
                            <div class="mif-row">
                                <div class="mif-f">
                                    <label for="ac_api_url"><?php esc_html_e( 'Account API URL', 'wp-bonjour-hi-forms' ); ?></label>
                                    <input type="url" id="ac_api_url" name="ac_api_url" value="<?php echo $e('ac_api_url'); ?>" placeholder="https://youraccount.api-us1.com">
                                    <span class="mif-hint">Settings → Developer → API Access → URL.</span>
                                </div>
                                <div class="mif-f">
                                    <label for="ac_api_key">API Key</label>
                                    <input type="password" id="ac_api_key" name="ac_api_key" value="<?php echo $e('ac_api_key'); ?>" placeholder="••••••••">
                                    <span class="mif-hint">Settings → Developer → API Access → Key.</span>
                                </div>
                            </div>
                            <div class="mif-row single">
                                <div class="mif-f">
                                    <label for="ac_list_id"><?php esc_html_e( 'List ID (optional)', 'wp-bonjour-hi-forms' ); ?></label>
                                    <input type="text" id="ac_list_id" name="ac_list_id" value="<?php echo $e('ac_list_id'); ?>" placeholder="1">
                                    <span class="mif-hint"><?php esc_html_e( 'If set, the contact is automatically added to this list.', 'wp-bonjour-hi-forms' ); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TELEGRAM -->
            <div class="mif-card">
                <div class="mif-card-head">
                    <h2>✈️ <?php esc_html_e( 'Telegram — Free Notifications', 'wp-bonjour-hi-forms' ); ?></h2>
                    <span class="mif-badge"><?php esc_html_e( 'Free', 'wp-bonjour-hi-forms' ); ?></span>
                </div>
                <div class="mif-card-body">
                    <p style="font-size:.82rem;color:#64748b;margin-bottom:14px;">
                        <?php echo wp_kses( __( 'Receive instant Telegram notifications when a new contact arrives. <strong>100% free</strong>, no paid API or custom server required.', 'wp-bonjour-hi-forms' ), ['strong'=>[]] ); ?>
                        <a href="https://core.telegram.org/bots#botfather" target="_blank"><?php esc_html_e( 'How to create a bot →', 'wp-bonjour-hi-forms' ); ?></a>
                    </p>

                    <div style="background:#f0f9ff;border:1px solid #bae6fd;border-radius:10px;padding:14px 16px;margin-bottom:14px;font-size:.81rem;color:#0369a1;line-height:1.7;">
                        <strong><?php esc_html_e( 'Setup in 3 steps:', 'wp-bonjour-hi-forms' ); ?></strong><br>
                        1. <?php echo wp_kses( __( 'On Telegram, search for <code>@BotFather</code> and send <code>/newbot</code> — you will receive your <strong>Bot Token</strong>.', 'wp-bonjour-hi-forms' ), ['code'=>[],'strong'=>[]] ); ?><br>
                        2. <?php esc_html_e( 'Start a chat with your bot (click Start) or add it to a group.', 'wp-bonjour-hi-forms' ); ?><br>
                        3. <?php echo wp_kses( __( 'To get your <strong>Chat ID</strong>, search for <code>@userinfobot</code> on Telegram and send <code>/start</code> — it replies with your ID.', 'wp-bonjour-hi-forms' ), ['code'=>[],'strong'=>[]] ); ?>
                    </div>

                    <div class="mif-row single">
                        <label class="mif-toggle">
                            <input type="checkbox" id="mif_tg_ativo" name="tg_ativo" value="1" <?php checked(mif_get('tg_ativo'),'1'); ?>>
                            <span><?php esc_html_e( 'Enable Telegram notifications', 'wp-bonjour-hi-forms' ); ?></span>
                        </label>
                    </div>

                    <div id="mif-tg-fields" class="<?php echo mif_get('tg_ativo')==='1' ? '' : 'hidden'; ?>" style="margin-top:14px;">
                        <div class="mif-row">
                            <div class="mif-f">
                                <label for="tg_bot_token">Bot Token</label>
                                <input type="password" id="tg_bot_token" name="tg_bot_token"
                                       value="<?php echo $e('tg_bot_token'); ?>"
                                       placeholder="1234567890:AAF...">
                                <span class="mif-hint"><?php echo wp_kses( __( 'Generated by <code>@BotFather</code>. Format: <code>123456789:AAF-xxxx</code>', 'wp-bonjour-hi-forms' ), ['code'=>[]] ); ?></span>
                            </div>
                            <div class="mif-f">
                                <label for="tg_chat_id">Chat ID</label>
                                <input type="text" id="tg_chat_id" name="tg_chat_id"
                                       value="<?php echo $e('tg_chat_id'); ?>"
                                       placeholder="-100123456789">
                                <span class="mif-hint"><?php echo wp_kses( __( 'User or group ID that will receive notifications. Use <code>@userinfobot</code> to find it.', 'wp-bonjour-hi-forms' ), ['code'=>[]] ); ?></span>
                            </div>
                        </div>
                        <div class="mif-row single">
                            <label class="mif-toggle">
                                <input type="checkbox" name="tg_notif_admin" value="1" <?php checked(mif_get('tg_notif_admin'),'1'); ?>>
                                <span><?php esc_html_e( 'Notify administrator on every new contact', 'wp-bonjour-hi-forms' ); ?></span>
                            </label>
                        </div>
                        <div class="mif-tip" style="margin-top:10px;">
                            💡 <?php echo wp_kses( __( '<strong>Team group:</strong> add the bot to a group and use the group ID as Chat ID to notify the whole team at once.', 'wp-bonjour-hi-forms' ), ['strong'=>[]] ); ?><br>
                            💡 <?php echo wp_kses( __( '<strong>Negative Chat ID</strong> (e.g. <code>-100123456789</code>) indicates a group or channel — this is normal.', 'wp-bonjour-hi-forms' ), ['strong'=>[],'code'=>[]] ); ?><br>
                            💡 <?php echo wp_kses( __( '<strong>No cost:</strong> the Telegram Bot API is free with no message limits.', 'wp-bonjour-hi-forms' ), ['strong'=>[]] ); ?>
                        </div>
                        <div style="margin-top:12px;">
                            <a href="<?php echo wp_nonce_url(admin_url('options-general.php?page=wp-bonjour-hi-forms&mif_test_tg=1'),'mif_test_tg'); ?>"
                               class="mif-btn-test">✈️ <?php esc_html_e( 'Send test message on Telegram', 'wp-bonjour-hi-forms' ); ?></a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- WHATSAPP -->
            <div class="mif-card">
                <div class="mif-card-head">
                    <h2>💬 WhatsApp</h2>
                    <span class="mif-badge"><?php esc_html_e( 'Optional', 'wp-bonjour-hi-forms' ); ?></span>
                </div>
                <div class="mif-card-body">
                    <p style="font-size:.82rem;color:#64748b;margin-bottom:14px;">
                        <?php echo wp_kses( __( 'Receive instant WhatsApp notifications when a form is submitted. Supports <strong>wa.me</strong> (direct link, free), <strong>Z-API</strong>, and <strong>Evolution API</strong>.', 'wp-bonjour-hi-forms' ), ['strong'=>[]] ); ?>
                    </p>
                    <div class="mif-row single">
                        <label class="mif-toggle">
                            <input type="checkbox" id="mif_wa_ativo" name="wa_ativo" value="1" <?php checked(mif_get('wa_ativo'),'1'); ?>>
                            <span><?php esc_html_e( 'Enable WhatsApp integration', 'wp-bonjour-hi-forms' ); ?></span>
                        </label>
                    </div>

                    <div id="mif-wa-fields" class="<?php echo mif_get('wa_ativo')==='1' ? '' : 'hidden'; ?>" style="margin-top:14px;">
                        <div class="mif-row">
                            <div class="mif-f">
                                <label for="wa_metodo"><?php esc_html_e( 'Delivery method', 'wp-bonjour-hi-forms' ); ?></label>
                                <select id="wa_metodo" name="wa_metodo" onchange="mifToggleWaMethod(this.value)">
                                    <option value="evolution" <?php selected(mif_get('wa_metodo'),'evolution'); ?>><?php esc_html_e( 'Evolution API (self-hosted, free)', 'wp-bonjour-hi-forms' ); ?></option>
                                    <option value="zapi"      <?php selected(mif_get('wa_metodo'),'zapi'); ?>>Z-API</option>
                                    <option value="wame"      <?php selected(mif_get('wa_metodo'),'wame'); ?>><?php esc_html_e( 'wa.me — Direct link (manual send)', 'wp-bonjour-hi-forms' ); ?></option>
                                </select>
                            </div>
                            <div class="mif-f">
                                <label for="wa_numero_admin"><?php esc_html_e( 'WhatsApp number (admin)', 'wp-bonjour-hi-forms' ); ?></label>
                                <input type="text" id="wa_numero_admin" name="wa_numero_admin" value="<?php echo $e('wa_numero_admin'); ?>" placeholder="5551999990000">
                                <span class="mif-hint"><?php echo wp_kses( __( 'Country code + area code + number, digits only. E.g. <code>5551999990000</code>', 'wp-bonjour-hi-forms' ), ['code'=>[]] ); ?></span>
                            </div>
                        </div>
                        <div class="mif-row">
                            <label class="mif-toggle">
                                <input type="checkbox" name="wa_notif_admin" value="1" <?php checked(mif_get('wa_notif_admin'),'1'); ?>>
                                <span><?php esc_html_e( 'Notify administrator on every new contact', 'wp-bonjour-hi-forms' ); ?></span>
                            </label>
                            <label class="mif-toggle">
                                <input type="checkbox" name="wa_notif_visitor" value="1" <?php checked(mif_get('wa_notif_visitor'),'1'); ?>>
                                <span><?php esc_html_e( 'Send confirmation message to visitor (requires Phone field)', 'wp-bonjour-hi-forms' ); ?></span>
                            </label>
                        </div>

                        <!-- wa.me info -->
                        <div id="mif-wa-wame" class="mif-smtp-box <?php echo (mif_get('wa_metodo')==='wame'||mif_get('wa_metodo')==='') ? '' : 'hidden'; ?>" style="margin-top:12px;">
                            <p style="font-size:.81rem;color:#374151;margin:0;">
                                💡 <?php echo wp_kses( __( '<strong>How wa.me works:</strong> when a contact arrives, the plugin generates a <code>https://wa.me/{number}?text=...</code> link with formatted details. The link appears in <strong>Logs</strong> next to each entry — one click opens WhatsApp Web or the app ready to send. No paid API required.', 'wp-bonjour-hi-forms' ), ['strong'=>[],'code'=>[]] ); ?>
                            </p>
                        </div>

                        <!-- Z-API fields -->
                        <div id="mif-wa-zapi" class="mif-smtp-box <?php echo mif_get('wa_metodo')==='zapi' ? '' : 'hidden'; ?>" style="margin-top:12px;">
                            <div class="mif-row">
                                <div class="mif-f">
                                    <label for="wa_zapi_instance">Instance ID</label>
                                    <input type="text" id="wa_zapi_instance" name="wa_zapi_instance" value="<?php echo $e('wa_zapi_instance'); ?>" placeholder="3DBC...">
                                    <span class="mif-hint">Z-API Dashboard → Instance → Instance ID</span>
                                </div>
                                <div class="mif-f">
                                    <label for="wa_zapi_token">Token</label>
                                    <input type="password" id="wa_zapi_token" name="wa_zapi_token" value="<?php echo $e('wa_zapi_token'); ?>" placeholder="••••••••">
                                    <span class="mif-hint">Z-API Dashboard → Instance → Token</span>
                                </div>
                            </div>
                            <div class="mif-row single">
                                <div class="mif-f">
                                    <label for="wa_zapi_client">Client Token (Security Token)</label>
                                    <input type="text" id="wa_zapi_client" name="wa_zapi_client" value="<?php echo $e('wa_zapi_client'); ?>" placeholder="F5...">
                                    <span class="mif-hint">Z-API Dashboard → Security Token</span>
                                </div>
                            </div>
                            <div class="mif-tip" style="margin-top:8px;">
                                💡 <?php echo wp_kses( __( 'Create your account at <a href="https://app.z-api.io" target="_blank">app.z-api.io</a>. Connect WhatsApp by scanning the QR Code. Endpoint: <code>https://api.z-api.io/instances/{id}/token/{token}/send-text</code>', 'wp-bonjour-hi-forms' ), ['a'=>['href'=>[],'target'=>[]],'code'=>[]] ); ?>
                            </div>
                        </div>

                        <!-- Evolution API fields -->
                        <div id="mif-wa-evo" class="mif-smtp-box <?php echo (mif_get('wa_metodo')==='evolution'||mif_get('wa_metodo')==='') ? '' : 'hidden'; ?>" style="margin-top:12px;">
                            <div class="mif-row">
                                <div class="mif-f">
                                    <label for="wa_evo_url"><?php esc_html_e( 'Instance URL', 'wp-bonjour-hi-forms' ); ?></label>
                                    <input type="url" id="wa_evo_url" name="wa_evo_url" value="<?php echo $e('wa_evo_url'); ?>" placeholder="https://evo.yourserver.com">
                                </div>
                                <div class="mif-f">
                                    <label for="wa_evo_key"><?php esc_html_e( 'Global API Key', 'wp-bonjour-hi-forms' ); ?></label>
                                    <input type="password" id="wa_evo_key" name="wa_evo_key" value="<?php echo $e('wa_evo_key'); ?>" placeholder="••••••••">
                                    <span class="mif-hint"><?php echo wp_kses( __( 'Set in Evolution API <code>.env</code> as <code>AUTHENTICATION_API_KEY</code>', 'wp-bonjour-hi-forms' ), ['code'=>[]] ); ?></span>
                                </div>
                            </div>
                            <div class="mif-row single">
                                <div class="mif-f">
                                    <label for="wa_evo_instance"><?php esc_html_e( 'Instance name', 'wp-bonjour-hi-forms' ); ?></label>
                                    <input type="text" id="wa_evo_instance" name="wa_evo_instance" value="<?php echo $e('wa_evo_instance'); ?>" placeholder="my-instance">
                                    <span class="mif-hint"><?php echo wp_kses( __( 'Name set when creating the instance. Endpoint: <code>{url}/message/sendText/{instance}</code>', 'wp-bonjour-hi-forms' ), ['code'=>[]] ); ?></span>
                                </div>
                            </div>
                            <div class="mif-tip" style="margin-top:8px;">
                                💡 <?php echo wp_kses( __( '<a href="https://doc.evolution-api.com" target="_blank">Evolution API</a> is open-source and self-hosted. Install with Docker: <code>docker pull atendai/evolution-api</code>.', 'wp-bonjour-hi-forms' ), ['a'=>['href'=>[],'target'=>[]],'code'=>[]] ); ?>
                            </div>
                        </div>

                        <!-- Test button -->
                        <div style="margin-top:14px;">
                            <a href="<?php echo wp_nonce_url(admin_url('options-general.php?page=wp-bonjour-hi-forms&mif_test_wa=1'),'mif_test_wa'); ?>"
                               class="mif-btn-test">💬 <?php esc_html_e( 'Send test message on WhatsApp', 'wp-bonjour-hi-forms' ); ?></a>
                        </div>
                    </div>
                </div>
            </div>



            <!-- AI CHAT -->
            <div class="mif-card">
                <div class="mif-card-head">
                    <h2>🤖 <?php esc_html_e( 'AI Chat — First-Line Support', 'wp-bonjour-hi-forms' ); ?></h2>
                    <span class="mif-badge">Beta</span>
                </div>
                <div class="mif-card-body">
                    <p style="font-size:.82rem;color:#64748b;margin-bottom:14px;">
                        <?php esc_html_e( 'Adds a floating AI chat button for initial support, answering questions and capturing leads automatically. Works independently from the WhatsApp button.', 'wp-bonjour-hi-forms' ); ?>
                    </p>

                    <div class="mif-row single">
                        <label class="mif-toggle">
                            <input type="checkbox" id="mif_ai_ativo" name="ai_chat_ativo" value="1" <?php checked(mif_get('ai_chat_ativo'),'1'); ?>>
                            <span><?php esc_html_e( 'Enable AI Chat on site', 'wp-bonjour-hi-forms' ); ?></span>
                        </label>
                    </div>

                    <div id="mif-ai-fields" class="<?php echo mif_get('ai_chat_ativo')==='1' ? '' : 'hidden'; ?>" style="margin-top:14px;">

                        <!-- Provider selection -->
                        <div class="mif-row">
                            <div class="mif-f">
                                <label for="ai_provider"><?php esc_html_e( 'AI Provider', 'wp-bonjour-hi-forms' ); ?></label>
                                <select id="ai_provider" name="ai_provider" onchange="mifToggleAiProvider(this.value)">
                                    <option value="groq"       <?php selected(mif_get('ai_provider'),'groq');       ?>><?php esc_html_e( '🟢 Groq — Llama 3.3 70B (free)', 'wp-bonjour-hi-forms' ); ?></option>
                                    <option value="cerebras"   <?php selected(mif_get('ai_provider'),'cerebras');   ?>><?php esc_html_e( '🟢 Cerebras — 1M tokens/day (free)', 'wp-bonjour-hi-forms' ); ?></option>
                                    <option value="gemini"     <?php selected(mif_get('ai_provider'),'gemini');     ?>><?php esc_html_e( '🟢 Google Gemini 2.5 Flash (free)', 'wp-bonjour-hi-forms' ); ?></option>
                                    <option value="openrouter" <?php selected(mif_get('ai_provider'),'openrouter'); ?>><?php esc_html_e( '🟡 OpenRouter — free and paid models', 'wp-bonjour-hi-forms' ); ?></option>
                                    <option value="openai"     <?php selected(mif_get('ai_provider'),'openai');     ?>><?php esc_html_e( '🔴 OpenAI — GPT-4o-mini (paid)', 'wp-bonjour-hi-forms' ); ?></option>
                                    <option value="anthropic"  <?php selected(mif_get('ai_provider'),'anthropic');  ?>><?php esc_html_e( '🔴 Anthropic — Claude Haiku (paid)', 'wp-bonjour-hi-forms' ); ?></option>
                                </select>
                            </div>
                            <div class="mif-f">
                                <label for="ai_nome_bot"><?php esc_html_e( 'Assistant name', 'wp-bonjour-hi-forms' ); ?></label>
                                <input type="text" id="ai_nome_bot" name="ai_nome_bot" value="<?php echo $e('ai_nome_bot'); ?>" placeholder="<?php echo esc_attr__( 'Virtual Assistant', 'wp-bonjour-hi-forms' ); ?>">
                            </div>
                        </div>

                        <!-- API Keys per provider -->
                        <!-- Groq -->
                        <div id="mif-ai-key-groq" class="mif-smtp-box <?php echo mif_get('ai_provider')==='groq' ? '' : 'hidden'; ?>" style="margin-top:10px;">
                            <div class="mif-f">
                                <label for="ai_groq_key"><?php esc_html_e( 'API Key — Groq', 'wp-bonjour-hi-forms' ); ?></label>
                                <input type="password" id="ai_groq_key" name="ai_groq_key" value="<?php echo $e('ai_groq_key'); ?>" placeholder="gsk_••••••••">
                                <span class="mif-hint">🟢 <?php echo wp_kses( __( 'Free. 30 RPM · 1,000 req/day · 12K TPM. Create at <a href="https://console.groq.com/keys" target="_blank">console.groq.com/keys</a>.', 'wp-bonjour-hi-forms' ), ['a'=>['href'=>[],'target'=>[]]] ); ?></span>
                            </div>
                            <div class="mif-f" style="margin-top:10px;">
                                <label for="ai_model_groq"><?php esc_html_e( 'Model', 'wp-bonjour-hi-forms' ); ?></label>
                                <select id="ai_model_groq" name="ai_model_groq">
                                    <option value="llama-3.3-70b-versatile" <?php selected(mif_get('ai_model_groq'),'llama-3.3-70b-versatile'); ?>><?php esc_html_e( 'Llama 3.3 70B Versatile (recommended)', 'wp-bonjour-hi-forms' ); ?></option>
                                    <option value="llama-4-scout-17b-16e-instruct" <?php selected(mif_get('ai_model_groq'),'llama-4-scout-17b-16e-instruct'); ?>>Llama 4 Scout 17B</option>
                                    <option value="qwen-qwq-32b" <?php selected(mif_get('ai_model_groq'),'qwen-qwq-32b'); ?>>Qwen QwQ 32B</option>
                                    <option value="gemma2-9b-it" <?php selected(mif_get('ai_model_groq'),'gemma2-9b-it'); ?>>Gemma 2 9B</option>
                                </select>
                            </div>
                        </div>
                        <!-- Cerebras -->
                        <div id="mif-ai-key-cerebras" class="mif-smtp-box <?php echo mif_get('ai_provider')==='cerebras' ? '' : 'hidden'; ?>" style="margin-top:10px;">
                            <div class="mif-f">
                                <label for="ai_cerebras_key"><?php esc_html_e( 'API Key — Cerebras', 'wp-bonjour-hi-forms' ); ?></label>
                                <input type="password" id="ai_cerebras_key" name="ai_cerebras_key" value="<?php echo $e('ai_cerebras_key'); ?>" placeholder="csk-••••••••">
                                <span class="mif-hint">🟢 <?php echo wp_kses( __( 'Free. 1M tokens/day · 30 RPM · 8K context cap on free tier. Create at <a href="https://cloud.cerebras.ai" target="_blank">cloud.cerebras.ai</a>.', 'wp-bonjour-hi-forms' ), ['a'=>['href'=>[],'target'=>[]]] ); ?></span>
                            </div>
                            <div class="mif-f" style="margin-top:10px;">
                                <label for="ai_model_cerebras"><?php esc_html_e( 'Model', 'wp-bonjour-hi-forms' ); ?></label>
                                <select id="ai_model_cerebras" name="ai_model_cerebras">
                                    <option value="llama-3.3-70b" <?php selected(mif_get('ai_model_cerebras'),'llama-3.3-70b'); ?>><?php esc_html_e( 'Llama 3.3 70B (recommended)', 'wp-bonjour-hi-forms' ); ?></option>
                                    <option value="qwen3-32b" <?php selected(mif_get('ai_model_cerebras'),'qwen3-32b'); ?>>Qwen3 32B</option>
                                </select>
                            </div>
                        </div>
                        <!-- Gemini -->
                        <div id="mif-ai-key-gemini" class="mif-smtp-box <?php echo mif_get('ai_provider')==='gemini' ? '' : 'hidden'; ?>" style="margin-top:10px;">
                            <div class="mif-f">
                                <label for="ai_gemini_key"><?php esc_html_e( 'API Key — Google Gemini', 'wp-bonjour-hi-forms' ); ?></label>
                                <input type="password" id="ai_gemini_key" name="ai_gemini_key" value="<?php echo $e('ai_gemini_key'); ?>" placeholder="AIzaSy••••••••">
                                <span class="mif-hint">🟢 <?php echo wp_kses( __( 'Free with commercial use allowed. 1,500 RPD · 1M TPM. Create at <a href="https://aistudio.google.com/app/apikey" target="_blank">aistudio.google.com/app/apikey</a>.', 'wp-bonjour-hi-forms' ), ['a'=>['href'=>[],'target'=>[]]] ); ?></span>
                            </div>
                            <div class="mif-f" style="margin-top:10px;">
                                <label for="ai_model_gemini"><?php esc_html_e( 'Model', 'wp-bonjour-hi-forms' ); ?></label>
                                <select id="ai_model_gemini" name="ai_model_gemini">
                                    <option value="gemini-2.5-flash" <?php selected(mif_get('ai_model_gemini'),'gemini-2.5-flash'); ?>><?php esc_html_e( 'Gemini 2.5 Flash (recommended)', 'wp-bonjour-hi-forms' ); ?></option>
                                    <option value="gemini-2.5-flash-lite" <?php selected(mif_get('ai_model_gemini'),'gemini-2.5-flash-lite'); ?>><?php esc_html_e( 'Gemini 2.5 Flash-Lite (faster)', 'wp-bonjour-hi-forms' ); ?></option>
                                </select>
                            </div>
                        </div>
                        <!-- OpenRouter -->
                        <div id="mif-ai-key-openrouter" class="mif-smtp-box <?php echo mif_get('ai_provider')==='openrouter' ? '' : 'hidden'; ?>" style="margin-top:10px;">
                            <div class="mif-f">
                                <label for="ai_openrouter_key"><?php esc_html_e( 'API Key — OpenRouter', 'wp-bonjour-hi-forms' ); ?></label>
                                <input type="password" id="ai_openrouter_key" name="ai_openrouter_key" value="<?php echo $e('ai_openrouter_key'); ?>" placeholder="sk-or-v1-••••••••">
                                <span class="mif-hint">🟡 <?php echo wp_kses( __( 'Free models: 20 RPM · 50 RPD without credits, 1,000 RPD with $10+ deposited. Create at <a href="https://openrouter.ai/keys" target="_blank">openrouter.ai/keys</a>.', 'wp-bonjour-hi-forms' ), ['a'=>['href'=>[],'target'=>[]]] ); ?></span>
                            </div>
                            <div class="mif-f" style="margin-top:10px;">
                                <label><?php esc_html_e( 'Available free model', 'wp-bonjour-hi-forms' ); ?></label>
                                <select id="ai_model_openrouter" name="ai_model_openrouter" style="width:100%;">
                                    <option value="<?php echo esc_attr(mif_get('ai_model_openrouter')); ?>"><?php echo esc_html(mif_get('ai_model_openrouter') ?: __( '— click Refresh models →', 'wp-bonjour-hi-forms' )); ?></option>
                                </select>
                                <button type="button" class="mif-btn-test" style="margin-top:6px;" onclick="mifLoadOpenRouterModels()">🔄 <?php esc_html_e( 'Refresh available models', 'wp-bonjour-hi-forms' ); ?></button>
                            </div>
                            <div class="mif-tip" style="margin-top:8px;">
                                ⚠️ <?php echo wp_kses( __( '<strong>Note:</strong> OpenRouter <code>:free</code> model catalog changes without prior notice. Click "Refresh available models" periodically to verify your selected model is still available.', 'wp-bonjour-hi-forms' ), ['strong'=>[],'code'=>[]] ); ?>
                            </div>
                        </div>
                        <!-- OpenAI -->
                        <div id="mif-ai-key-openai" class="mif-smtp-box <?php echo mif_get('ai_provider')==='openai' ? '' : 'hidden'; ?>" style="margin-top:10px;">
                            <div class="mif-f">
                                <label for="ai_openai_key"><?php esc_html_e( 'API Key — OpenAI', 'wp-bonjour-hi-forms' ); ?></label>
                                <input type="password" id="ai_openai_key" name="ai_openai_key" value="<?php echo $e('ai_openai_key'); ?>" placeholder="sk-••••••••">
                                <span class="mif-hint">🔴 <?php echo wp_kses( __( 'Paid. ~$0.15/million tokens. Create at <a href="https://platform.openai.com/api-keys" target="_blank">platform.openai.com/api-keys</a>.', 'wp-bonjour-hi-forms' ), ['a'=>['href'=>[],'target'=>[]]] ); ?></span>
                            </div>
                            <div class="mif-f" style="margin-top:10px;">
                                <label for="ai_model_openai"><?php esc_html_e( 'Model', 'wp-bonjour-hi-forms' ); ?></label>
                                <select id="ai_model_openai" name="ai_model_openai">
                                    <option value="gpt-4o-mini" <?php selected(mif_get('ai_model_openai'),'gpt-4o-mini'); ?>><?php esc_html_e( 'GPT-4o Mini (recommended, cheaper)', 'wp-bonjour-hi-forms' ); ?></option>
                                    <option value="gpt-4o"      <?php selected(mif_get('ai_model_openai'),'gpt-4o'); ?>><?php esc_html_e( 'GPT-4o (more capable, higher cost)', 'wp-bonjour-hi-forms' ); ?></option>
                                </select>
                            </div>
                        </div>
                        <!-- Anthropic -->
                        <div id="mif-ai-key-anthropic" class="mif-smtp-box <?php echo mif_get('ai_provider')==='anthropic' ? '' : 'hidden'; ?>" style="margin-top:10px;">
                            <div class="mif-f">
                                <label for="ai_anthropic_key"><?php esc_html_e( 'API Key — Anthropic', 'wp-bonjour-hi-forms' ); ?></label>
                                <input type="password" id="ai_anthropic_key" name="ai_anthropic_key" value="<?php echo $e('ai_anthropic_key'); ?>" placeholder="sk-ant-••••••••">
                                <span class="mif-hint">🔴 <?php echo wp_kses( __( 'Paid. Claude Haiku is Anthropic\'s most economical model. Create at <a href="https://console.anthropic.com/keys" target="_blank">console.anthropic.com/keys</a>.', 'wp-bonjour-hi-forms' ), ['a'=>['href'=>[],'target'=>[]]] ); ?></span>
                            </div>
                            <div class="mif-f" style="margin-top:10px;">
                                <label for="ai_model_anthropic"><?php esc_html_e( 'Model', 'wp-bonjour-hi-forms' ); ?></label>
                                <select id="ai_model_anthropic" name="ai_model_anthropic">
                                    <option value="claude-haiku-4-5"  <?php selected(mif_get('ai_model_anthropic'),'claude-haiku-4-5');  ?>><?php esc_html_e( 'Claude Haiku 4.5 (fast & economical)', 'wp-bonjour-hi-forms' ); ?></option>
                                    <option value="claude-sonnet-4-6" <?php selected(mif_get('ai_model_anthropic'),'claude-sonnet-4-6'); ?>><?php esc_html_e( 'Claude Sonnet 4.6 (more capable)', 'wp-bonjour-hi-forms' ); ?></option>
                                </select>
                            </div>
                        </div>

                        <!-- Advanced: temperature + max tokens -->
                        <div class="mif-row" style="margin-top:14px;">
                            <div class="mif-f">
                                <label for="ai_temperature"><?php esc_html_e( 'Temperature', 'wp-bonjour-hi-forms' ); ?> (<span id="ai_temp_val"><?php echo number_format((mif_get('ai_temperature')?:40)/100,2); ?></span>)</label>
                                <input type="range" id="ai_temperature" name="ai_temperature" min="0" max="100" step="5"
                                       value="<?php echo (int)(mif_get('ai_temperature') ?: 40); ?>"
                                       oninput="document.getElementById('ai_temp_val').textContent=(this.value/100).toFixed(2)"
                                       style="width:100%;accent-color:#0072ff;">
                                <span class="mif-hint"><?php esc_html_e( '0.00 = deterministic · 1.00 = creative. Recommended: 0.40 for support.', 'wp-bonjour-hi-forms' ); ?></span>
                            </div>
                            <div class="mif-f">
                                <label for="ai_max_tokens"><?php esc_html_e( 'Max tokens per reply', 'wp-bonjour-hi-forms' ); ?></label>
                                <input type="number" id="ai_max_tokens" name="ai_max_tokens"
                                       value="<?php echo (int)(mif_get('ai_max_tokens') ?: 600); ?>"
                                       min="100" max="2000" step="50"
                                       style="border:1.5px solid #e2e8f0;border-radius:8px;padding:8px 12px;width:100%;font-family:'Sora',sans-serif;">
                                <span class="mif-hint"><?php esc_html_e( 'Default: 600. Replies over 800 tokens rarely improve support and consume more free-tier quota.', 'wp-bonjour-hi-forms' ); ?></span>
                            </div>
                        </div>

                        <div class="mif-row single" style="margin-top:14px;">
                            <div class="mif-f">
                                <label for="ai_training"><?php esc_html_e( 'Assistant training (context & personality)', 'wp-bonjour-hi-forms' ); ?></label>
                                <textarea id="ai_training" name="ai_training" rows="5" style="width:100%;border:1.5px solid #e2e8f0;border-radius:8px;padding:10px 12px;font-family:'Sora',sans-serif;font-size:.85rem;color:#1e2937;outline:none;resize:vertical;"><?php echo esc_textarea(mif_get('ai_training')); ?></textarea>
                                <span class="mif-hint"><?php esc_html_e( 'Describe your company, products/services, tone of voice, and what the assistant should or should not answer. Sent as context in every conversation.', 'wp-bonjour-hi-forms' ); ?></span>
                            </div>
                        </div>

                        <div class="mif-row single">
                            <div class="mif-f">
                                <label for="ai_msg_inicial"><?php esc_html_e( 'Initial greeting', 'wp-bonjour-hi-forms' ); ?></label>
                                <input type="text" id="ai_msg_inicial" name="ai_msg_inicial" value="<?php echo $e('ai_msg_inicial'); ?>">
                            </div>
                        </div>

                        <div class="mif-row">
                            <label class="mif-toggle">
                                <input type="checkbox" name="ai_pedir_lead" value="1" <?php checked(mif_get('ai_pedir_lead'),'1'); ?>>
                                <span><?php esc_html_e( 'Ask for name and email during chat (lead capture)', 'wp-bonjour-hi-forms' ); ?></span>
                            </label>
                            <label class="mif-toggle">
                                <input type="checkbox" name="ai_oferecer_wa" value="1" <?php checked(mif_get('ai_oferecer_wa'),'1'); ?>>
                                <span><?php esc_html_e( 'Offer "Continue on WhatsApp" (requires WhatsApp Floating Button active below)', 'wp-bonjour-hi-forms' ); ?></span>
                            </label>
                        </div>

                        <div class="mif-row">
                            <div class="mif-f">
                                <label><?php esc_html_e( 'Bubble color', 'wp-bonjour-hi-forms' ); ?></label>
                                <div class="mif-colorpair">
                                    <input type="color" class="mif-cp" data-target="fh_ai_cor" value="<?php echo esc_attr(mif_get('ai_bubble_cor') ?: '#7c3aed'); ?>">
                                    <input type="text" id="fh_ai_cor" class="mif-ch" name="ai_bubble_cor" value="<?php echo $e('ai_bubble_cor'); ?>" placeholder="#7c3aed" pattern="^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$">
                                </div>
                            </div>
                            <div class="mif-f">
                                <label for="ai_bubble_pos"><?php esc_html_e( 'Screen position', 'wp-bonjour-hi-forms' ); ?></label>
                                <select id="ai_bubble_pos" name="ai_bubble_pos">
                                    <option value="right" <?php selected(mif_get('ai_bubble_pos'),'right'); ?>><?php esc_html_e( 'Right', 'wp-bonjour-hi-forms' ); ?></option>
                                    <option value="left"  <?php selected(mif_get('ai_bubble_pos'),'left');  ?>><?php esc_html_e( 'Left', 'wp-bonjour-hi-forms' ); ?></option>
                                </select>
                            </div>
                        </div>

                        <div class="mif-tip" style="margin-top:10px;">
                            💡 <?php echo sprintf( wp_kses( __( 'Leads captured by chat appear under <a href="%s">Leads &amp; Newsletter</a> with source "AI Chat".', 'wp-bonjour-hi-forms' ), ['a'=>['href'=>[]]] ), esc_url(admin_url('admin.php?page=mif-leads')) ); ?><br>
                            💡 <?php esc_html_e( 'If Telegram or WhatsApp notifications are active, you receive an alert for every AI-captured lead.', 'wp-bonjour-hi-forms' ); ?>
                        </div>

                        <div style="margin-top:12px;">
                            <a href="<?php echo wp_nonce_url(admin_url('options-general.php?page=wp-bonjour-hi-forms&mif_test_ai=1'),'mif_test_ai'); ?>" class="mif-btn-test">🤖 <?php esc_html_e( 'Test AI connection', 'wp-bonjour-hi-forms' ); ?></a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- WHATSAPP BUBBLE -->
            <div class="mif-card">
                <div class="mif-card-head">
                    <h2>💬 <?php esc_html_e( 'WhatsApp Floating Button', 'wp-bonjour-hi-forms' ); ?></h2>
                    <span class="mif-badge"><?php esc_html_e( 'Front-end', 'wp-bonjour-hi-forms' ); ?></span>
                </div>
                <div class="mif-card-body">
                    <p style="font-size:.82rem;color:#64748b;margin-bottom:14px;">
                        <?php esc_html_e( 'Displays a floating green button at the bottom of your site. Clicking it opens a mini-chat with an option to start a WhatsApp conversation. Works on all devices, no paid API needed.', 'wp-bonjour-hi-forms' ); ?>
                    </p>
                    <div class="mif-row single">
                        <label class="mif-toggle">
                            <input type="checkbox" id="mif_bubble_ativo" name="wa_bubble_ativo" value="1" <?php checked(mif_get('wa_bubble_ativo'),'1'); ?>>
                            <span><?php esc_html_e( 'Show floating button on site', 'wp-bonjour-hi-forms' ); ?></span>
                        </label>
                    </div>
                    <div id="mif-bubble-fields" class="<?php echo mif_get('wa_bubble_ativo')==='1' ? '' : 'hidden'; ?>" style="margin-top:14px;">
                        <div class="mif-row">
                            <div class="mif-f">
                                <label for="wa_bubble_numero"><?php esc_html_e( 'WhatsApp Number', 'wp-bonjour-hi-forms' ); ?></label>
                                <input type="text" id="wa_bubble_numero" name="wa_bubble_numero" value="<?php echo $e('wa_bubble_numero'); ?>" placeholder="5551999990000">
                                <span class="mif-hint"><?php esc_html_e( 'Country code + area code + number, digits only.', 'wp-bonjour-hi-forms' ); ?></span>
                            </div>
                            <div class="mif-f">
                                <label for="wa_bubble_msg"><?php esc_html_e( 'Pre-filled message', 'wp-bonjour-hi-forms' ); ?></label>
                                <input type="text" id="wa_bubble_msg" name="wa_bubble_msg" value="<?php echo $e('wa_bubble_msg'); ?>" placeholder="<?php echo esc_attr__( 'Hello! Can you help me?', 'wp-bonjour-hi-forms' ); ?>">
                                <span class="mif-hint"><?php esc_html_e( 'Text pre-filled in the message box when opening WhatsApp.', 'wp-bonjour-hi-forms' ); ?></span>
                            </div>
                        </div>
                        <div class="mif-row">
                            <div class="mif-f">
                                <label for="wa_bubble_nome"><?php esc_html_e( 'Agent name', 'wp-bonjour-hi-forms' ); ?></label>
                                <input type="text" id="wa_bubble_nome" name="wa_bubble_nome" value="<?php echo $e('wa_bubble_nome'); ?>" placeholder="Claire Tremblay">
                                <span class="mif-hint"><?php esc_html_e( 'Shown in the mini-chat header.', 'wp-bonjour-hi-forms' ); ?></span>
                            </div>
                            <div class="mif-f">
                                <label for="wa_bubble_cargo"><?php esc_html_e( 'Role / department', 'wp-bonjour-hi-forms' ); ?></label>
                                <input type="text" id="wa_bubble_cargo" name="wa_bubble_cargo" value="<?php echo $e('wa_bubble_cargo'); ?>" placeholder="<?php echo esc_attr__( 'Support', 'wp-bonjour-hi-forms' ); ?>">
                            </div>
                        </div>
                        <div class="mif-row">
                            <div class="mif-f">
                                <label for="wa_bubble_label"><?php esc_html_e( 'Button label', 'wp-bonjour-hi-forms' ); ?></label>
                                <input type="text" id="wa_bubble_label" name="wa_bubble_label" value="<?php echo $e('wa_bubble_label'); ?>" placeholder="<?php echo esc_attr__( 'Contact us', 'wp-bonjour-hi-forms' ); ?>">
                            </div>
                            <div class="mif-f">
                                <label for="wa_bubble_pos"><?php esc_html_e( 'Screen position', 'wp-bonjour-hi-forms' ); ?></label>
                                <select id="wa_bubble_pos" name="wa_bubble_pos">
                                    <option value="right" <?php selected(mif_get('wa_bubble_pos'),'right'); ?>><?php esc_html_e( 'Right (default)', 'wp-bonjour-hi-forms' ); ?></option>
                                    <option value="left"  <?php selected(mif_get('wa_bubble_pos'),'left');  ?>><?php esc_html_e( 'Left', 'wp-bonjour-hi-forms' ); ?></option>
                                </select>
                            </div>
                        </div>
                        <div class="mif-row">
                            <div class="mif-f">
                                <label><?php esc_html_e( 'Button color', 'wp-bonjour-hi-forms' ); ?></label>
                                <div class="mif-colorpair">
                                    <input type="color"
                                           class="mif-cp"
                                           data-target="fh_bubble_cor"
                                           value="<?php echo esc_attr(mif_get('wa_bubble_cor') ?: '#25d366'); ?>">
                                    <input type="text"
                                           id="fh_bubble_cor"
                                           class="mif-ch"
                                           name="wa_bubble_cor"
                                           value="<?php echo $e('wa_bubble_cor'); ?>"
                                           placeholder="#25d366"
                                           pattern="^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$">
                                </div>
                            </div>
                            <div class="mif-f">
                                <label><?php esc_html_e( 'Text/icon color', 'wp-bonjour-hi-forms' ); ?></label>
                                <div class="mif-colorpair">
                                    <input type="color"
                                           class="mif-cp"
                                           data-target="fh_bubble_txt"
                                           value="<?php echo esc_attr(mif_get('wa_bubble_cor_txt') ?: '#ffffff'); ?>">
                                    <input type="text"
                                           id="fh_bubble_txt"
                                           class="mif-ch"
                                           name="wa_bubble_cor_txt"
                                           value="<?php echo $e('wa_bubble_cor_txt'); ?>"
                                           placeholder="#ffffff"
                                           pattern="^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ACTIONS -->
            <div class="mif-actions">
                <button type="submit" name="mif_save_settings" class="mif-btn-save">💾 <?php esc_html_e( 'Save Settings', 'wp-bonjour-hi-forms' ); ?></button>
                <a href="<?php echo wp_nonce_url(admin_url('options-general.php?page=wp-bonjour-hi-forms&mif_test_mail=1'),'mif_test_mail'); ?>" class="mif-btn-test">📨 <?php esc_html_e( 'Send Test Email', 'wp-bonjour-hi-forms' ); ?></a>
            </div>
        </form>

        <p class="mif-credit">WP Bonjour Hi Forms v<?php echo MIF_VERSION; ?> by <a href="https://github.com/fernandosscherer" target="_blank" rel="noopener">Fernando Scherer</a></p>
    </div>

    <script>
    // Toggle SMTP fields
    document.getElementById('mif_smtp_ativo').addEventListener('change',function(){
        document.getElementById('mif-smtp-box').classList.toggle('hidden',!this.checked);
    });
    // Toggle reCAPTCHA fields
    document.getElementById('mif_recaptcha_ativo').addEventListener('change',function(){
        document.getElementById('mif-recaptcha-box').classList.toggle('hidden',!this.checked);
    });
    // Toggle Rate Limit fields
    document.getElementById('mif_ratelimit_ativo').addEventListener('change',function(){
        document.getElementById('mif-ratelimit-box').classList.toggle('hidden',!this.checked);
    });
    // Sync color pickers ↔ hex text inputs (unified handler)
    document.querySelectorAll('.mif-cp').forEach(function(picker){
        var targetId = picker.getAttribute('data-target');
        var hex = document.getElementById(targetId);
        if(!hex) return;
        picker.addEventListener('input', function(){ hex.value = this.value; });
        hex.addEventListener('input', function(){
            var v = this.value.trim();
            if(/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/.test(v)) picker.value = v;
        });
        hex.addEventListener('change', function(){
            var v = this.value.trim();
            if(v && v[0]!=='#') { v='#'+v; this.value=v; }
            if(/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/.test(v)) picker.value = v;
        });
    });
    </script>
    <?php
}
}

/* ══════════════════════════════════════════════════════════════════
   6. E-MAIL DE TESTE
══════════════════════════════════════════════════════════════════ */
if ( ! function_exists( 'mif_handle_test_mail' ) ) {
function mif_handle_test_mail() {
    if ( ! isset($_GET['mif_test_mail']) || ! current_user_can('manage_options') || ! check_admin_referer('mif_test_mail') ) return;
    $dest = mif_get('email_destino');
    $ok   = wp_mail( $dest, __( '📨 Test – WP Bonjour Hi Forms', 'wp-bonjour-hi-forms' ), __( "This is a test email.\n\nIf you received it, email delivery is working!\n\n— Fernando Scherer", 'wp-bonjour-hi-forms' ) );
    if ($ok) echo "<div class=\"mif-notice ok\">" . sprintf( esc_html__( '📨 Test email sent to %s. Check your inbox (and spam folder).', 'wp-bonjour-hi-forms' ), "<strong>" . esc_html($dest) . "</strong>" ) . "</div>";
    else     echo "<div class=\"mif-notice err\">" . esc_html__( '❌ Failed to send the test email. Check your SMTP settings and try again.', 'wp-bonjour-hi-forms' ) . "</div>";
}
}

/* ══════════════════════════════════════════════════════════════════
   7. SMTP HOOK
══════════════════════════════════════════════════════════════════ */
add_action( 'phpmailer_init', function ( $phpmailer ) {
    if ( mif_get('smtp_ativo') !== '1' ) return;
    $phpmailer->isSMTP();
    $phpmailer->Host       = mif_get('smtp_host');
    $phpmailer->Port       = (int) mif_get('smtp_port');
    $phpmailer->SMTPSecure = mif_get('smtp_secure');
    $phpmailer->SMTPAuth   = ( mif_get('smtp_auth') === '1' );
    if ( $phpmailer->SMTPAuth ) {
        $phpmailer->Username = mif_get('smtp_user');
        $phpmailer->Password = mif_decrypt( mif_get('smtp_pass') );
    }
} );

add_filter( 'wp_mail_from',      function() { return mif_get('email_remetente') ?: mif_get('email_destino'); } );
add_filter( 'wp_mail_from_name', function() { return mif_get('nome_remetente'); } );

/* ══════════════════════════════════════════════════════════════════
   8. FUNÇÕES ANTI-SPAM
══════════════════════════════════════════════════════════════════ */

/**
 * Rate Limit — armazena contagens por IP em transients do WordPress.
 */
if ( ! function_exists( 'mif_check_rate_limit' ) ) {
function mif_check_rate_limit() {
    if ( mif_get('ratelimit_ativo') !== '1' ) return true;

    $max    = max(1, (int) mif_get('ratelimit_max'));
    $minuts = max(1, (int) mif_get('ratelimit_min'));
    $ip     = sanitize_text_field( $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0' );
    $key    = 'mif_rl_' . md5($ip);
    $expkey = 'mif_rl_exp_' . md5($ip);
    $count  = (int) get_transient( $key );

    if ( $count >= $max ) return false; // blocked

    if ( $count === 0 ) {
        // First hit — start the window
        set_transient( $key,    1,                   $minuts * 60 );
        set_transient( $expkey, time() + $minuts * 60, $minuts * 60 );
    } else {
        // Increment but preserve the original window expiry
        $expires = (int) get_transient( $expkey );
        $ttl     = $expires > 0 ? max( 1, $expires - time() ) : $minuts * 60;
        set_transient( $key, $count + 1, $ttl );
    }
    return true;
}
}

/**
 * reCAPTCHA v3 — verifica token com a API do Google.
 */
if ( ! function_exists( 'mif_check_recaptcha' ) ) {
function mif_check_recaptcha( $token ) {
    if ( mif_get('recaptcha_ativo') !== '1' ) return true;
    if ( empty($token) ) return false;

    $secret = mif_decrypt( mif_get('recaptcha_secret') );
    if ( empty($secret) ) return true; // key not configured, allow through

    $resp = wp_remote_post( 'https://www.google.com/recaptcha/api/siteverify', [
        'body'      => [ 'secret' => $secret, 'response' => $token ],
        'timeout'   => 10,
        'sslverify' => true,
    ]);

    if ( is_wp_error($resp) ) return true; // API failure, do not block
    $data = json_decode( wp_remote_retrieve_body($resp), true );

    $score_min = (float) mif_get('recaptcha_score');
    return ( isset($data['success']) && $data['success'] === true && (float)($data['score'] ?? 0) >= $score_min );
}
}

/**
 * Palavras bloqueadas — verifica todos os campos da mensagem.
 */
if ( ! function_exists( 'mif_check_blocked_keywords' ) ) {
function mif_check_blocked_keywords( $fields ) {
    $raw = mif_get('block_keywords');
    if ( empty(trim($raw)) ) return true;

    $keywords = array_filter( array_map('trim', explode("\n", strtolower($raw))) );
    $haystack = strtolower( implode(' ', $fields) );

    foreach ( $keywords as $kw ) {
        if ( $kw !== '' && strpos($haystack, $kw) !== false ) return false;
    }
    return true;
}
}

/* ══════════════════════════════════════════════════════════════════
   MÓDULO FIELD BUILDER — Tipos de campo, builder admin, leads
══════════════════════════════════════════════════════════════════ */

/* ── Field type definitions ──────────────────────────────────────── */
if ( ! function_exists( 'mif_field_types' ) ) {
function mif_field_types() {
    return [
        'text'     => ['label'=>__( 'Text', 'wp-bonjour-hi-forms' ),        'icon'=>'✏️',  'has_options'=>false],
        'email'    => ['label'=>__( 'Email', 'wp-bonjour-hi-forms' ),       'icon'=>'📧',  'has_options'=>false],
        'tel'      => ['label'=>__( 'Phone', 'wp-bonjour-hi-forms' ),       'icon'=>'📞',  'has_options'=>false],
        'textarea' => ['label'=>__( 'Long text', 'wp-bonjour-hi-forms' ),   'icon'=>'📝',  'has_options'=>false],
        'select'   => ['label'=>__( 'Select', 'wp-bonjour-hi-forms' ),      'icon'=>'🔽',  'has_options'=>true],
        'radio'    => ['label'=>__( 'Radio', 'wp-bonjour-hi-forms' ),       'icon'=>'🔘',  'has_options'=>true],
        'checkbox' => ['label'=>__( 'Checkbox', 'wp-bonjour-hi-forms' ),    'icon'=>'☑️',  'has_options'=>true],
        'number'   => ['label'=>__( 'Number', 'wp-bonjour-hi-forms' ),      'icon'=>'🔢',  'has_options'=>false],
        'date'     => ['label'=>__( 'Date', 'wp-bonjour-hi-forms' ),        'icon'=>'📅',  'has_options'=>false],
        'file'     => ['label'=>__( 'File', 'wp-bonjour-hi-forms' ),        'icon'=>'📎',  'has_options'=>false],
        'stars'    => ['label'=>__( 'Rating', 'wp-bonjour-hi-forms' ),      'icon'=>'⭐',  'has_options'=>false],
        'lgpd'     => ['label'=>__( 'Privacy consent', 'wp-bonjour-hi-forms' ),'icon'=>'🔒','has_options'=>false],
    ];
}
}

/* ── Default fields for contact form ────────────────────────────── */
if ( ! function_exists( 'mif_default_fields' ) ) {
function mif_default_fields( $tipo = 'contato' ) {
    if ( $tipo === 'newsletter' ) {
        return [
            ['id'=>'f1','type'=>'text', 'label'=>__( 'Name', 'wp-bonjour-hi-forms' ),   'placeholder'=>__( 'Your name', 'wp-bonjour-hi-forms' ),'required'=>true],
            ['id'=>'f2','type'=>'email','label'=>__( 'Email', 'wp-bonjour-hi-forms' ),  'placeholder'=>__( 'your@email.com', 'wp-bonjour-hi-forms' ),'required'=>true],
            ['id'=>'f3','type'=>'lgpd', 'label'=>__( 'Privacy consent', 'wp-bonjour-hi-forms' ),'lgpd_text'=>__( 'I agree to the <a href="#" target="_blank">Privacy Policy</a>', 'wp-bonjour-hi-forms' ),'required'=>true],
        ];
    }
    return [
        ['id'=>'f1','type'=>'text', 'label'=>__( 'Full name', 'wp-bonjour-hi-forms' ), 'placeholder'=>__( 'Your full name', 'wp-bonjour-hi-forms' ),'required'=>true],
        ['id'=>'f2','type'=>'tel',  'label'=>__( 'Phone', 'wp-bonjour-hi-forms' ),     'placeholder'=>__( '(51) 90000-0000', 'wp-bonjour-hi-forms' ),'required'=>false],
        ['id'=>'f3','type'=>'email','label'=>__( 'Email', 'wp-bonjour-hi-forms' ),     'placeholder'=>__( 'your@email.com', 'wp-bonjour-hi-forms' ),'required'=>true],
        ['id'=>'f4','type'=>'select','label'=>__( 'Subject', 'wp-bonjour-hi-forms' ),  'placeholder'=>__( 'Select a subject…', 'wp-bonjour-hi-forms' ),'required'=>true,
         'options'=>implode("\n", [
             __( 'Information', 'wp-bonjour-hi-forms' ),
             __( 'Enrollment', 'wp-bonjour-hi-forms' ),
             __( 'Complaint', 'wp-bonjour-hi-forms' ),
             __( 'Suggestion', 'wp-bonjour-hi-forms' ),
             __( 'Other', 'wp-bonjour-hi-forms' ),
         ])],
        ['id'=>'f5','type'=>'textarea','label'=>__( 'Message', 'wp-bonjour-hi-forms' ),'placeholder'=>__( 'Write your message here…', 'wp-bonjour-hi-forms' ),'required'=>true],
    ];
}
}

/* ── Save form fields (AJAX) ─────────────────────────────────────── */
add_action( 'wp_ajax_mif_save_fields', function () {
    if ( ! current_user_can('manage_options') ) wp_die('Forbidden', 403);
    check_ajax_referer( 'mif_fields_nonce', 'nonce' );

    $form_id = (int)( $_POST['form_id'] ?? 0 );
    $fields  = $_POST['fields'] ?? '[]';

    // Sanitize each field
    $decoded = json_decode( stripslashes($fields), true );
    if ( ! is_array($decoded) ) wp_send_json_error('Invalid fields JSON');

    $clean = [];
    foreach ( $decoded as $f ) {
        $clean[] = [
            'id'          => sanitize_key( $f['id'] ?? uniqid('f') ),
            'type'        => sanitize_key( $f['type'] ?? 'text' ),
            'label'       => sanitize_text_field( $f['label'] ?? '' ),
            'placeholder' => sanitize_text_field( $f['placeholder'] ?? '' ),
            'required'    => ! empty($f['required']),
            'options'     => sanitize_textarea_field( $f['options'] ?? '' ),
            'lgpd_text'   => wp_kses( $f['lgpd_text'] ?? '', ['a'=>['href'=>[],'target'=>[]]] ),
            'accept'      => sanitize_text_field( $f['accept'] ?? '' ),
            'max_size'    => (int)( $f['max_size'] ?? 5 ),
            'min'         => sanitize_text_field( $f['min'] ?? '' ),
            'max'         => sanitize_text_field( $f['max'] ?? '' ),
        ];
    }

    global $wpdb;
    $wpdb->update(
        $wpdb->prefix . MIF_FORMS_TABLE,
        ['fields' => json_encode($clean)],
        ['id'     => $form_id],
        ['%s'], ['%d']
    );
    wp_send_json_success(['count' => count($clean)]);
} );

/* ── Save form tipo (AJAX) ───────────────────────────────────────── */
add_action( 'wp_ajax_mif_save_tipo', function () {
    if ( ! current_user_can('manage_options') ) wp_die('Forbidden', 403);
    check_ajax_referer( 'mif_fields_nonce', 'nonce' );
    global $wpdb;
    $wpdb->update(
        $wpdb->prefix . MIF_FORMS_TABLE,
        ['tipo' => sanitize_key($_POST['tipo'] ?? 'contato')],
        ['id'   => (int)($_POST['form_id'] ?? 0)],
        ['%s'], ['%d']
    );
    wp_send_json_success();
} );

/* ── Leads page ──────────────────────────────────────────────────── */
if ( ! function_exists( 'mif_leads_page' ) ) {
function mif_leads_page() {
    if ( ! current_user_can('manage_options') ) return;
    global $wpdb;
    $ltable = $wpdb->prefix . MIF_LEADS_TABLE;
    $ftable = $wpdb->prefix . MIF_FORMS_TABLE;

    /* Delete lead */
    if ( isset($_GET['mif_del_lead']) && check_admin_referer('mif_del_lead') ) {
        $wpdb->delete( $ltable, ['id' => (int)$_GET['mif_del_lead']], ['%d'] );
        echo '<div class="notice notice-success is-dismissible"><p>Lead removido.</p></div>';
    }
    /* Delete all */
    if ( isset($_POST['mif_del_all_leads']) && check_admin_referer('mif_del_all_leads') ) {
        $wpdb->query("TRUNCATE TABLE {$ltable}");
        echo '<div class="notice notice-success is-dismissible"><p>Todos os leads removidos.</p></div>';
    }
    /* CSV Export */
    if ( isset($_GET['mif_export_leads']) && check_admin_referer('mif_export_leads') ) {
        $rows = $wpdb->get_results("SELECT * FROM {$ltable} ORDER BY criado_em DESC");
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="leads-'.date('Y-m-d').'.csv"');
        echo "\xEF\xBB\xBF";
        $out = fopen('php://output','w');
        fputcsv($out,['ID','Data','Nome','E-mail','Telefone','Status','Origem','Campos extras'],';');
        foreach($rows as $r) fputcsv($out,array_map('mif_csv_cell',[$r->id,$r->criado_em,$r->nome,$r->email,$r->telefone,$r->status,$r->origem,$r->campos]),';');
        fclose($out); exit;
    }

    $f_status = sanitize_text_field($_GET['mif_status'] ?? '');
    $f_busca  = sanitize_text_field($_GET['mif_busca'] ?? '');
    $f_fid    = (int)($_GET['mif_fid'] ?? 0);
    $where = '1=1'; $vals = [];
    if ($f_status) { $where .= ' AND status=%s'; $vals[] = $f_status; }
    if ($f_busca)  { $where .= ' AND (nome LIKE %s OR email LIKE %s)'; $like='%'.$wpdb->esc_like($f_busca).'%'; $vals[]=  $like; $vals[]=$like; }
    if ($f_fid)    { $where .= ' AND form_id=%d'; $vals[] = $f_fid; }

    $per = 30; $paged = max(1,(int)($_GET['paged']??1)); $offset=($paged-1)*$per;
    $total = (int)($vals ? $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$ltable} WHERE {$where}",...$vals)) : $wpdb->get_var("SELECT COUNT(*) FROM {$ltable} WHERE {$where}"));
    $sql   = "SELECT l.*,f.nome as form_nome FROM {$ltable} l LEFT JOIN {$ftable} f ON f.id=l.form_id WHERE {$where} ORDER BY criado_em DESC LIMIT %d OFFSET %d";
    $vv    = array_merge($vals,[$per,$offset]);
    $rows  = $wpdb->get_results($wpdb->prepare($sql,...$vv));
    $total_all   = (int)$wpdb->get_var("SELECT COUNT(*) FROM {$ltable}");
    $total_active= (int)$wpdb->get_var("SELECT COUNT(*) FROM {$ltable} WHERE status='active'");
    $all_forms   = $wpdb->get_results("SELECT id,nome FROM {$ftable} WHERE tipo='newsletter' ORDER BY id");
    $export_url  = wp_nonce_url(add_query_arg(['page'=>'mif-leads','mif_export_leads'=>1,'mif_status'=>$f_status,'mif_fid'=>$f_fid],admin_url('admin.php')),'mif_export_leads');
    ?>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Sora:wght@300;400;600;700&display=swap');
        #mif-leads *{box-sizing:border-box;} #mif-leads{font-family:'Sora',sans-serif;max-width:1100px;margin:24px auto 48px;}
        #mif-leads h1{font-size:1.3rem;color:#1e2937;margin:0 0 20px;} .mif-kpi-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:22px;}
        .mif-kpi{background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:16px 20px;box-shadow:0 2px 8px rgba(0,0,0,.04);}
        .mif-kpi .num{font-size:1.9rem;font-weight:700;line-height:1;color:#0072ff;} .mif-kpi .lbl{font-size:.72rem;color:#64748b;text-transform:uppercase;letter-spacing:.07em;margin-top:4px;}
        .mif-filter-bar{background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:14px 18px;margin-bottom:16px;display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end;}
        .mif-filter-bar label{font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:#64748b;display:flex;flex-direction:column;gap:4px;}
        .mif-filter-bar input,.mif-filter-bar select{border:1.5px solid #e2e8f0;border-radius:7px;padding:6px 10px;font-size:.83rem;font-family:'Sora',sans-serif;color:#1e2937;outline:none;}
        .mif-filter-btn{background:linear-gradient(135deg,#00c6ff,#0072ff);color:#fff;border:none;padding:7px 18px;border-radius:7px;font-family:'Sora',sans-serif;font-size:.83rem;font-weight:700;cursor:pointer;}
        .mif-export-btn{background:#fff;color:#0072ff;border:1.5px solid #0072ff;padding:7px 14px;border-radius:7px;font-family:'Sora',sans-serif;font-size:.83rem;font-weight:700;text-decoration:none;display:inline-block;}
        .mif-del-all-btn{background:#fff;color:#ef4444;border:1.5px solid #ef4444;padding:7px 12px;border-radius:7px;font-family:'Sora',sans-serif;font-size:.8rem;cursor:pointer;}
        .mif-table-wrap{background:#fff;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.04);}
        .mif-table-wrap table{width:100%;border-collapse:collapse;font-size:.83rem;}
        .mif-table-wrap thead{background:linear-gradient(135deg,#00c6ff,#0072ff);}
        .mif-table-wrap thead th{color:#fff;padding:10px 14px;text-align:left;font-weight:700;font-size:.72rem;text-transform:uppercase;letter-spacing:.06em;}
        .mif-table-wrap tbody tr{border-bottom:1px solid #f1f5f9;} .mif-table-wrap tbody tr:hover{background:#f8fafc;}
        .mif-table-wrap td{padding:10px 14px;color:#374151;vertical-align:middle;}
        .mif-pill{display:inline-block;padding:2px 9px;border-radius:20px;font-size:.7rem;font-weight:700;}
        .mif-pill.active{background:#d1fae5;color:#065f46;} .mif-pill.unsubscribed{background:#fee2e2;color:#991b1b;}
        .mif-del-link{color:#ef4444;font-size:.72rem;text-decoration:none;}
        .mif-actions-bar{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;}
        .mif-pagination{display:flex;gap:6px;padding:14px 16px;background:#fff;border-top:1px solid #f1f5f9;}
        .mif-pagination a,.mif-pagination span{padding:5px 11px;border-radius:6px;font-size:.8rem;text-decoration:none;border:1px solid #e2e8f0;color:#374151;}
        .mif-pagination .current{background:#0072ff;color:#fff;border-color:#0072ff;}
        .mif-modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:9999;align-items:center;justify-content:center;}
        .mif-modal-overlay.open{display:flex;} .mif-modal{background:#fff;border-radius:14px;padding:26px 30px;max-width:460px;width:90%;}
        .mif-modal h3{margin:0 0 10px;font-size:1rem;} .mif-modal p{font-size:.875rem;color:#64748b;margin:0 0 18px;}
    </style>
    <div id="mif-leads">
        <h1><?php esc_html_e( 'Leads & Newsletter', 'wp-bonjour-hi-forms' ); ?></h1>
        <div class="mif-kpi-grid">
            <div class="mif-kpi"><div class="num"><?php echo number_format($total_all); ?></div><div class="lbl"><?php esc_html_e( 'Total leads', 'wp-bonjour-hi-forms' ); ?></div></div>
            <div class="mif-kpi"><div class="num" style="color:#10b981;"><?php echo number_format($total_active); ?></div><div class="lbl"><?php esc_html_e( 'Active (subscribed)', 'wp-bonjour-hi-forms' ); ?></div></div>
            <div class="mif-kpi"><div class="num" style="color:#f59e0b;"><?php echo number_format($total_all - $total_active); ?></div><div class="lbl"><?php esc_html_e( 'Unsubscribed', 'wp-bonjour-hi-forms' ); ?></div></div>
        </div>
        <form method="get"><input type="hidden" name="page" value="mif-leads">
        <div class="mif-filter-bar">
            <label><?php esc_html_e( 'Status', 'wp-bonjour-hi-forms' ); ?><select name="mif_status"><option value=""><?php esc_html_e( 'All', 'wp-bonjour-hi-forms' ); ?></option><option value="active" <?php selected($f_status,'active'); ?>><?php esc_html_e( 'Active', 'wp-bonjour-hi-forms' ); ?></option><option value="unsubscribed" <?php selected($f_status,'unsubscribed'); ?>><?php esc_html_e( 'Unsubscribed', 'wp-bonjour-hi-forms' ); ?></option></select></label>
            <?php if($all_forms): ?><label><?php esc_html_e( 'Form', 'wp-bonjour-hi-forms' ); ?><select name="mif_fid"><option value="0"><?php esc_html_e( 'All', 'wp-bonjour-hi-forms' ); ?></option><?php foreach($all_forms as $f) echo '<option value="'.(int)$f->id.'" '.selected($f_fid,$f->id,false).'>'.esc_html($f->nome).'</option>'; ?></select></label><?php endif; ?>
            <label><?php esc_html_e( 'Search', 'wp-bonjour-hi-forms' ); ?><input type="text" name="mif_busca" value="<?php echo esc_attr($f_busca); ?>" placeholder="<?php echo esc_attr__( 'Name or email…', 'wp-bonjour-hi-forms' ); ?>"></label>
            <button type="submit" class="mif-filter-btn"><?php esc_html_e( 'Filter', 'wp-bonjour-hi-forms' ); ?></button>
            <a href="<?php echo admin_url('admin.php?page=mif-leads'); ?>" style="color:#64748b;font-size:.83rem;align-self:center;"><?php esc_html_e( 'Clear', 'wp-bonjour-hi-forms' ); ?></a>
        </div></form>
        <div class="mif-actions-bar">
            <span style="font-size:.82rem;color:#64748b;"><?php echo sprintf( esc_html( _n( '%s lead', '%s leads', $total, 'wp-bonjour-hi-forms' ) ), number_format($total) ); ?></span>
            <div style="display:flex;gap:8px;">
                <a href="<?php echo esc_url($export_url); ?>" class="mif-export-btn">⬇️ <?php esc_html_e( 'Export CSV', 'wp-bonjour-hi-forms' ); ?></a>
                <button type="button" class="mif-del-all-btn" onclick="document.getElementById('mif-modal-leads').classList.add('open')">🗑️ <?php esc_html_e( 'Delete all', 'wp-bonjour-hi-forms' ); ?></button>
            </div>
        </div>
        <div class="mif-table-wrap">
            <?php if(empty($rows)): ?><p style="text-align:center;padding:40px;color:#94a3b8;"><?php esc_html_e( 'No leads found.', 'wp-bonjour-hi-forms' ); ?></p>
            <?php else: ?>
            <table><thead><tr><th>#</th><th><?php esc_html_e( 'Date', 'wp-bonjour-hi-forms' ); ?></th><th><?php esc_html_e( 'Name', 'wp-bonjour-hi-forms' ); ?></th><th><?php esc_html_e( 'Email', 'wp-bonjour-hi-forms' ); ?></th><th><?php esc_html_e( 'Phone', 'wp-bonjour-hi-forms' ); ?></th><th><?php esc_html_e( 'Form', 'wp-bonjour-hi-forms' ); ?></th><th><?php esc_html_e( 'Status', 'wp-bonjour-hi-forms' ); ?></th><th><?php esc_html_e( 'Source', 'wp-bonjour-hi-forms' ); ?></th><th></th></tr></thead>
            <tbody><?php foreach($rows as $r):
                $del_url = wp_nonce_url(add_query_arg(['page'=>'mif-leads','mif_del_lead'=>$r->id],admin_url('admin.php')),'mif_del_lead');
            ?><tr>
                <td style="color:#94a3b8;font-size:.72rem;"><?php echo (int)$r->id; ?></td>
                <td style="color:#94a3b8;font-size:.75rem;white-space:nowrap;"><?php echo esc_html(date('d/m/y H:i',strtotime($r->criado_em))); ?></td>
                <td><?php echo esc_html($r->nome); ?></td>
                <td><a href="mailto:<?php echo esc_attr($r->email); ?>" style="color:#0072ff;text-decoration:none;"><?php echo esc_html($r->email); ?></a></td>
                <td style="color:#94a3b8;"><?php echo esc_html($r->telefone); ?></td>
                <td style="font-size:.75rem;"><?php echo esc_html($r->form_nome ?? '—'); ?></td>
                <td><span class="mif-pill <?php echo esc_attr($r->status); ?>"><?php echo esc_html($r->status); ?></span></td>
                <td style="color:#94a3b8;font-size:.72rem;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?php echo esc_html($r->origem); ?></td>
                <td><a href="<?php echo esc_url($del_url); ?>" class="mif-del-link" onclick="return confirm('<?php echo esc_js( __( 'Remove this lead?', 'wp-bonjour-hi-forms' ) ); ?>')">✕</a></td>
            </tr><?php endforeach; ?></tbody></table>
            <?php if(ceil($total/$per)>1): ?>
            <div class="mif-pagination"><?php
                $base = add_query_arg(array_filter(['page'=>'mif-leads','mif_status'=>$f_status,'mif_busca'=>$f_busca,'mif_fid'=>$f_fid]),admin_url('admin.php'));
                for($p=1;$p<=ceil($total/$per);$p++){
                    if($p==$paged) echo "<span class='current'>$p</span>";
                    else echo "<a href='".esc_url(add_query_arg('paged',$p,$base))."'>$p</a>";
                }
            ?></div><?php endif; ?>
            <?php endif; ?>
        </div>
        <div class="mif-modal-overlay" id="mif-modal-leads" onclick="if(event.target===this)this.classList.remove('open')">
            <div class="mif-modal"><h3>⚠️ <?php esc_html_e( 'Delete all leads?', 'wp-bonjour-hi-forms' ); ?></h3>
            <p><?php echo sprintf( esc_html__( 'This action is irreversible. All %s leads will be removed.', 'wp-bonjour-hi-forms' ), number_format($total_all) ); ?></p>
            <form method="post" style="display:flex;gap:10px;"><?php wp_nonce_field('mif_del_all_leads'); ?>
                <button type="submit" name="mif_del_all_leads" style="background:#ef4444;color:#fff;border:none;padding:9px 20px;border-radius:7px;font-family:'Sora',sans-serif;font-weight:700;cursor:pointer;"><?php esc_html_e( 'Yes, delete', 'wp-bonjour-hi-forms' ); ?></button>
                <button type="button" onclick="document.getElementById('mif-modal-leads').classList.remove('open')" style="background:#f1f5f9;border:none;padding:9px 18px;border-radius:7px;cursor:pointer;font-family:'Sora',sans-serif;"><?php esc_html_e( 'Cancel', 'wp-bonjour-hi-forms' ); ?></button>
            </form></div>
        </div>
    </div>
    <?php
}
}

/* ── Field Builder Admin UI (enqueued on forms edit page) ─────────── */
add_action( 'admin_footer', function() {
    $screen = get_current_screen();
    if ( ! $screen || strpos($screen->id,'mif-forms') === false ) return;
    if ( ! isset($_GET['mif_edit']) && ! isset($_GET['mif_new']) ) return;
    ?>
    <style>
    #mif-field-builder{margin-top:20px;}
    .mif-fb-wrap{display:grid;grid-template-columns:220px 1fr;gap:18px;align-items:start;}
    .mif-fb-panel{background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:16px;box-shadow:0 2px 8px rgba(0,0,0,.04);}
    .mif-fb-panel h4{font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:#64748b;margin:0 0 12px;}
    .mif-field-type-btn{display:flex;align-items:center;gap:8px;width:100%;padding:8px 10px;background:#f8fafc;border:1.5px solid #e2e8f0;border-radius:8px;cursor:pointer;font-family:'Sora',sans-serif;font-size:.83rem;color:#374151;margin-bottom:6px;transition:border-color .2s,background .15s;}
    .mif-field-type-btn:hover{border-color:#0072ff;background:#f0f7ff;}
    .mif-fields-area{min-height:200px;border:2px dashed #e2e8f0;border-radius:10px;padding:14px;background:#fafafa;transition:border-color .2s;}
    .mif-fields-area.drag-over{border-color:#0072ff;background:#f0f7ff;}
    .mif-fields-area.empty::after{content:'Clique nos tipos ao lado para adicionar campos';display:block;text-align:center;color:#94a3b8;font-size:.83rem;padding:40px 0;font-family:"Sora",sans-serif;}
    .mif-field-item{background:#fff;border:1.5px solid #e2e8f0;border-radius:8px;padding:12px 14px;margin-bottom:8px;display:flex;align-items:flex-start;gap:10px;transition:box-shadow .15s,border-color .15s;position:relative;}
    .mif-field-item:hover{border-color:#94a3b8;}
    .mif-field-item.is-dragging{opacity:.4;border-color:#0072ff;background:#f0f7ff;}
    .mif-field-item.drop-above{border-top:3px solid #0072ff;}
    .mif-field-item.drop-below{border-bottom:3px solid #0072ff;}
    .mif-field-handle{color:#94a3b8;cursor:grab;font-size:18px;padding-top:1px;flex-shrink:0;user-select:none;touch-action:none;line-height:1;}
    .mif-field-handle:active{cursor:grabbing;}
    .mif-field-body{flex:1;min-width:0;}
    .mif-field-tag{font-size:.67rem;background:#dbeafe;color:#1d4ed8;padding:2px 7px;border-radius:10px;font-weight:700;display:inline-block;margin-bottom:5px;}
    .mif-field-inputs{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:6px;}
    .mif-field-inputs.single{grid-template-columns:1fr;}
    .mif-field-inputs label{font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#64748b;display:flex;flex-direction:column;gap:3px;}
    .mif-field-inputs input[type=text],.mif-field-inputs textarea,.mif-field-inputs input[type=number]{border:1.5px solid #e2e8f0;border-radius:6px;padding:5px 8px;font-family:'Sora',sans-serif;font-size:.82rem;color:#1e2937;outline:none;width:100%;}
    .mif-field-inputs textarea{min-height:60px;resize:vertical;}
    .mif-field-inputs input:focus,.mif-field-inputs textarea:focus{border-color:#0072ff;}
    .mif-req-toggle{display:flex;align-items:center;gap:6px;font-size:.75rem;color:#374151;margin-top:6px;cursor:pointer;}
    .mif-req-toggle input{accent-color:#0072ff;width:14px;height:14px;}
    .mif-field-del{color:#ef4444;background:none;border:none;cursor:pointer;font-size:16px;padding:0;flex-shrink:0;opacity:.5;transition:opacity .15s;margin-top:2px;}
    .mif-field-del:hover{opacity:1;}
    .mif-fb-save{background:linear-gradient(135deg,#00c6ff,#0072ff);color:#fff;border:none;padding:10px 26px;border-radius:8px;font-family:'Sora',sans-serif;font-size:.9rem;font-weight:700;cursor:pointer;box-shadow:0 4px 14px rgba(0,114,255,.3);}
    .mif-fb-status{font-size:.8rem;color:#10b981;margin-left:12px;opacity:0;transition:opacity .3s;}
    .mif-form-tipo-wrap{display:flex;gap:10px;margin-bottom:14px;}
    .mif-tipo-btn{flex:1;padding:10px;border:2px solid #e2e8f0;border-radius:8px;font-family:'Sora',sans-serif;font-size:.83rem;font-weight:600;cursor:pointer;background:#fff;color:#374151;transition:all .15s;}
    .mif-tipo-btn.active{border-color:#0072ff;background:#f0f7ff;color:#0072ff;}
    </style>
    <script>
    (function(){
        var formId  = <?php echo (int)($_GET['mif_edit'] ?? 0); ?>;
        var nonce   = '<?php echo wp_create_nonce("mif_fields_nonce"); ?>';
        var ajaxUrl = '<?php echo admin_url("admin-ajax.php"); ?>';
        var fields  = [];
        var dragSrc = null;

        /* Load existing fields */
        var existingRaw = document.getElementById('mif-existing-fields');
        if ( existingRaw && existingRaw.value ) {
            try { fields = JSON.parse(existingRaw.value) || []; } catch(e) {}
        }

        var area    = document.getElementById('mif-fields-area');
        var saveBtn = document.getElementById('mif-fb-save');
        var status  = document.getElementById('mif-fb-status');

        /* ── Utilities ─────────────────────────────────────────── */
        function uid() {
            return 'f' + Date.now().toString(36) + Math.random().toString(36).slice(2,5);
        }

        function esc(s) {
            return String(s)
                .replace(/&/g,'&amp;').replace(/</g,'&lt;')
                .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
        }

        function getFieldDef(type) {
            var defs = {
                text:     { label:'<?php echo esc_js( __( 'Text', 'wp-bonjour-hi-forms' ) ); ?>',              placeholder:'<?php echo esc_js( __( 'Type here…', 'wp-bonjour-hi-forms' ) ); ?>' },
                email:    { label:'<?php echo esc_js( __( 'Email', 'wp-bonjour-hi-forms' ) ); ?>',             placeholder:'<?php echo esc_js( __( 'your@email.com', 'wp-bonjour-hi-forms' ) ); ?>' },
                tel:      { label:'<?php echo esc_js( __( 'Phone', 'wp-bonjour-hi-forms' ) ); ?>',             placeholder:'<?php echo esc_js( __( '(51) 90000-0000', 'wp-bonjour-hi-forms' ) ); ?>' },
                textarea: { label:'<?php echo esc_js( __( 'Message', 'wp-bonjour-hi-forms' ) ); ?>',           placeholder:'<?php echo esc_js( __( 'Write here…', 'wp-bonjour-hi-forms' ) ); ?>' },
                select:   { label:'<?php echo esc_js( __( 'Subject', 'wp-bonjour-hi-forms' ) ); ?>',           options:"<?php echo esc_js( __( "Option 1\nOption 2\nOption 3", 'wp-bonjour-hi-forms' ) ); ?>" },
                radio:    { label:'<?php echo esc_js( __( 'Choose an option', 'wp-bonjour-hi-forms' ) ); ?>',  options:"<?php echo esc_js( __( "Option 1\nOption 2", 'wp-bonjour-hi-forms' ) ); ?>" },
                checkbox: { label:'<?php echo esc_js( __( 'Options', 'wp-bonjour-hi-forms' ) ); ?>',           options:"<?php echo esc_js( __( "Option 1\nOption 2", 'wp-bonjour-hi-forms' ) ); ?>" },
                number:   { label:'<?php echo esc_js( __( 'Number', 'wp-bonjour-hi-forms' ) ); ?>',            placeholder:'0', min:'', max:'' },
                date:     { label:'<?php echo esc_js( __( 'Date', 'wp-bonjour-hi-forms' ) ); ?>' },
                file:     { label:'<?php echo esc_js( __( 'File', 'wp-bonjour-hi-forms' ) ); ?>',            accept:'', max_size:5 },
                stars:    { label:'<?php echo esc_js( __( 'Rating', 'wp-bonjour-hi-forms' ) ); ?>' },
                lgpd:     { label:'<?php echo esc_js( __( 'Privacy consent', 'wp-bonjour-hi-forms' ) ); ?>',   lgpd_text:'<?php echo esc_js( __( 'I agree to the <a href="#" target="_blank">Privacy Policy</a>', 'wp-bonjour-hi-forms' ) ); ?>' }
            };
            return defs[type] || { label:'<?php echo esc_js( __( 'Field', 'wp-bonjour-hi-forms' ) ); ?>' };
        }

        function syncFieldData(el) {
            var f = fields.find(function(f){ return f.id === el.dataset.id; });
            if (!f) return;
            el.querySelectorAll('[data-key]').forEach(function(inp){
                if (inp.type === 'checkbox') f[inp.dataset.key] = inp.checked;
                else f[inp.dataset.key] = inp.value;
            });
        }

        function updateEmptyState() {
            var hasItems = area.querySelectorAll('.mif-field-item').length > 0;
            area.classList.toggle('empty', !hasItems);
        }

        function rebuildFieldsArray() {
            var items = area.querySelectorAll('.mif-field-item');
            var newOrder = [];
            items.forEach(function(it){
                var f = fields.find(function(f){ return f.id === it.dataset.id; });
                if (f) newOrder.push(f);
            });
            fields = newOrder;
        }

        /* ── Drag & Drop — handle-only, pointer events ─────────── */
        function initDragOnHandle(handle, el) {

            handle.addEventListener('mousedown', function(e) {
                /* Only start drag on left click on the handle itself */
                if (e.button !== 0) return;
                e.preventDefault(); // prevent text selection

                var startY    = e.clientY;
                var moved     = false;
                var clone     = null;
                var placeholder = null;

                function onMouseMove(ev) {
                    if (!moved && Math.abs(ev.clientY - startY) < 5) return;

                    if (!moved) {
                        moved = true;
                        dragSrc = el;

                        /* Create a visual ghost */
                        clone = el.cloneNode(true);
                        clone.style.cssText = 'position:fixed;z-index:9999;pointer-events:none;'
                            + 'width:' + el.offsetWidth + 'px;opacity:.85;'
                            + 'box-shadow:0 8px 24px rgba(0,0,0,.18);'
                            + 'border:2px solid #0072ff;border-radius:8px;background:#fff;';
                        document.body.appendChild(clone);

                        /* Placeholder keeps the space */
                        placeholder = document.createElement('div');
                        placeholder.className = 'mif-field-placeholder';
                        placeholder.style.cssText = 'height:' + el.offsetHeight + 'px;'
                            + 'border:2px dashed #0072ff;border-radius:8px;'
                            + 'background:rgba(0,114,255,.05);margin-bottom:8px;transition:none;';
                        el.parentNode.insertBefore(placeholder, el);
                        el.classList.add('is-dragging');
                        el.style.display = 'none';
                    }

                    /* Move ghost */
                    clone.style.left = (ev.clientX - 20) + 'px';
                    clone.style.top  = (ev.clientY - 20) + 'px';

                    /* Find item under cursor and reposition placeholder */
                    var items = area.querySelectorAll('.mif-field-item:not(.is-dragging)');
                    var inserted = false;
                    items.forEach(function(item){
                        var r = item.getBoundingClientRect();
                        if (ev.clientY < r.top + r.height / 2) {
                            if (!inserted) {
                                area.insertBefore(placeholder, item);
                                inserted = true;
                            }
                        }
                    });
                    if (!inserted) {
                        area.appendChild(placeholder);
                    }
                }

                function onMouseUp() {
                    document.removeEventListener('mousemove', onMouseMove);
                    document.removeEventListener('mouseup',  onMouseUp);

                    if (!moved) return;

                    /* Place real item where placeholder is */
                    area.insertBefore(el, placeholder);
                    placeholder.remove();
                    clone.remove();
                    el.classList.remove('is-dragging');
                    el.style.display = '';
                    dragSrc = null;

                    /* Sync array order */
                    rebuildFieldsArray();
                    updateEmptyState();
                }

                document.addEventListener('mousemove', onMouseMove);
                document.addEventListener('mouseup',  onMouseUp);
            });
        }

        /* ── Render a field card ────────────────────────────────── */
        function renderField(d) {
            var icons  = {text:'✏️',email:'📧',tel:'📞',textarea:'📝',select:'🔽',radio:'🔘',checkbox:'☑️',number:'🔢',date:'📅',file:'📎',stars:'⭐',lgpd:'🔒'};
            var labels = {text:'<?php echo esc_js( __( 'Text', 'wp-bonjour-hi-forms' ) ); ?>',email:'<?php echo esc_js( __( 'Email', 'wp-bonjour-hi-forms' ) ); ?>',tel:'<?php echo esc_js( __( 'Phone', 'wp-bonjour-hi-forms' ) ); ?>',textarea:'<?php echo esc_js( __( 'Long text', 'wp-bonjour-hi-forms' ) ); ?>',select:'Select',radio:'Radio',checkbox:'Checkbox',number:'<?php echo esc_js( __( 'Number', 'wp-bonjour-hi-forms' ) ); ?>',date:'<?php echo esc_js( __( 'Date', 'wp-bonjour-hi-forms' ) ); ?>',file:'<?php echo esc_js( __( 'File', 'wp-bonjour-hi-forms' ) ); ?>',stars:'<?php echo esc_js( __( 'Rating', 'wp-bonjour-hi-forms' ) ); ?>',lgpd:'<?php echo esc_js( __( 'Privacy consent', 'wp-bonjour-hi-forms' ) ); ?>'};

            var el      = document.createElement('div');
            el.className= 'mif-field-item';
            el.dataset.id = d.id;

            var extra = '';
            if (['select','radio','checkbox'].includes(d.type)) {
                extra += '<div class="mif-field-inputs single"><label><?php echo esc_js( __( 'Options (one per line)', 'wp-bonjour-hi-forms' ) ); ?>'
                    + '<textarea data-key="options" rows="3">' + esc(d.options||'') + '</textarea></label></div>';
            }
            if (d.type === 'file') {
                extra += '<div class="mif-field-inputs">'
                    + '<label><?php echo esc_js( __( 'Accepted types (e.g. .pdf,.jpg)', 'wp-bonjour-hi-forms' ) ); ?><input type="text" data-key="accept" value="'+esc(d.accept||'')+'"></label>'
                    + '<label><?php echo esc_js( __( 'Max size (MB)', 'wp-bonjour-hi-forms' ) ); ?><input type="number" data-key="max_size" value="'+(d.max_size||5)+'" min="1" max="50"></label>'
                    + '</div>';
            }
            if (d.type === 'number') {
                extra += '<div class="mif-field-inputs">'
                    + '<label><?php echo esc_js( __( 'Min', 'wp-bonjour-hi-forms' ) ); ?><input type="text" data-key="min" value="'+esc(d.min||'')+'"></label>'
                    + '<label><?php echo esc_js( __( 'Max', 'wp-bonjour-hi-forms' ) ); ?><input type="text" data-key="max" value="'+esc(d.max||'')+'"></label>'
                    + '</div>';
            }
            if (d.type === 'lgpd') {
                extra += '<div class="mif-field-inputs single"><label><?php echo esc_js( __( 'Text (HTML allowed)', 'wp-bonjour-hi-forms' ) ); ?>'
                    + '<textarea data-key="lgpd_text">' + esc(d.lgpd_text||'') + '</textarea></label></div>';
            }

            var hasPlaceholder = ['text','email','tel','textarea','number'].includes(d.type);

            el.innerHTML =
                '<span class="mif-field-handle" title="<?php echo esc_js( __( 'Drag to reorder', 'wp-bonjour-hi-forms' ) ); ?>">⠿</span>'
                + '<div class="mif-field-body">'
                +   '<span class="mif-field-tag">' + (icons[d.type]||'📋') + ' ' + (labels[d.type]||d.type) + '</span>'
                +   '<div class="mif-field-inputs">'
                +     '<label><?php echo esc_js( __( 'Label', 'wp-bonjour-hi-forms' ) ); ?><input type="text" data-key="label" value="'+esc(d.label||'')+'"></label>'
                +     (hasPlaceholder ? '<label><?php echo esc_js( __( 'Placeholder', 'wp-bonjour-hi-forms' ) ); ?><input type="text" data-key="placeholder" value="'+esc(d.placeholder||'')+'"></label>' : '')
                +   '</div>'
                +   extra
                +   (d.type !== 'lgpd' ? '<label class="mif-req-toggle"><input type="checkbox" data-key="required"'+(d.required?' checked':'')+'>  <?php echo esc_js( __( 'Required field', 'wp-bonjour-hi-forms' ) ); ?></label>' : '')
                + '</div>'
                + '<button type="button" class="mif-field-del" title="<?php echo esc_js( __( 'Remove field', 'wp-bonjour-hi-forms' ) ); ?>">✕</button>';

            /* Input sync */
            el.querySelectorAll('[data-key]').forEach(function(inp){
                inp.addEventListener('change', function(){
                    var f = fields.find(function(f){ return f.id === d.id; });
                    if (!f) return;
                    if (this.type === 'checkbox') f[this.dataset.key] = this.checked;
                    else f[this.dataset.key] = this.value;
                });
                inp.addEventListener('input', function(){
                    var f = fields.find(function(f){ return f.id === d.id; });
                    if (!f) return;
                    if (this.type !== 'checkbox') f[this.dataset.key] = this.value;
                });
            });

            /* Delete */
            el.querySelector('.mif-field-del').addEventListener('click', function(e){
                e.stopPropagation();
                fields = fields.filter(function(f){ return f.id !== d.id; });
                el.remove();
                updateEmptyState();
            });

            /* Drag — only from handle */
            var handle = el.querySelector('.mif-field-handle');
            initDragOnHandle(handle, el);

            area.appendChild(el);
        }

        function addField(type, data) {
            var d = data || Object.assign({ id:uid(), type:type, required:false }, getFieldDef(type));
            if (!d.id) d.id = uid();
            if (!data) fields.push(d); // don't double-push on init
            renderField(d);
            updateEmptyState();
        }

        /* Init existing fields */
        if (fields.length) {
            fields.forEach(function(d){ renderField(d); });
        } else {
            area.classList.add('empty');
        }

        /* Type palette buttons */
        document.querySelectorAll('.mif-field-type-btn').forEach(function(btn){
            btn.addEventListener('click', function(){
                addField(this.dataset.type);
            });
        });

        /* Save button */
        if (saveBtn) {
            saveBtn.addEventListener('click', function(){
                /* Sync all inputs before saving */
                area.querySelectorAll('.mif-field-item').forEach(function(el){
                    syncFieldData(el);
                });
                rebuildFieldsArray();

                var btn = this;
                btn.disabled = true;
                btn.textContent = 'Salvando…';

                fetch(ajaxUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'action=mif_save_fields&nonce=' + nonce
                        + '&form_id=' + formId
                        + '&fields=' + encodeURIComponent(JSON.stringify(fields))
                })
                .then(function(r){ return r.json(); })
                .then(function(d){
                    btn.disabled = false;
                    btn.textContent = '💾 Salvar campos';
                    if (d.success) {
                        status.textContent = '✓ ' + d.data.count + ' campo(s) salvos';
                        status.style.opacity = 1;
                        setTimeout(function(){ status.style.opacity = 0; }, 3000);
                    } else {
                        status.textContent = '❌ Erro ao salvar';
                        status.style.color = '#ef4444';
                        status.style.opacity = 1;
                    }
                })
                .catch(function(){
                    btn.disabled = false;
                    btn.textContent = '💾 Salvar campos';
                    status.textContent = '❌ Erro de conexão';
                    status.style.color = '#ef4444';
                    status.style.opacity = 1;
                });
            });
        }

        /* Form tipo toggle */
        document.querySelectorAll('.mif-tipo-btn').forEach(function(btn){
            btn.addEventListener('click', function(){
                document.querySelectorAll('.mif-tipo-btn').forEach(function(b){
                    b.classList.remove('active');
                });
                this.classList.add('active');
                var tipoHidden = document.getElementById('mif_tipo');
                if (tipoHidden) tipoHidden.value = this.dataset.tipo;
                fetch(ajaxUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'action=mif_save_tipo&nonce=' + nonce
                        + '&form_id=' + formId
                        + '&tipo=' + this.dataset.tipo
                });
            });
        });

    })();
    </script>
    <?php
} );



/* ══════════════════════════════════════════════════════════════════
   DASHBOARD WIDGET — Painel > Início
══════════════════════════════════════════════════════════════════ */

add_action( 'wp_dashboard_setup', function () {
    if ( ! current_user_can('manage_options') ) return;
    wp_add_dashboard_widget(
        'mif_dashboard_widget',
        '📬 WP Bonjour Hi Forms',
        'mif_render_dashboard_widget',
        'mif_dashboard_widget_config'
    );
} );

/* Move widget to the top of the dashboard, column 1 */
add_filter( 'wp_dashboard_setup', function () {
    global $wp_meta_boxes;
    if ( ! isset($wp_meta_boxes['dashboard']['normal']['core']['mif_dashboard_widget']) ) return;
    $widget = $wp_meta_boxes['dashboard']['normal']['core']['mif_dashboard_widget'];
    unset($wp_meta_boxes['dashboard']['normal']['core']['mif_dashboard_widget']);
    $wp_meta_boxes['dashboard']['normal']['core'] = array_merge(
        ['mif_dashboard_widget' => $widget],
        $wp_meta_boxes['dashboard']['normal']['core']
    );
}, 20 );

/* "Screen Options" toggle handler — uses WP's built-in widget show/hide via user meta automatically */
if ( ! function_exists( 'mif_render_dashboard_widget' ) ) {
function mif_render_dashboard_widget() {
    global $wpdb;
    $table = $wpdb->prefix . MIF_TABLE;

    if ( isset($_GET['mif_dw_period']) ) {
        $period = sanitize_text_field( $_GET['mif_dw_period'] );
        if ( in_array($period, ['7','30']) ) {
            update_user_meta( get_current_user_id(), 'mif_dw_period', $period );
        }
    } else {
        $period = get_user_meta( get_current_user_id(), 'mif_dw_period', true ) ?: '7';
    }
    if ( ! in_array($period, ['7','30']) ) $period = '7';

    $since      = date('Y-m-d H:i:s', strtotime("-{$period} days"));
    $since_prev = date('Y-m-d H:i:s', strtotime("-" . ($period*2) . " days"));

    $total  = (int) $wpdb->get_var( $wpdb->prepare("SELECT COUNT(*) FROM {$table} WHERE data_envio >= %s", $since) );
    $sent   = (int) $wpdb->get_var( $wpdb->prepare("SELECT COUNT(*) FROM {$table} WHERE data_envio >= %s AND status='sent'", $since) );
    $spam   = (int) $wpdb->get_var( $wpdb->prepare("SELECT COUNT(*) FROM {$table} WHERE data_envio >= %s AND status IN ('spam','blocked')", $since) );
    $today  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE DATE(data_envio) = CURDATE()" );
    $total_all = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );

    $prev_total = (int) $wpdb->get_var( $wpdb->prepare(
        "SELECT COUNT(*) FROM {$table} WHERE data_envio >= %s AND data_envio < %s", $since_prev, $since
    ) );
    $trend = $prev_total > 0 ? round( ($total - $prev_total) / $prev_total * 100, 1 ) : null;

    /* Visitor count — only if a known analytics plugin/table is detected */
    $visitor_count = null;
    $visitor_label = '';
    if ( $wpdb->get_var("SHOW TABLES LIKE '{$wpdb->prefix}statistics_visitor'") ) {
        // WP Statistics plugin
        $visitor_count = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}statistics_visitor WHERE last_counter >= %s",
            date('Y-m-d', strtotime("-{$period} days"))
        ) );
        $visitor_label = 'WP Statistics';
    } elseif ( function_exists('jetpack_stats_get_views') ) {
        $visitor_label = 'Jetpack Stats';
    }

    $logs_url   = admin_url('admin.php?page=mif-logs');
    $forms_url  = admin_url('admin.php?page=mif-forms');
    $reports_url= admin_url('admin.php?page=mif-reports');
    ?>
    <style>
        #mif_dashboard_widget .inside{margin:0;padding:0;}
        .mif-dw-wrap{font-family:-apple-system,sans-serif;}
        .mif-dw-tabs{display:flex;gap:6px;padding:12px 12px 0;}
        .mif-dw-tab{font-size:11px;padding:4px 12px;border-radius:14px;text-decoration:none;color:#64748b;background:#f1f5f9;font-weight:600;}
        .mif-dw-tab.active{background:#0072ff;color:#fff;}
        .mif-dw-kpis{display:grid;grid-template-columns:repeat(4,1fr);gap:8px;padding:12px;}
        .mif-dw-kpi{text-align:center;padding:10px 4px;border-radius:8px;background:#f8fafc;}
        .mif-dw-kpi .num{font-size:1.5rem;font-weight:700;color:#0072ff;line-height:1;}
        .mif-dw-kpi .num.green{color:#059669;}
        .mif-dw-kpi .num.amber{color:#d97706;}
        .mif-dw-kpi .num.gray{color:#475569;}
        .mif-dw-kpi .lbl{font-size:10px;color:#94a3b8;text-transform:uppercase;letter-spacing:.05em;margin-top:3px;}
        .mif-dw-trend{font-size:11px;text-align:center;padding:0 12px 8px;color:#64748b;}
        .mif-dw-trend .up{color:#059669;font-weight:600;}
        .mif-dw-trend .down{color:#dc2626;font-weight:600;}
        .mif-dw-actions{display:flex;gap:8px;padding:12px;border-top:1px solid #f1f5f9;}
        .mif-dw-btn{flex:1;text-align:center;font-size:12px;font-weight:600;padding:8px 10px;border-radius:7px;text-decoration:none;}
        .mif-dw-btn.primary{background:#0072ff;color:#fff;}
        .mif-dw-btn.secondary{background:#f1f5f9;color:#374151;}
        .mif-dw-visitor-note{font-size:10.5px;color:#94a3b8;text-align:center;padding:0 12px 10px;}
        .mif-dw-empty{padding:24px 16px;text-align:center;color:#94a3b8;font-size:12px;}
    </style>
    <div class="mif-dw-wrap">
        <div class="mif-dw-tabs">
            <a href="<?php echo esc_url(add_query_arg('mif_dw_period','7')); ?>#mif_dashboard_widget" class="mif-dw-tab <?php echo $period==='7'?'active':''; ?>"><?php esc_html_e( '7 days', 'wp-bonjour-hi-forms' ); ?></a>
            <a href="<?php echo esc_url(add_query_arg('mif_dw_period','30')); ?>#mif_dashboard_widget" class="mif-dw-tab <?php echo $period==='30'?'active':''; ?>"><?php esc_html_e( '30 days', 'wp-bonjour-hi-forms' ); ?></a>
        </div>

        <?php if ( $total_all === 0 ): ?>
            <div class="mif-dw-empty"><?php echo wp_kses( __( 'No messages received yet.<br>Add a form using <code>[formulario_contato]</code>.', 'wp-bonjour-hi-forms' ), ['br'=>[],'code'=>[]] ); ?></div>
        <?php else: ?>
        <div class="mif-dw-kpis">
            <div class="mif-dw-kpi">
                <div class="num"><?php echo number_format($total); ?></div>
                <div class="lbl"><?php echo sprintf( esc_html__( 'Messages (%sd)', 'wp-bonjour-hi-forms' ), $period ); ?></div>
            </div>
            <div class="mif-dw-kpi">
                <div class="num green"><?php echo number_format($sent); ?></div>
                <div class="lbl"><?php esc_html_e( 'Deliverable', 'wp-bonjour-hi-forms' ); ?></div>
            </div>
            <div class="mif-dw-kpi">
                <div class="num amber"><?php echo number_format($spam); ?></div>
                <div class="lbl"><?php esc_html_e( 'Spam blocked', 'wp-bonjour-hi-forms' ); ?></div>
            </div>
            <div class="mif-dw-kpi">
                <div class="num gray"><?php echo number_format($today); ?></div>
                <div class="lbl"><?php esc_html_e( 'Today', 'wp-bonjour-hi-forms' ); ?></div>
            </div>
        </div>

        <?php if ( $trend !== null ): ?>
        <div class="mif-dw-trend">
            <?php if ( $trend > 0 ): ?>
                <span class="up">▲ <?php echo abs($trend); ?>%</span> <?php echo sprintf( esc_html__( 'vs. previous %s days', 'wp-bonjour-hi-forms' ), $period ); ?>
            <?php elseif ( $trend < 0 ): ?>
                <span class="down">▼ <?php echo abs($trend); ?>%</span> <?php echo sprintf( esc_html__( 'vs. previous %s days', 'wp-bonjour-hi-forms' ), $period ); ?>
            <?php else: ?>
                <?php esc_html_e( 'Steady vs. previous period', 'wp-bonjour-hi-forms' ); ?>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if ( $visitor_count !== null ): ?>
        <div class="mif-dw-trend" style="padding-top:0;">
            👥 <strong><?php echo number_format($visitor_count); ?></strong> <?php esc_html_e( 'visitors', 'wp-bonjour-hi-forms' ); ?> (<?php echo esc_html($visitor_label); ?>)
        </div>
        <?php elseif ( $visitor_label ): ?>
        <div class="mif-dw-visitor-note">📊 <?php echo sprintf( esc_html__( '%s detected — visitor data unavailable in this query.', 'wp-bonjour-hi-forms' ), esc_html($visitor_label) ); ?></div>
        <?php else: ?>
        <div class="mif-dw-visitor-note">💡 <?php echo sprintf( wp_kses( __( 'Install <a href="%s">WP Statistics</a> (free) to see visitors here.', 'wp-bonjour-hi-forms' ), ['a'=>['href'=>[]]] ), esc_url(admin_url('plugin-install.php?s=wp-statistics&tab=search&type=term')) ); ?></div>
        <?php endif; ?>

        <?php endif; ?>

        <div class="mif-dw-actions">
            <a href="<?php echo esc_url($logs_url); ?>" class="mif-dw-btn primary">📋 <?php esc_html_e( 'View messages', 'wp-bonjour-hi-forms' ); ?></a>
            <a href="<?php echo esc_url($reports_url); ?>" class="mif-dw-btn secondary">📊 <?php esc_html_e( 'Reports', 'wp-bonjour-hi-forms' ); ?></a>
        </div>
    </div>
    <?php
}
}

/* Screen Options panel for this widget (appears under "Screen Options" top-right tab) */
if ( ! function_exists( 'mif_dashboard_widget_config' ) ) {
function mif_dashboard_widget_config() {
    // Reserved for future per-widget settings (kept minimal per WP dashboard widget API)
    echo '<p style="font-size:12px;color:#64748b;">' . esc_html__( 'Displays total messages received by forms and quick links to logs. Use the tabs above to switch between 7 and 30 days.', 'wp-bonjour-hi-forms' ) . '</p>';
}
}

/* ══════════════════════════════════════════════════════════════════
   MÓDULO DIGEST — Resumo semanal por e-mail
══════════════════════════════════════════════════════════════════ */

/* Register weekly cron interval if not exists */
add_filter( 'cron_schedules', function( $schedules ) {
    if ( ! isset($schedules['weekly']) ) {
        $schedules['weekly'] = [
            'interval' => 604800,
            'display'  => __('Once Weekly'),
        ];
    }
    return $schedules;
} );

/* Boot cron on plugins_loaded if active and not yet scheduled */
add_action( 'plugins_loaded', function() {
    if ( mif_get('digest_ativo') !== '1' ) return;
    if ( ! wp_next_scheduled('mif_send_digest') ) {
        $hour = (int) mif_get('digest_hora') ?: 8;
        $next = new DateTime('next monday', wp_timezone());
        $next->setTime($hour, 0, 0);
        wp_schedule_event( $next->getTimestamp(), 'weekly', 'mif_send_digest' );
    }
} );

/* Clear cron on deactivation */
register_deactivation_hook( __FILE__, function() {
    $ts = wp_next_scheduled('mif_send_digest');
    if ( $ts ) wp_unschedule_event( $ts, 'mif_send_digest' );
    $ts2 = wp_next_scheduled('mif_cleanup_logs');
    if ( $ts2 ) wp_unschedule_event( $ts2, 'mif_cleanup_logs' );
} );

/* ── Build digest data ───────────────────────────────────────────── */
if ( ! function_exists( 'mif_build_digest_data' ) ) {
function mif_build_digest_data( $days = 7 ) {
    global $wpdb;
    $table  = $wpdb->prefix . MIF_TABLE;
    $ftable = $wpdb->prefix . MIF_FORMS_TABLE;

    $since      = date('Y-m-d H:i:s', strtotime("-{$days} days"));
    $since_prev = date('Y-m-d H:i:s', strtotime("-" . ($days * 2) . " days"));

    /* Current period */
    $total   = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$table} WHERE data_envio >= %s", $since));
    $sent    = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$table} WHERE data_envio >= %s AND status='sent'", $since));
    $spam    = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$table} WHERE data_envio >= %s AND status IN ('spam','blocked')", $since));
    $error   = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$table} WHERE data_envio >= %s AND status='error'", $since));

    /* Previous period for comparison */
    $prev_total = (int)$wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$table} WHERE data_envio >= %s AND data_envio < %s",
        $since_prev, $since
    ));
    $trend = $prev_total > 0 ? round(($total - $prev_total) / $prev_total * 100, 1) : null;

    /* Per form breakdown */
    $per_form = $wpdb->get_results($wpdb->prepare(
        "SELECT f.nome, COUNT(l.id) as total,
                SUM(l.status='sent') as sent,
                SUM(l.status IN ('spam','blocked')) as spam
         FROM {$table} l
         LEFT JOIN {$ftable} f ON f.id = l.form_id
         WHERE l.data_envio >= %s
         GROUP BY l.form_id ORDER BY total DESC LIMIT 10",
        $since
    ));

    /* Top subjects */
    $top_subjects = $wpdb->get_results($wpdb->prepare(
        "SELECT assunto, COUNT(*) as total FROM {$table}
         WHERE data_envio >= %s AND status='sent' AND assunto != ''
         GROUP BY assunto ORDER BY total DESC LIMIT 5",
        $since
    ));

    /* Daily breakdown (last N days) */
    $daily = $wpdb->get_results($wpdb->prepare(
        "SELECT DATE(data_envio) as dia, COUNT(*) as total,
                SUM(status='sent') as sent
         FROM {$table} WHERE data_envio >= %s
         GROUP BY DATE(data_envio) ORDER BY dia ASC",
        $since
    ));

    return compact('days','total','sent','spam','error','trend','prev_total','per_form','top_subjects','daily','since');
}
}

/* ── Render HTML email ───────────────────────────────────────────── */
if ( ! function_exists( 'mif_render_digest_email' ) ) {
function mif_render_digest_email( array $d ) {
    $site      = get_bloginfo('name');
    $site_url  = get_bloginfo('url');
    $admin_url = admin_url('admin.php?page=mif-reports');
    $period    = $d['days'];
    $date_from = date_i18n( get_option('date_format'), strtotime("-{$period} days") );
    $date_to   = date_i18n( get_option('date_format') );

    $trend_html = '';
    if ( $d['trend'] !== null ) {
        if ( $d['trend'] > 0 ) {
            $trend_html = '<span style="color:#059669;font-weight:600;">▲ ' . sprintf( esc_html__( '%s%% vs previous period', 'wp-bonjour-hi-forms' ), abs($d['trend']) ) . '</span>';
        } elseif ( $d['trend'] < 0 ) {
            $trend_html = '<span style="color:#dc2626;font-weight:600;">▼ ' . sprintf( esc_html__( '%s%% vs previous period', 'wp-bonjour-hi-forms' ), abs($d['trend']) ) . '</span>';
        } else {
            $trend_html = '<span style="color:#6b7280;">= ' . esc_html__( 'steady', 'wp-bonjour-hi-forms' ) . '</span>';
        }
    }

    /* Per-form rows */
    $form_rows = '';
    if ( ! empty($d['per_form']) ) {
        foreach ( $d['per_form'] as $f ) {
            $name      = esc_html( $f->nome ?: __( 'Unnamed form', 'wp-bonjour-hi-forms' ) );
            $pct_spam  = $f->total > 0 ? round($f->spam / $f->total * 100) : 0;
            $bar_width = $d['total'] > 0 ? round((int)$f->total / $d['total'] * 120) : 0;
            $form_rows .= '<tr>
                <td style="padding:10px 16px;border-bottom:1px solid #f1f5f9;font-size:13px;color:#374151;">' . $name . '</td>
                <td style="padding:10px 16px;border-bottom:1px solid #f1f5f9;font-size:13px;color:#374151;text-align:center;"><strong>' . (int)$f->total . '</strong></td>
                <td style="padding:10px 16px;border-bottom:1px solid #f1f5f9;font-size:13px;color:#059669;text-align:center;">' . (int)$f->sent . '</td>
                <td style="padding:10px 16px;border-bottom:1px solid #f1f5f9;font-size:13px;text-align:center;">
                    <div style="background:#f1f5f9;border-radius:4px;height:6px;width:120px;display:inline-block;vertical-align:middle;">
                        <div style="background:#0072ff;height:6px;border-radius:4px;width:' . $bar_width . 'px;"></div>
                    </div>
                </td>
            </tr>';
        }
    } else {
        $form_rows = '<tr><td colspan="4" style="padding:16px;text-align:center;color:#94a3b8;font-size:13px;">' . esc_html__( 'No submissions in this period.', 'wp-bonjour-hi-forms' ) . '</td></tr>';
    }

    /* Top subjects */
    $subj_rows = '';
    if ( ! empty($d['top_subjects']) ) {
        foreach ( $d['top_subjects'] as $s ) {
            $pct = $d['sent'] > 0 ? round($s->total / $d['sent'] * 100) : 0;
            $subj_rows .= '<tr>
                <td style="padding:8px 16px;border-bottom:1px solid #f1f5f9;font-size:13px;color:#374151;">' . esc_html($s->assunto) . '</td>
                <td style="padding:8px 16px;border-bottom:1px solid #f1f5f9;font-size:13px;color:#374151;text-align:center;">' . (int)$s->total . '</td>
                <td style="padding:8px 16px;border-bottom:1px solid #f1f5f9;font-size:13px;color:#6b7280;text-align:center;">' . $pct . '%</td>
            </tr>';
        }
    }

    /* Delivery rate */
    $deliv = $d['total'] > 0 ? round($d['sent'] / $d['total'] * 100, 1) : 0;
    $spam_rate = $d['total'] > 0 ? round($d['spam'] / $d['total'] * 100, 1) : 0;

    ob_start(); ?>
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?php echo esc_html__( 'Form Summary', 'wp-bonjour-hi-forms' ); ?> — <?php echo esc_html($site); ?></title></head>
<body style="margin:0;padding:0;background:#f8fafc;font-family:'Helvetica Neue',Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f8fafc;padding:32px 16px;">
<tr><td align="center">
<table width="600" cellpadding="0" cellspacing="0" border="0" style="background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 4px 24px rgba(0,0,0,.08);">

  <!-- HEADER -->
  <tr><td style="background:linear-gradient(135deg,#0072ff 0%,#00c6ff 100%);padding:32px 40px;">
    <table width="100%"><tr>
      <td>
        <div style="font-size:11px;color:rgba(255,255,255,.75);text-transform:uppercase;letter-spacing:.1em;margin-bottom:6px;"><?php esc_html_e( 'Automatic summary', 'wp-bonjour-hi-forms' ); ?></div>
        <div style="font-size:24px;font-weight:700;color:#fff;line-height:1.2;">📊 <?php esc_html_e( 'Forms Report', 'wp-bonjour-hi-forms' ); ?></div>
        <div style="font-size:13px;color:rgba(255,255,255,.85);margin-top:6px;"><?php echo esc_html($site); ?> · <?php echo $date_from; ?> – <?php echo $date_to; ?></div>
      </td>
      <td align="right" style="vertical-align:top;">
        <div style="background:rgba(255,255,255,.2);border-radius:10px;padding:8px 14px;display:inline-block;">
          <div style="font-size:11px;color:rgba(255,255,255,.8);text-align:center;"><?php esc_html_e( 'Period', 'wp-bonjour-hi-forms' ); ?></div>
          <div style="font-size:22px;font-weight:700;color:#fff;text-align:center;"><?php echo $period; ?></div>
          <div style="font-size:11px;color:rgba(255,255,255,.8);text-align:center;"><?php esc_html_e( 'days', 'wp-bonjour-hi-forms' ); ?></div>
        </div>
      </td>
    </tr></table>
  </td></tr>

  <!-- KPI CARDS -->
  <tr><td style="padding:28px 40px 0;">
    <table width="100%" cellspacing="12" cellpadding="0">
    <tr>
      <td width="25%" style="background:#eff6ff;border-radius:12px;padding:18px;text-align:center;">
        <div style="font-size:28px;font-weight:700;color:#0072ff;"><?php echo number_format($d['total']); ?></div>
        <div style="font-size:11px;color:#64748b;text-transform:uppercase;letter-spacing:.07em;margin-top:4px;"><?php esc_html_e( 'Total', 'wp-bonjour-hi-forms' ); ?></div>
        <div style="font-size:11px;margin-top:4px;"><?php echo $trend_html; ?></div>
      </td>
      <td width="25%" style="background:#f0fdf4;border-radius:12px;padding:18px;text-align:center;">
        <div style="font-size:28px;font-weight:700;color:#059669;"><?php echo number_format($d['sent']); ?></div>
        <div style="font-size:11px;color:#64748b;text-transform:uppercase;letter-spacing:.07em;margin-top:4px;"><?php esc_html_e( 'Sent', 'wp-bonjour-hi-forms' ); ?></div>
        <div style="font-size:11px;color:#059669;margin-top:4px;"><?php echo sprintf( esc_html__( '%s%% delivered', 'wp-bonjour-hi-forms' ), $deliv ); ?></div>
      </td>
      <td width="25%" style="background:#fffbeb;border-radius:12px;padding:18px;text-align:center;">
        <div style="font-size:28px;font-weight:700;color:#d97706;"><?php echo number_format($d['spam']); ?></div>
        <div style="font-size:11px;color:#64748b;text-transform:uppercase;letter-spacing:.07em;margin-top:4px;"><?php esc_html_e( 'Spam/Blocked', 'wp-bonjour-hi-forms' ); ?></div>
        <div style="font-size:11px;color:#d97706;margin-top:4px;"><?php echo sprintf( esc_html__( '%s%% of total', 'wp-bonjour-hi-forms' ), $spam_rate ); ?></div>
      </td>
      <td width="25%" style="background:#fef2f2;border-radius:12px;padding:18px;text-align:center;">
        <div style="font-size:28px;font-weight:700;color:#dc2626;"><?php echo number_format($d['error']); ?></div>
        <div style="font-size:11px;color:#64748b;text-transform:uppercase;letter-spacing:.07em;margin-top:4px;"><?php esc_html_e( 'Errors', 'wp-bonjour-hi-forms' ); ?></div>
        <div style="font-size:11px;color:#94a3b8;margin-top:4px;"><?php esc_html_e( 'SMTP failures', 'wp-bonjour-hi-forms' ); ?></div>
      </td>
    </tr>
    </table>
  </td></tr>

  <!-- PER FORM -->
  <tr><td style="padding:28px 40px 0;">
    <div style="font-size:13px;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:#374151;margin-bottom:12px;"><?php esc_html_e( 'Performance by form', 'wp-bonjour-hi-forms' ); ?></div>
    <table width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;">
      <tr style="background:#f8fafc;">
        <th style="padding:10px 16px;text-align:left;font-size:11px;color:#64748b;text-transform:uppercase;letter-spacing:.06em;font-weight:600;"><?php esc_html_e( 'Form', 'wp-bonjour-hi-forms' ); ?></th>
        <th style="padding:10px 16px;text-align:center;font-size:11px;color:#64748b;text-transform:uppercase;letter-spacing:.06em;font-weight:600;"><?php esc_html_e( 'Total', 'wp-bonjour-hi-forms' ); ?></th>
        <th style="padding:10px 16px;text-align:center;font-size:11px;color:#64748b;text-transform:uppercase;letter-spacing:.06em;font-weight:600;"><?php esc_html_e( 'Sent', 'wp-bonjour-hi-forms' ); ?></th>
        <th style="padding:10px 16px;text-align:center;font-size:11px;color:#64748b;text-transform:uppercase;letter-spacing:.06em;font-weight:600;"><?php esc_html_e( 'Volume', 'wp-bonjour-hi-forms' ); ?></th>
      </tr>
      <?php echo $form_rows; ?>
    </table>
  </td></tr>

  <?php if ( ! empty($d['top_subjects']) ): ?>
  <!-- TOP SUBJECTS -->
  <tr><td style="padding:24px 40px 0;">
    <div style="font-size:13px;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:#374151;margin-bottom:12px;"><?php esc_html_e( 'Top subjects', 'wp-bonjour-hi-forms' ); ?></div>
    <table width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;">
      <tr style="background:#f8fafc;">
        <th style="padding:8px 16px;text-align:left;font-size:11px;color:#64748b;text-transform:uppercase;letter-spacing:.06em;font-weight:600;"><?php esc_html_e( 'Subject', 'wp-bonjour-hi-forms' ); ?></th>
        <th style="padding:8px 16px;text-align:center;font-size:11px;color:#64748b;text-transform:uppercase;letter-spacing:.06em;font-weight:600;"><?php esc_html_e( 'Count', 'wp-bonjour-hi-forms' ); ?></th>
        <th style="padding:8px 16px;text-align:center;font-size:11px;color:#64748b;text-transform:uppercase;letter-spacing:.06em;font-weight:600;">%</th>
      </tr>
      <?php echo $subj_rows; ?>
    </table>
  </td></tr>
  <?php endif; ?>

  <!-- CTA BUTTON -->
  <tr><td style="padding:28px 40px;">
    <table width="100%"><tr><td align="center">
      <a href="<?php echo esc_url($admin_url); ?>" style="display:inline-block;background:linear-gradient(135deg,#0072ff,#00c6ff);color:#fff;text-decoration:none;padding:14px 32px;border-radius:10px;font-size:14px;font-weight:700;letter-spacing:.02em;"><?php esc_html_e( 'View full report →', 'wp-bonjour-hi-forms' ); ?></a>
    </td></tr></table>
  </td></tr>

  <!-- FOOTER -->
  <tr><td style="background:#f8fafc;padding:20px 40px;border-top:1px solid #e2e8f0;">
    <table width="100%"><tr>
      <td style="font-size:11px;color:#94a3b8;">
        <?php echo wp_kses( __( 'Automatically sent by <strong>WP Bonjour Hi Forms</strong>', 'wp-bonjour-hi-forms' ), ['strong'=>[]] ); ?> · <a href="<?php echo esc_url($site_url); ?>" style="color:#0072ff;text-decoration:none;"><?php echo esc_html($site); ?></a>
      </td>
      <td align="right" style="font-size:11px;color:#94a3b8;">
        <a href="<?php echo esc_url(admin_url('options-general.php?page=wp-bonjour-hi-forms')); ?>" style="color:#94a3b8;"><?php esc_html_e( 'Manage digests', 'wp-bonjour-hi-forms' ); ?></a>
      </td>
    </tr></table>
  </td></tr>

</table>
</td></tr>
</table>
</body></html>
    <?php
    return ob_get_clean();
}
}

/* ── Send digest ─────────────────────────────────────────────────── */
if ( ! function_exists( 'mif_send_digest' ) ) {
function mif_send_digest() {
    if ( mif_get('digest_ativo') !== '1' ) return;

    $destinat_raw = mif_get('digest_destinat');
    if ( empty($destinat_raw) ) {
        $destinat_raw = mif_get('email_destino');
    }

    // Parse multiple recipients
    $recipients = array_filter( array_map( 'sanitize_email',
        array_map( 'trim', explode(',', $destinat_raw) )
    ) );
    if ( empty($recipients) ) return;

    $days = (int) mif_get('digest_periodo') ?: 7;
    $data = mif_build_digest_data($days);

    // Don't send if zero activity
    if ( $data['total'] === 0 ) return;

    $site    = get_bloginfo('name');
    $subject = sprintf( __( '[%1$s] %2$d-day Summary — %3$d contacts received', 'wp-bonjour-hi-forms' ), $site, $days, $data['total'] );
    $html    = mif_render_digest_email($data);

    $headers = [
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . $site . ' <' . mif_get('email_remetente') . '>',
    ];

    $ok = wp_mail( $recipients, $subject, $html, $headers );

    // Log the digest send
    update_option( 'mif_digest_last_sent', [
        'timestamp' => current_time('mysql'),
        'status'    => $ok ? 'sent' : 'error',
        'recipients'=> count($recipients),
        'total'     => $data['total'],
        'period'    => $days,
    ] );
}
}
add_action( 'mif_send_digest', 'mif_send_digest' );

/* ── Manual test send (admin) ────────────────────────────────────── */
add_action( 'admin_init', function() {
    if ( ! isset($_GET['mif_test_digest']) || ! current_user_can('manage_options') ) return;
    if ( ! check_admin_referer('mif_test_digest') ) return;
    mif_send_digest();
    wp_redirect( admin_url('options-general.php?page=wp-bonjour-hi-forms&digest_test=ok') );
    exit;
} );

/* ══════════════════════════════════════════════════════════════════
   MÓDULO CHAT IA — Atendimento inicial + captação de lead
══════════════════════════════════════════════════════════════════ */

/* ── Chamada unificada ao provedor de IA configurado ─────────────── */
if ( ! function_exists( 'mif_ai_chat_completion' ) ) {
function mif_ai_chat_completion( array $messages ) {
    $provider  = mif_get('ai_provider') ?: 'groq';
    $training  = mif_get('ai_training');
    $max_tok   = max(100, min(2000, (int)(mif_get('ai_max_tokens') ?: 600)));
    $temp      = round( (int)(mif_get('ai_temperature') ?: 40) / 100, 2 );

    $system_msg    = [ 'role' => 'system', 'content' => $training ];
    $full_messages = array_merge( [$system_msg], $messages );

    switch ( $provider ) {
        case 'cerebras':   return mif_ai_call_cerebras( $full_messages, $max_tok, $temp );
        case 'openrouter': return mif_ai_call_openrouter( $full_messages, $max_tok, $temp );
        case 'gemini':     return mif_ai_call_gemini( $full_messages, $max_tok, $temp );
        case 'openai':     return mif_ai_call_openai( $full_messages, $max_tok, $temp );
        case 'anthropic':  return mif_ai_call_anthropic( $full_messages, $max_tok, $temp );
        default:           return mif_ai_call_groq( $full_messages, $max_tok, $temp );
    }
}
}

/* ── Groq (gratuito) ──────────────────────────────────────────────── */
if ( ! function_exists( 'mif_ai_call_groq' ) ) {
function mif_ai_call_groq( array $messages, int $max_tokens = 600, float $temperature = 0.4 ) {
    $key   = mif_decrypt( mif_get('ai_groq_key') );
    $model = mif_get('ai_model_groq') ?: 'llama-3.3-70b-versatile';
    if ( empty($key) ) return ['error' => __( 'Groq API key is not configured.', 'wp-bonjour-hi-forms' )];

    $response = wp_remote_post( 'https://api.groq.com/openai/v1/chat/completions', [
        'headers'   => [ 'Content-Type' => 'application/json', 'Authorization' => 'Bearer ' . $key ],
        'body'      => wp_json_encode( compact('model','messages','max_tokens','temperature') ),
        'timeout'   => 20,
        'sslverify' => true,
    ]);

    if ( is_wp_error($response) ) return ['error' => $response->get_error_message()];
    $body = json_decode( wp_remote_retrieve_body($response), true );
    if ( isset($body['choices'][0]['message']['content']) ) return ['reply' => $body['choices'][0]['message']['content']];
    return ['error' => $body['error']['message'] ?? __( 'Groq error.', 'wp-bonjour-hi-forms' )];
}
}

/* ── OpenAI (pago) ────────────────────────────────────────────────── */
if ( ! function_exists( 'mif_ai_call_openai' ) ) {
function mif_ai_call_openai( array $messages, int $max_tokens = 600, float $temperature = 0.4 ) {
    $key   = mif_decrypt( mif_get('ai_openai_key') );
    $model = mif_get('ai_model_openai') ?: 'gpt-4o-mini';
    if ( empty($key) ) return ['error' => __( 'OpenAI API key is not configured.', 'wp-bonjour-hi-forms' )];

    $response = wp_remote_post( 'https://api.openai.com/v1/chat/completions', [
        'headers'   => [ 'Content-Type' => 'application/json', 'Authorization' => 'Bearer ' . $key ],
        'body'      => wp_json_encode( compact('model','messages','max_tokens','temperature') ),
        'timeout'   => 20,
        'sslverify' => true,
    ]);

    if ( is_wp_error($response) ) return ['error' => $response->get_error_message()];
    $body = json_decode( wp_remote_retrieve_body($response), true );
    if ( isset($body['choices'][0]['message']['content']) ) return ['reply' => $body['choices'][0]['message']['content']];
    return ['error' => $body['error']['message'] ?? __( 'OpenAI error.', 'wp-bonjour-hi-forms' )];
}
}

/* ── Google Gemini (gratuito com cota) ────────────────────────────── */
if ( ! function_exists( 'mif_ai_call_gemini' ) ) {
function mif_ai_call_gemini( array $messages, int $max_tokens = 600, float $temperature = 0.4 ) {
    $key = mif_decrypt( mif_get('ai_gemini_key') );
    if ( empty($key) ) return ['error' => __( 'Gemini API key is not configured.', 'wp-bonjour-hi-forms' )];

    // Convert OpenAI-style messages to Gemini format
    $system = '';
    $contents = [];
    foreach ( $messages as $m ) {
        if ( $m['role'] === 'system' ) { $system = $m['content']; continue; }
        $contents[] = [
            'role'  => $m['role'] === 'assistant' ? 'model' : 'user',
            'parts' => [ ['text' => $m['content']] ],
        ];
    }

    $model = mif_get('ai_model_gemini') ?: 'gemini-2.5-flash';
    $url   = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . $key;
    $body = [ 'contents' => $contents ];
    if ( $system ) {
        $body['systemInstruction'] = [ 'parts' => [ ['text' => $system] ] ];
    }

    $response = wp_remote_post( $url, [
        'headers'   => ['Content-Type' => 'application/json'],
        'body'      => wp_json_encode($body),
        'timeout'   => 20,
        'sslverify' => true,
    ]);

    if ( is_wp_error($response) ) return ['error' => $response->get_error_message()];
    $data = json_decode( wp_remote_retrieve_body($response), true );
    if ( isset($data['candidates'][0]['content']['parts'][0]['text']) ) {
        return ['reply' => $data['candidates'][0]['content']['parts'][0]['text']];
    }
    return ['error' => $data['error']['message'] ?? __( 'Unknown Gemini error.', 'wp-bonjour-hi-forms' )];
}
}


if ( ! function_exists( 'mif_ai_call_cerebras' ) ) {
function mif_ai_call_cerebras( array $messages, int $max_tokens = 600, float $temperature = 0.4 ) {
    $key   = mif_decrypt( mif_get('ai_cerebras_key') );
    $model = mif_get('ai_model_cerebras') ?: 'llama-3.3-70b';
    if ( empty($key) ) return ['error' => __( 'Cerebras API key is not configured.', 'wp-bonjour-hi-forms' )];

    $response = wp_remote_post( 'https://api.cerebras.ai/v1/chat/completions', [
        'headers'   => [ 'Content-Type' => 'application/json', 'Authorization' => 'Bearer ' . $key ],
        'body'      => wp_json_encode( compact('model','messages','max_tokens','temperature') ),
        'timeout'   => 20,
        'sslverify' => true,
    ]);

    if ( is_wp_error($response) ) return ['error' => $response->get_error_message()];
    $body = json_decode( wp_remote_retrieve_body($response), true );
    if ( isset($body['choices'][0]['message']['content']) ) return ['reply' => $body['choices'][0]['message']['content']];
    return ['error' => $body['error']['message'] ?? __( 'Cerebras error.', 'wp-bonjour-hi-forms' )];
}
}

if ( ! function_exists( 'mif_ai_call_openrouter' ) ) {
function mif_ai_call_openrouter( array $messages, int $max_tokens = 600, float $temperature = 0.4 ) {
    $key   = mif_decrypt( mif_get('ai_openrouter_key') );
    $model = mif_get('ai_model_openrouter');
    if ( empty($key) )   return ['error' => __( 'OpenRouter API key is not configured.', 'wp-bonjour-hi-forms' )];
    if ( empty($model) ) return ['error' => __( 'Select an OpenRouter model in settings.', 'wp-bonjour-hi-forms' )];

    $response = wp_remote_post( 'https://openrouter.ai/api/v1/chat/completions', [
        'headers'   => [
            'Content-Type'  => 'application/json',
            'Authorization' => 'Bearer ' . $key,
            'HTTP-Referer'  => get_bloginfo('url'),
            'X-Title'       => get_bloginfo('name'),
        ],
        'body'      => wp_json_encode( compact('model','messages','max_tokens','temperature') ),
        'timeout'   => 25,
        'sslverify' => true,
    ]);

    if ( is_wp_error($response) ) return ['error' => $response->get_error_message()];
    $code = wp_remote_retrieve_response_code($response);
    $body = json_decode( wp_remote_retrieve_body($response), true );
    if ( $code === 404 ) return ['error' => __( 'Model not found on OpenRouter. The :free model catalog changes frequently — please select another model.', 'wp-bonjour-hi-forms' )];
    if ( isset($body['choices'][0]['message']['content']) ) return ['reply' => $body['choices'][0]['message']['content']];
    return ['error' => $body['error']['message'] ?? __( 'OpenRouter error.', 'wp-bonjour-hi-forms' )];
}
}

if ( ! function_exists( 'mif_ai_call_anthropic' ) ) {
function mif_ai_call_anthropic( array $messages, int $max_tokens = 600, float $temperature = 0.4 ) {
    $key   = mif_decrypt( mif_get('ai_anthropic_key') );
    $model = mif_get('ai_model_anthropic') ?: 'claude-haiku-4-5';
    if ( empty($key) ) return ['error' => __( 'Anthropic API key is not configured.', 'wp-bonjour-hi-forms' )];

    // Extract system prompt (sent separately for Anthropic)
    $system   = '';
    $chat_msgs = [];
    foreach ( $messages as $m ) {
        if ( $m['role'] === 'system' ) { $system = $m['content']; continue; }
        $chat_msgs[] = $m;
    }

    $body_data = [ 'model' => $model, 'max_tokens' => $max_tokens, 'temperature' => $temperature, 'messages' => $chat_msgs ];
    if ( $system ) $body_data['system'] = $system;

    $response = wp_remote_post( 'https://api.anthropic.com/v1/messages', [
        'headers'   => [
            'Content-Type'      => 'application/json',
            'x-api-key'         => $key,
            'anthropic-version' => '2023-06-01',
        ],
        'body'      => wp_json_encode( $body_data ),
        'timeout'   => 25,
        'sslverify' => true,
    ]);

    if ( is_wp_error($response) ) return ['error' => $response->get_error_message()];
    $body = json_decode( wp_remote_retrieve_body($response), true );
    if ( isset($body['content'][0]['text']) ) return ['reply' => $body['content'][0]['text']];
    return ['error' => $body['error']['message'] ?? 'Erro na Anthropic.'];
}
}

/* OpenRouter: busca modelos gratuitos disponíveis em tempo real (cache 1h) */
if ( ! function_exists( 'mif_openrouter_free_models' ) ) {
function mif_openrouter_free_models() {
    $cached = get_transient('mif_openrouter_free_models');
    if ( $cached !== false ) return $cached;

    $key = mif_decrypt( mif_get('ai_openrouter_key') );
    if ( empty($key) ) return [];

    $response = wp_remote_get( 'https://openrouter.ai/api/v1/models', [
        'headers'   => [ 'Authorization' => 'Bearer ' . $key ],
        'timeout'   => 12,
        'sslverify' => true,
    ]);

    if ( is_wp_error($response) ) return [];
    $body = json_decode( wp_remote_retrieve_body($response), true );
    if ( empty($body['data']) ) return [];

    $free = [];
    foreach ( $body['data'] as $m ) {
        if ( isset($m['pricing']['prompt'], $m['pricing']['completion']) &&
             (float)$m['pricing']['prompt'] === 0.0 &&
             (float)$m['pricing']['completion'] === 0.0 ) {
            $free[] = [ 'id' => $m['id'], 'name' => $m['name'] ?? $m['id'], 'context' => $m['context_length'] ?? 0 ];
        }
    }

    usort($free, fn($a,$b) => $b['context'] <=> $a['context']);
    set_transient('mif_openrouter_free_models', $free, HOUR_IN_SECONDS);
    return $free;
}
}

/* AJAX: retorna modelos gratuitos do OpenRouter para o dropdown dinâmico */
add_action('wp_ajax_mif_openrouter_models', function() {
    if ( ! current_user_can('manage_options') ) wp_die('Forbidden', 403);
    check_ajax_referer('mif_ai_chat_nonce', 'nonce');
    delete_transient('mif_openrouter_free_models'); // força atualização
    $models = mif_openrouter_free_models();
    wp_send_json_success($models);
});

/* ── AJAX: enviar mensagem no chat ────────────────────────────────── */
add_action( 'wp_ajax_mif_ai_chat',        'mif_ai_chat_handler' );
add_action( 'wp_ajax_nopriv_mif_ai_chat', 'mif_ai_chat_handler' );

if ( ! function_exists( 'mif_ai_chat_handler' ) ) {
function mif_ai_chat_handler() {
    check_ajax_referer( 'mif_ai_chat_nonce', 'nonce' );

    if ( ! mif_check_rate_limit() ) {
        wp_send_json_error( __( 'Too many requests. Please wait a few minutes.', 'wp-bonjour-hi-forms' ) );
    }

    if ( mif_get('ai_chat_ativo') !== '1' ) wp_send_json_error( __( 'Chat is disabled.', 'wp-bonjour-hi-forms' ) );

    $history = json_decode( wp_unslash( $_POST['history'] ?? '[]' ), true );
    if ( ! is_array($history) ) $history = [];

    // Sanitize history
    $messages = [];
    foreach ( $history as $h ) {
        if ( ! isset($h['role'], $h['content']) ) continue;
        $role = in_array($h['role'], ['user','assistant']) ? $h['role'] : 'user';
        $messages[] = [ 'role' => $role, 'content' => sanitize_textarea_field($h['content']) ];
    }
    // Limit context window
    $messages = array_slice($messages, -16);

    $result = mif_ai_chat_completion( $messages );

    if ( isset($result['error']) ) {
        wp_send_json_error( $result['error'] );
    }
    wp_send_json_success( ['reply' => $result['reply']] );
}
}

/* ── AJAX: salvar lead capturado pelo chat ────────────────────────── */
add_action( 'wp_ajax_mif_ai_save_lead',        'mif_ai_save_lead_handler' );
add_action( 'wp_ajax_nopriv_mif_ai_save_lead', 'mif_ai_save_lead_handler' );

if ( ! function_exists( 'mif_ai_save_lead_handler' ) ) {
function mif_ai_save_lead_handler() {
    check_ajax_referer( 'mif_ai_chat_nonce', 'nonce' );

    if ( ! mif_check_rate_limit() ) {
        wp_send_json_error( __( 'Too many requests. Please wait a few minutes.', 'wp-bonjour-hi-forms' ) );
    }

    $nome     = sanitize_text_field( wp_unslash($_POST['nome']     ?? '') );
    $email    = sanitize_email(      wp_unslash($_POST['email']    ?? '') );
    $telefone = sanitize_text_field( wp_unslash($_POST['telefone'] ?? '') );
    $resumo   = sanitize_textarea_field( wp_unslash($_POST['resumo'] ?? '') );

    if ( empty($nome) && empty($email) && empty($telefone) ) {
        wp_send_json_error( __( 'Insufficient data.', 'wp-bonjour-hi-forms' ) );
    }

    global $wpdb;
    $wpdb->insert(
        $wpdb->prefix . MIF_LEADS_TABLE,
        [
            'form_id'  => 0,
            'nome'     => $nome,
            'email'    => $email,
            'telefone' => $telefone,
            'status'   => 'active',
            'origem'   => 'Chat IA — ' . sanitize_text_field($_SERVER['REQUEST_URI'] ?? ''),
            'campos'   => wp_json_encode(['resumo_conversa' => $resumo]),
        ],
        ['%d','%s','%s','%s','%s','%s','%s']
    );

    // Notify admin via Telegram/WhatsApp if configured (reuse existing functions)
    if ( mif_get('tg_ativo') === '1' && mif_get('tg_notif_admin') === '1' ) {
        $msg = "🤖 <b>NOVO LEAD — CHAT IA</b>\n━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
        $msg .= "👤 <b>Nome:</b> " . htmlspecialchars($nome) . "\n";
        if ($email)    $msg .= "📧 <b>E-mail:</b> " . htmlspecialchars($email) . "\n";
        if ($telefone) $msg .= "📞 <b>Telefone:</b> " . htmlspecialchars($telefone) . "\n";
        $msg .= "\n💬 <b>Resumo:</b>\n<i>" . htmlspecialchars(mb_substr($resumo,0,400)) . "</i>";
        mif_tg_send( mif_get('tg_chat_id'), $msg );
    }
    if ( mif_get('wa_ativo') === '1' && mif_get('wa_notif_admin') === '1' ) {
        $msg = mif_wa_format_admin( $nome, $email, $telefone, 'Chat IA', mb_substr($resumo,0,400) );
        mif_wa_send( mif_get('wa_numero_admin'), $msg );
    }

    wp_send_json_success();
}
}

/* ── Admin: enviar mensagem de teste para validar a API ───────────── */
add_action( 'admin_init', function() {
    if ( ! isset($_GET['mif_test_ai']) || ! current_user_can('manage_options') ) return;
    if ( ! check_admin_referer('mif_test_ai') ) return;
    $t0     = microtime(true);
    $result = mif_ai_chat_completion([ ['role'=>'user','content'=>'Responda apenas com "OK".'] ]);
    $ms     = round( (microtime(true) - $t0) * 1000 );
    if ( isset($result['error']) ) {
        wp_redirect( admin_url('options-general.php?page=wp-bonjour-hi-forms&ai_test=fail&ai_err=' . urlencode($result['error'])) );
    } else {
        $provider = mif_get('ai_provider') ?: 'groq';
        wp_redirect( admin_url('options-general.php?page=wp-bonjour-hi-forms&ai_test=ok&ai_ms=' . $ms . '&ai_prov=' . urlencode($provider)) );
    }
    exit;
} );

/* ── Front-end: AI Chat Bubble ────────────────────────────────────── */
add_action( 'wp_footer', function () {
    if ( mif_get('ai_chat_ativo') !== '1' ) return;

    $cor        = preg_match('/^#[0-9a-fA-F]{3,6}$/', mif_get('ai_bubble_cor') ?: '') ? mif_get('ai_bubble_cor') : '#7c3aed';
    $pos_right  = mif_get('ai_bubble_pos') !== 'left';
    $bot_nome   = esc_html( mif_get('ai_nome_bot') ?: __( 'Virtual Assistant', 'wp-bonjour-hi-forms' ) );
    $msg_inicial= esc_js( mif_get('ai_msg_inicial') ?: __( 'Hello! How can I help?', 'wp-bonjour-hi-forms' ) );
    $pedir_lead = mif_get('ai_pedir_lead') === '1';
    $oferecer_wa= mif_get('ai_oferecer_wa') === '1' && mif_get('wa_bubble_ativo') === '1' && ! empty(mif_get('wa_bubble_numero'));
    $wa_numero  = preg_replace('/\D/', '', mif_get('wa_bubble_numero') ?: mif_get('wa_numero_admin'));
    $nonce      = wp_create_nonce('mif_ai_chat_nonce');
    $ajax_url   = admin_url('admin-ajax.php');
    $offset     = mif_get('wa_bubble_ativo') === '1' ? '94px' : '24px'; // stack above WhatsApp bubble if both active
    $side       = $pos_right ? 'right:20px;' : 'left:20px;';
    $align      = $pos_right ? 'flex-end' : 'flex-start';
    ?>
    <style>
        #mif-ai-wrap{position:fixed;bottom:<?php echo $offset; ?>;<?php echo $side; ?>z-index:99998;display:flex;flex-direction:column;align-items:<?php echo $align; ?>;gap:10px;font-family:'Sora',Arial,sans-serif;}
        #mif-ai-btn{display:flex;align-items:center;gap:9px;background:<?php echo esc_attr($cor); ?>;color:#fff;border:none;border-radius:50px;padding:13px 18px;cursor:pointer;box-shadow:0 4px 20px rgba(0,0,0,.22);font-size:14px;font-weight:700;transition:transform .2s;}
        #mif-ai-btn:hover{transform:translateY(-2px);}
        #mif-ai-chat{display:none;background:#fff;border-radius:16px;width:330px;max-width:calc(100vw - 32px);box-shadow:0 8px 40px rgba(0,0,0,.18);overflow:hidden;}
        .mif-ai-head{background:<?php echo esc_attr($cor); ?>;padding:14px 16px;display:flex;align-items:center;gap:10px;}
        .mif-ai-avatar{width:36px;height:36px;border-radius:50%;background:rgba(255,255,255,.25);display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;}
        .mif-ai-head strong{color:#fff;font-size:.88rem;display:block;}
        .mif-ai-head span{color:rgba(255,255,255,.8);font-size:.7rem;}
        .mif-ai-close{margin-left:auto;background:none;border:none;color:rgba(255,255,255,.85);font-size:20px;cursor:pointer;}
        .mif-ai-body{height:340px;overflow-y:auto;padding:14px;background:#f8fafc;display:flex;flex-direction:column;gap:8px;}
        .mif-ai-msg{max-width:82%;padding:8px 12px;border-radius:10px;font-size:.83rem;line-height:1.5;}
        .mif-ai-msg.bot{background:#fff;color:#1e2937;align-self:flex-start;border-bottom-left-radius:3px;box-shadow:0 1px 2px rgba(0,0,0,.06);}
        .mif-ai-msg.user{background:<?php echo esc_attr($cor); ?>;color:#fff;align-self:flex-end;border-bottom-right-radius:3px;}
        .mif-ai-typing{align-self:flex-start;color:#94a3b8;font-size:.78rem;padding:4px 12px;}
        .mif-ai-lead-form{background:#fff;border-top:1px solid #e2e8f0;padding:12px 14px;display:none;flex-direction:column;gap:8px;}
        .mif-ai-lead-form input{border:1.5px solid #e2e8f0;border-radius:7px;padding:8px 10px;font-size:.82rem;font-family:'Sora',sans-serif;outline:none;}
        .mif-ai-lead-form input:focus{border-color:<?php echo esc_attr($cor); ?>;}
        .mif-ai-lead-form button{background:<?php echo esc_attr($cor); ?>;color:#fff;border:none;border-radius:7px;padding:9px;font-size:.82rem;font-weight:700;cursor:pointer;}
        .mif-ai-footer{padding:10px 12px;background:#fff;border-top:1px solid #e2e8f0;display:flex;gap:8px;}
        .mif-ai-footer input{flex:1;border:1.5px solid #e2e8f0;border-radius:20px;padding:8px 14px;font-size:.83rem;font-family:'Sora',sans-serif;outline:none;}
        .mif-ai-footer input:focus{border-color:<?php echo esc_attr($cor); ?>;}
        .mif-ai-footer button{background:<?php echo esc_attr($cor); ?>;color:#fff;border:none;border-radius:50%;width:36px;height:36px;cursor:pointer;flex-shrink:0;display:flex;align-items:center;justify-content:center;}
        .mif-ai-wa-cta{display:flex;align-items:center;justify-content:center;gap:8px;background:#25d366;color:#fff;text-decoration:none;border-radius:8px;padding:10px;font-size:.82rem;font-weight:700;margin:0 14px 10px;}
        @media(max-width:380px){#mif-ai-chat{width:calc(100vw - 24px);}}
    </style>

    <div id="mif-ai-wrap">
        <div id="mif-ai-chat">
            <div class="mif-ai-head">
                <div class="mif-ai-avatar">🤖</div>
                <div><strong><?php echo $bot_nome; ?></strong><span><?php esc_html_e( 'AI Support', 'wp-bonjour-hi-forms' ); ?></span></div>
                <button class="mif-ai-close" onclick="mifAiToggle()" aria-label="<?php echo esc_attr__( 'Close', 'wp-bonjour-hi-forms' ); ?>">&times;</button>
            </div>
            <div class="mif-ai-body" id="mif-ai-body"></div>

            <div class="mif-ai-lead-form" id="mif-ai-lead-form">
                <input type="text"  id="mif-ai-lead-nome"  placeholder="<?php echo esc_attr__( 'Your name', 'wp-bonjour-hi-forms' ); ?>">
                <input type="email" id="mif-ai-lead-email" placeholder="<?php echo esc_attr__( 'Your email', 'wp-bonjour-hi-forms' ); ?>">
                <input type="tel"   id="mif-ai-lead-tel"   placeholder="<?php echo esc_attr__( 'Your phone (optional)', 'wp-bonjour-hi-forms' ); ?>">
                <button type="button" onclick="mifAiSaveLead()"><?php esc_html_e( 'Send my details', 'wp-bonjour-hi-forms' ); ?></button>
            </div>

            <?php if ($oferecer_wa): ?>
            <a href="#" id="mif-ai-wa-link" class="mif-ai-wa-cta" target="_blank" style="display:none;">
                💬 <?php esc_html_e( 'Continue on WhatsApp', 'wp-bonjour-hi-forms' ); ?>
            </a>
            <?php endif; ?>

            <div class="mif-ai-footer">
                <input type="text" id="mif-ai-input" placeholder="<?php echo esc_attr__( 'Type your message…', 'wp-bonjour-hi-forms' ); ?>" onkeypress="if(event.key==='Enter')mifAiSend();">
                <button onclick="mifAiSend()" aria-label="<?php echo esc_attr__( 'Send', 'wp-bonjour-hi-forms' ); ?>">→</button>
            </div>
        </div>

        <button id="mif-ai-btn" onclick="mifAiToggle()">🤖 <?php esc_html_e( 'Chat with assistant', 'wp-bonjour-hi-forms' ); ?></button>
    </div>

    <script>
    (function(){
        var history    = [];
        var opened     = false;
        var leadCaptured = false;
        var pedirLead   = <?php echo $pedir_lead ? 'true' : 'false'; ?>;
        var oferecerWa  = <?php echo $oferecer_wa ? 'true' : 'false'; ?>;
        var waNumero    = '<?php echo esc_js($wa_numero); ?>';
        var nonce       = '<?php echo esc_js($nonce); ?>';
        var ajaxUrl     = '<?php echo esc_js($ajax_url); ?>';

        var body  = document.getElementById('mif-ai-body');
        var input = document.getElementById('mif-ai-input');

        function addMsg(role, text) {
            var div = document.createElement('div');
            div.className = 'mif-ai-msg ' + (role === 'user' ? 'user' : 'bot');
            div.textContent = text;
            body.appendChild(div);
            body.scrollTop = body.scrollHeight;
        }

        function addTyping() {
            var div = document.createElement('div');
            div.className = 'mif-ai-typing';
            div.id = 'mif-ai-typing-indicator';
            div.textContent = '<?php echo esc_js( __( 'typing…', 'wp-bonjour-hi-forms' ) ); ?>';
            body.appendChild(div);
            body.scrollTop = body.scrollHeight;
        }
        function removeTyping() {
            var el = document.getElementById('mif-ai-typing-indicator');
            if (el) el.remove();
        }

        window.mifAiToggle = function() {
            var chat = document.getElementById('mif-ai-chat');
            opened = chat.style.display !== 'block';
            chat.style.display = opened ? 'block' : 'none';
            if (opened && history.length === 0) {
                addMsg('assistant', "<?php echo $msg_inicial; ?>");
                history.push({role:'assistant', content: "<?php echo $msg_inicial; ?>"});
            }
        };

        window.mifAiSend = function() {
            var text = input.value.trim();
            if (!text) return;
            addMsg('user', text);
            history.push({role:'user', content:text});
            input.value = '';
            addTyping();

            fetch(ajaxUrl, {
                method:'POST',
                headers:{'Content-Type':'application/x-www-form-urlencoded'},
                body:'action=mif_ai_chat&nonce='+nonce+'&history='+encodeURIComponent(JSON.stringify(history))
            })
            .then(function(r){ return r.json(); })
            .then(function(d){
                removeTyping();
                if (d.success) {
                    addMsg('assistant', d.data.reply);
                    history.push({role:'assistant', content:d.data.reply});

                    /* After a few exchanges, offer lead capture */
                    if (pedirLead && !leadCaptured && history.length >= 4) {
                        document.getElementById('mif-ai-lead-form').style.display = 'flex';
                    }
                    if (oferecerWa) {
                        var waLink = document.getElementById('mif-ai-wa-link');
                        if (waLink) {
                            var resumo = history.map(function(h){ return (h.role==='user'?'<?php echo esc_js( __( 'Client: ', 'wp-bonjour-hi-forms' ) ); ?>':'<?php echo esc_js( __( 'Assistant: ', 'wp-bonjour-hi-forms' ) ); ?>')+h.content; }).join('\\n');
                            waLink.href = 'https://wa.me/'+waNumero+'?text='+encodeURIComponent('<?php echo esc_js( __( 'Hello! I came from the website chat.', 'wp-bonjour-hi-forms' ) ); ?>\\n\\n'+resumo.slice(-500));
                            waLink.style.display = 'flex';
                        }
                    }
                } else {
                    addMsg('assistant', '<?php echo esc_js( __( 'Sorry, I encountered a technical issue. Please try again shortly.', 'wp-bonjour-hi-forms' ) ); ?>');
                }
            })
            .catch(function(){
                removeTyping();
                addMsg('assistant', '<?php echo esc_js( __( 'Could not connect right now. Please try again.', 'wp-bonjour-hi-forms' ) ); ?>');
            });
        };

        window.mifAiSaveLead = function() {
            var nome = document.getElementById('mif-ai-lead-nome').value.trim();
            var email= document.getElementById('mif-ai-lead-email').value.trim();
            var tel  = document.getElementById('mif-ai-lead-tel').value.trim();
            if (!nome && !email) { alert('<?php echo esc_js( __( 'Please enter at least your name or email.', 'wp-bonjour-hi-forms' ) ); ?>'); return; }

            var resumo = history.map(function(h){ return (h.role==='user'?'<?php echo esc_js( __( 'Client: ', 'wp-bonjour-hi-forms' ) ); ?>':'<?php echo esc_js( __( 'Assistant: ', 'wp-bonjour-hi-forms' ) ); ?>')+h.content; }).join('\\n');

            fetch(ajaxUrl, {
                method:'POST',
                headers:{'Content-Type':'application/x-www-form-urlencoded'},
                body:'action=mif_ai_save_lead&nonce='+nonce
                    +'&nome='+encodeURIComponent(nome)
                    +'&email='+encodeURIComponent(email)
                    +'&telefone='+encodeURIComponent(tel)
                    +'&resumo='+encodeURIComponent(resumo)
            }).then(function(r){ return r.json(); }).then(function(d){
                leadCaptured = true;
                document.getElementById('mif-ai-lead-form').style.display = 'none';
                addMsg('assistant', '<?php echo esc_js( __( 'Thank you, ', 'wp-bonjour-hi-forms' ) ); ?>' + nome + '<?php echo esc_js( __( '! Your details have been saved. Our team will contact you soon. 😊', 'wp-bonjour-hi-forms' ) ); ?>');
            });
        };
    })();
    </script>
    <?php
} );

/* ══════════════════════════════════════════════════════════════════
   9. ENQUEUE reCAPTCHA (front-end)
══════════════════════════════════════════════════════════════════ */
add_action( 'wp_enqueue_scripts', function () {
    if ( mif_get('recaptcha_ativo') !== '1' ) return;
    $site_key = mif_get('recaptcha_site');
    if ( empty($site_key) ) return;
    wp_enqueue_script( 'google-recaptcha', "https://www.google.com/recaptcha/api.js?render=" . esc_attr($site_key), [], null, true );
} );


/* ══════════════════════════════════════════════════════════════════
   10. WHATSAPP FLOATING BUBBLE (front-end)
══════════════════════════════════════════════════════════════════ */
add_action( 'wp_footer', function () {
    if ( mif_get('wa_bubble_ativo') !== '1' ) return;

    $phone   = preg_replace('/\D/', '', mif_get('wa_bubble_numero') ?: mif_get('wa_numero_admin'));
    if ( empty($phone) ) return;

    $msg     = esc_js( mif_get('wa_bubble_msg')   ?: __( 'Hello! Can you help me?', 'wp-bonjour-hi-forms' ) );
    $label   = esc_html( mif_get('wa_bubble_label')  ?: __( 'Contact us', 'wp-bonjour-hi-forms' ) );
    $nome    = esc_html( mif_get('wa_bubble_nome')   ?: get_bloginfo('name') );
    $cargo   = esc_html( mif_get('wa_bubble_cargo')  ?: __( 'Support', 'wp-bonjour-hi-forms' ) );
    $pos     = mif_get('wa_bubble_pos') === 'left' ? 'left:20px;' : 'right:20px;';
    $cor     = preg_match('/^#[0-9a-fA-F]{3,6}$/', mif_get('wa_bubble_cor') ?: '') ? mif_get('wa_bubble_cor') : '#25d366';
    $cor_txt = preg_match('/^#[0-9a-fA-F]{3,6}$/', mif_get('wa_bubble_cor_txt') ?: '') ? mif_get('wa_bubble_cor_txt') : '#ffffff';
    $wa_url  = "https://wa.me/{$phone}?text=" . urlencode( mif_get('wa_bubble_msg') ?: __( 'Hello! Can you help me?', 'wp-bonjour-hi-forms' ) );
    $site    = esc_html( get_bloginfo('name') );

    ?>
    <style>
        #mif-bubble-wrap{position:fixed;bottom:24px;<?php echo $pos ?>z-index:99999;display:flex;flex-direction:column;align-items:<?php echo mif_get('wa_bubble_pos')==='left'?'flex-start':'flex-end'; ?>;gap:10px;font-family:'Sora',Arial,sans-serif;}
        #mif-bubble-btn{display:flex;align-items:center;gap:10px;background:<?php echo $cor; ?>;color:<?php echo $cor_txt; ?>;border:none;border-radius:50px;padding:13px 20px 13px 16px;cursor:pointer;box-shadow:0 4px 20px rgba(0,0,0,.22);transition:transform .2s,box-shadow .2s;font-size:15px;font-weight:700;font-family:inherit;}
        #mif-bubble-btn:hover{transform:translateY(-2px);box-shadow:0 8px 28px rgba(0,0,0,.28);}
        #mif-bubble-btn svg{flex-shrink:0;}
        .mif-bubble-pulse{position:absolute;width:52px;height:52px;border-radius:50%;background:<?php echo $cor; ?>;opacity:.35;animation:mif-pulse 2s ease-out infinite;pointer-events:none;<?php echo mif_get('wa_bubble_pos')==='left'?'left:0;':'right:0;'; ?>bottom:0;}
        @keyframes mif-pulse{0%{transform:scale(1);opacity:.35}70%{transform:scale(1.55);opacity:0}100%{transform:scale(1.55);opacity:0}}
        @media(prefers-reduced-motion:reduce){.mif-bubble-pulse{display:none;}}
        /* Chat popup */
        #mif-bubble-chat{background:#fff;border-radius:16px;width:310px;box-shadow:0 8px 40px rgba(0,0,0,.18);overflow:hidden;transform-origin:bottom <?php echo mif_get('wa_bubble_pos')==='left'?'left':'right'; ?>;animation:mif-pop .25s cubic-bezier(.34,1.56,.64,1);}
        @keyframes mif-pop{from{opacity:0;transform:scale(.85)}to{opacity:1;transform:scale(1)}}
        .mif-bc-head{background:<?php echo $cor; ?>;padding:16px 18px;display:flex;align-items:center;gap:12px;}
        .mif-bc-avatar{width:42px;height:42px;border-radius:50%;background:rgba(255,255,255,.25);display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0;}
        .mif-bc-info{flex:1;}
        .mif-bc-info strong{display:block;color:#fff;font-size:.93rem;}
        .mif-bc-info span{color:rgba(255,255,255,.82);font-size:.74rem;}
        .mif-bc-close{background:none;border:none;color:rgba(255,255,255,.8);cursor:pointer;font-size:20px;line-height:1;padding:0 0 0 8px;}
        .mif-bc-body{background:#ece5dd;padding:16px;min-height:90px;}
        .mif-bc-bubble{background:#fff;border-radius:0 10px 10px 10px;padding:10px 14px;font-size:.84rem;color:#1a1a1a;box-shadow:0 1px 2px rgba(0,0,0,.1);max-width:220px;line-height:1.5;position:relative;}
        .mif-bc-bubble::before{content:'';position:absolute;top:0;left:-8px;border:8px solid transparent;border-top-color:#fff;border-right-color:#fff;}
        .mif-bc-time{font-size:.67rem;color:#888;text-align:right;margin-top:4px;}
        .mif-bc-status{display:flex;align-items:center;gap:6px;margin-top:8px;font-size:.72rem;color:rgba(255,255,255,.75);}
        .mif-bc-dot{width:7px;height:7px;background:#4ade80;border-radius:50%;box-shadow:0 0 0 2px rgba(74,222,128,.3);}
        .mif-bc-footer{padding:14px 16px;background:#f0f0f0;border-top:1px solid #e0e0e0;}
        .mif-bc-cta{display:flex;align-items:center;justify-content:center;gap:9px;background:<?php echo $cor; ?>;color:<?php echo $cor_txt; ?>;text-decoration:none;border-radius:10px;padding:12px;font-size:.9rem;font-weight:700;font-family:inherit;transition:opacity .15s;}
        .mif-bc-cta:hover{opacity:.88;}
        @media(max-width:380px){#mif-bubble-chat{width:calc(100vw - 40px);}}
    </style>

    <div id="mif-bubble-wrap">
        <div id="mif-bubble-chat" style="display:none;">
            <div class="mif-bc-head">
                <div class="mif-bc-avatar">🧑‍💼</div>
                <div class="mif-bc-info">
                    <strong><?php echo $nome; ?></strong>
                    <span class="mif-bc-status"><span class="mif-bc-dot"></span><?php echo $cargo; ?></span>
                </div>
                <button class="mif-bc-close" onclick="mifBubbleToggle()" aria-label="<?php echo esc_attr__( 'Close', 'wp-bonjour-hi-forms' ); ?>">&times;</button>
            </div>
            <div class="mif-bc-body">
                <div class="mif-bc-bubble">
                    <?php echo sprintf( wp_kses( __( 'Hello! Welcome to <strong>%s</strong>. How can I help you today? 😊', 'wp-bonjour-hi-forms' ), ['strong'=>[]] ), $site ); ?>
                    <div class="mif-bc-time"><?php echo date_i18n('H:i'); ?></div>
                </div>
            </div>
            <div class="mif-bc-footer">
                <a href="<?php echo esc_url($wa_url); ?>" target="_blank" rel="noopener" class="mif-bc-cta">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                    <?php esc_html_e( 'Start conversation', 'wp-bonjour-hi-forms' ); ?>
                </a>
            </div>
        </div>

        <div style="position:relative;display:inline-flex;">
            <span class="mif-bubble-pulse"></span>
            <button id="mif-bubble-btn" onclick="mifBubbleToggle()" aria-label="<?php echo esc_attr($label); ?>">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                <?php echo $label; ?>
            </button>
        </div>
    </div>

    <script>
    function mifBubbleToggle(){
        var chat = document.getElementById('mif-bubble-chat');
        var isOpen = chat.style.display !== 'none';
        chat.style.display = isOpen ? 'none' : 'block';
        if(!isOpen) setTimeout(function(){ chat.style.animation='mif-pop .25s cubic-bezier(.34,1.56,.64,1)'; },0);
    }
    // Auto-open after 3s on first visit
    if(!sessionStorage.getItem('mif_bubble_seen')){
        setTimeout(function(){
            var chat = document.getElementById('mif-bubble-chat');
            if(chat) { chat.style.display='block'; sessionStorage.setItem('mif_bubble_seen','1'); }
        }, 3000);
    }
    </script>
    <?php
} );

/* ══════════════════════════════════════════════════════════════════
   10. SHORTCODE – FORMULÁRIO FRONT-END
══════════════════════════════════════════════════════════════════ */
add_shortcode( 'formulario_contato', 'mif_render_form' );

if ( ! function_exists( 'mif_render_form' ) ) {
function mif_render_form( $atts = [] ) {
    $atts   = shortcode_atts( ['id' => 0], $atts, 'formulario_contato' );
    $fid    = (int)$atts['id'];

    /* Load specific form config or fall back to global defaults */
    if ( $fid > 0 ) {
        $form = mif_get_form( $fid );
        if ( ! $form ) return '<p style="color:#b91c1c;">' . sprintf( esc_html__( 'Form #%d not found.', 'wp-bonjour-hi-forms' ), $fid ) . '</p>';
    } else {
        /* No id= attribute → use first registered form */
        global $wpdb;
        $first = $wpdb->get_var("SELECT id FROM {$wpdb->prefix}" . MIF_FORMS_TABLE . " WHERE ativo=1 ORDER BY id ASC LIMIT 1");
        if ( $first ) {
            $form = mif_get_form( (int)$first );
            $fid  = (int)$first;
        } else {
            /* Full fallback to global settings */
            $form = array_merge( mif_form_defaults(), ['_id'=>0,'_nome'=>'Global'] );
        }
    }

    /* Helpers to read form config with global fallback */
    $fg = fn($k) => mif_fg($form, $k);

    /* Form subjects */
    $assuntos_raw = $form['assuntos'] ?? '';
    $assuntos     = array_values( array_filter( array_map('trim', explode("\n", $assuntos_raw)) ) );
    if ( empty($assuntos) ) $assuntos = [
        __( 'Information', 'wp-bonjour-hi-forms' ),
        __( 'Enrollment', 'wp-bonjour-hi-forms' ),
        __( 'Complaint', 'wp-bonjour-hi-forms' ),
        __( 'Suggestion', 'wp-bonjour-hi-forms' ),
        __( 'Other', 'wp-bonjour-hi-forms' ),
    ];

    $msg       = '';
    $recaptcha = mif_get('recaptcha_ativo') === '1';
    $site_key  = mif_get('recaptcha_site');
    $honeypot  = mif_get('honeypot_ativo') === '1';

    /* Active fields */
    $show_tel    = ($form['campo_telefone'] ?? '1') === '1';
    $show_assunto= ($form['campo_assunto']  ?? '1') === '1';
    $show_msg_f  = ($form['campo_mensagem'] ?? '1') === '1';

    $custom_fields = is_array($form['_fields_arr'] ?? null) ? $form['_fields_arr'] : [];
    $use_custom    = ! empty($custom_fields);
    $is_newsletter = (($form['_tipo'] ?? '') === 'newsletter');
    $custom_data   = [];

    if ( isset($_POST['mif_submit']) && isset($_POST['mif_nonce']) && wp_verify_nonce( wp_unslash($_POST['mif_nonce']), 'mif_form_nonce' ) ) {
        /* Only process if form_id matches */
        $posted_fid = (int)($_POST['mif_form_id'] ?? 0);
        if ( $posted_fid === $fid ) {
            $required_missing = false;
            $invalid_email    = false;
            $invalid_subject  = false;
            $invalid_file     = false;
            $pending_uploads  = [];

            if ( $use_custom ) {
                foreach ( $custom_fields as $cf ) {
                    $cfid   = sanitize_key($cf['id'] ?? '');
                    $ftype  = $cf['type'] ?? 'text';
                    $fkey   = 'mif_field_' . $cfid;

                    if ( $ftype === 'file' ) {
                        $has_file = isset($_FILES[$fkey]) && $_FILES[$fkey]['error'] === UPLOAD_ERR_OK;
                        if ( ! empty($cf['required']) && ! $has_file ) {
                            $required_missing = true;
                        } elseif ( $has_file ) {
                            $max_mb    = max(1, (int)($cf['max_size'] ?? 5));
                            $max_bytes = $max_mb * 1024 * 1024;
                            if ( (int)$_FILES[$fkey]['size'] > $max_bytes ) {
                                $invalid_file = true;
                            } else {
                                $accept_raw = trim($cf['accept'] ?? '');
                                if ( $accept_raw !== '' ) {
                                    $tokens   = array_filter(array_map('trim', explode(',', strtolower($accept_raw))));
                                    $ext      = strtolower(pathinfo($_FILES[$fkey]['name'], PATHINFO_EXTENSION));
                                    $checked  = wp_check_filetype_and_ext($_FILES[$fkey]['tmp_name'], $_FILES[$fkey]['name']);
                                    $mime     = strtolower($checked['type'] ?: ($_FILES[$fkey]['type'] ?? ''));
                                    $allowed  = false;
                                    foreach ( $tokens as $tok ) {
                                        if ( $tok[0] === '.' && $ext !== '' && ('.' . $ext) === $tok ) {
                                            $allowed = true; break;
                                        } elseif ( strpos($tok, '/') !== false && $mime !== '' ) {
                                            if ( substr($tok, -2) === '/*' ) {
                                                $prefix = substr($tok, 0, -1);
                                                if ( strpos($mime, $prefix) === 0 ) { $allowed = true; break; }
                                            } elseif ( $mime === $tok ) {
                                                $allowed = true; break;
                                            }
                                        }
                                    }
                                    if ( ! $allowed ) $invalid_file = true;
                                }
                            }
                            if ( ! $invalid_file ) {
                                $pending_uploads[$cfid] = $fkey;
                            }
                        }
                        $val = $has_file ? sanitize_file_name($_FILES[$fkey]['name']) : '';
                    } elseif ( $ftype === 'checkbox' || $ftype === 'radio' ) {
                        $raw = isset($_POST[$fkey]) ? wp_unslash($_POST[$fkey]) : [];
                        if ( ! is_array($raw) ) $raw = ($raw === '' || $raw === null) ? [] : [$raw];
                        $val = array_values(array_filter(array_map('sanitize_text_field', $raw)));
                        if ( $cf['required'] && empty($val) ) $required_missing = true;
                    } elseif ( $ftype === 'lgpd' ) {
                        $val = isset($_POST[$fkey]) ? '1' : '0';
                        if ( $cf['required'] && $val !== '1' ) $required_missing = true;
                    } elseif ( $ftype === 'textarea' ) {
                        $val = sanitize_textarea_field( wp_unslash($_POST[$fkey] ?? '') );
                        if ( $cf['required'] && $val === '' ) $required_missing = true;
                    } elseif ( $ftype === 'email' ) {
                        $val = sanitize_email( wp_unslash($_POST[$fkey] ?? '') );
                        if ( $cf['required'] && $val === '' ) $required_missing = true;
                        elseif ( $val !== '' && ! is_email($val) ) $invalid_email = true;
                    } elseif ( $ftype === 'stars' ) {
                        $val = (int)( wp_unslash($_POST[$fkey] ?? 0) );
                        if ( $val < 0 || $val > 5 ) $val = 0;
                        if ( $cf['required'] && $val === 0 ) $required_missing = true;
                        $val = $val > 0 ? (string)$val : '';
                    } elseif ( $ftype === 'number' ) {
                        $val = sanitize_text_field( wp_unslash($_POST[$fkey] ?? '') );
                        if ( $cf['required'] && $val === '' ) $required_missing = true;
                    } else {
                        $val = sanitize_text_field( wp_unslash($_POST[$fkey] ?? '') );
                        if ( $cf['required'] && $val === '' ) $required_missing = true;
                    }
                    $custom_data[$cfid] = $val;
                }

                $nome = $telefone = $email = $assunto = $mensagem = '';
                foreach ( $custom_fields as $cf ) {
                    $cfid  = sanitize_key($cf['id'] ?? '');
                    $ftype = $cf['type'] ?? 'text';
                    $val   = $custom_data[$cfid] ?? '';
                    if ( $ftype === 'email' && $email === '' && $val !== '' ) $email = $val;
                    elseif ( $ftype === 'tel' && $telefone === '' && $val !== '' ) $telefone = $val;
                    elseif ( $ftype === 'select' && $assunto === '' && $val !== '' ) {
                        $assunto = $val;
                        $opts = array_values(array_filter(array_map('trim', explode("\n", $cf['options'] ?? ''))));
                        if ( ! empty($opts) && ! in_array($assunto, $opts, true) ) $invalid_subject = true;
                    }
                    elseif ( $ftype === 'textarea' && $mensagem === '' && $val !== '' ) $mensagem = $val;
                }
                if ( $nome === '' ) {
                    foreach ( $custom_fields as $cf ) {
                        $cfid = sanitize_key($cf['id'] ?? '');
                        if ( ($cf['type'] ?? '') === 'email' ) continue;
                        if ( ! empty($custom_data[$cfid]) && ! is_array($custom_data[$cfid]) ) {
                            $nome = (string) $custom_data[$cfid];
                            break;
                        }
                    }
                }
            } else {
                $nome     = sanitize_text_field(     wp_unslash($_POST['mif_nome']     ?? '') );
                $telefone = $show_tel    ? sanitize_text_field(     wp_unslash($_POST['mif_telefone'] ?? '') ) : '';
                $email    = sanitize_email(          wp_unslash($_POST['mif_email']    ?? '') );
                $assunto  = $show_assunto? sanitize_text_field(     wp_unslash($_POST['mif_assunto']  ?? '') ) : '';
                $mensagem = $show_msg_f  ? sanitize_textarea_field( wp_unslash($_POST['mif_mensagem'] ?? '') ) : '';

                if ( empty($nome) || empty($email) ||
                     ($show_tel && empty($telefone)) ||
                     ($show_assunto && empty($assunto)) ||
                     ($show_msg_f && empty($mensagem)) ) {
                    $required_missing = true;
                }
                if ( $email !== '' && ! is_email($email) ) $invalid_email = true;
                if ( $show_assunto && $assunto !== '' && ! in_array($assunto, $assuntos, true) ) $invalid_subject = true;
            }

            $hp_blocked = $honeypot && ! empty($_POST['mif_website'] ?? '');
            $rl_blocked = ! mif_check_rate_limit();
            $rc_token   = sanitize_text_field( wp_unslash($_POST['mif_recaptcha_token'] ?? '') );
            $rc_blocked = ! mif_check_recaptcha( $rc_token );
            $kw_blocked = ! mif_check_blocked_keywords([$nome, $email, $mensagem]);

            $log_base = [
                'form_id'=>$fid,'nome'=>$nome,'email'=>$email,'telefone'=>$telefone,
                'assunto'=>$assunto,'mensagem'=>$mensagem,
                'ip'=>sanitize_text_field($_SERVER['REMOTE_ADDR']??''),
                'pagina'=>sanitize_text_field($_SERVER['REQUEST_URI']??''),
            ];

            if ( $hp_blocked || $rc_blocked || $kw_blocked ) {
                $reason = $hp_blocked ? 'honeypot' : ($rc_blocked ? 'recaptcha' : 'keyword');
                mif_save_log( array_merge($log_base, ['status'=>'spam','spam_reason'=>$reason]) );
                $msg = '<p class="mif-msg mif-ok">' . esc_html($fg('msg_sucesso')) . '</p>';

            } elseif ( $rl_blocked ) {
                mif_save_log( array_merge($log_base, ['status'=>'blocked','spam_reason'=>'rate_limit']) );
                $msg = '<p class="mif-msg mif-erro">' . esc_html__( '⚠️ Too many attempts. Please wait a few minutes and try again.', 'wp-bonjour-hi-forms' ) . '</p>';

            } elseif ( $required_missing ) {
                $msg = '<p class="mif-msg mif-erro">' . esc_html__( '⚠️ Please fill in all required fields.', 'wp-bonjour-hi-forms' ) . '</p>';

            } elseif ( $invalid_email ) {
                $msg = '<p class="mif-msg mif-erro">' . esc_html__( '⚠️ Invalid email address.', 'wp-bonjour-hi-forms' ) . '</p>';

            } elseif ( $invalid_subject ) {
                $msg = '<p class="mif-msg mif-erro">' . esc_html__( '⚠️ Invalid subject.', 'wp-bonjour-hi-forms' ) . '</p>';

            } elseif ( $invalid_file ) {
                $msg = '<p class="mif-msg mif-erro">' . esc_html__( '⚠️ Invalid file type or size.', 'wp-bonjour-hi-forms' ) . '</p>';

            } else {
                /* Process validated file uploads only after all anti-spam and field checks pass */
                $uploaded_files = [];
                if ( ! empty($pending_uploads) ) {
                    if ( ! function_exists('wp_handle_upload') ) require_once ABSPATH.'wp-admin/includes/file.php';
                    foreach ( $pending_uploads as $cfid => $fkey ) {
                        $upload = wp_handle_upload($_FILES[$fkey], ['test_form'=>false]);
                        if ( ! isset($upload['error']) ) {
                            $uploaded_files[$cfid] = $upload;
                        }
                    }
                }
                $para    = $fg('email_destino') ?: mif_get('email_destino');
                $subject = trim( $fg('assunto_prefixo') . " {$nome}" );

                /* Formatted notification email to site owner */
                $site_name  = get_bloginfo('name');
                $site_url   = get_bloginfo('url');
                $data_envio = date_i18n( get_option('date_format') . ' ' . get_option('time_format') );

                $body  = "════════════════════════════════════════\n";
                $body .= "  " . strtoupper( $site_name ) . " — " . __( 'NEW CONTACT RECEIVED', 'wp-bonjour-hi-forms' ) . "\n";
                $body .= "════════════════════════════════════════\n\n";
                $body .= "📅 " . __( 'Date:', 'wp-bonjour-hi-forms' ) . " {$data_envio}\n";
                $body .= "📋 " . __( 'Subject:', 'wp-bonjour-hi-forms' ) . " {$assunto}\n\n";
                $body .= "────────────────────────────────────────\n";
                $body .= "  " . __( 'CLIENT DETAILS', 'wp-bonjour-hi-forms' ) . "\n";
                $body .= "────────────────────────────────────────\n";
                $body .= "👤 " . __( 'Name:', 'wp-bonjour-hi-forms' ) . "    {$nome}\n";
                $body .= "📧 " . __( 'Email:', 'wp-bonjour-hi-forms' ) . "   {$email}\n";
                if ( ! empty($telefone) ) {
                $body .= "📞 " . __( 'Phone:', 'wp-bonjour-hi-forms' ) . "   {$telefone}\n";
                }
                $body .= "\n";
                $body .= "────────────────────────────────────────\n";
                $body .= "  " . __( 'MESSAGE', 'wp-bonjour-hi-forms' ) . "\n";
                $body .= "────────────────────────────────────────\n";
                $body .= "{$mensagem}\n\n";
                if ( $use_custom && ! empty($custom_data) ) {
                    $body .= "────────────────────────────────────────\n";
                    $body .= "  " . __( 'FORM FIELDS', 'wp-bonjour-hi-forms' ) . "\n";
                    $body .= "────────────────────────────────────────\n";
                    foreach ( $custom_fields as $cf ) {
                        $cfid  = sanitize_key($cf['id'] ?? '');
                        $ftype = $cf['type'] ?? 'text';
                        if ( $ftype === 'file' ) continue;
                        $val = $custom_data[$cfid] ?? '';
                        if ( is_array($val) ) $val = implode(', ', $val);
                        $body .= ($cf['label'] ?? $cfid) . ': ' . $val . "\n";
                    }
                    $body .= "\n";
                }
                $body .= "════════════════════════════════════════\n";
                $body .= "{$site_name} — {$site_url}\n";

                $headers = [
                    'Content-Type: text/plain; charset=UTF-8',
                    "Reply-To: {$nome} <{$email}>",
                ];

                $attachments = [];
                foreach ( $uploaded_files as $uf ) {
                    if ( ! empty($uf['file']) ) $attachments[] = $uf['file'];
                }
                $ok = wp_mail( $para, $subject, $body, $headers, $attachments );

                /* Remove uploaded files after sending so they are not left publicly accessible */
                foreach ( $uploaded_files as $uf ) {
                    if ( ! empty($uf['file']) && file_exists($uf['file']) ) {
                        wp_delete_file($uf['file']);
                    }
                }

                mif_save_log( array_merge($log_base, ['status' => $ok ? 'sent' : 'error']) );

                /* Save lead for newsletter forms */
                if ( $is_newsletter && $ok && ! empty($email) ) {
                    global $wpdb;
                    $existing = $wpdb->get_var($wpdb->prepare(
                        "SELECT id FROM {$wpdb->prefix}" . MIF_LEADS_TABLE . " WHERE email=%s AND form_id=%d",
                        $email, $fid
                    ));
                    if ( ! $existing ) {
                        $wpdb->insert(
                            $wpdb->prefix . MIF_LEADS_TABLE,
                            [
                                'form_id'  => $fid,
                                'nome'     => $nome,
                                'email'    => $email,
                                'telefone' => $telefone,
                                'status'   => 'active',
                                'origem'   => sanitize_text_field($_SERVER['REQUEST_URI'] ?? ''),
                                'campos'   => wp_json_encode($custom_data),
                            ],
                            ['%d','%s','%s','%s','%s','%s','%s']
                        );
                        /* Sync to Mailchimp if configured */
                        if ( mif_get('mc_ativo') === '1' && ! empty(mif_get('mc_api_key')) && ! empty(mif_get('mc_list_id')) ) {
                            mif_mailchimp_subscribe($email, $nome);
                        }
                        /* Sync to ActiveCampaign if configured */
                        if ( mif_get('ac_ativo') === '1' && ! empty(mif_get('ac_api_key')) && ! empty(mif_get('ac_api_url')) ) {
                            mif_activecampaign_subscribe($email, $nome, $telefone);
                        }
                    }
                }

                /* Telegram notifications */
                if ( mif_get('tg_ativo') === '1' ) {
                    if ( mif_get('tg_notif_admin') === '1' ) {
                        $tg_admin_msg = mif_tg_format_admin( $nome, $email, $telefone, $assunto, $mensagem );
                        mif_tg_send( mif_get('tg_chat_id'), $tg_admin_msg );
                    }
                    if ( mif_get('tg_notif_visitor') === '1' && ! empty($telefone) ) {
                        // Telegram visitor: only if visitor provided a Telegram username or phone
                        // Since we can't know their chat_id, skip visitor TG notification
                        // (WhatsApp handles visitor notification)
                    }
                }

                /* WhatsApp notifications */
                if ( mif_get('wa_ativo') === '1' ) {
                    if ( mif_get('wa_notif_admin') === '1' ) {
                        $wa_admin_msg = mif_wa_format_admin( $nome, $email, $telefone, $assunto, $mensagem );
                        mif_wa_send( mif_get('wa_numero_admin'), $wa_admin_msg );
                    }
                    if ( mif_get('wa_notif_visitor') === '1' && ! empty($telefone) ) {
                        $wa_visitor_msg = mif_wa_format_visitor( $nome, $assunto, mif_get('nome_remetente') );
                        $telefone_limpo = preg_replace('/\D/', '', $telefone);
                        if ( strlen($telefone_limpo) >= 10 ) {
                            // Prepend Brazil DDI if no country code
                            if ( strlen($telefone_limpo) <= 11 ) $telefone_limpo = '55' . $telefone_limpo;
                            mif_wa_send( $telefone_limpo, $wa_visitor_msg );
                        }
                    }
                }

                if ( $ok && $fg('notif_remetente') === '1' ) {
                    $copy_body = sprintf(
                        __( "Hello, %1\$s!\n\nWe have received your message through our contact form and our team will review it carefully.\n\nWe will get back to you soon.\n\nSummary of your message:\n%2\$s\n\nBest regards,\n%3\$s", 'wp-bonjour-hi-forms' ),
                        $nome,
                        $mensagem,
                        mif_get('nome_remetente')
                    );
                    wp_mail( $email, sprintf( __( 'We received your message – %s', 'wp-bonjour-hi-forms' ), mif_get('nome_remetente') ), $copy_body );
                }

                if ( $ok ) {
                    $redirect = $fg('redirect_url');
                    if ( ! empty($redirect) && filter_var($redirect, FILTER_VALIDATE_URL) ) {
                        $redirect_safe = esc_url_raw($redirect);
                        if ( ! headers_sent() ) {
                            wp_redirect( $redirect_safe ); exit;
                        }
                        return '<script>window.location.href=' . wp_json_encode($redirect_safe) . ';</script>';
                    }
                }

                $msg = $ok
                    ? '<p class="mif-msg mif-ok">'  . esc_html($fg('msg_sucesso')) . '</p>'
                    : '<p class="mif-msg mif-erro">' . esc_html($fg('msg_erro'))   . '</p>';
            }
        }
    }

    $email_rodape = $fg('email_destino') ?: mif_get('email_destino');
    $cv = [
        '--mif-acento'      => $fg('cor_acento')      ?: '#0072ff',
        '--mif-label'       => $fg('cor_label')       ?: '#555555',
        '--mif-txt'         => $fg('cor_texto_campo') ?: '#222222',
        '--mif-borda'       => $fg('cor_borda_campo') ?: '#cccccc',
        '--mif-fundo-campo' => $fg('cor_fundo_campo') ?: '#ffffff',
        '--mif-btn-bg'      => $fg('cor_btn_fundo')   ?: '#0072ff',
        '--mif-btn-txt'     => $fg('cor_btn_texto')   ?: '#ffffff',
        '--mif-rodape'      => $fg('cor_rodape_texto')?: '#888888',
    ];
    $form_id  = 'mif-form-' . $fid . '-' . wp_unique_id();
    // Output CSS vars in a scoped <style> block (more reliable than inline style attr)
    $css_vars_style = "#" . $form_id . " { ";
    foreach ( $cv as $k => $v ) $css_vars_style .= "$k:$v; ";
    $css_vars_style .= "}";

    ob_start(); ?>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Sora:wght@300;400;600;700&display=swap');
        .mif-wrap *{box-sizing:border-box;margin:0;padding:0;}
        .mif-wrap{font-family:'Sora',sans-serif;max-width:620px;margin:0 auto;background:transparent;}
        .mif-msg{padding:.8rem 1rem;border-radius:8px;font-size:.875rem;font-weight:500;margin-bottom:1.2rem;}
        .mif-ok  {background:rgba(0,180,80,.1); color:#1a7a40;border:1px solid rgba(0,180,80,.25);}
        .mif-erro{background:rgba(220,50,50,.1); color:#b91c1c;border:1px solid rgba(220,50,50,.2);}
        .mif-grid{display:grid;grid-template-columns:1fr 1fr;gap:1rem;}
        .mif-grid .mif-full{grid-column:1/-1;}
        .mif-field{display:flex;flex-direction:column;gap:.4rem;}
        .mif-field label{font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--mif-label);}
        .mif-field input,.mif-field select,.mif-field textarea{
            background:var(--mif-fundo-campo);border:1.5px solid var(--mif-borda);border-radius:8px;
            color:var(--mif-txt);font-family:'Sora',sans-serif;font-size:.9rem;padding:.65rem .95rem;
            transition:border-color .2s,box-shadow .2s;outline:none;width:100%;
        }
        .mif-field input:focus,.mif-field select:focus,.mif-field textarea:focus{
            border-color:var(--mif-acento);
            box-shadow:0 0 0 3px rgba(0,114,255,0.15);
        }
        .mif-field select{cursor:pointer;appearance:none;
            background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath fill='%23999' d='M1 1l5 5 5-5'/%3E%3C/svg%3E");
            background-repeat:no-repeat;background-position:right .9rem center;padding-right:2.4rem;
        }
        .mif-field textarea{resize:vertical;min-height:110px;}
        .mif-field input::placeholder,.mif-field textarea::placeholder{color:#aaa;}
        .mif-hp{position:absolute;left:-9999px;top:-9999px;opacity:0;height:0;overflow:hidden;pointer-events:none;}
        .mif-btn{width:100%;margin-top:1.2rem;padding:.8rem 1.4rem;background:var(--mif-btn-bg);border:none;border-radius:8px;
            color:var(--mif-btn-txt);font-family:'Sora',sans-serif;font-size:.95rem;font-weight:700;
            letter-spacing:.02em;cursor:pointer;transition:opacity .2s,transform .15s;}
        .mif-btn:hover{opacity:.88;transform:translateY(-1px);}
        .mif-btn:active{transform:translateY(0);}
        .mif-btn:disabled{opacity:.6;cursor:not-allowed;transform:none;}
        .mif-rodape{margin-top:1rem;font-size:.75rem;color:var(--mif-rodape);text-align:center;}
        .mif-rodape a{color:var(--mif-acento);text-decoration:none;}
        .mif-radio-group,.mif-checkbox-group{display:flex;flex-direction:column;gap:.4rem;}
        .mif-radio-label,.mif-check-label{display:flex;align-items:center;gap:.5rem;font-size:.875rem;color:var(--mif-txt);cursor:pointer;}
        .mif-radio-label input,.mif-check-label input{accent-color:var(--mif-acento);width:16px;height:16px;flex-shrink:0;}
        .mif-lgpd-label{display:flex;align-items:flex-start;gap:.6rem;font-size:.82rem;color:var(--mif-label);cursor:pointer;line-height:1.5;}
        .mif-lgpd-label input{accent-color:var(--mif-acento);width:15px;height:15px;flex-shrink:0;margin-top:2px;}
        .mif-lgpd-label a{color:var(--mif-acento);}
        .mif-stars-wrap label{font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--mif-label);display:block;margin-bottom:.3rem;}
        .mif-stars{display:flex;gap:4px;}
        .mif-star{font-size:1.6rem;cursor:pointer;color:#cbd5e1;transition:color .1s,transform .1s;}
        .mif-star.lit,.mif-star:hover{color:#f59e0b;transform:scale(1.1);}
        .mif-hint-field{font-size:.72rem;color:#94a3b8;margin-top:.2rem;display:block;}
        .mif-field input[type=file]{padding:.4rem .6rem;background:var(--mif-fundo-campo);border:1.5px dashed var(--mif-borda);border-radius:8px;cursor:pointer;}
        .mif-field input[type=date]{cursor:pointer;}
        @media(max-width:520px){.mif-grid{grid-template-columns:1fr;}}
    </style>

    <?php
    $has_file_field = false;
    if ( $use_custom ) {
        foreach ( $custom_fields as $cf ) {
            if ( ($cf['type'] ?? '') === 'file' ) { $has_file_field = true; break; }
        }
    }
    ?>
    <style><?php echo $css_vars_style; ?></style>
    <div class="mif-wrap" id="<?php echo esc_attr($form_id); ?>-wrap">
        <?php echo $msg; // $msg contains pre-escaped HTML — safe ?>
        <form id="<?php echo esc_attr($form_id); ?>" method="post"<?php if ($has_file_field) echo ' enctype="multipart/form-data"'; ?> novalidate>
            <?php wp_nonce_field('mif_form_nonce','mif_nonce'); ?>
            <input type="hidden" name="mif_form_id" value="<?php echo (int)$fid; ?>">
            <input type="hidden" name="mif_submit" value="1">

            <?php if ($honeypot): ?>
            <div class="mif-hp" aria-hidden="true">
                <label for="mif_website_<?php echo (int)$fid; ?>"><?php esc_html_e( 'Leave this field blank', 'wp-bonjour-hi-forms' ); ?></label>
                <input type="text" id="mif_website_<?php echo (int)$fid; ?>" name="mif_website" tabindex="-1" autocomplete="off">
            </div>
            <?php endif; ?>

            <?php if ($recaptcha && $site_key): ?>
            <input type="hidden" id="mif_recaptcha_token_<?php echo esc_attr($form_id); ?>" name="mif_recaptcha_token" value="">
            <?php endif; ?>

            <div class="mif-grid">
                <?php if ($use_custom): ?>
                <?php foreach ( $custom_fields as $cf ):
                    $cfid   = sanitize_key( $cf['id'] ?? '' );
                    $ftype  = $cf['type'] ?? 'text';
                    $flabel = $cf['label'] ?? '';
                    $fkey   = 'mif_field_' . $cfid;
                    $fval   = isset($_POST[$fkey]) ? wp_unslash($_POST[$fkey]) : ( is_array($cf['default'] ?? null) ? $cf['default'] : ($cf['default'] ?? '') );
                    $req    = ! empty($cf['required']);
                    $req_attr = $req ? ' required' : '';
                    $is_full = in_array($ftype, ['textarea','radio','checkbox','lgpd','stars','file','select'], true);
                ?>
                    <div class="mif-field <?php echo $is_full ? 'mif-full' : ''; ?>">
                    <?php if ( $ftype === 'lgpd' ): ?>
                        <label class="mif-lgpd-label">
                            <input type="checkbox" name="<?php echo esc_attr($fkey); ?>" value="1" <?php if (!empty($fval)) echo 'checked'; ?><?php echo $req_attr; ?>>
                            <span><?php echo wp_kses( $cf['lgpd_text'] ?? '', ['a'=>['href'=>[],'target'=>[]] ] ); ?></span>
                        </label>
                    <?php elseif ( $ftype === 'radio' || $ftype === 'checkbox' ):
                        $opts = array_values(array_filter(array_map('trim', explode("\n", $cf['options'] ?? ''))));
                        $fname = $fkey . ( $ftype === 'checkbox' ? '[]' : '' );
                        $raw_posted = isset($_POST[$fkey]) ? wp_unslash($_POST[$fkey]) : null;
                        $posted = is_array($raw_posted) ? $raw_posted : [ $raw_posted ?? '' ];
                    ?>
                        <label><?php echo esc_html($flabel); ?><?php if($req): ?> *<?php endif; ?></label>
                        <div class="<?php echo $ftype === 'radio' ? 'mif-radio-group' : 'mif-checkbox-group'; ?>">
                            <?php foreach ( $opts as $i => $op ): ?>
                            <label class="<?php echo $ftype === 'radio' ? 'mif-radio-label' : 'mif-check-label'; ?>">
                                <input type="<?php echo esc_attr($ftype); ?>" name="<?php echo esc_attr($fname); ?>" value="<?php echo esc_attr($op); ?>"
                                    <?php if ( in_array($op, (array)$posted, true) ) echo 'checked'; ?><?php if($req && $ftype==='radio') echo ' required'; ?>>
                                <?php echo esc_html($op); ?>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    <?php elseif ( $ftype === 'stars' ):
                        $star_fid = $form_id . '_' . $cfid;
                        $star_val = (int)( wp_unslash($_POST[$fkey] ?? 0) );
                    ?>
                        <div class="mif-stars-wrap">
                            <label><?php echo esc_html($flabel); ?><?php if($req): ?> *<?php endif; ?></label>
                            <div class="mif-stars" id="stars_<?php echo esc_attr($star_fid); ?>">
                                <?php for ( $s = 1; $s <= 5; $s++ ): ?>
                                <span class="mif-star" data-val="<?php echo $s; ?>" onclick="mifSetStar(this,'<?php echo esc_js($star_fid); ?>')">&#9733;</span>
                                <?php endfor; ?>
                            </div>
                            <input type="hidden" id="star_val_<?php echo esc_attr($star_fid); ?>" name="<?php echo esc_attr($fkey); ?>" value="<?php echo (int)$star_val; ?>">
                        </div>
                    <?php else: ?>
                        <label><?php echo esc_html($flabel); ?><?php if($req): ?> *<?php endif; ?></label>
                        <?php if ( $ftype === 'textarea' ): ?>
                            <textarea name="<?php echo esc_attr($fkey); ?>" placeholder="<?php echo esc_attr( $cf['placeholder'] ?? '' ); ?>"<?php echo $req_attr; ?>><?php echo esc_textarea( is_array($fval) ? '' : $fval ); ?></textarea>
                        <?php elseif ( $ftype === 'select' ):
                            $opts = array_values(array_filter(array_map('trim', explode("\n", $cf['options'] ?? ''))));
                        ?>
                            <select name="<?php echo esc_attr($fkey); ?>"<?php echo $req_attr; ?>>
                                <option value="" disabled <?php if($fval==='') echo 'selected'; ?>><?php esc_html_e( 'Select…', 'wp-bonjour-hi-forms' ); ?></option>
                                <?php foreach ( $opts as $op ): ?>
                                <option value="<?php echo esc_attr($op); ?>" <?php if($fval===$op) echo 'selected'; ?>><?php echo esc_html($op); ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php elseif ( $ftype === 'file' ): ?>
                            <input type="file" name="<?php echo esc_attr($fkey); ?>" data-max="<?php echo (int)($cf['max_size'] ?? 5); ?>"<?php echo $req_attr; ?>>
                            <?php if ( ! empty($cf['accept']) ): ?><span class="mif-hint-field"><?php echo sprintf( esc_html__( 'Max. %d MB', 'wp-bonjour-hi-forms' ), (int)($cf['max_size'] ?? 5) ); ?> — <?php echo esc_html($cf['accept']); ?></span><?php endif; ?>
                        <?php else:
                            $input_type = in_array($ftype, ['email','tel','number','date'], true) ? $ftype : 'text';
                        ?>
                            <input type="<?php echo esc_attr($input_type); ?>" name="<?php echo esc_attr($fkey); ?>"
                                placeholder="<?php echo esc_attr( $cf['placeholder'] ?? '' ); ?>"
                                value="<?php echo esc_attr( is_array($fval) ? '' : $fval ); ?>"
                                <?php if ($input_type === 'tel'): ?>class="mif-tel-mask" autocomplete="tel"<?php endif; ?><?php echo $req_attr; ?>>
                        <?php endif; ?>
                    <?php endif; ?>
                    </div>
                <?php endforeach; ?>
                <?php else: ?>
                <div class="mif-field mif-full">
                    <label><?php esc_html_e( 'Full name', 'wp-bonjour-hi-forms' ); ?></label>
                    <input type="text" name="mif_nome" placeholder="<?php echo esc_attr__( 'Your full name', 'wp-bonjour-hi-forms' ); ?>"
                        value="<?php echo esc_attr( wp_unslash($_POST['mif_nome'] ?? '') ); ?>" autocomplete="name" required>
                </div>
                <?php if ($show_tel): ?>
                <div class="mif-field">
                    <label><?php esc_html_e( 'Phone / WhatsApp', 'wp-bonjour-hi-forms' ); ?></label>
                    <input type="tel" class="mif-tel-mask" id="mif_tel_<?php echo esc_attr($form_id); ?>" name="mif_telefone" placeholder="<?php echo esc_attr__( '(51) 90000-0000', 'wp-bonjour-hi-forms' ); ?>"
                        value="<?php echo esc_attr( wp_unslash($_POST['mif_telefone'] ?? '') ); ?>" autocomplete="tel" required>
                </div>
                <?php endif; ?>
                <div class="mif-field <?php echo $show_tel ? '' : 'mif-full'; ?>">
                    <label><?php esc_html_e( 'Email', 'wp-bonjour-hi-forms' ); ?></label>
                    <input type="email" name="mif_email" placeholder="<?php echo esc_attr__( 'your@email.com', 'wp-bonjour-hi-forms' ); ?>"
                        value="<?php echo esc_attr( wp_unslash($_POST['mif_email'] ?? '') ); ?>" autocomplete="email" required>
                </div>
                <?php if ($show_assunto): ?>
                <div class="mif-field mif-full">
                    <label><?php esc_html_e( 'Subject', 'wp-bonjour-hi-forms' ); ?></label>
                    <select name="mif_assunto" required>
                        <option value="" disabled <?php if(empty($_POST['mif_assunto'])) echo 'selected'; ?>><?php esc_html_e( 'Select a subject…', 'wp-bonjour-hi-forms' ); ?></option>
                        <?php foreach($assuntos as $op): ?>
                            <option value="<?php echo esc_attr($op); ?>" <?php if( wp_unslash($_POST['mif_assunto'] ?? '') === $op ) echo 'selected'; ?>><?php echo esc_html($op); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                <?php if ($show_msg_f): ?>
                <div class="mif-field mif-full">
                    <label><?php esc_html_e( 'Message', 'wp-bonjour-hi-forms' ); ?></label>
                    <textarea name="mif_mensagem" placeholder="<?php echo esc_attr__( 'Write your message here…', 'wp-bonjour-hi-forms' ); ?>" required><?php echo esc_textarea( wp_unslash($_POST['mif_mensagem'] ?? '') ); ?></textarea>
                </div>
                <?php endif; ?>
                <?php endif; ?>
            </div>
            <button type="submit" class="mif-btn" id="<?php echo esc_attr($form_id); ?>-btn"><?php esc_html_e( 'Send Message →', 'wp-bonjour-hi-forms' ); ?></button>
        </form>

    </div>

    <script>

    // Stars rating
    window.mifSetStar = function(el, fid){
        var val = parseInt(el.dataset.val);
        document.getElementById('star_val_'+fid).value = val;
        var stars = el.parentNode.querySelectorAll('.mif-star');
        stars.forEach(function(s,i){ s.classList.toggle('lit', i < val); });
    };
    // Init existing star values
    document.querySelectorAll('.mif-stars').forEach(function(group){
        var fid = group.id.replace('stars_','');
        var val = parseInt(document.getElementById('star_val_'+fid)?.value||0);
        if(val) group.querySelectorAll('.mif-star').forEach(function(s,i){ s.classList.toggle('lit',i<val); });
        group.querySelectorAll('.mif-star').forEach(function(s){
            s.addEventListener('mouseover',function(){
                var v=parseInt(this.dataset.val);
                group.querySelectorAll('.mif-star').forEach(function(ss,i){ss.classList.toggle('lit',i<v);});
            });
            s.addEventListener('mouseleave',function(){
                var v=parseInt(document.getElementById('star_val_'+fid)?.value||0);
                group.querySelectorAll('.mif-star').forEach(function(ss,i){ss.classList.toggle('lit',i<v);});
            });
        });
    });
    (function(){
        document.querySelectorAll('.mif-tel-mask').forEach(function(tel){
            tel.addEventListener('input',function(){
                var v=this.value.replace(/\D/g,'').slice(0,11);
                if(v.length>10) v=v.replace(/^(\d{2})(\d{5})(\d{4})$/,'($1) $2-$3');
                else if(v.length>6) v=v.replace(/^(\d{2})(\d{4})(\d*)$/,'($1) $2-$3');
                else if(v.length>2) v=v.replace(/^(\d{2})(\d*)$/,'($1) $2');
                this.value=v;
            });
        });
        <?php if ($recaptcha && $site_key): ?>
        var form = document.getElementById('<?php echo esc_js($form_id); ?>');
        var btn  = document.getElementById('<?php echo esc_js($form_id); ?>-btn');
        if(form) form.addEventListener('submit', function(e){
            e.preventDefault();
            btn.disabled = true;
            btn.textContent = '<?php echo esc_js( __( 'Verifying…', 'wp-bonjour-hi-forms' ) ); ?>';
            grecaptcha.ready(function(){
                grecaptcha.execute('<?php echo esc_js($site_key); ?>', {action:'contact'}).then(function(token){
                    document.getElementById('mif_recaptcha_token_<?php echo esc_js($form_id); ?>').value = token;
                    form.submit();
                }).catch(function(){ form.submit(); });
            });
        });
        <?php endif; ?>
    })();
    </script>
    <?php
    return ob_get_clean();
}
}
