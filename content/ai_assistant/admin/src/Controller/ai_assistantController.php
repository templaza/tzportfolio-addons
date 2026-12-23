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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Ai_assistant\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Language\LanguageHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Response\JsonResponse;
use Joomla\CMS\Session\Session;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Ai_assistant\Administrator\Service\Provider;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Ai_assistant\Administrator\Service\Writer;

\JLoader::registerNamespace('\\TemPlaza\\Component\\TZ_Portfolio\\AddOn\\Content\\Ai_assistant\\Administrator', \dirname(__DIR__));

/**
 * Answers the buttons of the tab. It writes nothing to the database.
 */
class Ai_assistantController extends BaseController
{
    public function suggest(): void
    {
        $result = null;
        $error  = null;

        AddonHelper::loadLanguage('ai_assistant', 'content');

        try {
            if (!Session::checkToken()) {
                throw new \RuntimeException(Text::_('JINVALID_TOKEN_NOTICE'));
            }

            if (!Provider::allowed()) {
                throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'));
            }

            // The answer takes a while: other pages of this user must not wait for the session
            $this->app->getSession()->close();

            $addon  = AddonHelper::getAddOn('content', 'ai_assistant');
            $input  = $this->input->post;
            $writer = new Writer(new Provider($addon->params ?? ''));
            $about  = [
                'title'    => $input->getString('title', ''),
                'category' => $input->getString('category', ''),
                'tags'     => $input->getString('tags', ''),
                'text'     => $input->get('text', '', 'raw'),
                'notes'    => $input->get('notes', '', 'raw'),
                'language' => $this->language($input->getCmd('language', '')),
            ];

            $result = match ($input->getCmd('kind')) {
                'captions'    => $writer->captions($about, $this->images()),
                'description' => $writer->description($about),
                'case_study'  => $writer->caseStudy($about),
                default       => throw new \RuntimeException(Text::_('PLG_CONTENT_AI_ASSISTANT_ERROR_ANSWER')),
            };
        } catch (\RuntimeException $exception) {
            $error = $exception->getMessage();
        }

        $this->app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
        $this->app->setHeader('Cache-Control', 'no-store', true);
        $this->app->sendHeaders();
        echo new JsonResponse($result, $error, $error !== null, true);
        $this->app->close();
    }

    /**
     * The images come as uploads: many servers allow only a small amount of other form data.
     *
     * @return  string[]
     */
    private function images(): array
    {
        $images = [];

        foreach ((array) $this->input->files->get('images', [], 'raw') as $file) {
            $path     = \is_array($file) && ($file['error'] ?? 1) === UPLOAD_ERR_OK ? (string) $file['tmp_name'] : '';
            $images[] = $path !== '' && is_uploaded_file($path) ? (string) file_get_contents($path) : '';
        }

        return $images;
    }

    /**
     * The name of the language of the article, or of the site when the article is for all languages.
     */
    private function language(string $tag): string
    {
        $languages = LanguageHelper::getKnownLanguages(JPATH_SITE);

        if (!isset($languages[$tag])) {
            $tag = ComponentHelper::getParams('com_languages')->get('site', 'en-GB');
        }

        return ($languages[$tag]['name'] ?? $tag) . ' (' . $tag . ')';
    }
}
