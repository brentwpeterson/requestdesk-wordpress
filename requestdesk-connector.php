<?php
/**
 * Plugin Name: RequestDesk Connector
 * Plugin URI: https://requestdesk.ai
 * Description: Connects RequestDesk.ai to WordPress for publishing content with secure API key authentication and AEO/AIO/GEO optimization
 * Version: 2.78.1
 * Author: RequestDesk Team
 * License: GPL v2 or later
 * Text Domain: requestdesk-connector
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('REQUESTDESK_VERSION', '2.78.1');
define('REQUESTDESK_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('REQUESTDESK_PLUGIN_URL', plugin_dir_url(__FILE__));

// Site-specific modules (partner, case-study, promote, content-audit) are off
// unless a site turns them on. They add admin menus and importers that most
// installs have no use for.
//
// This used to be an allowlist of hostnames written into this file. That put a
// customer's domains in the source of a distributed plugin -- readable by
// everyone who installs it, and unchangeable without a code edit, so a staging
// or renamed site silently lost its features. Configuration does not belong in
// a repo. Removed 2026-08-03; see violation #290.
//
// Resolution order:
//   1. REQUESTDESK_CC_FEATURES in wp-config.php  (deployment override, wins)
//   2. the "Enable site-specific modules" setting (Settings -> RequestDesk)
//   3. a one-time inference for installs that predate the setting
function requestdesk_is_cc_site() {
    if (defined('REQUESTDESK_CC_FEATURES')) {
        return (bool) REQUESTDESK_CC_FEATURES;
    }

    $settings = get_option('requestdesk_settings', array());
    if (is_array($settings) && array_key_exists('enable_site_modules', $settings)) {
        return !empty($settings['enable_site_modules']);
    }

    return requestdesk_seed_site_modules_setting();
}

/**
 * One-time migration for installs that predate the setting.
 *
 * Infers from CONTENT rather than hostname: a site that already holds
 * cc_case_study or cc_partner posts was plainly using these modules, so turning
 * them off underneath it would be a regression. Anything else defaults to off,
 * which is the correct default for a module most installs do not want.
 *
 * Writes the answer to the setting so this never runs twice, and so the value
 * becomes editable in admin like any other setting.
 */
function requestdesk_seed_site_modules_setting() {
    global $wpdb;

    $has_content = false;
    // Direct query on purpose: post types are not registered yet at plugin load,
    // and this runs once in the life of an install.
    $found = $wpdb->get_var(
        "SELECT ID FROM {$wpdb->posts}
          WHERE post_type IN ('cc_case_study','cc_partner')
            AND post_status NOT IN ('auto-draft','trash')
          LIMIT 1"
    );
    if ($found) {
        $has_content = true;
    }

    $settings = get_option('requestdesk_settings', array());
    if (!is_array($settings)) {
        $settings = array();
    }
    $settings['enable_site_modules'] = $has_content;
    update_option('requestdesk_settings', $settings);

    return $has_content;
}

