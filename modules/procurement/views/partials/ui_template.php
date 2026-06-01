<?php defined('BASEPATH') or exit('No direct script access allowed');

if (!function_exists('procurement_page_header')) {
    function procurement_page_header($options = array())
    {
        $title = isset($options['title']) ? $options['title'] : 'Dashboard';
        $subtitle = isset($options['subtitle']) ? $options['subtitle'] : 'Procurement overview';
        $icon = isset($options['icon']) ? $options['icon'] : 'fa-dashboard';
        $actions = isset($options['actions']) ? $options['actions'] : '';

        return '
        <div class="pm-page-header">
            <div>
                <h3><i class="fa ' . htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') . '"></i> ' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</h3>
                <div class="pm-subtitle">' . htmlspecialchars($subtitle, ENT_QUOTES, 'UTF-8') . '</div>
            </div>
            ' . ($actions !== '' ? '<div>' . $actions . '</div>' : '') . '
        </div>';
    }
}

if (!function_exists('procurement_panel_open')) {
    function procurement_panel_open($title, $icon = 'fa-table', $actions = '')
    {
        return '
        <div class="pm-panel">
            <div class="pm-panel-header">
                <span><i class="fa ' . htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') . '"></i> ' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</span>
                ' . $actions . '
            </div>';
    }
}

if (!function_exists('procurement_panel_close')) {
    function procurement_panel_close()
    {
        return '</div>';
    }
}
