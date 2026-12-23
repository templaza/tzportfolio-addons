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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Ai_assistant\Administrator\Service;

defined('_JEXEC') or die;

use Joomla\CMS\Http\HttpFactory;
use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioUser;

/**
 * Asks the chosen AI service and returns its answer as an array.
 */
class Provider
{
    private const CLAUDE_URL = 'https://api.anthropic.com/v1/messages';

    private const CLAUDE_VERSION = '2026-10-21';

    /** The models of the list. An ID typed by the user gets no option that the model may not know. */
    private const CLAUDE_MODELS = ['claude-opus-5-6', 'claude-sonnet-5-6', 'claude-haiku-5-5'];

    /** Models that can hand a declined request to another Claude model. */
    private const CLAUDE_FALLBACK = ['claude-opus-5-6', 'claude-sonnet-5-6'];

    private const TIMEOUT = 180;

    private Registry $params;

    public function __construct($params)
    {
        $this->params = $params instanceof Registry ? $params : new Registry($params);
    }

    /**
     * People who may write articles in the administrator, in at least one category.
     */
    public static function allowed(): bool
    {
        $user = TZ_PortfolioUser::getUser();

        if (!$user->authorise('core.manage', 'com_tz_portfolio')) {
            return false;
        }

        foreach (['core.create', 'core.edit', 'core.edit.own'] as $action) {
            if ($user->authorise($action, 'com_tz_portfolio') || $user->getAuthorisedCategories('com_tz_portfolio', $action)) {
                return true;
            }
        }

        return false;
    }

    public function isClaude(): bool
    {
        return $this->params->get('provider', 'claude') !== 'other';
    }

    /**
     * Where the data goes, for the note in the form.
     */
    public function name(): string
    {
        return $this->isClaude() ? 'Claude (api.anthropic.com)' : (string) parse_url($this->address(), PHP_URL_HOST);
    }

    /**
     * All that is needed is set. A server in the own network can work without a key.
     */
    public function ready(): bool
    {
        return $this->isClaude() ? $this->key() !== '' && $this->model() !== '' : $this->address() !== '' && $this->model() !== '';
    }

    /**
     * @param   string  $system  The rules
     * @param   array   $parts   Strings, and images as ['type' => 'image/jpeg', 'data' => base64]
     * @param   array   $schema  JSON schema of the answer
     * @param   string  $effort  low or medium
     *
     * @throws  \RuntimeException  With a text for the user
     */
    public function ask(string $system, array $parts, array $schema, string $effort): array
    {
        if (!$this->ready()) {
            throw new \RuntimeException(Text::_('PLG_CONTENT_AI_ASSISTANT_ERROR_SETUP'));
        }

        return $this->decode($this->isClaude() ? $this->askClaude($system, $parts, $schema, $effort) : $this->askOther($system, $parts, $schema));
    }

    private function askClaude(string $system, array $parts, array $schema, string $effort): string
    {
        $model   = $this->model();
        $headers = [
            'Content-Type'      => 'application/json',
            'x-api-key'         => $this->key(),
            'anthropic-version' => self::CLAUDE_VERSION,
        ];
        $content = array_map(static fn($part) => \is_array($part)
            ? ['type' => 'image', 'source' => ['type' => 'base64', 'media_type' => $part['type'], 'data' => $part['data']]]
            : ['type' => 'text', 'text' => $part], $parts);
        $body = [
            'model'         => $model,
            'max_tokens'    => 16000,
            'system'        => $system,
            'messages'      => [['role' => 'user', 'content' => $content]],
            'output_config' => ['format' => ['type' => 'json_schema', 'schema' => $schema]],
        ];

        if (\in_array($model, self::CLAUDE_MODELS, true)) {
            $body['output_config']['effort'] = $effort;
        }

        if (\in_array($model, self::CLAUDE_FALLBACK, true)) {
            $headers['anthropic-beta'] = 'server-side-fallback-2026-07-01';
            $body['fallbacks']         = 'default';
        }

        $answer = $this->post(self::CLAUDE_URL, $headers, $body);

        switch ($answer['stop_reason'] ?? '') {
            case 'end_turn':
                break;
            case 'refusal':
                throw new \RuntimeException(Text::_('PLG_CONTENT_AI_ASSISTANT_ERROR_REFUSED'));
            case 'max_tokens':
            case 'model_context_window_exceeded':
                throw new \RuntimeException(Text::_('PLG_CONTENT_AI_ASSISTANT_ERROR_LENGTH'));
            default:
                throw new \RuntimeException(Text::_('PLG_CONTENT_AI_ASSISTANT_ERROR_ANSWER'));
        }

        $texts = array_filter((array) ($answer['content'] ?? []), static fn($block) => ($block['type'] ?? '') === 'text');

        return (string) (end($texts)['text'] ?? '');
    }

