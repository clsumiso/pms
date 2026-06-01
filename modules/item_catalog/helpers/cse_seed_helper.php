<?php

defined('BASEPATH') or exit('No direct script access allowed');

if (!function_exists('item_catalog_default_cse_seed_items')) {
    function item_catalog_default_cse_seed_items()
    {
        $seed_file = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'seeds' . DIRECTORY_SEPARATOR . 'default_cse_items.php';

        if (!is_file($seed_file)) {
            return [];
        }

        $items = require $seed_file;

        return is_array($items) ? $items : [];
    }
}
