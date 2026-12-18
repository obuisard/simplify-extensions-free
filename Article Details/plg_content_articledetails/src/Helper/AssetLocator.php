<?php
/**
 * @copyright	Copyright (C) 2011 Simplify Your Web, Inc. All rights reserved.
 * @license		GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace SYW\Plugin\Content\ArticleDetails\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Layout\FileLayout;
use Joomla\Filesystem\Folder;

/**
 * Renders the generated CSS (screen and print).
 *
 * The extension's own generators are Joomla layouts in /plugins/content/articledetails/layouts
 *   css/base.php, css/calendars/<name>.php (screen)
 *   print/base.php, print/calendars/<name>.php (print)
 *
 * Add-ons written for earlier versions install PHP files in /media/plg_content_articledetails/styles
 *   style.css.php, calendars/<name>/style.css.php (screen)
 *   print.css.php, calendars/<name>/print.css.php (print)
 * They are still found and rendered (the extension's own layouts win when a name exists in both places).
 */
class AssetLocator
{
	const LAYOUTS_PATH = '/plugins/content/articledetails/layouts';

	const LEGACY_PATH = '/media/plg_content_articledetails/styles';

	const KINDS = array('css' => 'style', 'print' => 'print');

	/**
	 * Render a generator and return the output
	 *
	 * @param string $kind 'css' or 'print'
	 * @param string $name e.g. 'base', 'calendars/original'
	 * @param array $variables the variables the generator needs
	 *
	 * @return string empty if the generator is not found
	 */
	public static function render($kind, $name, array $variables = array())
	{
		if (!isset(static::KINDS[$kind]) || !static::isValidName($name)) {
			return '';
		}

		$layout_paths = static::getLayoutPaths('plg_content_articledetails', JPATH_ROOT . static::LAYOUTS_PATH);
		foreach ($layout_paths as $layout_path) {
			if (is_file($layout_path . '/' . $kind . '/' . $name . '.php')) {
				$layout = new FileLayout($kind . '.' . str_replace('/', '.', $name));
				$layout->setIncludePaths($layout_paths);
				return $layout->render($variables);
			}
		}

		$base = JPATH_ROOT . static::LEGACY_PATH;
		$file_name = static::KINDS[$kind] . '.css.php';
		$legacy_file = $name === 'base' ? $base . '/' . $file_name : $base . '/' . $name . '/' . $file_name;
		if (is_file($legacy_file)) {
			return static::renderLegacyFile($legacy_file, $variables);
		}

		return '';
	}

	/**
	 * Names of the generators in a sub-folder, from the extension and from add-ons
	 *
	 * @param string $kind 'css' or 'print'
	 * @param string $subfolder e.g. 'calendars'
	 *
	 * @return string[] sorted, without duplicates
	 */
	public static function getNames($kind, $subfolder)
	{
		$names = array();

		if (!isset(static::KINDS[$kind]) || !static::isValidName($subfolder)) {
			return $names;
		}

		foreach (static::getLayoutPaths('plg_content_articledetails', JPATH_ROOT . static::LAYOUTS_PATH) as $layout_path) {
			$files = glob($layout_path . '/' . $kind . '/' . $subfolder . '/*.php');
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
	 * Override: /templates/<template>/html/layouts/<extension>/<kind>/<name>.php (same structure as the extension's layouts folder)
	 *
	 * @param string $extension_name e.g. 'plg_content_articledetails'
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
