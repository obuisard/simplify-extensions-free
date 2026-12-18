<?php
/**
 * @copyright	Copyright (C) 2011 Simplify Your Web, Inc. All rights reserved.
 * @license		GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace SYW\Module\LatestNewsEnhanced\Site\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Layout\FileLayout;
use Joomla\Filesystem\Folder;

/**
 * Renders the generated CSS and JS (themes, colors, calendars, animations).
 *
 * The extension's own generators are Joomla layouts in /modules/mod_latestnewsenhanced/layouts
 *   css/base.php, css/themes/<name>.php, css/colors/<name>.php, css/calendars/<name>.php, css/animations/<name>.php
 *   js/animations/<name>.php
 *
 * Add-ons written for earlier versions install PHP files in /media/mod_latestnewsenhanced
 *   styles/style.css.php, styles/<themes|colors|calendars|animations>/<name>/style.css.php
 *   scripts/animations/<name>/<name>.js.php
 * They are still found and rendered (the extension's own layouts win when a name exists in both places).
 */
class AssetLocator
{
	const LAYOUTS_PATH = '/modules/mod_latestnewsenhanced/layouts';

	const LEGACY_PATHS = array(
		'css' => '/media/mod_latestnewsenhanced/styles',
		'js' => '/media/mod_latestnewsenhanced/scripts'
	);

	/**
	 * Render a generator and return the output
	 *
	 * @param string $kind 'css' or 'js'
	 * @param string $name e.g. 'base', 'themes/original', 'animations/fade'
	 * @param array $variables the variables the generator needs
	 *
	 * @return string empty if the generator is not found
	 */
	public static function render($kind, $name, array $variables = array())
	{
		if (!isset(static::LEGACY_PATHS[$kind]) || !static::isValidName($name)) {
			return '';
		}

		$layout_paths = static::getLayoutPaths('mod_latestnewsenhanced', JPATH_ROOT . static::LAYOUTS_PATH);
		foreach ($layout_paths as $layout_path) {
			if (is_file($layout_path . '/' . $kind . '/' . $name . '.php')) {
				$layout = new FileLayout($kind . '.' . str_replace('/', '.', $name));
				$layout->setIncludePaths($layout_paths);
				return $layout->render($variables);
			}
		}

		$legacy_file = static::getLegacyFile($kind, $name);
		if ($legacy_file) {
			return static::renderLegacyFile($legacy_file, $variables);
		}

		return '';
	}

	/**
	 * Whether a generator is available (in the extension's layouts, a template override, or an add-on)
	 *
	 * @param string $kind 'css' or 'js'
	 * @param string $name e.g. 'themes/original'
	 *
	 * @return boolean
	 */
	public static function exists($kind, $name)
	{
		if (!isset(static::LEGACY_PATHS[$kind]) || !static::isValidName($name)) {
			return false;
		}

		foreach (static::getLayoutPaths('mod_latestnewsenhanced', JPATH_ROOT . static::LAYOUTS_PATH) as $layout_path) {
			if (is_file($layout_path . '/' . $kind . '/' . $name . '.php')) {
				return true;
			}
		}

		return static::getLegacyFile($kind, $name) !== null;
	}

	/**
	 * Names of the generators in a sub-folder, from the extension and from add-ons
	 *
	 * @param string $kind 'css' or 'js'
	 * @param string $subfolder e.g. 'themes'
	 *
	 * @return string[] sorted, without duplicates
	 */
	public static function getNames($kind, $subfolder)
	{
		$names = array();

		if (!isset(static::LEGACY_PATHS[$kind]) || !static::isValidName($subfolder)) {
			return $names;
		}

		foreach (static::getLayoutPaths('mod_latestnewsenhanced', JPATH_ROOT . static::LAYOUTS_PATH) as $layout_path) {
			$files = glob($layout_path . '/' . $kind . '/' . $subfolder . '/*.php');
			if ($files) {
				foreach ($files as $file) {
					$names[] = basename($file, '.php');
				}
			}
		}

		$legacy_path = JPATH_ROOT . static::LEGACY_PATHS[$kind] . '/' . $subfolder;
		if (is_dir($legacy_path)) {
			$names = array_merge($names, Folder::folders($legacy_path));
		}

		$names = array_unique($names);
		sort($names);

		return $names;
	}

	/**
	 * Names for the select fields: everything that has a generator (extension, template overrides, add-ons)
	 * plus everything that has a preview image, so the options only available in Pro can be shown as such.
	 *
	 * @param string $subfolder 'themes', 'colors', 'calendars' or 'animations'
	 *
	 * @return string[] sorted, without duplicates
	 */
	public static function getNamesWithImages($subfolder)
	{
		$names = static::getNames('css', $subfolder);

		if (static::isValidName($subfolder)) {
			$images = glob(JPATH_ROOT . '/media/mod_latestnewsenhanced/images/' . $subfolder . '/*.png');
			if ($images) {
				foreach ($images as $image) {
					$name = basename($image, '.png');
					if (substr($name, -6) !== '_hover') {
						$names[] = $name;
					}
				}
			}
		}

		$names = array_unique($names);
		sort($names);

		return $names;
	}

	protected static function getLegacyFile($kind, $name)
	{
		$base = JPATH_ROOT . static::LEGACY_PATHS[$kind];

		if ($kind === 'css') {
			$file = $name === 'base' ? $base . '/style.css.php' : $base . '/' . $name . '/style.css.php';
		} else {
			$file = $base . '/' . $name . '/' . basename($name) . '.js.php';
		}

		return is_file($file) ? $file : null;
	}

	/**
	 * Folders where the layouts are searched, by priority: template overrides first, then the extension's own layouts
	 * Override: /templates/<template>/html/layouts/<extension>/css/themes/<name>.php (same structure as the extension's layouts folder)
	 *
	 * @param string $extension_name e.g. 'mod_latestnewsenhanced'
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
