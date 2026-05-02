<?php

// phpcs:ignoreFile

$databases = [];
$settings['config_sync_directory'] = '../config/default';
$settings['hash_salt'] = 'change_me';
$settings['update_free_access'] = FALSE;
$settings['container_yamls'][] = $app_root . '/' . $site_path . '/services.yml';
$settings['trusted_host_patterns'] = [
  '^simple-voting-system\.test$',
  '^.+\.simple-voting-system\.test$',
  '^.+\.lndo\.site$',
  '^localhost$',
  '^127\.0\.0\.1$',
];
$settings['file_scan_ignore_directories'] = [
  'node_modules',
  'bower_components',
];

$settings['entity_update_batch_size'] = 50;

$settings['entity_update_backup'] = TRUE;

$settings['state_cache'] = TRUE;

$settings['migrate_node_migrate_type_classic'] = FALSE;

if (file_exists($app_root . '/' . $site_path . '/settings.local.php')) {
  include $app_root . '/' . $site_path . '/settings.local.php';
}