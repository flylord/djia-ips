<?php

require __DIR__ . '/vendor/autoload.php';

use DjiaIps\System\Container;
use Symfony\Component\HttpFoundation\Request;

function djia_ips_config(string $main_plugin_file): Container {
	$registry = [
		Request::class => static fn(): Request => Request::createFromGlobals(),
		wpdb::class => static function(): wpdb {
			global $wpdb;
			return $wpdb;
		},
		'plugin_file' => static fn(): string => $main_plugin_file,
		'plugin_path' => static fn(): string => plugin_dir_path($main_plugin_file),
		'plugin_url' => static fn(): string => plugin_dir_url($main_plugin_file),
	];

	return Container::createInstance($registry);
}
