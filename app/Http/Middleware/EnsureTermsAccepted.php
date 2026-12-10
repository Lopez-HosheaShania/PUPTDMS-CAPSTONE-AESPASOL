<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTermsAccepted
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {
        if (
            !$request->hasSession() ||
            !auth()->check() ||
            !$request->session()->get('show_terms_modal', false)
        ) {
            return $next($request);
        }

        if ($request->routeIs([
            'terms.accept',
            'logout',
            'session.expire',
            'session.status',
            'session.activity',
            'login',
            'login.store',
            'backup.login',
            'oidc.redirect',
            'oidc.callback',
            'csrf.token',
            'dashboard',
        ])) {
            return $next($request);
        }

        $role = strtolower(
            (string) $request->user()?->role?->slug
        );

        $landingRoute = $request->session()->get(
            'terms_landing_route'
        ) ?: match ($role) {
            'patient', 'patient_role' => 'homepage',
            'admin', 'super_admin' => 'admin.admin.dashboard',
            'dentist', 'dentist_role' => 'dentist.dentist.dashboard',
            default => null,
        };

        $landingRoutes = array_filter([
            $landingRoute,
            in_array($role, ['patient', 'patient_role'], true)
                ? 'patient.dashboard'
                : null,
        ]);

        if (
            $request->isMethod('GET') &&
            !$request->expectsJson() &&
            !$request->ajax() &&
            $request->routeIs($landingRoutes)
        ) {
            $response = $next($request);

            $response->headers->set(
                'Cache-Control',
                'no-store, private'
            );

            return $response;
        }

        if (
            $request->expectsJson() ||
            $request->ajax() ||
            !$request->isMethod('GET')
        ) {
            return response()->json([
                'success' => false,
                'message' => 'You must accept the Terms and Conditions before continuing.',
                'code' => 'TERMS_ACCEPTANCE_REQUIRED',
            ], 403);
        }

        if (!$landingRoute) {
            abort(403, 'You must accept the Terms and Conditions before continuing.');
        }

        return redirect()->route($landingRoute);
    }
}