// Load plugin files with error handling
$plugin_files = array(
    'includes/class-requestdesk-api.php',
    'includes/class-requestdesk-headless-api.php',
    'includes/class-requestdesk-post-handler.php',
    'includes/class-requestdesk-push.php',
    'admin/settings-page.php',
    'admin/headless-settings-page.php',
    'includes/class-requestdesk-aeo-core.php',
    // Yoast SEO compatibility: hands the connector's JSON-LD to Yoast's graph
    // when Yoast is active. No Yoast dependency at load; see the class doc.
    'includes/class-requestdesk-yoast-schema.php',
    // RequestDesk wins over Yoast for head meta tags when Yoast is active.
    'includes/class-requestdesk-yoast-meta.php',
    'includes/class-requestdesk-content-analyzer.php',
    'includes/class-requestdesk-content-detector.php', // NEW: AI-First Schema Detection
    'includes/class-requestdesk-schema-generator.php',
    'includes/class-requestdesk-freshness-tracker.php',
    'includes/class-requestdesk-citation-tracker.php',
    'includes/class-requestdesk-claude-integration.php',
    'admin/aeo-settings-page.php',
    'admin/aeo-meta-boxes.php',
    'admin/aeo-bulk-optimizer.php',
    'admin/aeo-template-importer.php',
    'admin/aeo-action-instructions.php',
    'admin/aeo-template-enhanced.php',
    'admin/aeo-template-about.php',
    'includes/class-requestdesk-frontend-qa.php',
    'includes/class-requestdesk-child-grid.php',
    'includes/class-requestdesk-homepage-hero.php',
    'admin/homepage-hero-settings-page.php',
    'includes/class-requestdesk-stats-bar.php',
    'admin/stats-bar-settings-page.php',
    // Shared, off until switched on in Settings -> A/B Test. Renders nothing
    // and registers only the counter route while no test is running.
    'includes/class-requestdesk-ab-test.php',
    'admin/ab-test-settings-page.php',
    // Shared, off until switched on in Settings -> Website Chat. Prints one
    // footer script tag for the agent's RequestDesk website chat, nothing else.
    'includes/class-requestdesk-site-chat.php',
    'admin/site-chat-settings-page.php',
    'includes/class-requestdesk-comparison-table.php',
    'includes/class-requestdesk-indexnow.php',
    'includes/class-requestdesk-asset-hub.php',
    'includes/class-requestdesk-comment-link-stripper.php',
    // Shared, not CC-gated. Unlike partner and case-study this registers no
    // public URL and no archive (public => false), so an install that has no
    // videos gets an empty admin screen and nothing else. That is the exact
    // failure the case-study incident above was about, and it cannot happen here.
    'includes/class-requestdesk-video.php',
    // Shared like video, but rd_event DOES have a public side: it registers
    // /events/<slug>/ and an /events/ archive. Since 2026-09-17 that public
    // registration happens only on site-module installs (see
    // RequestDesk_Event::register_post_type); elsewhere the post type is
    // admin-only, so a client site gains no URL by activating the plugin.
    'includes/class-requestdesk-event.php',
    // Shared, admin-only like video (public => false, no URL, no archive).
    // Must load before the site-module files: it answers /go/<offer-slug> at
    // init priority 0, and QR Redirect also hooks /go at 0, so this one has
    // to be added first for an offer's slug to win. It answers nothing but a
    // live offer's own slug, so an install with no offers gains no /go route.
    'includes/class-requestdesk-offer.php',
    // Shared. Extra headless frontends served from this install, each with its
    // own types (public => false, like video). An install with no sites
    // configured registers nothing but the settings screen.
    'includes/class-requestdesk-headless-sites.php',
    'admin/headless-sites-page.php'
    // partner and case-study moved to $cc_only_files below. Leaving them here
    // is what made the gate a no-op for them: require_once from this list runs
    // first, so adding them to the gated list alone changes nothing.
);

// CC-only modules. These grew inside Content Cucumber's tree between 2.25.0
// and 2.35.0, while the shared plugin sat at 2.24.1 — the two forked because
// CC deploys through LocalWP and never read this repo. Reconciled 2026-08-01.
//
// They are gated at require time rather than inside each class: the
// $aeo_classes loop in requestdesk_init() is class_exists()-guarded, so not
// loading the file is enough to keep RequestDesk_Promote and
// RequestDesk_Admin_Columns from being constructed, and QR Redirect
// self-instantiates on require. Talk Commerce shares this plugin and should
// not sprout a /go redirect or a Promote button it has no use for.
//
// To turn them on for a site: tick "Enable site-specific modules" in Settings
// -> RequestDesk, or define REQUESTDESK_CC_FEATURES true in wp-config.php to
// force it either way. (This used to say "add the host to
// requestdesk_is_cc_site()". There are no hosts in here any more.)
$cc_only_files = array(
    'includes/class-requestdesk-content-audit.php',
    'includes/class-requestdesk-promote.php',
    'includes/class-requestdesk-admin-columns.php',
    'includes/class-requestdesk-qr-redirect.php',
    // Audit capture is Content Cucumber's lead form for its own audits: a
    // cc_audit_request post type, an "Audit Requests" admin menu, and a
    // shortcode whose default heading reads "Your Content Cucumber audit".
    // It also registers cc-audit/v1/request with permission_callback
    // __return_true, so on a client install anyone on the internet could
    // create published posts and make the site send mail. Gated 2026-09-17.
    'includes/class-requestdesk-audit-capture.php',
    // Partner and case-study belong here too. The comment at the top of this
    // file has always named them as site-specific, and requestdesk_seed_site_
    // modules_setting() infers the setting by looking for cc_case_study and
    // cc_partner posts, so the whole gate is built around them. They were never
    // in this list, so they loaded everywhere regardless.
    //
    // What that looked like: Talk Commerce went 2.15.0 -> 2.37.1 on 2026-08-03
    // and came up serving an empty "Case Studies - Talk Commerce" archive at
    // /our-work/case-studies/, because registering the post type registers its
    // archive. Nothing was exposed, since that install has no cc_case_study
    // posts, but a thin public URL appeared on a site that has no case studies
    // and no use for the feature. Checking the four names above said the gate
    // held; the gate did not cover what its own comment claimed.
    'includes/class-requestdesk-partner.php',
    'includes/class-requestdesk-case-study.php',
    'includes/class-requestdesk-case-study-wizard.php',
    'includes/class-requestdesk-case-study-wizard-api.php',
    // Glossary terms (cc_glossary) at /aeo-glossary/<term>/. Content
    // Cucumber's AEO glossary, no use on a client install. 2026-11-20.
    'includes/class-requestdesk-glossary.php',
    // Research library (cc_research): Content Cucumber's studies and reports
    // at /research/. Staged at /research-library/ until switched live in
    // Research > Settings. 2026-11-20.
    'includes/class-requestdesk-research.php'
);

