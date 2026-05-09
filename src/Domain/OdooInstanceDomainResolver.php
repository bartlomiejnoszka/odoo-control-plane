<?php

namespace App\Domain;

use App\Entity\OdooInstance;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class OdooInstanceDomainResolver
{
    public function __construct(
        #[Autowire('%env(ODOO_INSTANCE_BASE_DOMAIN)%')]
        private string $baseDomain,
    ) {
    }

    public function getBaseDomain(): string
    {
        return $this->normalizeBaseDomain($this->baseDomain);
    }

    public function normalizeSubdomain(string $subdomain): string
    {
        $subdomain = strtolower(trim($subdomain));
        $subdomain = preg_replace('#^https?://#', '', $subdomain) ?? $subdomain;
        $subdomain = trim($subdomain, " \t\n\r\0\x0B./");

        $baseDomain = $this->getBaseDomain();
        if (str_ends_with($subdomain, '.'.$baseDomain)) {
            $subdomain = substr($subdomain, 0, -strlen('.'.$baseDomain));
        }

        return explode('.', $subdomain, 2)[0];
    }

    public function buildDomain(OdooInstance $instance): string
    {
        return sprintf('%s.%s', $instance->getSubdomain(), $this->getBaseDomain());
    }

    private function normalizeBaseDomain(string $domain): string
    {
        $domain = strtolower(trim($domain));
        $domain = preg_replace('#^https?://#', '', $domain) ?? $domain;

        return trim($domain, " \t\n\r\0\x0B./");
    }
}
