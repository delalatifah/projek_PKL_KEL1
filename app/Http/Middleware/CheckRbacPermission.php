<?php

namespace App\Http\Middleware;

use App\Support\RbacHelper;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRbacPermission
{
    public function handle(Request $request, Closure $next, string $module, string $action): Response
    {
        if (!RbacHelper::currentUserAllows($module, $action)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Akses ditolak oleh pengaturan Role & Hak Akses (RBAC).'
                ], 403);
            }

            return back()->with(
                'error',
                'Akses ditolak: Hak akses untuk aksi ini telah dinonaktifkan oleh Admin pada pengaturan RBAC.'
            );
        }

        return $next($request);
    }
}