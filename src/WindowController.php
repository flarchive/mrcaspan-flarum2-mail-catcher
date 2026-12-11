<?php

/*
 * This file is part of mrcaspan/flarum2-mail-catcher.
 *
 * For license information, please view the LICENSE file
 * that was distributed with this source code.
 */

namespace MrCaspan\MailCatcher;

use Flarum\Foundation\ValidationException;
use Flarum\Http\RequestUtil;
use Illuminate\Support\Arr;
use Laminas\Diactoros\Response\JsonResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * POST /api/mail-catcher/window  {"days": 1-30}
 * Sets the global rolling window and deletes anything already older than it.
 */
class WindowController implements RequestHandlerInterface
{
    public function __construct(
        protected CaptureMode $mode,
        protected MessageStore $store
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        RequestUtil::getActor($request)->assertAdmin();

        $days = (int) Arr::get((array) $request->getParsedBody(), 'days', 0);

        if ($days < 1 || $days > CaptureMode::MAX_WINDOW) {
            throw new ValidationException(['days' => 'The window must be between 1 and '.CaptureMode::MAX_WINDOW.' days.']);
        }

        $this->mode->setWindow($days);
        $this->store->prune($days);

        return new JsonResponse($this->mode->toArray());
    }
}
