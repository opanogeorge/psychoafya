<?php

namespace App\Http\Middleware;

use App\Services\AccessAudit;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Writes an audit-trail entry for patient-record pages (see AccessAudit::AREAS). */
class AuditRecordAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Patient records (opened or changed) and any other change by a signed-in user.
        if (AccessAudit::areaFor($request->route()?->getName()) || ! $request->isMethodSafe()) {
            AccessAudit::capture($request, $response->getStatusCode());
        }

        return $response;
    }
}