if (function_exists('requestdesk_is_cc_site') && requestdesk_is_cc_site()) {
    $plugin_files = array_merge($plugin_files, $cc_only_files);
}

foreach ($plugin_files as $file) {
    $file_path = REQUESTDESK_PLUGIN_DIR . $file;
    if (file_exists($file_path)) {
        require_once $file_path;
    } else {
        // Log missing file but don't stop execution
        if (function_exists('error_log')) {
            error_log('RequestDesk: Missing plugin file: ' . $file_path);
        }
    }
}

// Register the Yoast schema-graph filters. They only ever fire on a site where
// Yoast SEO builds its graph, so this is inert everywhere else.
if (class_exists('RequestDesk_Yoast_Schema')) {
    RequestDesk_Yoast_Schema::register();
}
if (class_exists('RequestDesk_Yoast_Meta')) {
    RequestDesk_Yoast_Meta::register();
}

// Comparison table styles are now enqueued on-demand by
// RequestDesk_Comparison_Table::enqueue_assets() when the
// [requestdesk_comparison_table] shortcode renders. The previous
// unconditional enqueue here loaded the stylesheet on every page even
// when no comparison table was present (render-blocking dead weight).
// Removed in v2.16.0.

// Register custom 5-minute cron schedule
if (function_exists('add_filter')) {
    add_filter('cron_schedules', 'requestdesk_add_cron_schedules');
}

function requestdesk_add_cron_schedules($schedules) {
    $schedules['every_five_minutes'] = array(
        'interval' => 300,
        'display'  => __('Every 5 Minutes'),
    );
    return $schedules;
}

/**
 * One-time cleanup of Content Cucumber's values on sites that are not Content
 * Cucumber.
 *
 * Until 2.48.0 the activation routine seeded Content Cucumber's HubSpot portal
 * and form, and Content Cucumber's business stats, into every install. Fixing
 * the defaults only helps a fresh install; a site that activated an earlier
 * build already has those values in its database, and its hero form still
 * submits into Content Cucumber's CRM.
 *
 * Only EXACT matches to the seeded values are cleared, so anything the site
 * owner typed is left alone. Runs once per site.
 */
function requestdesk_clear_seeded_cc_defaults() {
    if (get_option('requestdesk_cc_defaults_cleared')) {
        return;
    }
    update_option('requestdesk_cc_defaults_cleared', REQUESTDESK_VERSION, false);

    if (function_exists('requestdesk_is_cc_site') && requestdesk_is_cc_site()) {
        return;
    }

    $hero = get_option('requestdesk_homepage_hero_settings', array());
    if (is_array($hero)) {
        $changed = false;
        if (isset($hero['hubspot_portal_id']) && $hero['hubspot_portal_id'] === '39487190') {
            $hero['hubspot_portal_id'] = '';
            $changed = true;
        }
        if (isset($hero['hubspot_form_id']) && $hero['hubspot_form_id'] === '3c945309-67c6-4812-ab65-c7280682e005') {
            $hero['hubspot_form_id'] = '';
            $changed = true;
        }
        if ($changed) {
            update_option('requestdesk_homepage_hero_settings', $hero);
            error_log('[RequestDesk] Cleared Content Cucumber\'s HubSpot portal/form from this site\'s hero settings. Set your own in RequestDesk > Homepage Hero.');
        }
    }

    $stats = get_option('requestdesk_stats_bar_settings', array());
    if (is_array($stats) && !empty($stats['stats']) && is_array($stats['stats'])) {
        $values = wp_list_pluck($stats['stats'], 'value');
        if ($values === array('60,000 +', '55 Million +', '4.9/5')) {
            $stats['stats'] = array();
            update_option('requestdesk_stats_bar_settings', $stats);
            error_log('[RequestDesk] Cleared Content Cucumber\'s stats from this site\'s stats bar. Set your own in RequestDesk > Stats Bar.');
        }
    }
}

