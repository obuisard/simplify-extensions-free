<?php
/**
 * @copyright	Copyright (C) 2011 Simplify Your Web, Inc. All rights reserved.
 * @license		GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace SYW\Module\TrombinoscopeContacts\Site\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Layout\FileLayout;
use Joomla\Filesystem\Folder;

/**
 * Renders the generated CSS (base styles and themes).
 *
 * The extension's own generators are Joomla layouts in /modules/mod_trombinoscope/layouts
 *   css/<name>.php, css/<folder>/base.php, css/<folder>/themes/<name>.php
 *
 * Add-ons and user themes written for earlier versions install PHP files in /media/mod_trombinoscopecontacts/styles
 *   style.css.php, <folder>/style.css.php, <folder>/themes/<name>/style.css.php
 * They are still found and rendered (the extension's own layouts win when a name exists in both places).
 */
class AssetLocator
{
	const LAYOUTS_PATH = '/modules/mod_trombinoscope/layouts';

	const LEGACY_PATH = '/media/mod_trombinoscopecontacts/styles';

	/**
	 * Render a generator and return the output
	 *
	 * @param string $name e.g. 'base', 'themes/original'
	 * @param array $variables the variables the generator needs
	 *
	 * @return string empty if the generator is not found
	 */
	public static function render($name, array $variables = array())
	{
		if (!static::isValidName($name)) {
			return '';
		}

		$layout_paths = static::getLayoutPaths('mod_trombinoscope', JPATH_ROOT . static::LAYOUTS_PATH);
		foreach ($layout_paths as $layout_path) {
			if (is_file($layout_path . '/css/' . $name . '.php')) {
				$layout = new FileLayout('css.' . str_replace('/', '.', $name));
				$layout->setIncludePaths($layout_paths);
				return $layout->render($variables);
			}
		}

		$base = JPATH_ROOT . static::LEGACY_PATH;
		if (basename($name) === 'base') {
			$folder = dirname($name);
			$legacy_file = $base . ($folder === '.' ? '' : '/' . $folder) . '/style.css.php';
		} else {
			$legacy_file = $base . '/' . $name . '/style.css.php';
		}
		if (is_file($legacy_file)) {
			return static::renderLegacyFile($legacy_file, $variables);
		}

		return '';
	}

	/**
	 * Names of the generators in a sub-folder, from the extension and from add-ons
	 *
	 * @param string $subfolder e.g. 'themes'
	 *
	 * @return string[] sorted, without duplicates
	 */
	public static function getNames($subfolder)
	{
		$names = array();

		if (!static::isValidName($subfolder)) {
			return $names;
		}

		foreach (static::getLayoutPaths('mod_trombinoscope', JPATH_ROOT . static::LAYOUTS_PATH) as $layout_path) {
			$files = glob($layout_path . '/css/' . $subfolder . '/*.php');
			if ($files) {
				foreach ($files as $file) {
					$names[] = basename($file, '.php');
				}
			}
		}

		$legacy_path = JPATH_ROOT . static::LEGACY_PATH . '/' . $subfolder;
		if (is_dir($legacy_path)) {
			$names = array_merge($names, Folder::folders($legacy_path));
		}

		$names = array_unique($names);
		sort($names);

		return $names;
	}

	/**
	 * Folders where the layouts are searched, by priority: template overrides first, then the extension's own layouts
	 * Override: /templates/<template>/html/layouts/<extension>/css/themes/<name>.php (same structure as the extension's layouts folder)
	 *
	 * @param string $extension_name e.g. 'mod_trombinoscope'
	 * @param string $own_path full path to the extension's own layouts folder
	 *
	 * @return string[]
	 */
	protected static function getLayoutPaths($extension_name, $own_path)
	{
		$paths = array();

		try {
			$app = Factory::getApplication();
			if ($app->isClient('site') || $app->isClient('administrator')) {
				$template = $app->getTemplate(true);
				$paths[] = JPATH_THEMES . '/' . $template->template . '/html/layouts/' . $extension_name;
				if (!empty($template->parent)) {
					$paths[] = JPATH_THEMES . '/' . $template->parent . '/html/layouts/' . $extension_name;
				}
			}
		} catch (\Exception $e) {
			// no template, no override
		}

		$paths[] = $own_path;

		return $paths;
	}

	/**
	 * Legacy files expect their variables to exist and write directly to the output.
	 * They are rendered in an isolated scope.
	 */
	protected static function renderLegacyFile($file, array $variables)
	{
		$render = static function ($legacy_file, $legacy_variables) {
			extract($legacy_variables, EXTR_SKIP);
			ob_start();
			include $legacy_file;
			return ob_get_clean();
		};

		return $render($file, $variables);
	}

	protected static function isValidName($name)
	{
		return (bool) preg_match('#^[A-Za-z0-9_-]+(/[A-Za-z0-9_-]+)*$#', $name);
	}
}
