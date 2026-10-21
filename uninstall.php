<?php
declare(strict_types=1);

use DjiaIps\Services\PluginService;
use DjiaIps\System\Container;

if (!defined('WP_UNINSTALL_PLUGIN')) {
	exit;
}

include_once __DIR__ . '/djia-ips-config.php';

djia_ips_config(__DIR__ . '/djia-ips.php');

function djia_ips_uninstall_site(): void {
	/* @var PluginService $pluginService */
	$pluginService = Container::getInstance()->get(PluginService::class);
	$pluginService->uninstall();
}

if (is_multisite()) {
	$original_site_id = get_current_blog_id();

	foreach (get_sites(['fields' => 'ids']) as $site_id) {
		switch_to_blog((int)$site_id);
		djia_ips_uninstall_site();
		restore_current_blog();
	}

	switch_to_blog($original_site_id);
} else {
	djia_ips_uninstall_site();
}
