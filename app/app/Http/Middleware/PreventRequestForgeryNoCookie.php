<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;

/**
 * Proteksi CSRF tanpa cookie XSRF-TOKEN. Semua form memakai @csrf,
 * jadi cookie yang bisa dibaca JavaScript itu tidak diperlukan.
 */
class PreventRequestForgeryNoCookie extends PreventRequestForgery
{
    protected $addHttpCookie = false;
}
