<?php

declare(strict_types=1);

namespace Tests\Core\Http;

use Arix\Http\Client\HostPolicy;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class HostPolicyTest extends TestCase
{
    #[Test]
    #[DataProvider('ambiguousHosts')]
    public function it_rejects_ambiguous_hosts_before_resolution(string $host): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The request host must be ASCII without percent signs.');

        HostPolicy::host("https://{$host}:8443/");
    }

    public static function ambiguousHosts(): array
    {

        return [
            'encoded digit' => ['api%31.test'],
            'fullwidth digit' => ["api\u{FF11}.test"],
            'unicode label' => ['bücher.test'],
            'invalid UTF-8' => ["api\xFF.test"],
            'incomplete escape' => ['api%3.test'],
            'multiple escapes' => ['%61%70i.test'],
            'double encoding' => ['api%2531.test'],
            'IPv6 zone' => ['[fe80::1%25eth0]'],
        ];
    }

    #[Test]
    public function it_limits_the_encoding_restriction_to_the_host(): void
    {
        $this->assertSame('api.test', HostPolicy::host('https://API.test/café%20menu?q=%31'));
        $this->assertSame('xn--bcher-kva.test', HostPolicy::host('https://xn--bcher-kva.test/'));
    }

    #[Test]
    public function it_keeps_public_ip_literals_and_explicitly_allowed_loopback(): void
    {
        $policy = new HostPolicy();
        $this->assertSame(['8.8.8.8'], $policy->resolve('http://8.8.8.8/')['addresses']);
        $this->assertSame(['2606:4700:4700::1111'], $policy->resolve('https://[2606:4700:4700::1111]/')['addresses']);
        $this->assertSame(['127.0.0.1'], (new HostPolicy(['127.0.0.1']))->resolve('http://127.0.0.1/')['addresses']);
    }
}
