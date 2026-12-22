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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Client_proofing\Administrator\View\Gallery;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Client_proofing\Site\Helper\GalleryHelper;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Client_proofing\Site\Helper\ImageHelper;

/**
 * One gallery: its options, the link for the client, the photos and the selection.
 */
class HtmlView extends BaseHtmlView
{
    protected $form;
    protected $item;
    protected $action;
    protected $tasks = '';
    protected $link  = '';

    public function display($tpl = null)
    {
        $model        = $this->getModel();
        $this->form   = $model->getForm();
        $this->item   = $model->getItem();
        $this->action = $model->getActionLink();
        $this->tasks  = 'index.php?option=com_tz_portfolio&view=addon_datas&addon_id=' . (int) GalleryHelper::addon()->id
            . '&addon_view=gallery&id=' . $this->item->id . '&addon_task=gallery.';

        $app      = Factory::getApplication();
        $document = $app->getDocument();
        $toolbar  = $document->getToolbar();
        $toolbar->save('addon_data.save', Text::_('JTOOLBAR_APPLY'));

        if ($this->item->id) {
            $this->link = GalleryHelper::url($this->item, 'show', true);
            $toolbar->link('PLG_CONTENT_CLIENT_PROOFING_PREVIEW', $this->link)->target('_blank')->icon('icon-eye');

            foreach (['ERROR_IMAGE', 'ERROR_UPLOAD', 'UPLOADING', 'UPLOADED', 'CONFIRM_REMOVE', 'COPIED'] as $key) {
                Text::script('PLG_CONTENT_CLIENT_PROOFING_' . $key);
            }

            $document->addScriptOptions('tz-client-proofing', ['edge' => ImageHelper::SIZES['l'], 'token' => Session::getFormToken()]);
            $document->getWebAssetManager()->registerAndUseScript(
                'tzportfolio.content.client_proofing.admin',
                Uri::root() . 'components/com_tz_portfolio/add-ons/content/client_proofing/admin/js/gallery.js',
                ['version' => 'auto'],
                ['defer' => true],
                ['core']
            );
        }

        $toolbar->cancel('addon_data.cancel', Text::_('JTOOLBAR_CLOSE'));

        parent::display($tpl);
    }
}
