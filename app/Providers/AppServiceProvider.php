<?php

namespace App\Providers;

use Carbon\Carbon;
use Illuminate\Auth\Events\Failed;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Event::listen(Failed::class, function (Failed $event) {
            try {
                $logTable = collect(['log_aktivitas', 'activity_logs', 'audit_logs', 'logs'])
                    ->first(fn ($t) => Schema::hasTable($t));

                if (! $logTable) {
                    return;
                }

                $cols  = Schema::getColumnListing($logTable);
                $now   = Carbon::now('Asia/Jakarta');
                $email = $event->credentials['email'] ?? $event->credentials['username'] ?? '-';
                $ip    = request()->ip() ?? '127.0.0.1';
                $agent = request()->userAgent() ?? 'Browser Web';

                $payload = [];
                foreach ([
                    'action'      => 'failed_login',
                    'event'       => 'failed_login',
                    'judul'       => 'Gagal Login — Auth',
                    'aktor_nama'  => $email,
                    'aktor_user'  => $email,
                    'deskripsi'   => 'gagal melakukan autentikasi login ke sistem.',
                    'keterangan'  => "Gagal login untuk {$email} dari IP {$ip}",
                    'kategori'    => 'keamanan',
                    'module'      => 'auth',
                    'theme'       => 'red',
                    'ip'          => $ip,
                    'ip_address'  => $ip,
                    'perangkat'   => $agent,
                    'user_agent'  => $agent,
                    'diff_before' => json_encode(['status' => 'Belum terautentikasi']),
                    'diff_after'  => json_encode(['status' => 'Gagal Login', 'email' => $email, 'ip' => $ip]),
                    'sha256'      => hash('sha256', $email . '|' . $ip . '|' . $now->toIso8601String()),
                    'created_at'  => $now->toDateTimeString(),
                    'updated_at'  => $now->toDateTimeString(),
                ] as $col => $val) {
                    if (in_array($col, $cols, true)) {
                        $payload[$col] = $val;
                    }
                }

                if (! empty($payload)) {
                    DB::table($logTable)->insert($payload);
                }
            } catch (\Throwable $e) {
                report($e);
            }
        });
    }
}