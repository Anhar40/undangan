<?php

namespace Tests\Unit;

use App\Database\Connectors\NeonPostgresConnector;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class NeonPostgresConnectorTest extends TestCase
{
    public function test_it_keeps_the_pooler_suffix_in_the_neon_endpoint_option(): void
    {
        $connector = new NeonPostgresConnector;
        $host = 'ep-frosty-feather-aowl6j6l-pooler.c-2.ap-southeast-1.aws.neon.tech';

        $dsn = $this->addServerOptions(
            $connector,
            "pgsql:host={$host};dbname='neondb';port=5432;sslmode=require",
            ['host' => $host],
        );

        // Neon compares this option against the TLS SNI; a mismatched value
        // (the bare endpoint id) is rejected with "Inconsistent project name".
        $this->assertStringContainsString(
            "options='endpoint=ep-frosty-feather-aowl6j6l-pooler'",
            $dsn,
        );
    }

    public function test_it_uses_the_first_host_label_for_a_direct_neon_host(): void
    {
        $connector = new NeonPostgresConnector;
        $host = 'ep-frosty-feather-aowl6j6l.c-2.ap-southeast-1.aws.neon.tech';

        $dsn = $this->addServerOptions(
            $connector,
            "pgsql:host={$host};dbname='neondb';port=5432;sslmode=require",
            ['host' => $host],
        );

        $this->assertStringContainsString(
            "options='endpoint=ep-frosty-feather-aowl6j6l'",
            $dsn,
        );
    }

    public function test_it_does_not_override_an_explicit_endpoint(): void
    {
        $connector = new NeonPostgresConnector;

        $dsn = $this->addServerOptions(
            $connector,
            "pgsql:host=localhost;dbname='neondb'",
            ['host' => 'localhost', 'endpoint' => 'ep-explicit-123'],
        );

        $this->assertStringContainsString("options='endpoint=ep-explicit-123'", $dsn);
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function addServerOptions(NeonPostgresConnector $connector, string $dsn, array $config): string
    {
        $method = new ReflectionMethod($connector, 'addServerOptions');

        return (string) $method->invoke($connector, $dsn, $config);
    }
}