// Initialize the plugin with safety checks
if (function_exists('add_action')) {
    add_action('init', 'requestdesk_clear_seeded_cc_defaults', 1);
    add_action('init', 'requestdesk_init');
} else {
    // Fallback initialization if add_action isn't available
    if (function_exists('requestdesk_init')) {
        requestdesk_init();
    }
}

function requestdesk_init() {
    // Register REST API endpoints with safety check
    if (function_exists('add_action')) {
        add_action('rest_api_init', 'requestdesk_register_api_endpoints');

        // Add admin menu
        add_action('admin_menu', 'requestdesk_add_admin_menu');

        // Initialize AEO admin functionality
        add_action('admin_menu', 'requestdesk_aeo_add_admin_menu');
        add_action('add_meta_boxes', 'requestdesk_aeo_add_meta_boxes');

        // Initialize Headless API admin menu
        if (function_exists('requestdesk_headless_add_admin_menu')) {
            add_action('admin_menu', 'requestdesk_headless_add_admin_menu', 20);
        }

        // Schedule headless API usage sync (every 5 minutes)
        add_action('requestdesk_sync_headless_counts', 'requestdesk_sync_headless_counts_callback');
        if (!wp_next_scheduled('requestdesk_sync_headless_counts')) {
            wp_schedule_event(time(), 'every_five_minutes', 'requestdesk_sync_headless_counts');
        }
    }

    // Initialize push functionality with error handling
    if (class_exists('RequestDesk_Push')) {
        try {
            new RequestDesk_Push();
        } catch (Throwable $e) {
            if (function_exists('error_log')) {
                error_log('RequestDesk: Failed to initialize Push: ' . $e->getMessage());
            }
        }
    }

    // Initialize AEO functionality with error handling
    $aeo_classes = array(
        'RequestDesk_AEO_Core',
        'RequestDesk_Content_Analyzer',
        'RequestDesk_Schema_Generator',
        'RequestDesk_Freshness_Tracker',
        'RequestDesk_Citation_Tracker',
        'RequestDesk_Frontend_QA',
        'RequestDesk_IndexNow',
        'RequestDesk_Promote',
        'RequestDesk_Admin_Columns',
        'RequestDesk_Video',
        'RequestDesk_Event',
        'RequestDesk_Headless_Sites',
        'RequestDesk_Comment_Link_Stripper',
        'RequestDesk_Site_Chat'
    );

    foreach ($aeo_classes as $class_name) {
        if (class_exists($class_name)) {
            try {
                new $class_name();
            } catch (Throwable $e) {
                if (function_exists('error_log')) {
                    error_log("RequestDesk: Failed to initialize $class_name: " . $e->getMessage());
                }
            }
        }
    }
}

/**
 * Register REST API endpoints
 */
function requestdesk_register_api_endpoints() {
    $api = new RequestDesk_API();
    $api->register_routes();

    // Register headless CMS endpoints for Astro/frontend use
    if (class_exists('RequestDesk_Headless_API')) {
        $headless_api = new RequestDesk_Headless_API();
        $headless_api->register_routes();
    }
}

/**
 * Keep the Connector's content menus together in the admin sidebar.
 *
 * Partners, Case Studies, Offers, Glossary, Research, Videos, Events, Audit
 * Requests, each headless site and the RequestDesk menu each registered their
 * own top-level menu at positions 25 to 31, so they landed between core and
 * third-party menus in no order (Content Cucumber had HubSpot in the middle of
 * them). They now sit as one block after Comments, between two dividers. Only
 * the order changes: every menu keeps its own items, and a menu this install
 * does not have is skipped. Brent, 2026-12-18 (menu cleanup, option B).
 */
add_action('admin_menu', function () {
    global $menu;
    $menu[] = array('', 'read', 'separator-rd-content', '', 'wp-menu-separator');
    $menu[] = array('', 'read', 'separator-rd-content-end', '', 'wp-menu-separator');
}, 999);
add_filter('custom_menu_order', '__return_true');
add_filter('menu_order', function ($order) {
    if (!is_array($order)) {
        return $order;
    }
    $block = array();
    foreach (array('cc_partner', 'cc_case_study', 'rd_offer', 'cc_glossary', 'cc_research', 'rd_video', 'rd_event', 'cc_audit_request') as $type) {
        $block[] = 'edit.php?post_type=' . $type;
    }
    if (class_exists('RequestDesk_Headless_Sites')) {
        foreach (RequestDesk_Headless_Sites::get_sites() as $site) {
            if (!empty($site['types'][0]['slug'])) {
                $block[] = 'edit.php?post_type=' . $site['types'][0]['slug'];
            }
        }
    }
    $block[] = 'requestdesk-aeo-analytics';
    $present = array_values(array_intersect($block, $order));
    if (!$present) {
        return $order;
    }
    $rest = array_values(array_diff($order, $present, array('separator-rd-content', 'separator-rd-content-end')));
    $at = array_search('edit-comments.php', $rest, true);
    $at = $at === false ? count($rest) : $at + 1;
    array_splice($rest, $at, 0, array_merge(array('separator-rd-content'), $present, array('separator-rd-content-end')));
    return $rest;
}, 999);

