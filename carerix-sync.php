<?php
/**
 * Plugin Name: Carerix sync
 * Description: Syncs data from Carerix to WordPress.
 * Version: 1.0.0
 * Author: Bas van de Kamer
 * Author URI: https://alterio.nl
 * License: GPL-2.0+
 * Text Domain: carerix-sync
 * Domain Path: /languages
 * 
 * This plugin is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * any later version.
 * 
 * This plugin is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 * 
 * You should have received a copy of the GNU General Public License
 * along with this plugin. If not, see <https://www.gnu.org/licenses/>.
 */

require_once __DIR__ . '/vendor/autoload.php';

use Pluck\CarerixSync\Admin\Admin;

class CarerixSync {
    private ?Admin $admin = null;

    public function __construct() {
        add_action('plugins_loaded', [$this, 'init']);
    }

    public function init(): void {
        // Always instantiate Admin to register REST API routes
        // Admin UI features are conditionally loaded in the Admin class
        $this->admin = new Admin();
    }
}

new CarerixSync();