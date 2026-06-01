<?php defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Page header — same dark-green (#2d4a22) style as the procurement module
 */
if (!function_exists('pr_page_header')) {
    function pr_page_header($options = [])
    {
        $title    = isset($options['title'])    ? $options['title']    : 'Purchase Request';
        $subtitle = isset($options['subtitle']) ? $options['subtitle'] : '';
        $icon     = isset($options['icon'])     ? $options['icon']     : 'fa-file-text-o';
        $actions  = isset($options['actions'])  ? $options['actions']  : '';

        return '
        <div class="pm-page-header">
            <div>
                <h3><i class="fa ' . htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') . '"></i> '
                    . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</h3>'
                . ($subtitle !== '' ? '<div class="pm-subtitle">' . htmlspecialchars($subtitle, ENT_QUOTES, 'UTF-8') . '</div>' : '')
            . '</div>'
            . ($actions !== '' ? '<div>' . $actions . '</div>' : '')
        . '</div>';
    }
}

/**
 * Open a panel card
 */
if (!function_exists('pr_panel_open')) {
    function pr_panel_open($title, $icon = 'fa-table', $actions = '')
    {
        return '
        <div class="pm-panel">
            <div class="pm-panel-header">
                <span><i class="fa ' . htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') . '"></i> '
                    . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</span>
                ' . $actions . '
            </div>';
    }
}

if (!function_exists('pr_panel_close')) {
    function pr_panel_close()
    {
        return '</div>';
    }
}

/**
 * Stage badge HTML
 */
if (!function_exists('pr_stage_badge')) {
    function pr_stage_badge($stage)
    {
        $label = pr_get_stage_label($stage);
        $class = pr_get_stage_class($stage);
        return '<span class="label label-' . $class . '">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</span>';
    }
}

/**
 * Status badge HTML
 */
if (!function_exists('pr_status_badge')) {
    function pr_status_badge($status)
    {
        $map = [
            'pending'  => ['label' => 'In Progress',  'class' => 'pm-badge-review'],
            'approved' => ['label' => 'Approved', 'class' => 'pm-badge-approved'],
            'returned' => ['label' => 'Returned', 'class' => 'pm-badge-returned'],
            'rejected' => ['label' => 'Rejected', 'class' => 'pm-badge-rejected'],
        ];
        $info = isset($map[$status]) ? $map[$status] : ['label' => ucfirst($status), 'class' => 'pm-badge-draft'];
        return '<span class="pm-badge ' . $info['class'] . '" style="text-transform:none; letter-spacing:0;">' . $info['label'] . '</span>';
    }
}
