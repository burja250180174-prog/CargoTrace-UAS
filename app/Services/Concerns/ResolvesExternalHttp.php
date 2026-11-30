<?php

namespace App\Services\Concerns;

use Composer\CaBundle\CaBundle;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Throwable;

trait ResolvesExternalHttp
{
    /**
     * Build a hardened Laravel HTTP Client request with explicit TLS CA bundle resolution on Windows.
     *
     * @param  array<string, string>  $headers
     */
    protected function buildExternalRequest(int $connectTimeout, int $timeout, array $headers = []): PendingRequest
    {
        $request = Http::connectTimeout($connectTimeout)
            ->timeout($timeout)
            ->retry(1, 200, fn (Throwable $exception): bool => $exception instanceof ConnectionException, throw: false)
            ->acceptJson();

        if ($headers !== []) {
            $request = $request->withHeaders($headers);
        }

        $verifyOption = $this->resolveTlsVerifyOption();
        if ($verifyOption !== true) {
            $request = $request->withOptions(['verify' => $verifyOption]);
        }

        return $request;
    }

    /**
     * Never disable TLS verification; resolve a valid CA bundle if php.ini leaves curl.cainfo unset.
     */
    protected function resolveTlsVerifyOption(): string|bool
    {
        $configured = config('cargotrace.external_apis.ca_bundle');
        if (is_string($configured) && $configured !== '' && is_file($configured)) {
            return $configured;
        }

        $iniCurl = trim((string) ini_get('curl.cainfo'));
        $iniOpenSsl = trim((string) ini_get('openssl.cafile'));

        if (($iniCurl !== '' && is_file($iniCurl)) || ($iniOpenSsl !== '' && is_file($iniOpenSsl))) {
            return true;
        }

        if (class_exists(CaBundle::class)) {
            $bundlePath = CaBundle::getSystemCaRootBundlePath();
            if (is_string($bundlePath) && $bundlePath !== '' && file_exists($bundlePath)) {
                return $bundlePath;
            }
        }

        return true;
    }
}
