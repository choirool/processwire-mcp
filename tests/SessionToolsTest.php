<?php
use PHPUnit\Framework\TestCase;
use App\Tools\SessionTools;

final class SessionToolsTest extends TestCase
{
    public function testSessionSetGetRemove(): void
    {
        $s = SessionTools::setSessionVariable(['key' => 'foo', 'value' => 'bar']);
        $this->assertTrue($s['success']);

        $g = SessionTools::getSessionVariable(['key' => 'foo']);
        $this->assertTrue($g['success']);
        $this->assertEquals('bar', $g['value']);

        $r = SessionTools::removeSessionVariable(['key' => 'foo']);
        $this->assertTrue($r['success']);
    }

    public function testLoginLogoutSimulate(): void
    {
        $l = SessionTools::loginUser(['username' => 'x', 'password' => 'y', 'simulate' => true]);
        $this->assertTrue($l['success']);
        $this->assertTrue($l['simulated']);

        $out = SessionTools::logoutUser();
        $this->assertTrue($out['success']);
    }

    public function testIsUserLoggedInDefault(): void
    {
        $res = SessionTools::isUserLoggedIn();
        $this->assertTrue($res['success']);
        $this->assertIsBool($res['value']);
    }
}
