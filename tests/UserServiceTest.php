<?php
use PHPUnit\Framework\TestCase;
use App\Services\UserService;

final class UserServiceTest extends TestCase
{
    public function testGetCurrentUserShim(): void
    {
        $svc = new UserService();
        $res = $svc->getCurrentUser();
        $this->assertIsArray($res);
        $this->assertArrayHasKey('name', $res);
    }

    public function testListUsersShim(): void
    {
        $svc = new UserService();
        $res = $svc->listUsers(3);
        $this->assertTrue($res['success']);
        $this->assertCount(3, $res['users']);
    }

    public function testCreateUserSimulated(): void
    {
        $svc = new UserService();
        $res = $svc->createUser(['name' => 'bob', 'password' => 'x'], true);
        $this->assertTrue($res['success']);
        $this->assertArrayHasKey('user_id', $res);
    }
}
