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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Migration\Import_export\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Response\JsonResponse;
use Joomla\CMS\Session\Session;
use TemPlaza\Component\TZ_Portfolio\AddOn\Migration\Import_export\Site\Helper\ColumnsHelper;
use TemPlaza\Component\TZ_Portfolio\AddOn\Migration\Import_export\Site\Helper\CsvHelper;
use TemPlaza\Component\TZ_Portfolio\AddOn\Migration\Import_export\Site\Helper\SourceHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOnDataController;

/**
 * The CSV file to download, and the import in small steps.
 */
class TransferController extends AddOnDataController
{
    /** Articles of one request */
    private const BATCH = 5;

    /**
     * Whether the user may do this. Exports contain unpublished articles, imports write articles.
     */
    private function allowed(string $action): bool
    {
        $user = $this->app->getIdentity();

        return Session::checkToken() && $user->authorise('core.manage', 'com_tz_portfolio')
            && $user->authorise('core.manage', 'com_tz_portfolio.addon.' . (int) $this->addon->id)
            && $user->authorise($action, 'com_tz_portfolio');
    }

    public function export(): void
    {
        if (!$this->allowed('core.edit')) {
            $this->app->enqueueMessage(Text::_('JERROR_ALERTNOAUTHOR'), 'error');

            return;
        }

        $model = $this->getModel('Export');
        $data  = $this->input->post->get('jform', [], 'array');

        while (ob_get_level()) {
            ob_end_clean();
        }

        $this->app->setHeader('Content-Type', 'text/csv; charset=utf-8', true)
            ->setHeader('Content-Disposition', 'attachment; filename="portfolio-' . HTMLHelper::_('date', 'now', 'Y-m-d') . '.csv"', true)
            ->setHeader('Cache-Control', 'no-store', true)
            ->sendHeaders();

        $file = fopen('php://output', 'w');
        // Tells Excel that the file is UTF-8
        fwrite($file, "\xEF\xBB\xBF");

        foreach ($model->rows((int) ($data['category'] ?? 0), (string) ($data['state'] ?? ''), !empty($data['links'])) as $row) {
            // A spreadsheet would run a text that starts like a formula. Numbers are fine
            fputcsv($file, array_map(static fn($cell) => preg_match('/^\s*[=+\-@]/', (string) $cell) && !is_numeric($cell) ? "'" . $cell : $cell, $row), ',', '"', '');
        }

        fclose($file);
        $this->app->close();
    }

    /**
     * Takes the file and answers with what is in it.
     */
    public function upload(): void
    {
        $this->run(function () {
            $key   = CsvHelper::keep((array) $this->input->files->get('file', [], 'raw'));
            $data  = CsvHelper::read(CsvHelper::path($key), 0, 5);
            $known = ColumnsHelper::COLUMNS;

            foreach (ColumnsHelper::fields($this->getModel('Export')->getDatabase()) as $name => $field) {
                $known[] = $name;
            }

            $used = $unknown = [];

            foreach (array_filter($data['columns'], 'strlen') as $column) {
                in_array(mb_strtolower($column), $known, true) ? $used[] = $column : $unknown[] = $column;
            }

            if (!in_array('title', array_map('mb_strtolower', $used), true)) {
                CsvHelper::clean();

                throw new \RuntimeException(Text::_('PLG_MIGRATION_IMPORT_EXPORT_ERROR_NO_TITLE'));
            }

            $preview = array_map(static fn($row) => mb_strimwidth(trim(strip_tags((string) ($row['title'] ?? ''))), 0, 120, '…'), array_values($data['rows']));

            return ['key' => $key, 'total' => $data['total'], 'used' => $used, 'unknown' => $unknown, 'preview' => $preview];
        });
    }

    /**
     * Imports the next rows of the file.
     */
    public function import(): void
    {
        $this->run(function () {
            $post  = $this->input->post;
            $start = max(0, $post->getInt('start'));
            $data  = CsvHelper::read(CsvHelper::path($post->getCmd('key', '')), $start, self::BATCH);
            $model = $this->getModel('Import');
            $log   = $model->import($data['rows'], $post->get('jform', [], 'array'));
            $next  = $start + count($data['rows']);
            $done  = $next >= $data['total'] || !$data['rows'] || $log['stop'];

            if ($done) {
                CsvHelper::clean();
            }

            return $log + ['next' => $next, 'total' => $data['total'], 'done' => $done];
        });
    }

    /**
     * Imports the next items of SP Simple Portfolio.
     */
    public function simple(): void
    {
        $this->run(function () {
            $post    = $this->input->post;
            $model   = $this->getModel('Import');
            $db      = $model->getDatabase();
            $options = $post->get('jform', [], 'array');
            $skip    = array_slice(array_filter(array_map('intval', (array) $post->get('skip', [], 'array'))), 0, 5000);

            if (!SourceHelper::exists($db)) {
                throw new \RuntimeException(Text::_('PLG_MIGRATION_IMPORT_EXPORT_SIMPLE_NONE'));
            }

            $addon = (int) $this->addon->id;
            $rows  = SourceHelper::rows($db, self::BATCH, $skip, $options);
            // The history says what is already there: a title that exists is not a reason to leave an item out
            $log   = $model->import($rows, ['existing' => 'create', 'match' => 'none'] + $options, static function (int $article, int $item) use ($db, $addon) {
                SourceHelper::log($db, $addon, $article, $item);
            });
            $left  = SourceHelper::total($db, array_merge($skip, $log['failed_rows']));

            return $log + ['left' => $left, 'done' => !$rows || !$left || $log['stop']];
        });
    }

    /**
     * Runs a step of the import and answers with JSON.
     */
    private function run(callable $step): void
    {
        $data    = null;
        $message = null;

        try {
            if (!$this->allowed('core.create')) {
                throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'));
            }

            $data = $step();
        } catch (\Throwable $e) {
            $message = $e->getMessage();
        }

        // Nothing that was printed before may break the JSON
        while (ob_get_level()) {
            ob_end_clean();
        }

        $this->app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
        $this->app->setHeader('Cache-Control', 'no-store', true);
        $this->app->sendHeaders();
        // Messages of tables and plugins are of no use in the next page
        $this->app->getMessageQueue(true);

        echo new JsonResponse($data, $message, $message !== null, true);

        $this->app->close();
    }
}
