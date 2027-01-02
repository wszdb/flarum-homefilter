<?php

namespace Wszdb\HomeFilter\Middleware;

use Flarum\Settings\SettingsRepositoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Flarum 2's discussion list omits meta.page.total: the server preload and the
 * frontend requestParams both send page[total]=0. Pagify (and other page-number
 * pagers) need that total to render the page buttons; without it the list
 * appears to have only one page. Restore the total for discussion list
 * requests while Pagify's discussion pager is enabled.
 */
class EnsureListTotal implements MiddlewareInterface
{
    public function __construct(protected SettingsRepositoryInterface $settings)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if ($request->getMethod() !== 'GET'
            || ! $this->settings->get('stezkoy-pagify.enableDiscussionList')
            || ! preg_match('#/discussions/?$#', $request->getUri()->getPath())
        ) {
            return $handler->handle($request);
        }

        $params = $request->getQueryParams();

        if (! isset($params['page']) || ! is_array($params['page'])
            || ! array_key_exists('total', $params['page'])
            || ! in_array($params['page']['total'], ['0', 'false', 0, false], true)
        ) {
            return $handler->handle($request);
        }

        unset($params['page']['total']);

        return $handler->handle($request->withQueryParams($params));
    }
}
