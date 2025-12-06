<?php
use PHPUnit\Framework\TestCase;
use App\Tools\ExampleTools;

final class ExampleTest extends TestCase
{
    public function testServerInfoReturnsArray(): void
    {
        $info = ExampleTools::serverInfo();
        $this->assertIsArray($info);
        $this->assertArrayHasKey('name', $info);
        $this->assertArrayHasKey('php', $info);
    }
}
