<?php

/*
 * This file is part of holistic-agency/decouple.
 *
 * (c) JamesRezo <james@rezo.net>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace HolisticAgency\Test\Decouple\Frozen;

use HolisticAgency\Decouple\Frozen\Network;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Network::class)]
class FrozenNetworkTest extends TestCase
{
    private Network $network;

    protected function setUp(): void
    {
        $this->network = new Network(
            'localhost',
            '127.0.0.1',
            'frozen.tld',
            [
                'frozen.tld' => '1.2.3.4',
            ],
            [
                'frozen.tld' => [['host' => 'frozen.tld', 'ttl' => 20, 'ip' => '1.2.3.4', 'class' => 'IN', 'type' => 'A']],
            ],
        );
    }

    public function testCreateFromArray()
    {
        // Given
        // $this->network

        // When
        $actual = Network::createFromArray([
            'hostname' => 'localhost',
            'ipV4' => '127.0.0.1',
            'httpHost' => 'frozen.tld',
            'remotes' => [
                'frozen.tld' => '1.2.3.4',
            ],
            'dnsRecords' => [
                'frozen.tld' => [['host' => 'frozen.tld', 'ttl' => 20, 'ip' => '1.2.3.4', 'class' => 'IN', 'type' => 'A']],
            ]
        ]);

        // Then
        $this->assertEquals($this->network, $actual);
    }

    public function testHostname()
    {
        // Given
        // $this->network

        // When
        $actual = $this->network->hostname();

        // Then
        $this->assertEquals('localhost', $actual);
    }

    public function testIpV4()
    {
        // Given
        // $this->network

        // When
        $actual = $this->network->ipV4();

        // Then
        $this->assertEquals('127.0.0.1', $actual);
    }

    public function testHttpHost()
    {
        // Given
        // $this->network

        // When
        $actual = $this->network->httpHost();

        // Then
        $this->assertEquals('frozen.tld', $actual);
    }

    public function testRemotes()
    {
        // Given
        // $this->network

        // When
        $actual = $this->network->remotes();

        // Then
        $this->assertEquals(['frozen.tld' => '1.2.3.4'], $actual);
    }

    public static function dataResolve()
    {
        return [
            'unresolved' => [
                '',
                'www.' . md5(\mt_rand()) . '.' . substr(md5(\mt_rand()), 0, 3),
            ],
            'resolved' => [
                '1.2.3.4',
                'frozen.tld',
            ],
        ];
    }

    #[DataProvider('dataResolve')]
    public function testResolve($expected, $remote)
    {
        // Given
        // $this->network

        // When
        $actual = $this->network->resolve($remote);

        // Then
        $this->assertEquals($expected, $actual);
    }

    public static function dataDnsGetRecord()
    {
        return [
            'does-not-exist' => [
                'expected' => false,
                'host' => 'unknown.tld',
            ],
            'exists' => [
                'expected' => [['host' => 'frozen.tld', 'ttl' => 20, 'ip' => '1.2.3.4', 'class' => 'IN', 'type' => 'A']],
                'host' => 'frozen.tld',
            ],
        ];
    }

    #[DataProvider('dataDnsGetRecord')]
    public function testDnsGetRecord($expected, $host)
    {
        // Given
        // $this->network

        // When
        $actual = $this->network->dnsGetRecord($host);

        // Then
        $this->assertEquals($expected, $actual);

    }

    public static function dataDnsGetRecordByType(): array
    {
        return [
            'any' => [
                'expected' => ['A', 'AAAA', 'MX'],
                'type' => \DNS_ANY,
            ],
            'all' => [
                'expected' => ['A', 'AAAA', 'MX'],
                'type' => \DNS_ALL,
            ],
            'a' => [
                'expected' => ['A'],
                'type' => \DNS_A,
            ],
            'aaaa' => [
                'expected' => ['AAAA'],
                'type' => \DNS_AAAA,
            ],
            'a and aaaa' => [
                'expected' => ['A', 'AAAA'],
                'type' => \DNS_A | \DNS_AAAA,
            ],
            'none of this type' => [
                'expected' => [],
                'type' => \DNS_TXT,
            ],
        ];
    }

    #[DataProvider('dataDnsGetRecordByType')]
    public function testDnsGetRecordByType($expected, $type)
    {
        // Given
        $network = Network::createFromArray([
            'dnsRecords' => [
                'frozen.tld' => [
                    ['host' => 'frozen.tld', 'ttl' => 20, 'ip' => '1.2.3.4', 'class' => 'IN', 'type' => 'A'],
                    ['host' => 'frozen.tld', 'ttl' => 20, 'ipv6' => '2001:db8::1', 'class' => 'IN', 'type' => 'AAAA'],
                    ['host' => 'frozen.tld', 'ttl' => 20, 'target' => 'mail.frozen.tld', 'pri' => 10, 'class' => 'IN', 'type' => 'MX'],
                ],
            ],
        ]);

        // When
        $actual = $network->dnsGetRecord('frozen.tld', $type);

        // Then
        $this->assertSame($expected, \array_column($actual, 'type'));
        $this->assertSame(\array_keys($actual), \array_keys(\array_values($actual)));
    }
}