/**
 * Order the RequestDesk submenu by how often each page is used.
 *
 * Each page added itself at its own admin_menu priority (10 to 25), so the
 * submenu listed features in the order they were built. It now reads as a
 * workflow: daily work, then maintenance, then one-time setup. Two labels say
 * what the page is: the first item is the Dashboard, and Bulk Tools (site
 * rescans) is Rescan Tools, so it is not confused with the Bulk Optimizer.
 * A page this install does not have is skipped; a page not listed here keeps
 * its place at the end. Brent, 2026-12-18.
 */
add_action('admin_menu', function () {
    global $submenu;
    $parent = 'requestdesk-aeo-analytics';
    if (empty($submenu[$parent]) || !is_array($submenu[$parent])) {
        return;
    }
    $order = array(
        // Daily work
        'requestdesk-aeo-analytics',
        'requestdesk-content-audit',
        'requestdesk-aeo-bulk-optimizer',
        'requestdesk-video-opportunities',
        'requestdesk-brand-assets',
        // Maintenance
        'requestdesk-aeo-bulk',
        'requestdesk-indexnow',
        // Setup
        'requestdesk-settings',
        'requestdesk-headless',
        'requestdesk-headless-sites',
        'requestdesk-template-importer',
    );
    $labels = array(
        'requestdesk-aeo-analytics' => 'Dashboard',
        'requestdesk-aeo-bulk'      => 'Rescan Tools',
    );
    $by_slug = array();
    $others  = array();
    foreach ($submenu[$parent] as $item) {
        if (isset($labels[$item[2]])) {
            $item[0] = $labels[$item[2]];
        }
        if (in_array($item[2], $order, true)) {
            $by_slug[$item[2]] = $item;
        } else {
            $others[] = $item;
        }
    }
    $sorted = array();
    foreach ($order as $slug) {
        if (isset($by_slug[$slug])) {
            $sorted[] = $by_slug[$slug];
        }
    }
    $submenu[$parent] = array_merge($sorted, $others);
}, 999);

/**
 * Add admin menu
 */
function requestdesk_add_admin_menu() {
    // Main menu page - AEO Analytics Dashboard
    add_menu_page(
        'RequestDesk AEO Dashboard',
        'RequestDesk',
        'manage_options',
        'requestdesk-aeo-analytics',
        'requestdesk_aeo_analytics_page',
        'dashicons-chart-area',
        30
    );

    // Combined Settings page (RequestDesk + AEO settings)
    add_submenu_page(
        'requestdesk-aeo-analytics',
        'RequestDesk Settings',
        'Settings',
        'manage_options',
        'requestdesk-settings',
        'requestdesk_combined_settings_page'
    );
}

/**
 * Combined Settings Page (RequestDesk + AEO Settings)
 */
