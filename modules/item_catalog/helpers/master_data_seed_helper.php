<?php

defined('BASEPATH') or exit('No direct script access allowed');

if (!function_exists('item_catalog_default_master_data')) {
    function item_catalog_default_master_data()
    {
        $seed_file = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'seeds' . DIRECTORY_SEPARATOR . 'default_master_data.php';

        if (!is_file($seed_file)) {
            return [];
        }

        $data = require $seed_file;

        return is_array($data) ? $data : [];
    }
}
