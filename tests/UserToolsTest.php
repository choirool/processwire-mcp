<?php
use PHPUnit\Framework\TestCase;
use App\Tools\UserTools;

final class UserToolsTest extends TestCase
{
    public function testGetCurrentUser(): void
    {
        $res = UserTools::getCurrentUser();
        $this->assertTrue($res['success']);
        $this->assertArrayHasKey('user', $res);
    }

    public function testListUsers(): void
    {
        $res = UserTools::listUsers(['limit' => 3]);
        $this->assertTrue($res['success']);
        $this->assertCount(3, $res['users']);
    }

    public function testCreateUserRequiresPermission(): void
    {
        $res = UserTools::createUser(['name' => 'a', 'password' => 'x']);
        $this->assertFalse($res['success']);
        $this->assertEquals('permission_denied', $res['error']);

        $res2 = UserTools::createUser(['name' => 'a', 'password' => 'x', 'auth_token' => 'change-me-in-prod']);
        $this->assertTrue($res2['success']);
    }
}