function requestdesk_combined_settings_page() {
    ?>
    <div class="wrap">
        <h1>RequestDesk Settings</h1>

        <nav class="nav-tab-wrapper">
            <a href="#general" class="nav-tab nav-tab-active" onclick="openTab(event, 'general')">General Settings</a>
            <a href="#aeo" class="nav-tab" onclick="openTab(event, 'aeo')">AEO Settings</a>
            <a href="#seo" class="nav-tab" onclick="openTab(event, 'seo')">SEO</a>
            <a href="#homepage-hero" class="nav-tab" onclick="openTab(event, 'homepage-hero')">Homepage Hero</a>
            <a href="#stats-bar" class="nav-tab" onclick="openTab(event, 'stats-bar')">Stats Bar</a>
            <a href="#ab-test" class="nav-tab" onclick="openTab(event, 'ab-test')">A/B Test</a>
            <a href="#site-chat" class="nav-tab" onclick="openTab(event, 'site-chat')">Website Chat</a>
        </nav>

        <!-- General RequestDesk Settings Tab -->
        <div id="general" class="tab-content" style="display: block;">
            <?php
            // Include the original RequestDesk settings content
            ob_start();
            requestdesk_settings_page();
            $settings_content = ob_get_clean();

            // Remove the outer wrap div and h1 to avoid duplication
            $settings_content = preg_replace('/<div class="wrap">.*?<h1>.*?<\/h1>/s', '', $settings_content);
            $settings_content = preg_replace('/<\/div>\s*$/', '', $settings_content);

            echo $settings_content;
            ?>
        </div>

        <!-- AEO Settings Tab -->
        <div id="aeo" class="tab-content" style="display: none;">
            <?php
            // Include the AEO settings content
            ob_start();
            requestdesk_aeo_settings_page();
            $aeo_content = ob_get_clean();

            // Remove the outer wrap div and h1 to avoid duplication
            $aeo_content = preg_replace('/<div class="wrap">.*?<h1>.*?<\/h1>/s', '', $aeo_content);
            $aeo_content = preg_replace('/<\/div>\s*$/', '', $aeo_content);

            echo $aeo_content;
            ?>
        </div>

        <!-- SEO Settings Tab (site-wide defaults read by the theme) -->
        <div id="seo" class="tab-content" style="display: none;">
            <?php
            if (function_exists('requestdesk_seo_settings_tab')) {
                requestdesk_seo_settings_tab();
            }
            ?>
        </div>

        <!-- Homepage Hero Settings Tab -->
        <div id="homepage-hero" class="tab-content" style="display: none;">
            <?php
            if (function_exists('requestdesk_homepage_hero_settings_page')) {
                requestdesk_homepage_hero_settings_page();
            }
            ?>
        </div>

        <!-- Stats Bar Settings Tab -->
        <div id="stats-bar" class="tab-content" style="display: none;">
            <?php
            if (function_exists('requestdesk_stats_bar_settings_page')) {
                requestdesk_stats_bar_settings_page();
            }
            ?>
        </div>

        <!-- A/B Test Settings Tab -->
        <div id="ab-test" class="tab-content" style="display: none;">
            <?php
            if (function_exists('requestdesk_ab_test_settings_page')) {
                requestdesk_ab_test_settings_page();
            }
            ?>
        </div>

        <!-- Website Chat Settings Tab -->
        <div id="site-chat" class="tab-content" style="display: none;">
            <?php
            if (function_exists('requestdesk_site_chat_settings_page')) {
                requestdesk_site_chat_settings_page();
            }
            ?>
        </div>
    </div>

    <style>
    .nav-tab-wrapper {
        margin-bottom: 20px;
    }
    .tab-content {
        display: none;
    }
    .tab-content.active {
        display: block;
    }
    </style>

    <script>
    function openTab(evt, tabName) {
        var i, tabcontent, tablinks;
        tabcontent = document.getElementsByClassName("tab-content");
        for (i = 0; i < tabcontent.length; i++) {
            tabcontent[i].style.display = "none";
        }
        tablinks = document.getElementsByClassName("nav-tab");
        for (i = 0; i < tablinks.length; i++) {
            tablinks[i].classList.remove("nav-tab-active");
        }
        document.getElementById(tabName).style.display = "block";
        evt.currentTarget.classList.add("nav-tab-active");
    }
    </script>
    <?php
}

/**
 * Sync headless API request counts to RequestDesk.
 *
 * Reads the buffered count, POSTs it to the RequestDesk sync endpoint,
 * and on success subtracts the synced amount (not reset to 0) so requests
 * arriving during the sync are not lost.
 */
function requestdesk_sync_headless_counts_callback() {
    global $wpdb;

    // Read current buffered count
    $count = (int) get_option('requestdesk_headless_api_count', 0);
    if ($count <= 0) {
        return; // Nothing to sync
    }

    // Get the agent API key from headless settings (or main settings fallback)
    $headless_settings = get_option('requestdesk_headless_settings', array());
    $settings = get_option('requestdesk_settings', array());
    $api_key = !empty($headless_settings['api_key']) ? $headless_settings['api_key'] : ($settings['api_key'] ?? '');

    if (empty($api_key)) {
        error_log('RequestDesk: Cannot sync headless counts - no API key configured');
        return;
    }

    // Get RequestDesk API URL from settings (default to production)
    $api_url = !empty($headless_settings['requestdesk_url'])
        ? rtrim($headless_settings['requestdesk_url'], '/')
        : 'https://app.requestdesk.ai';

    $response = wp_remote_post($api_url . '/api/usage/headless-sync', array(
        'headers' => array(
            'Content-Type'  => 'application/json',
            'Authorization' => 'Bearer ' . $api_key,
        ),
        'body'    => json_encode(array(
            'count'    => $count,
            'source'   => 'wordpress',
            'site_url' => home_url(),
        )),
        'timeout' => 15,
    ));

    if (is_wp_error($response)) {
        error_log('RequestDesk: Headless sync failed - ' . $response->get_error_message());
        return; // Keep buffer, retry next cron run
    }

    $status_code = wp_remote_retrieve_response_code($response);
    if ($status_code !== 200) {
        error_log('RequestDesk: Headless sync returned HTTP ' . $status_code);
        return; // Keep buffer, retry next cron run
    }

    // Success: subtract the synced amount (not reset to 0) for concurrent safety
    $wpdb->query($wpdb->prepare(
        "UPDATE {$wpdb->options} SET option_value = GREATEST(option_value - %d, 0) WHERE option_name = 'requestdesk_headless_api_count'",
        $count
    ));
}

