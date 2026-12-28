<?php
/**
 * Plugin Name: Admin Quick Search (Ctrl+K)
 * Plugin URI: https://github.com/slims/slims9_bulian
 * Description: Global Command Palette (Ctrl+K / Cmd+K) to quickly search and jump to any Admin module, submenu, or setting.
 * Version: 1.0.0
 * Author: Raindrop
 */

use SLiMS\Plugins;

$plugins = Plugins::getInstance();

$plugins->register(Plugins::ADMIN_AFTER_CONTENT_LOADED, function ($current_module, &$main_content) {
    global $sysconf, $dbs;

    // Avoid injecting more than once per request
    static $injected = false;
    if ($injected) {
        return;
    }
    $injected = true;

    require_once __DIR__ . '/indexer.php';
    $quickSearchItems = aqs_collect_admin_menus($dbs, $sysconf);

    // If navigated via Quick Search to a different module, override default simbioAJAX target
    $aqsAutoTarget = '';
    if (!empty($_GET['aqs_target'])) {
        $requested = trim((string) $_GET['aqs_target']);
        foreach ($quickSearchItems as $it) {
            if (($it['url'] ?? '') === $requested && !empty($it['ajax'])) {
                $aqsAutoTarget = $requested;
                break;
            }
        }
        if ($aqsAutoTarget !== '' && !empty($sysconf['page_footer'])) {
            $escapedUrl = str_replace("'", "\\'", $aqsAutoTarget);
            $sysconf['page_footer'] = preg_replace(
                "/jQuery\('#mainContent'\)\.simbioAJAX\('[^']*'/i",
                "jQuery('#mainContent').simbioAJAX('{$escapedUrl}'",
                $sysconf['page_footer'],
                1
            );
        }
    }

    ob_start();
    include __DIR__ . '/palette.php';
    $paletteHtml = ob_get_clean();

    // Append to page_footer (outside #mainContent) so it persists across AJAX submenu loads
    $sysconf['page_footer'] .= "\n" . $paletteHtml;
});
