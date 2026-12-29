<?php
/**
 * Plugin Name: Admin Quick Search (Ctrl+K)
 * Plugin URI: https://github.com/StarScream256/slims-admin-quick-search.git
 * Description: Global Command Palette (Ctrl+K / Cmd+K) to quickly search and jump to any Admin module, submenu, setting, or individual record (bib:, item:, member:, content:, user:).
 * Version: 1.1.0
 * Author: Muhammad Arif Hermawan
 * Author URI: https://arif-hermawan.vercel.app/
 */

use SLiMS\Plugins;

$plugins = Plugins::getInstance();

// Handle live AJAX record search (?aqs_search=1&scope=...&q=...) inside authenticated Admin context
$plugins->register(Plugins::ADMIN_AFTER_MODULE_LOADED, function () {
    global $dbs;
    if (isset($_GET['aqs_search']) && $_GET['aqs_search'] === '1') {
        require_once __DIR__ . '/search.php';
        aqs_handle_live_search($dbs);
    }
});

$plugins->register(Plugins::ADMIN_AFTER_CONTENT_LOADED, function ($current_module, &$main_content) {
    global $sysconf, $dbs;

    // Avoid injecting more than once per request
    static $injected = false;
    if ($injected) {
        return;
    }
    $injected = true;

    require_once __DIR__ . '/indexer.php';
    require_once __DIR__ . '/search.php';
    $quickSearchItems  = aqs_collect_admin_menus($dbs, $sysconf);
    $quickSearchScopes = aqs_allowed_scopes();

    // If navigated via Quick Search to a different module (menu or direct record edit), override default simbioAJAX target
    $aqsAutoTarget = '';
    $aqsAutoItem   = '';
    if (!empty($_GET['aqs_target'])) {
        $requested = trim((string) $_GET['aqs_target']);
        foreach ($quickSearchItems as $it) {
            if (($it['url'] ?? '') === $requested && !empty($it['ajax'])) {
                $aqsAutoTarget = $requested;
                break;
            }
        }
        if ($aqsAutoTarget !== '' && isset($_GET['aqs_item']) && trim((string) $_GET['aqs_item']) !== '') {
            $aqsAutoItem = trim((string) $_GET['aqs_item']);
        }

        if ($aqsAutoTarget !== '' && !empty($sysconf['page_footer'])) {
            $escapedUrl = str_replace("'", "\\'", $aqsAutoTarget);
            if ($aqsAutoItem !== '') {
                $postUrl  = $escapedUrl . (strpos($escapedUrl, '?') === false ? '?aqs=1' : '&aqs=1');
                $postData = 'itemID=' . rawurlencode($aqsAutoItem) . '&detail=true';
                $sysconf['page_footer'] = preg_replace(
                    "/jQuery\('#mainContent'\)\.simbioAJAX\('[^']*'\s*,\s*\{method:\s*'get'\}\)/i",
                    "jQuery('#mainContent').simbioAJAX('{$postUrl}', {method: 'post', addData: '{$postData}'})",
                    $sysconf['page_footer'],
                    1
                );
            } else {
                $sysconf['page_footer'] = preg_replace(
                    "/jQuery\('#mainContent'\)\.simbioAJAX\('[^']*'/i",
                    "jQuery('#mainContent').simbioAJAX('{$escapedUrl}'",
                    $sysconf['page_footer'],
                    1
                );
            }
        }
    }

    $tplFile = SB . 'admin/' . ($sysconf['admin_template']['dir'] ?? 'admin_template') . '/' . ($sysconf['admin_template']['theme'] ?? 'default') . '/index_template.inc.php';
    $usesPageFooter = is_file($tplFile) && strpos((string) file_get_contents($tplFile), 'page_footer') !== false;

    ob_start();
    include __DIR__ . '/palette.php';
    $paletteHtml = ob_get_clean();

    // Inject into page_footer when supported (default/nightmode), or $info for themes that omit page_footer (akasia/akasia-dz)
    if ($usesPageFooter) {
        $sysconf['page_footer'] .= "\n" . $paletteHtml;
    } elseif (isset($GLOBALS['info'])) {
        $GLOBALS['info'] .= "\n" . $paletteHtml;
    } else {
        $main_content .= "\n" . $paletteHtml;
    }
});