/**
 * Activation hook with safety checks
 */
if (function_exists('register_activation_hook')) {
    register_activation_hook(__FILE__, 'requestdesk_activate');
}

function requestdesk_activate() {
    // Create database table for sync logs if needed
    global $wpdb;
    
    $table_name = $wpdb->prefix . 'requestdesk_sync_log';
    
    $charset_collate = $wpdb->get_charset_collate();
    
    $sql = "CREATE TABLE IF NOT EXISTS $table_name (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        ticket_id varchar(255) NOT NULL,
        post_id bigint(20) NOT NULL,
        agent_id varchar(255) NOT NULL,
        sync_status varchar(50) DEFAULT 'success',
        sync_date datetime DEFAULT CURRENT_TIMESTAMP,
        error_message text,
        PRIMARY KEY (id),
        KEY ticket_id (ticket_id),
        KEY agent_id (agent_id)
    ) $charset_collate;";
    
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);

    // Create AEO data table
    $aeo_table_name = $wpdb->prefix . 'requestdesk_aeo_data';

    $aeo_sql = "CREATE TABLE IF NOT EXISTS $aeo_table_name (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        post_id bigint(20) NOT NULL,
        content_type varchar(20) DEFAULT 'post',
        aeo_score tinyint(3) DEFAULT 0,
        last_analyzed datetime DEFAULT CURRENT_TIMESTAMP,
        ai_questions longtext,
        faq_data longtext,
        citation_stats longtext,
        optimization_status varchar(20) DEFAULT 'pending',
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY post_id (post_id),
        KEY content_type (content_type),
        KEY optimization_status (optimization_status),
        KEY aeo_score (aeo_score)
    ) $charset_collate;";

    dbDelta($aeo_sql);

    // Set default options
    add_option('requestdesk_settings', array(
        'debug_mode' => false,
        'allowed_post_types' => array('post'),
        'default_post_status' => 'draft',
        'api_key' => '', // Must be configured by user for security
        'claude_api_key' => '',
        'claude_model' => 'claude-sonnet-4-5-20250929'
    ));

    // Set default AEO options
    add_option('requestdesk_aeo_settings', array(
        'enabled' => true,
        'auto_optimize_on_publish' => true,
        'auto_optimize_on_update' => false,
        'generate_faq_schema' => true,
        'extract_qa_pairs' => true,
        'track_citations' => true,
        'monitor_freshness' => true,
        'min_content_length' => 300,
        'qa_extraction_confidence' => 0.7,
        'freshness_alert_days' => 90
    ));

    // Set default Homepage Hero options
    // The HubSpot portal and form start EMPTY. They used to be seeded with
    // Content Cucumber's own portal 39487190 and form 3c945309-..., so a client
    // who placed [requestdesk_homepage_hero] sent their leads into Content
    // Cucumber's CRM. The hero renders no form until an admin fills these in.
    add_option('requestdesk_homepage_hero_settings', array(
        'headline'              => 'Humans<br>Writing<br>Content',
        'form_heading'          => "Let's write your success story!",
        'seo_text'              => 'Humans in the loop. We believe AI should enhance human creativity, not replace it. Our approach: AI-powered content creation with human editors reviewing every piece. Executing with precision. Complete brand consistency across all platforms.',
        'hubspot_portal_id'     => '',
        'hubspot_form_id'       => '',
        'hubspot_region'        => 'na1',
        'terminal_enabled'      => true,
        'terminal_sequences'    => array(
            array(
                array('text' => 'Write more, prompt less.', 'delay' => 500),
                array('text' => "\nNo AI slop.", 'delay' => 500),
                array('text' => "\nHumans in the loop. Always.", 'delay' => 1200),
            ),
            array(
                array('text' => '> content_engine.start()', 'delay' => 500),
                array('text' => "\nLoading brand voice...", 'delay' => 700),
                array('text' => "\nHuman writers standing by.", 'delay' => 900),
                array('text' => "\nReady.", 'delay' => 1200),
            ),
            array(
                array('text' => 'Blog posts. Landing pages.', 'delay' => 500),
                array('text' => "\nSocial. Email. SEO.", 'delay' => 500),
                array('text' => "\nAll written by real humans.", 'delay' => 1200),
            ),
        ),
        'terminal_type_speed_min' => 45,
        'terminal_type_speed_max' => 95,
        'hero_bg_color'           => '#000000',
        'headline_color'          => '#58c558',
        'max_width'               => 1200,
    ));

    // Set default Stats Bar options
    // Stats start EMPTY. These used to seed Content Cucumber's own numbers
    // (60,000+ projects, 55 million words, 4.9/5), which a client publishing
    // [requestdesk_stats_bar] would have stated as facts about their business.
    add_option('requestdesk_stats_bar_settings', array(
        'stats' => array(),
        'bg_color'    => '#000000',
        'value_color' => '#FF8C00',
        'label_color' => '#ffffff',
        'max_width'   => 1200,
        'columns'     => 3,
    ));

    // Initialize headless API request counter
    add_option('requestdesk_headless_api_count', 0);

    // Flush rewrite rules for REST API
    flush_rewrite_rules();

    // Mark activation as complete to enable auto-updater safely
    update_option('requestdesk_activation_complete', true);
}

