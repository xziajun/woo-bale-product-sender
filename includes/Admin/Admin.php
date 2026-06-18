<?php
/**
 * Admin composition root.
 *
 * @package WooBaleProductSender\Admin
 */

declare(strict_types=1);

namespace WooBaleProductSender\Admin;

final class Admin {
	private SettingsPage $settings_page;
	private ProductMetaBox $meta_box;
	private AjaxController $ajax;

	public function __construct( SettingsPage $settings_page, ProductMetaBox $meta_box, AjaxController $ajax ) {
		$this->settings_page = $settings_page;
		$this->meta_box      = $meta_box;
		$this->ajax          = $ajax;
	}

	public function hooks(): void {
		$this->settings_page->hooks();
		$this->meta_box->hooks();
		$this->ajax->hooks();
	}
}
