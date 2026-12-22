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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Seo_schema\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Registry\Registry;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOn;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Seo_schema\Site\Helper\SchemaHelper;

/**
 * SEO Schema add-on: structured data (JSON-LD) for the article page.
 */
class Seo_schema extends AddOn
{
    protected $autoloadLanguage = true;

    /** The article of the page */
    private $article = null;

    /**
     * Prints nothing in the page, so it is no element of the Layout Builder.
     */
    public function onAddContentType()
    {
        return null;
    }

    /**
     * Remembers the article of the page. Related articles come with a fifth value.
     */
    public function onTPContentAfterPrepare($context, &$article, &$params, $page = 0, $layout = null)
    {
        $input = Factory::getApplication()->getInput();

        if ($context === 'com_tz_portfolio.article' && $layout === null && is_object($article)
            && $input->get('option') === 'com_tz_portfolio' && $input->get('view') === 'article'
            && (int) ($article->id ?? 0) === $input->getInt('id')) {
            $this->article = $article;
        }
    }

    /**
     * Adds the structured data once the page has its title, description and breadcrumb.
     */
    public function onBeforeCompileHead()
    {
        $app      = Factory::getApplication();
        $document = $app->getDocument();

        if (!$this->article || !$app->isClient('site') || !$document instanceof HtmlDocument) {
            return;
        }

        $article       = $this->article;
        $this->article = null;
        $options       = clone $this->params;

        if (isset($article->params) && $article->params instanceof Registry) {
            $options->merge($article->params);
        }

        $type = (string) $options->get('seo_schema_type', 'CreativeWork');

        if (!in_array($type, SchemaHelper::TYPES, true)) {
            return;
        }

        $url     = SchemaHelper::absolute((string) ($article->link ?? '')) ?: Uri::current();
        $url     = html_entity_decode($url);
        $creator = $this->creator($article, $options);
        $graph   = [
            $creator,
            SchemaHelper::article($article, [
                'type'        => $type,
                'creator'     => $creator['@id'],
                'url'         => $url,
                'description' => $article->metadesc ?? '',
                'language'    => $app->getLanguage()->getTag(),
                'price'       => trim((string) $options->get('seo_schema_price', '')),
                'currency'    => strtoupper(trim((string) $options->get('seo_schema_currency', ''))),
            ]),
        ];

        $wa = $document->getWebAssetManager();

        // The Breadcrumbs module of Joomla adds its own list
        if ((int) $options->get('seo_schema_breadcrumb', 1) && !$wa->assetExists('script', 'inline.breadcrumbs-schemaorg')
            && !$wa->assetExists('script', 'inline.mod_breadcrumbs-schemaorg')) {
            $graph[] = SchemaHelper::breadcrumb($this->pathway($app), $url);
        }

        $wa->addInlineScript(
            json_encode(
                ['@context' => 'https://schema.org', '@graph' => array_values(array_filter($graph))],
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE
            ),
            ['name' => 'inline.tz_portfolio-schema'],
            ['type' => 'application/ld+json']
        );
    }

    /**
     * Who made the work: the company of the site or the author of the article.
     */
    private function creator(object $article, Registry $options): array
    {
        if ($options->get('seo_schema_creator', 'organization') === 'person') {
            $name = SchemaHelper::text(($article->created_by_alias ?? '') ?: ($article->author ?? ''));

            if ($name !== '') {
                return SchemaHelper::clean([
                    '@type' => 'Person',
                    '@id'   => Uri::root() . '#/schema/Person/' . (int) ($article->created_by ?? 0),
                    'name'  => $name,
                    'url'   => SchemaHelper::absolute(html_entity_decode((string) ($article->author_link ?? ''))),
                ]);
            }
        }

        $logo = (string) $options->get('seo_schema_logo', '');

        return SchemaHelper::clean([
            '@type' => 'Organization',
            '@id'   => Uri::root() . '#/schema/Organization/base',
            'name'  => SchemaHelper::text($options->get('seo_schema_organization', '') ?: Factory::getApplication()->get('sitename')),
            'url'   => Uri::root(),
            'logo'  => $logo !== '' ? SchemaHelper::absolute(str_replace(' ', '%20', explode('#', $logo, 2)[0])) : '',
        ]);
    }

    /**
     * The breadcrumb, starting with the home page.
     */
    private function pathway($app): array
    {
        $items = [(object) ['name' => Text::_('PLG_CONTENT_SEO_SCHEMA_HOME'), 'link' => Uri::root()]];

        foreach ($app->getPathway()->getPathway() as $item) {
            $items[] = (object) ['name' => $item->name, 'link' => $item->link ? html_entity_decode(Route::_($item->link)) : ''];
        }

        return $items;
    }

    // There is no data to save with an article
    public function onContentAfterSave($context, $data, $isnew)
    {
    }
}
