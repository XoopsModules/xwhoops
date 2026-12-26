<?php

declare(strict_types=1);

use Xmf\Module\Helper;
use Xoops\ModuleTools\Admin\Workspace;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

// The tabs of the administration, made from admin/menu.php. The search in all modules (Ctrl+K) loads this
// file alone and from inside a method, so it keeps its variables to itself.
return (static function (): array {
    $helper = Helper::getHelper(basename(dirname(__DIR__)));
    $helper->loadLanguage('modinfo');
    $helper->loadLanguage('admin');
    $module = $helper->getModule();

    // script => [kind: list, form, settings or tools; icon of Font Awesome 6]
    $looks = [
        'about' => ['tools', 'circle-info'],
        'permissions' => ['settings', 'key'],
    ];
    $pages = ['home' => ['label' => 'Home', 'url' => 'index.php', 'kind' => 'home', 'icon' => 'house']];

    try {
        $menu = $module->getAdminMenu();
    } catch (\Throwable) {
        // the search loads this file without a page, and some menus need one
        $menu = [];
    }
    foreach ($menu as $item) {
        $url = (string) ($item['link'] ?? '');
        if ('' === $url) {
            continue;
        }
        $url = str_starts_with($url, 'admin/') ? substr($url, 6) : '../' . $url;
        $label = html_entity_decode(strip_tags((string) $item['title']), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $script = basename((string) parse_url($url, PHP_URL_PATH), '.php');
        if ($url === $pages['home']['url']) {
            $pages['home']['label'] = $label;

            continue;
        }
        [$kind, $icon] = $looks[$script] ?? ['list', 'file-lines'];
        // the key is the name of the script, so that its tab is marked; a second link to a script gets its own key
        $pages[isset($pages[$script]) ? $url : $script] = ['label' => $label, 'url' => $url, 'kind' => $kind, 'icon' => $icon];
    }
    $pages['help'] = ['label' => 'Help', 'url' => Workspace::helpUrl($module), 'kind' => 'tools', 'icon' => 'circle-question'];

    return ['pages' => $pages];
})();
