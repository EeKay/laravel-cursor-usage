<?php

namespace EeKay\CursorUsage\Http;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class DashboardClient
{
    public function __construct(
        protected string $baseUrl = 'https://cursor.com',
        protected int $timeout = 20,
        protected string $userAgent = 'laravel-cursor-usage',
    ) {}

    public function summary(string $cookie): Response
    {
        return $this->request($cookie)->get($this->url('/api/usage-summary'));
    }

    /**
     * @param  array<string, mixed>  $body
     */
    public function events(string $cookie, array $body): Response
    {
        return $this->request($cookie)
            ->withHeaders(['Origin' => rtrim($this->baseUrl, '/')])
            ->post($this->url('/api/dashboard/get-filtered-usage-events'), $body);
    }

    public function isAuthFailure(Response $response): bool
    {
        if (in_array($response->status(), [401, 403], true)) {
            return true;
        }

        $json = $response->json();
        if (is_array($json) && (($json['error'] ?? null) === 'not_authenticated')) {
            return true;
        }

        $contentType = strtolower((string) $response->header('Content-Type'));

        return str_contains($contentType, 'text/html');
    }

    protected function request(string $cookie): PendingRequest
    {
        return Http::timeout($this->timeout)
            ->withHeaders([
                'Cookie' => 'WorkosCursorSessionToken='.$cookie,
                'User-Agent' => $this->userAgent,
                'Accept' => 'application/json',
            ])
            ->withOptions(['allow_redirects' => false]);
    }

    protected function url(string $path): string
    {
        return rtrim($this->baseUrl, '/').$path;
    }
}
