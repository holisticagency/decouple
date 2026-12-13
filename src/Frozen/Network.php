<?php

declare(strict_types=1);

/*
 * This file is part of holistic-agency/decouple.
 *
 * (c) JamesRezo <james@rezo.net>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace HolisticAgency\Decouple\Frozen;

use HolisticAgency\Decouple\NetworkInterface;

class Network implements NetworkInterface
{
    private const DNS_TYPES = [
        'A' => \DNS_A,
        'NS' => \DNS_NS,
        'CNAME' => \DNS_CNAME,
        'SOA' => \DNS_SOA,
        'PTR' => \DNS_PTR,
        'HINFO' => \DNS_HINFO,
        'CAA' => \DNS_CAA,
        'MX' => \DNS_MX,
        'TXT' => \DNS_TXT,
        'A6' => \DNS_A6,
        'SRV' => \DNS_SRV,
        'NAPTR' => \DNS_NAPTR,
        'AAAA' => \DNS_AAAA,
    ];

    /**
     * @param array<string,string> $remotes
     * @param array<string,list<array<string,mixed>>> $dnsRecords DNS records by host, as returned by dns_get_record()
     */
    public function __construct(
        protected string $hostname,
        protected string $ipV4,
        protected string $httpHost,
        protected array $remotes,
        protected array $dnsRecords,
    ) {}

    /**
     * @param array{hostname?:string,ipV4?:string,httpHost?:string,remotes?:array<string,string>,dnsRecords?:array<string,list<array<string,mixed>>>} $frozenParameters
     * @param NetworkInterface|null $network
     *
     * @return self
     */
    public static function createFromArray(
        array $frozenParameters = [],
        ?NetworkInterface $network =  null,
    ): self {
        return new self(
            $frozenParameters['hostname'] ?? $network?->hostname() ?? '',
            $frozenParameters['ipV4'] ?? $network?->ipV4() ?? '',
            $frozenParameters['httpHost'] ?? $network?->httpHost() ?? '',
            $frozenParameters['remotes'] ?? $network?->remotes() ?? [],
            $frozenParameters['dnsRecords'] ?? [],
        );
    }

    public function hostname(): string
    {
        return $this->hostname;
    }

    public function ipV4(): string
    {
        return $this->ipV4;
    }

    public function httpHost(): string
    {
        return $this->httpHost;
    }

    public function remotes(): array
    {
        return $this->remotes;
    }

    public function resolve(string $remote): string
    {
        return \array_key_exists($remote, $this->remotes) ? $this->remotes[$remote] : '';
    }

    public function dnsGetRecord(
        string $hostname,
        int $type = \DNS_ANY,
        ?array &$authoritative_name_servers = null,
        ?array &$additional_records = null,
        bool $raw = false
    ): array|false {
        if (!\array_key_exists($hostname, $this->dnsRecords)) {
            return false;
        }

        if ($type === \DNS_ANY || $type === \DNS_ALL) {
            return $this->dnsRecords[$hostname];
        }

        // Only the records of the requested types, as dns_get_record() does
        return \array_values(\array_filter(
            $this->dnsRecords[$hostname],
            static fn(array $record): bool => \is_string($record['type'] ?? null)
                && 0 !== ((self::DNS_TYPES[$record['type']] ?? 0) & $type),
        ));
    }
}
