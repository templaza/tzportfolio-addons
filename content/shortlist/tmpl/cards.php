<?php
/*------------------------------------------------------------------------

# TZ Portfolio Extension

# ------------------------------------------------------------------------

# Author:    TemPlaza

# Copyright: Copyright (C) 2026 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: https://tzportfolio.com

# Technical Support:  https://github.com/templaza/tzportfolio-addons/issues

-------------------------------------------------------------------------*/

/**
 * The projects of a list, used by the page and the script.
 *
 * @var  object[]  $projects  See ProjectsHelper
 */

// No direct access
defined('_JEXEC') or die;

use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Shortlist\Extension\SafeContent;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Shortlist\Site\Helper\ShortlistHelper;

foreach ($projects as $project) { ?>
<li class="tz-shortlist-page__item" data-tz-item="<?php echo $project->id; ?>">
    <?php if ($project->image !== '') { ?>
    <img class="tz-shortlist-page__image" src="<?php echo SafeContent::escape($project->image); ?>" alt="" width="400" height="300" loading="lazy">
    <?php } else { ?>
    <span class="tz-shortlist-page__image" aria-hidden="true"></span>
    <?php } ?>
    <h2 class="tz-shortlist-page__name"><a class="tz-shortlist-page__link" href="<?php echo SafeContent::escape($project->link); ?>"><?php echo SafeContent::escape($project->title); ?></a></h2>
    <div class="tz-shortlist-page__category"><?php echo SafeContent::escape($project->category); ?></div>
    <?php echo ShortlistHelper::button($project->id, $project->title, 'card'); ?>
</li>
<?php }
