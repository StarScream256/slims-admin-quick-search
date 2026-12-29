<?php
/**
 * Admin Quick Search (Ctrl+K) — Live Prefix Record Search Endpoint
 * Triggered via: admin/index.php?aqs_search=1&scope=<bib|item|member|content|user>&q=<term>
 *
 * Enforces SLiMS per-module read privileges and uses LIKE queries (stock schema safe).
 */

if (!defined('INDEX_AUTH')) {
    die('Direct access not allowed.');
}

require_once __DIR__ . '/lang.php';

function aqs_allowed_scopes(): array
{
    $scopes = [];
    if (class_exists('utility')) {
        if (utility::havePrivilege('bibliography', 'r')) {
            $scopes[] = ['prefix' => 'bib',  'label' => aqst('Bibliography')];
            $scopes[] = ['prefix' => 'item', 'label' => aqst('Items')];
        }
        if (utility::havePrivilege('membership', 'r')) {
            $scopes[] = ['prefix' => 'member', 'label' => aqst('Members')];
        }
        if (utility::havePrivilege('system', 'r')) {
            $scopes[] = ['prefix' => 'content', 'label' => aqst('Content')];
            $scopes[] = ['prefix' => 'user',    'label' => aqst('Users')];
        }
    }
    return $scopes;
}

