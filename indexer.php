<?php
require_once __DIR__ . '/lang.php';
/**
 * Admin Quick Search — Dynamic Menu & Settings Indexer
 */

if (!function_exists('aqs_collect_admin_menus')) {
    function aqs_collect_admin_menus($dbs, array $sysconf): array
    {
        $items = [];
        $seenUrls = [];

        // Helpful keyword aliases for commonly searched settings
        $keywordAliases = [
            'system/index.php'            => 'logo library name subname language default opac settings config',
            'system/theme.php'            => 'template customize map social link raindrop color layout',
            'system/plugins.php'          => 'extension addon hook csp manager enable disable',
            'system/content.php'          => 'news announcement libinfo help static page article',
            'system/app_user.php'         => 'librarian staff admin account password user',
            'system/user_group.php'       => 'role permission privilege access',
            'system/backup.php'           => 'sql export dump database backup',
            'system/holiday.php'          => 'calendar closed day holiday',
            'system/mailsetting.php'      => 'smtp email notification mail',
            'system/captchasetting.php'   => 'recaptcha captcha spam',
            'system/envsetting.php'       => 'development production debug error mode',
            'system/custom_field.php'     => 'extra field bibliography metadata',
            'master_file/location.php'    => 'branch room shelf location',
            'master_file/gmd.php'         => 'material type gmd format',
            'master_file/coll_type.php'   => 'collection type reference textbook',
            'master_file/topic.php'       => 'subject topic tag category',
            'master_file/author.php'      => 'writer author creator',
            'master_file/publisher.php'   => 'publisher imprint',
            'master_file/detail_comment.php' => 'comment review moderation delete',
            'bibliography/index.php'      => 'book catalog title ebook pdf attachment add new',
            'bibliography/item.php'       => 'copy barcode accession item list',
            'circulation/index.php'       => 'borrow loan return checkout checkin fine',
            'circulation/loan_rules.php'  => 'fine limit overdue loan rule',
            'membership/index.php'        => 'member patron student account register',
            'membership/member_type.php'  => 'standard membership type limit fee',
        ];

        // Core quick shortcuts
        $items[] = [
            'title'       => aqst('Dashboard'),
            'module'      => aqst('Home'),
            'modPath'     => '',
            'group'       => aqst('Navigation'),
            'description' => aqst('Admin Dashboard Overview'),
            'url'         => AWB . 'index.php',
            'keywords'    => 'dashboard home overview stats',
            'ajax'        => false,
        ];
        $items[] = [
            'title'       => aqst('View Public OPAC'),
            'module'      => aqst('OPAC'),
            'modPath'     => '',
            'group'       => aqst('Navigation'),
            'description' => aqst('Open public library catalog in a new tab'),
            'url'         => SWB . 'index.php',
            'keywords'    => 'opac public frontend website homepage',
            'ajax'        => false,
            'newTab'      => true,
        ];

        // Fetch all registered modules from mst_module
        $modules = [];
        try {
            $modQ = $dbs->query('SELECT module_name, module_path, module_desc FROM mst_module ORDER BY module_id ASC');
            if ($modQ) {
                while ($row = $modQ->fetch_assoc()) {
                    $modules[] = $row;
                }
            }
        } catch (\Throwable $e) {
            $modules = [];
        }

        $pluginsInstance = \SLiMS\Plugins::getInstance();

        foreach ($modules as $mod) {
            $modPath = trim((string) ($mod['module_path'] ?? ''));
            $modLabel = aqst(ucwords(str_replace('_', ' ', (string) ($mod['module_name'] ?? $modPath))));

            if ($modPath === '' || !utility::havePrivilege($modPath, 'r')) {
                continue;
            }

            // 1. Load module's submenu.php in an isolated scope
            $submenuFile = MDLBS . $modPath . DS . 'submenu.php';
            if (file_exists($submenuFile)) {
                $menuList = (function ($file) use ($dbs, $sysconf) {
                    $menu = [];
                    try {
                        include $file;
                    } catch (\Throwable $e) {
                        return [];
                    }
                    return is_array($menu) ? $menu : [];
                })($submenuFile);

                $currentGroup = $modLabel;
                foreach ($menuList as $entry) {
                    if (!is_array($entry) || count($entry) < 2) {
                        continue;
                    }
                    if ($entry[0] === 'Header') {
                        $currentGroup = trim(strip_tags((string) $entry[1]));
                        continue;
                    }

                    $title = trim(strip_tags((string) $entry[0]));
                    $url = trim((string) $entry[1]);
                    $desc = trim(strip_tags((string) ($entry[2] ?? '')));

                    if ($title === '' || $url === '' || isset($seenUrls[$url])) {
                        continue;
                    }
                    $seenUrls[$url] = true;

                    // Match any extra keyword aliases
                    $extraKeywords = '';
                    foreach ($keywordAliases as $needle => $kw) {
                        if (stripos($url, $needle) !== false) {
                            $extraKeywords = $kw;
                            break;
                        }
                    }

                    $items[] = [
                        'title'       => $title,
                        'module'      => $modLabel,
                        'modPath'     => $modPath,
                        'group'       => $currentGroup,
                        'description' => $desc,
                        'url'         => $url,
                        'keywords'    => $extraKeywords,
                        'ajax'        => true,
                    ];
                }
            }

            // 2. Include plugin-registered submenus for this module
            try {
                $pluginMenus = $pluginsInstance->getMenus($modPath);
                if (is_array($pluginMenus)) {
                    foreach ($pluginMenus as $pmenu) {
                        if (!is_array($pmenu) || count($pmenu) < 2) {
                            continue;
                        }
                        $title = trim(strip_tags((string) ($pmenu[0] ?? '')));
                        $url = trim((string) ($pmenu[1] ?? ''));
                        $desc = trim(strip_tags((string) ($pmenu[2] ?? aqst('Plugin Menu'))));

                        if ($title === '' || $url === '' || isset($seenUrls[$url])) {
                            continue;
                        }
                        $seenUrls[$url] = true;

                        $items[] = [
                            'title'       => $title,
                            'module'      => $modLabel,
                            'modPath'     => $modPath,
                            'group'       => aqst('Plugins'),
                            'description' => $desc,
                            'url'         => $url,
                            'keywords'    => 'plugin',
                            'ajax'        => true,
                        ];
                    }
                }
            } catch (\Throwable $e) {
                // Ignore if plugin menu structure differs
            }
        }

        return $items;
    }
}
