<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class TourComTime
{
    public function handle(Request $r, Closure $next)
    {
        config(['app.timezone' => 'Asia/Jakarta']);
        date_default_timezone_set('Asia/Jakarta');
        app()->setLocale('id');
        Carbon::setLocale('id');

        return $next($r);
    }
}
