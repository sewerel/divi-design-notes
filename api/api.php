<?php

defined('ABSPATH') || exit;

add_action('admin_init', function () {
    if (!class_exists('PowdiThemes_Updater')) {
        $updater_file = __DIR__ . '/powdithemes-updater.php';
        if (!file_exists($updater_file)) {
            return;
        }
        require_once $updater_file;
    }

    new PowdiThemes_Updater('divi-design-notes', '73712', DIVI_DESIGN_NOTES_VERSION);
});
