<?php

namespace App\Services;

use Aws\CloudFront\CloudFrontClient;
use Aws\CloudFront\UrlSigner;
use Illuminate\Support\Facades\Cache;

class CloudFrontService
{
    protected CloudFrontClient $client;

    protected string $domain;

    protected string $keyPairId;

    protected string $privateKeyPath;

    public function __construct()
    {
        $this->client = new CloudFrontClient([
            'region' => 'us-east-1',
            'version' => 'latest',
        ]);

        $this->domain = config('services.cloudfront.domain');
        $this->keyPairId = config('services.cloudfront.key_pair_id');
        $this->privateKeyPath = base_path(config('services.cloudfront.private_key_path'));
    }

    public function signedUrl(string $path, int $expiresInSeconds = 2592000, $forceDownload = false): string // 30 days
    {
        $path = ltrim($path, '/');
    
        return Cache::remember(
            "cf_url:{$expiresInSeconds}:{$path}",
            intdiv($expiresInSeconds, 2), // reuse for 15 days
            fn () => (new UrlSigner($this->keyPairId, $this->privateKeyPath))
                ->getSignedUrl("https://{$this->domain}/{$path}", time() + $expiresInSeconds)
        );
    }
}
