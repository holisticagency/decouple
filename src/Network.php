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

namespace HolisticAgency\Decouple;

class Network implements NetworkInterface
{
    /**
     * @var array<string,string>
     */
    protected array $remotes = [];

    public function hostname(): string
    {
        return \gethostname() ?: '';
    }

    public function ipV4(): string
    {
        return \gethostbyname($this->hostname());
    }

    public function httpHost(): string
    {
        return \is_string($_SERVER['HTTP_HOST'] ?? null) ? $_SERVER['HTTP_HOST'] : '';
    }

    public function remotes(): array
    {
        return $this->remotes;
    }

    public function resolve(string $remote): string
    {
        if (!\array_key_exists($remote, $this->remotes)) {
            $ip =  \gethostbyname($remote);
            $this->remotes[$remote] = $ip !== $remote ? $ip : '';
        }

        return $this->remotes[$remote];
    }

    public function dnsGetRecord(
        string $hostname,
        int $type = \DNS_ANY,
        ?array &$authoritative_name_servers = null,
        ?array &$additional_records = null,
        bool $raw = false
    ): array|false {
        return \dns_get_record($hostname, $type, $authoritative_name_servers, $additional_records, $raw);
    }
}