    /**
     * Services with the Chat Completions format of OpenAI: OpenAI, Gemini, Ollama and others.
     */
    private function askOther(string $system, array $parts, array $schema): string
    {
        $headers = ['Content-Type' => 'application/json'];

        if ($this->key() !== '') {
            $headers['Authorization'] = 'Bearer ' . $this->key();
        }

        $content = array_map(static fn($part) => \is_array($part)
            ? ['type' => 'image_url', 'image_url' => ['url' => 'data:' . $part['type'] . ';base64,' . $part['data']]]
            : ['type' => 'text', 'text' => $part], $parts);

        // Not every server follows response_format, so the rules name the format as well
        $system .= "\n\nAnswer with one JSON object that follows this JSON schema, and nothing else:\n"
            . json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $answer = $this->post($this->address() . '/chat/completions', $headers, [
            'model'           => $this->model(),
            'messages'        => [['role' => 'system', 'content' => $system], ['role' => 'user', 'content' => $content]],
            'response_format' => ['type' => 'json_schema', 'json_schema' => ['name' => 'suggestion', 'strict' => true, 'schema' => $schema]],
        ]);
        $choice = $answer['choices'][0] ?? [];

        if (!empty($choice['message']['refusal']) || ($choice['finish_reason'] ?? '') === 'content_filter') {
            throw new \RuntimeException(Text::_('PLG_CONTENT_AI_ASSISTANT_ERROR_REFUSED'));
        }

        if (($choice['finish_reason'] ?? '') === 'length') {
            throw new \RuntimeException(Text::_('PLG_CONTENT_AI_ASSISTANT_ERROR_LENGTH'));
        }

        $text = $choice['message']['content'] ?? '';

        return \is_string($text) ? $text : '';
    }

    private function post(string $url, array $headers, array $body): array
    {
        if (\function_exists('set_time_limit')) {
            @set_time_limit(self::TIMEOUT + 30);
        }

        try {
            // No redirects: the key goes to the address of the options only
            $response = HttpFactory::getHttp(['follow_location' => false])->post(
                $url,
                json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
                $headers,
                self::TIMEOUT
            );
        } catch (\Throwable $error) {
            throw new \RuntimeException(Text::sprintf('PLG_CONTENT_AI_ASSISTANT_ERROR_CONNECTION', parse_url($url, PHP_URL_HOST)));
        }

        $status = (int) $response->getStatusCode();
        $answer = json_decode((string) $response->getBody(), true);

        if ($status === 200 && \is_array($answer)) {
            return $answer;
        }

        $answer = \is_array($answer) ? $answer : [];
        $error  = $answer['error'] ?? $answer[0]['error'] ?? [];
        $detail = \is_array($error) ? ($error['message'] ?? '') : $error;
        $detail = \is_string($detail) ? mb_substr(trim($detail), 0, 300) : '';
        $type   = \is_array($error) ? (string) ($error['type'] ?? '') : '';

        $key = match (true) {
            $status === 401 || $status === 403                       => 'KEY',
            $status === 402 || $type === 'insufficient_quota'        => 'BILLING',
            $status === 404                                          => 'MODEL',
            $status === 413                                          => 'SIZE',
            $status === 429                                          => 'LIMIT',
            $status >= 500                                           => 'BUSY',
            default                                                  => 'REQUEST',
        };

        throw new \RuntimeException(trim(Text::_('PLG_CONTENT_AI_ASSISTANT_ERROR_' . $key) . ' ' . ($detail !== '' ? '(' . $status . ': ' . $detail . ')' : '(' . $status . ')')));
    }

    private function decode(string $text): array
    {
        $data = json_decode(trim($text), true);

        // Some servers put the object into a code block or a sentence
        if (!\is_array($data) && preg_match('/\{.*\}/s', $text, $match)) {
            $data = json_decode($match[0], true);
        }

        if (!\is_array($data)) {
            throw new \RuntimeException(Text::_('PLG_CONTENT_AI_ASSISTANT_ERROR_ANSWER'));
        }

        return $data;
    }

    private function key(): string
    {
        return trim((string) $this->params->get($this->isClaude() ? 'claude_key' : 'other_key', ''));
    }

    private function model(): string
    {
        if (!$this->isClaude()) {
            return trim((string) $this->params->get('other_model', ''));
        }

        $model = (string) $this->params->get('claude_model', self::CLAUDE_MODELS[0]);

        return $model === 'custom' ? trim((string) $this->params->get('claude_custom', '')) : $model;
    }

    private function address(): string
    {
        $url = rtrim(trim((string) $this->params->get('other_url', '')), '/');

        return preg_match('#^https?://[^/\s]+#i', $url) ? $url : '';
    }
}
