<?php

namespace App\Tests\Domain;

use App\Domain\OdooInstanceDomainResolver;
use App\Entity\OdooInstance;
use PHPUnit\Framework\TestCase;

final class OdooInstanceDomainResolverTest extends TestCase
{
    public function testBuildsFullDomainFromStoredSubdomain(): void
    {
        $instance = (new OdooInstance())->setSubdomain('retail-staging');
        $resolver = new OdooInstanceDomainResolver('ogrodeus.pl');

        self::assertSame('retail-staging.ogrodeus.pl', $resolver->buildDomain($instance));
    }

    public function testNormalizesAccidentalFullDomainInput(): void
    {
        $resolver = new OdooInstanceDomainResolver('ogrodeus.pl');

        self::assertSame('acme', $resolver->normalizeSubdomain('https://acme.ogrodeus.pl/'));
    }
}