/**
 * Deactivation hook with safety checks
 */
if (function_exists('register_deactivation_hook')) {
    register_deactivation_hook(__FILE__, 'requestdesk_deactivate');
}

function requestdesk_deactivate() {
    // Every hook this plugin schedules. Missing one leaves WP-Cron firing a
    // hook with no listener, daily, forever after deactivation.
    foreach (array(
        'requestdesk_sync_headless_counts',
        'requestdesk_freshness_monitor',
        'requestdesk_citation_monitor',
        'requestdesk_process_aeo_optimization',
    ) as $hook) {
        wp_clear_scheduled_hook($hook);
    }
    flush_rewrite_rules();
}

/**
 * AJAX handler: mint a fresh RequestDesk API key for THIS site.
 *
 * Deliberately does NOT save. It hands the candidate key back to the settings
 * form so the key only becomes active when the admin clicks Save Settings,
 * which gives them a chance to copy it first. Saving on generate (the pattern
 * IndexNow uses for its own key) would instantly reject every integration
 * already pointed at this site, with no warning and no copy of the new value.
 *
 * Format matches the existing keys: 32 random bytes as 43-char base64url.
 */
if (function_exists('add_action')) {
    add_action('wp_ajax_requestdesk_generate_api_key', 'requestdesk_generate_api_key');
}

function requestdesk_generate_api_key() {
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => 'Insufficient permissions'), 403);
    }
    check_ajax_referer('requestdesk_generate_api_key', 'nonce');

    $key = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');

    wp_send_json_success(array('key' => $key));
}

/**
 * AJAX handler for testing Claude API connection with safety checks
 */
if (function_exists('add_action')) {
    add_action('wp_ajax_test_claude_connection', 'requestdesk_test_claude_connection');
}

function requestdesk_test_claude_connection() {
    // Verify nonce
    if (!wp_verify_nonce($_POST['nonce'], 'test_claude_connection')) {
        wp_die('Invalid nonce');
    }

    // Check user permissions
    if (!current_user_can('manage_options')) {
        wp_die('Insufficient permissions');
    }

    $api_key = sanitize_text_field($_POST['api_key']);

    if (empty($api_key)) {
        wp_send_json_error(array('message' => 'API key is required'));
        return;
    }

    // Temporarily store the API key for testing
    $original_settings = get_option('requestdesk_settings', array());
    $test_settings = $original_settings;
    $test_settings['claude_api_key'] = $api_key;
    update_option('requestdesk_settings', $test_settings);

    // Test the connection
    $claude = new RequestDesk_Claude_Integration();
    $result = $claude->test_connection();

    // Restore original settings
    update_option('requestdesk_settings', $original_settings);

    if (is_wp_error($result)) {
        wp_send_json_error(array('message' => $result->get_error_message()));
    } else {
        wp_send_json_success(array(
            'message' => 'Connection successful! Model: ' . $result['model'],
            'response' => $result['response']
        ));
    }
}

