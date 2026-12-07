<?php
/*!
 * Traq
 * Copyright (C) 2009-2026 Jack Polgar
 * Copyright (C) 2012-2026 Traq.io
 * https://github.com/nirix
 * http://traq.io
 *
 * This file is part of Traq.
 *
 * Traq is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; version 3 only.
 *
 * Traq is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with Traq. If not, see <http://www.gnu.org/licenses/>.
 */

namespace Traq\Middleware;

use Attribute;
use Avalon\Http\JsonResponse;
use Avalon\Http\Middleware\MiddlewareInterface;
use Avalon\Http\Request;
use Avalon\Http\Response;
use Avalon\Output\View;

/**
 * Rejects any unsafe (state-changing) request that doesn't carry a valid CSRF token.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD)]
class CsrfMiddleware implements MiddlewareInterface
{
    private const SAFE_METHODS = ['GET', 'HEAD', 'OPTIONS'];

    public function run(callable $next): Response
    {
        if (!$this->tokenIsValid()) {
            return $this->invalidCsrfResponse();
        }

        return $next();
    }

    private function tokenIsValid(): bool
    {
        // Safe methods don't change state, nothing to protect.
        if (in_array(Request::method(), self::SAFE_METHODS, true)) {
            return true;
        }

        // API requests don't need CSRF protection
        if (Request::attribute('is_api')) {
            return true;
        }

        $token = Request::header('X-CSRF-Token') ?? Request::post('_csrf_token');

        return is_string($token) && $token !== '' && hash_equals(csrf_token(), $token);
    }

    private function invalidCsrfResponse(): Response
    {
        if (Request::header('Accept') === 'application/json' || Request::isAjax()) {
            return new JsonResponse([
                'error' => l('errors.invalid_csrf.message'),
            ], Response::HTTP_FORBIDDEN);
        }

        return new Response(View::render('error/invalid_csrf.phtml'), Response::HTTP_FORBIDDEN);
    }
}
