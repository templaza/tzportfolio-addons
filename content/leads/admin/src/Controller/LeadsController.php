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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Leads\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Session\Session;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOnDataController;

/**
 * Exports the list of leads.
 */
class LeadsController extends AddOnDataController
{
    protected $default_view = 'leads';

    /**
     * Sends the leads of the current filter as a CSV file.
     */
    public function export(): void
    {
        $user = $this->app->getIdentity();

        if (!Session::checkToken('get')) {
            $this->app->enqueueMessage(Text::_('JINVALID_TOKEN'), 'error');

            return;
        }

        if (!$user->authorise('core.manage', 'com_tz_portfolio') || !$user->authorise('core.manage', 'com_tz_portfolio.addon.' . (int) $this->addon->id)) {
            $this->app->enqueueMessage(Text::_('JERROR_ALERTNOAUTHOR'), 'error');

            return;
        }

        $model = $this->getModel('Leads');
        $model->getState();
        $model->setState('list.start', 0);
        $model->setState('list.limit', 0);

        $keys = ['name', 'email', 'phone', 'company', 'budget', 'message'];
        $rows = [array_merge(
            [Text::_('JGRID_HEADING_ID'), Text::_('JDATE'), Text::_('JSTATUS'), Text::_('PLG_CONTENT_LEADS_PROJECT_LABEL')],
            array_map(static fn($key) => Text::_('PLG_CONTENT_LEADS_' . strtoupper($key) . '_LABEL'), $keys),
            [Text::_('PLG_CONTENT_LEADS_FIELDS_LABEL'), Text::_('PLG_CONTENT_LEADS_NOTE_LABEL')]
        )];

        foreach ($model->getItems() as $item) {
            $fields = [];

            foreach ($item->value->fields as $label => $text) {
                $fields[] = $label . ': ' . $text;
            }

            $rows[] = array_merge(
                [$item->id, HTMLHelper::_('date', $item->created, 'Y-m-d H:i'), Text::_('PLG_CONTENT_LEADS_STATUS_' . strtoupper($item->value->status)), $item->project],
                array_map(static fn($key) => $item->value->$key, $keys),
                [implode("\n", $fields), $item->value->note]
            );
        }

        // Only the file, without what was printed so far
        while (ob_get_level()) {
            ob_end_clean();
        }

        $this->app->setHeader('Content-Type', 'text/csv; charset=utf-8', true)
            ->setHeader('Content-Disposition', 'attachment; filename="leads-' . HTMLHelper::_('date', 'now', 'Y-m-d') . '.csv"', true)
            ->setHeader('Cache-Control', 'no-store', true)
            ->sendHeaders();

        $file = fopen('php://output', 'w');
        // Tells Excel that the file is UTF-8
        fwrite($file, "\xEF\xBB\xBF");

        foreach ($rows as $row) {
            // A spreadsheet would run a text that starts like a formula. A phone number is fine
            fputcsv($file, array_map(static fn($cell) => preg_match('/^\s*[=+\-@\t\r]/', (string) $cell) && !preg_match('/^\+[\d ().\/-]+$/', (string) $cell) ? "'" . $cell : $cell, $row), ',', '"', '');
        }

        fclose($file);
        $this->app->close();
    }
}
