<?php

declare(strict_types=1);

namespace Xternalsoft\LaravelPatrowl\Data;

/**
 * Number of items related to an asset.
 */
final readonly class AssetCountsData
{
    public function __construct(
        public int $securityChecks = 0,
        public int $vulnerabilities = 0,
        public int $risks = 0,
        public int $cves = 0,
        public int $technologies = 0,
        public int $services = 0,
        public int $certificates = 0,
        public int $dnsRecords = 0,
        public int $subdomains = 0,
        public int $ips = 0,
        public int $domains = 0,
        public int $typosquatting = 0
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromApi(array $data): self
    {
        return new self(
            securityChecks: $data['security_checks'] ?? 0,
            vulnerabilities: $data['vulnerabilities'] ?? 0,
            risks: $data['risks'] ?? 0,
            cves: $data['cves'] ?? 0,
            technologies: $data['technologies'] ?? 0,
            services: $data['services'] ?? 0,
            certificates: $data['certificates'] ?? 0,
            dnsRecords: $data['dns_records'] ?? 0,
            subdomains: $data['subdomains'] ?? 0,
            ips: $data['ips'] ?? 0,
            domains: $data['domains'] ?? 0,
            typosquatting: $data['typosquatting'] ?? 0
        );
    }

    /**
     * @return array<string, int>
     */
    public function toArray(): array
    {
        return [
            'security_checks' => $this->securityChecks,
            'vulnerabilities' => $this->vulnerabilities,
            'risks' => $this->risks,
            'cves' => $this->cves,
            'technologies' => $this->technologies,
            'services' => $this->services,
            'certificates' => $this->certificates,
            'dns_records' => $this->dnsRecords,
            'subdomains' => $this->subdomains,
            'ips' => $this->ips,
            'domains' => $this->domains,
            'typosquatting' => $this->typosquatting,
        ];
    }
}
