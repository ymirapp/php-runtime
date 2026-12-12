<?php

declare(strict_types=1);

/*
 * This file is part of Ymir PHP Runtime.
 *
 * (c) Carl Alexander <support@ymirapp.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Ymir\Runtime\Lambda\InvocationEvent;

/**
 * Lambda invocation event for an HTTP request.
 */
class HttpRequestEvent extends AbstractEvent
{
    /**
     * The Lambda event details.
     *
     * @var array
     */
    private $event;

    /**
     * Constructor.
     */
    public function __construct(InvocationContext $context, array $event = [])
    {
        parent::__construct($context);

        $this->event = $event;
    }

    /**
     * Get the body of the invocation request.
     */
    public function getBody(): string
    {
        $body = (string) ($this->event['body'] ?? '');

        if (!empty($this->event['isBase64Encoded'])) {
            $body = base64_decode($body);
        }

        return $body;
    }

    /**
     * Get the forwarded host when it matches a domain name mapped to the environment.
     */
    public function getForwardedHost(): ?string
    {
        $hosts = $this->getHeaders()['x-forwarded-host'] ?? [];

        if (1 !== count($hosts)) {
            return null;
        }

        $authority = explode(':', strtolower($hosts[0]), 2);

        if (isset($authority[1]) && '443' !== $authority[1]) {
            return null;
        }

        $host = $authority[0];

        if (false === filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
            return null;
        }

        $labels = explode('.', $host, 2);
        $wildcardDomainName = isset($labels[1]) ? '*.'.$labels[1] : null;

        $matchesMappedDomain = collect(explode(',', (string) getenv('YMIR_DOMAIN_NAMES')))->map(function (string $domainName): string {
            return strtolower(trim($domainName));
        })->contains(function (string $domainName) use ($host, $wildcardDomainName): bool {
            return $host === $domainName || $wildcardDomainName === $domainName;
        });

        return $matchesMappedDomain ? $host : null;
    }

    /**
     * Get the headers of the invocation request.
     */
    public function getHeaders(): array
    {
        $headers = [];

        if (isset($this->event['multiValueHeaders'])) {
            $headers = $this->event['multiValueHeaders'];
        } elseif (isset($this->event['headers'])) {
            $headers = array_map(function ($value) {
                return [$value];
            }, $this->event['headers']);
        }

        if ('2.0' === $this->getPayloadVersion() && !empty($this->event['cookies'])) {
            $headers['cookie'] = [implode('; ', $this->event['cookies'])];
        }

        $headers = array_filter(array_change_key_case($headers, CASE_LOWER), function ($name): bool {
            return !str_contains((string) $name, '_');
        }, ARRAY_FILTER_USE_KEY);
        $viewerIp = $this->getViewerIp($headers);

        if (null !== $viewerIp) {
            $headers['x-forwarded-for'] = [$viewerIp];
        }

        return $headers;
    }

    /**
     * Get the HTTP method of the invocation request.
     */
    public function getMethod(): string
    {
        return strtoupper((string) ($this->event['httpMethod'] ?? $this->event['requestContext']['http']['method'] ?? 'GET'));
    }

    /**
     * Get the path of the invocation request.
     */
    public function getPath(): string
    {
        return (string) ($this->event['path'] ?? $this->event['rawPath'] ?? '/');
    }

    /**
     * Get the payload version of the event.
     *
     * @see https://docs.aws.amazon.com/apigateway/latest/developerguide/http-api-develop-integrations-lambda.html#http-api-develop-integrations-lambda.proxy-format
     */
    public function getPayloadVersion(): string
    {
        return (string) ($this->event['version'] ?? '1.0');
    }

    /**
     * Get the protocol used by the invocation request.
     */
    public function getProtocol(): string
    {
        return (string) ($this->event['requestContext']['protocol'] ?? $this->event['requestContext']['http']['protocol'] ?? 'HTTP/1.1');
    }

    /**
     * Get the query string of the invocation request.
     */
    public function getQueryString(): string
    {
        switch ($this->getPayloadVersion()) {
            case '1.0':
                return collect($this->event['multiValueQueryStringParameters'] ?? $this->event['queryStringParameters'] ?? [])->flatMap(function ($values, $key): array {
                    return array_map(function ($value) use ($key): string {
                        return rawurlencode((string) $key).'='.rawurlencode((string) $value);
                    }, (array) $values);
                })->implode('&');
            case '2.0':
                return (string) ($this->event['rawQueryString'] ?? '');
            default:
                return '';
        }
    }

    /**
     * Get the source IP address of the invocation request.
     */
    public function getSourceIp(): string
    {
        return $this->getViewerIp($this->getHeaders()) ?? (string) ($this->event['requestContext']['http']['sourceIp'] ?? $this->event['requestContext']['identity']['sourceIp'] ?? '127.0.0.1');
    }

    /**
     * Check if the invocation event carries the health check marker.
     */
    public function isHealthCheck(): bool
    {
        return true === ($this->event['ymirHealthCheck'] ?? null);
    }

    /**
     * Get the IP address of the viewer that connected to CloudFront from the given headers of a Lambda function URL request.
     */
    private function getViewerIp(array $headers): ?string
    {
        if ('2.0' !== $this->getPayloadVersion()) {
            return null;
        }

        $viewerAddress = (string) ($headers['cloudfront-viewer-address'][0] ?? '');

        if (1 !== preg_match('/^\[?(?<ip>.+?)\]?:\d+$/', $viewerAddress, $matches) || false === filter_var($matches['ip'], FILTER_VALIDATE_IP)) {
            return null;
        }

        return $matches['ip'];
    }
}