function aqs_handle_live_search($dbs): void
{
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store, max-age=0');

    $scope = strtolower(trim((string) ($_GET['scope'] ?? '')));
    $query = trim((string) ($_GET['q'] ?? ''));
    $limit = 10;

    $results = [];
    $like = $query !== '' ? ('%' . $dbs->escape_string($query) . '%') : '';

    try {
        if ($scope === 'bib') {
            if (!utility::havePrivilege('bibliography', 'r')) {
                echo json_encode(['ok' => false, 'items' => [], 'error' => aqst('No permission')]);
                exit;
            }
            $where = $like !== ''
                ? "WHERE title LIKE '{$like}' OR isbn_issn LIKE '{$like}' OR call_number LIKE '{$like}'"
                : '';
            $sql = "SELECT biblio_id, title, isbn_issn, publish_year, call_number
                    FROM biblio {$where}
                    ORDER BY last_update DESC, biblio_id DESC
                    LIMIT {$limit}";
            $q = $dbs->query($sql);
            while ($q && ($r = $q->fetch_assoc())) {
                $meta = array_filter([
                    $r['publish_year'] ? (string) $r['publish_year'] : '',
                    $r['isbn_issn'] ? 'ISBN: ' . $r['isbn_issn'] : '',
                    $r['call_number'] ? $r['call_number'] : '',
                ]);
                $results[] = [
                    'title'       => (string) ($r['title'] ?: '#' . $r['biblio_id']),
                    'description' => implode(' · ', $meta),
                    'module'      => aqst('Bibliography'),
                    'group'       => 'bib:',
                    'modPath'     => 'bibliography',
                    'url'         => MWB . 'bibliography/index.php',
                    'recordId'    => (string) $r['biblio_id'],
                    'ajax'        => true,
                ];
            }
        } elseif ($scope === 'item') {
            if (!utility::havePrivilege('bibliography', 'r')) {
                echo json_encode(['ok' => false, 'items' => [], 'error' => aqst('No permission')]);
                exit;
            }
            $where = $like !== ''
                ? "WHERE i.item_code LIKE '{$like}' OR i.call_number LIKE '{$like}' OR b.title LIKE '{$like}'"
                : '';
            $sql = "SELECT i.item_id, i.item_code, i.call_number, b.title
                    FROM item AS i
                    LEFT JOIN biblio AS b ON i.biblio_id = b.biblio_id
                    {$where}
                    ORDER BY i.last_update DESC, i.item_id DESC
                    LIMIT {$limit}";
            $q = $dbs->query($sql);
            while ($q && ($r = $q->fetch_assoc())) {
                $meta = array_filter([
                    $r['title'] ?? '',
                    $r['call_number'] ?? '',
                ]);
                $results[] = [
                    'title'       => (string) ($r['item_code'] ?: '#' . $r['item_id']),
                    'description' => implode(' · ', $meta),
                    'module'      => aqst('Items'),
                    'group'       => 'item:',
                    'modPath'     => 'bibliography',
                    'url'         => MWB . 'bibliography/item.php',
                    'recordId'    => (string) $r['item_id'],
                    'ajax'        => true,
                ];
            }
        } elseif ($scope === 'member') {
            if (!utility::havePrivilege('membership', 'r')) {
                echo json_encode(['ok' => false, 'items' => [], 'error' => aqst('No permission')]);
                exit;
            }
            $where = $like !== ''
                ? "WHERE member_id LIKE '{$like}' OR member_name LIKE '{$like}' OR member_email LIKE '{$like}'"
                : '';
            $sql = "SELECT member_id, member_name, member_email, inst_name
                    FROM member {$where}
                    ORDER BY last_update DESC, register_date DESC
                    LIMIT {$limit}";
            $q = $dbs->query($sql);
            while ($q && ($r = $q->fetch_assoc())) {
                $meta = array_filter([
                    'ID: ' . ($r['member_id'] ?? ''),
                    $r['member_email'] ?? '',
                    $r['inst_name'] ?? '',
                ]);
                $results[] = [
                    'title'       => (string) ($r['member_name'] ?: $r['member_id']),
                    'description' => implode(' · ', $meta),
                    'module'      => aqst('Members'),
                    'group'       => 'member:',
                    'modPath'     => 'membership',
                    'url'         => MWB . 'membership/index.php',
                    'recordId'    => (string) $r['member_id'],
                    'ajax'        => true,
                ];
            }
        } elseif ($scope === 'content') {
            if (!utility::havePrivilege('system', 'r')) {
                echo json_encode(['ok' => false, 'items' => [], 'error' => aqst('No permission')]);
                exit;
            }
            $where = $like !== ''
                ? "WHERE content_title LIKE '{$like}' OR content_path LIKE '{$like}'"
                : '';
            $sql = "SELECT content_id, content_title, content_path, is_news
                    FROM content {$where}
                    ORDER BY last_update DESC, content_id DESC
                    LIMIT {$limit}";
            $q = $dbs->query($sql);
            while ($q && ($r = $q->fetch_assoc())) {
                $kind = !empty($r['is_news']) ? aqst('News') : aqst('Content');
                $results[] = [
                    'title'       => (string) ($r['content_title'] ?: '#' . $r['content_id']),
                    'description' => 'p=' . ($r['content_path'] ?? '') . ' · ' . $kind,
                    'module'      => aqst('Content'),
                    'group'       => 'content:',
                    'modPath'     => 'system',
                    'url'         => MWB . 'system/content.php',
                    'recordId'    => (string) $r['content_id'],
                    'ajax'        => true,
                ];
            }
        } elseif ($scope === 'user') {
            if (!utility::havePrivilege('system', 'r')) {
                echo json_encode(['ok' => false, 'items' => [], 'error' => aqst('No permission')]);
                exit;
            }
            $where = $like !== ''
                ? "WHERE realname LIKE '{$like}' OR username LIKE '{$like}' OR email LIKE '{$like}'"
                : '';
            $sql = "SELECT user_id, username, realname, email
                    FROM user {$where}
                    ORDER BY last_update DESC, user_id DESC
                    LIMIT {$limit}";
            $q = $dbs->query($sql);
            while ($q && ($r = $q->fetch_assoc())) {
                $meta = array_filter([
                    '@' . ($r['username'] ?? ''),
                    $r['email'] ?? '',
                ]);
                $results[] = [
                    'title'       => (string) ($r['realname'] ?: $r['username']),
                    'description' => implode(' · ', $meta),
                    'module'      => aqst('Users'),
                    'group'       => 'user:',
                    'modPath'     => 'system',
                    'url'         => MWB . 'system/app_user.php',
                    'recordId'    => (string) $r['user_id'],
                    'ajax'        => true,
                ];
            }
        }
    } catch (\Throwable $e) {
        echo json_encode(['ok' => false, 'items' => [], 'error' => 'Search error']);
        exit;
    }

    echo json_encode(['ok' => true, 'items' => $results], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
