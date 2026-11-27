<?php
/**
 * @copyright	Copyright (C) 2011 Simplify Your Web, Inc. All rights reserved.
 * @license		GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

use Joomla\CMS\Date\Date;
use Joomla\CMS\Factory;
use Joomla\CMS\Http\Http;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;
use SYW\Library\Fonts as SYWFonts;
use SYW\Library\Stylesheets as SYWStylesheets;

$value = $field->value;

if (!$value) {
	return;
}

SYWFonts::loadIconFont();

$result = null;

$cache = Factory::getCache('plg_fields_jedscore', '');
$cache->setCaching(true);
$cache->setLifeTime(60 * 24); // every 24 hours (in minutes)

$cacheid = md5('jed_stats_' . $field->rawvalue); // must be unique by value

$result = $cache->get($cacheid);

if (empty($result)) {

	$client = new Http();
	$extensionURL = new Uri($value);
	$extensionURL->setVar('format', 'json');

	try {
		$extension = $client->get($extensionURL->toString());
	} catch (Exception $e){
		return;
	}

	if ($extension->code == 200) {

		//var_dump($extension->body);

		$json = json_decode($extension->body);

		$result = array(
			'title' => $json->core_title->text,
			'category' => $json->core_catid->text,
			'author' => $json->core_created_user_id->text,
			'num_reviews' => $json->num_reviews->value,
			'overall' => $json->score->value, // float
			'functionality' => $json->functionality_score->value,
			'ease_of_use' => $json->ease_of_use_score->value,
			'support' => $json->support_score->value,
			'documentation' => $json->documentation_score->value,
			'last_review_time' => $json->reviews[0]->core_created_time->value // date as string
		);

		$cache->store($result, $cacheid);
	} else {
		return;
	}
}

$last_review_date = '';
if (!empty($result['last_review_time'])) {
    $last_review_date = (new Date($result['last_review_time']))->format('M d, Y');
}

// stars

$byfive = $result['overall'] / 20.0;
$whole = intval($byfive);

$stars = '';
for ($i = 0; $i < $whole; $i++) {
	$stars .= '<i class="SYWicon-star" aria-hidden="true"></i>';
}

if ($whole < 5) {
	$fraction = $byfive - $whole;
	if ($fraction > .4) {
		$stars .= '<i class="SYWicon-star-half" aria-hidden="true"></i>';
	} else {
		$stars .= '<i class="SYWicon-star-outline" aria-hidden="true"></i>';
	}

	for ($i = $whole + 1; $i < 5; $i++) {
		$stars .= '<i class="SYWicon-star-outline" aria-hidden="true"></i>';
	}
}

$inline_css = <<< CSS
	.jed.extension_reviews { display: -webkit-box; display: -ms-flexbox; display: flex; -ms-flex-wrap: wrap; flex-wrap: wrap; margin: 20px; }
	.jed .summary { position: relative; width: 100px; background-color: #f3f3f3; border-radius: 5px; display: -webkit-box; display: -ms-flexbox; display: flex; -webkit-box-orient: vertical; -webkit-box-direction: normal; -ms-flex-direction: column; flex-direction: column; -webkit-box-align: center; -ms-flex-align: center; align-items: center; }
	.jed .summary::before { border-top: 30px solid #847373; border-left: 30px solid #f3f3f3; content: ""; position: absolute; left: 0; -webkit-transform: rotate(270deg); -ms-transform: rotate(270deg); transform: rotate(270deg); }
	.jed .summary::after { content: "JED"; position: absolute; top: 2px; left: 0; color: #fff; font-size: 10px; font-family: Arial; -webkit-transform: rotate(-45deg); -ms-transform: rotate(-45deg); transform: rotate(-45deg); }
	.jed .score { font-size: 3.5em; line-height: 1.6em; color: #ef432a; text-align: center; z-index: 1; }
	.jed .score.not_rated { font-size: 1.8em; line-height: 1.2em; padding: 10px 0; }
	.jed .stars { color: #ef432a; }
	.jed .review_count { line-height: 2em; }
	.jed .score_details { padding-top: 10px; }
	.jed .score_detail span { display: inline-block; padding-left: 10px; }
	.jed .score_detail span:first-child { width: 50px; text-align: right; }
	.jed .action { width: 100%; margin-top: 10px; }
CSS;

Factory::getDocument()->getWebAssetManager()->addInlineStyle(SYWStylesheets::compress($inline_css));
?>
<div class="jed extension_reviews">
	<div class="summary">
	<?php if (intval($result['overall']) == 0 && $result['num_reviews'] == 0) : ?>
		<div class="score not_rated"><?php echo Text::_('PLG_FIELDS_JEDSCORE_NO_RATED') ?></div>
	<?php else : ?>
		<div class="score"><?php echo intval($result['overall']) ?></div>
	<?php endif; ?>
		<div class="stars"><?php echo $stars ?></div>
		<div class="review_count"><?php echo Text::sprintf('PLG_FIELDS_JEDSCORE_N_REVIEWS', $result['num_reviews']) ?></div>
	</div>
	<div class="score_details">
		<div class="score_detail"><span><?php echo $result['functionality'] ?></span><span><?php echo Text::_('PLG_FIELDS_JEDSCORE_CRITERIA_FUNCTIONALITY') ?></span></div>
		<div class="score_detail"><span><?php echo $result['ease_of_use'] ?></span><span><?php echo Text::_('PLG_FIELDS_JEDSCORE_CRITERIA_EASEOFUSE') ?></span></div>
		<div class="score_detail"><span><?php echo $result['documentation'] ?></span><span><?php echo Text::_('PLG_FIELDS_JEDSCORE_CRITERIA_DOCUMENTATION') ?></span></div>
		<div class="score_detail"><span><?php echo $result['support'] ?></span><span><?php echo Text::_('PLG_FIELDS_JEDSCORE_CRITERIA_SUPPORT') ?></span></div>
	</div>
	<div class="action">
	<?php if ($result['num_reviews'] == 0) : ?>
		<a href="<?php echo $value ?>" target="_blank" rel="noopener noreferrer"><?php echo Text::_('PLG_FIELDS_JEDSCORE_REVIEWITFIRST') ?></a>
	<?php else : ?>
		<span><?php echo Text::sprintf('PLG_FIELDS_JEDSCORE_LASTREVIEWED', $last_review_date) ?>.</span> <a href="<?php echo $value ?>" target="_blank" rel="noopener noreferrer"><?php echo Text::_('PLG_FIELDS_JEDSCORE_REVIEWIT') ?></a>
	<?php endif; ?>
	</div>
</div>
