<?php

/*
 |--------------------------------------------------------------------------
 | ERROR DISPLAY
 |--------------------------------------------------------------------------
 | In development, we want to show as many errors as possible to help
 | make sure they don't make it to production. And save us hours of
 | painful debugging.
 |
 | If you set 'display_errors' to '1', CI4's detailed error report will show.
 */
// Dibuka lewat link tunnel (*.trycloudflare.com)? Sembunyikan detail error
// dan debug toolbar dari orang luar; di localhost tetap tampil seperti biasa.
$dimsyLewatTunnel = (bool) preg_match('/^[a-z0-9-]+\.trycloudflare\.com$/i', $_SERVER['HTTP_HOST'] ?? '');

error_reporting(E_ALL);
ini_set('display_errors', $dimsyLewatTunnel ? '0' : '1');

/*
 |--------------------------------------------------------------------------
 | DEBUG BACKTRACES
 |--------------------------------------------------------------------------
 | If true, this constant will tell the error screens to display debug
 | backtraces along with the other error information. If you would
 | prefer to not see this, set this value to false.
 */
defined('SHOW_DEBUG_BACKTRACE') || define('SHOW_DEBUG_BACKTRACE', ! $dimsyLewatTunnel);

/*
 |--------------------------------------------------------------------------
 | DEBUG MODE
 |--------------------------------------------------------------------------
 | Debug mode is an experimental flag that can allow changes throughout
 | the system. This will control whether Kint is loaded, and a few other
 | items. It can always be used within your own application too.
 */
defined('CI_DEBUG') || define('CI_DEBUG', ! $dimsyLewatTunnel);
unset($dimsyLewatTunnel);
