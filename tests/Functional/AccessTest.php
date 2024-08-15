<?php
declare(strict_types=1);

namespace App\Tests\Functional;

use App\Tests\DatabaseTestCase;

class AccessTest extends DatabaseTestCase
{
    public function test_public_page(): void
    {
        $client = self::getReusableClient();
        $client->jsonRequest('GET', '/api/');

        $this->assertResponseIsSuccessful();
    }

    public function test_we_can_access_private_page_from_app(): void
    {
        $user = static::$userSeeder->seedUser([], [
            ['name' => 'web', 'expiresAfter' => 24 * 60],
        ]);

        $token = $user['app_token'];

        $client = self::getReusableClient();

        $client->jsonRequest('GET', '/api/app/dashboard', [], [
            'HTTP_Authorization' => 'Bearer ' . $token,
        ]);

        $response = json_decode($client->getResponse()->getContent());

        $this->assertResponseIsSuccessful();
        $this->assertEquals('Welcome to dashboard. You are logged in.', $response->data->message);
        $this->assertEquals('test@example.com', $response->user->email);
    }

    public function test_we_can_access_private_page_from_web(): void
    {
        $user = static::$userSeeder->seedUser([], [], true);

        $token = $user['jwt_token'];

        $client = self::getReusableClient();

        $client->jsonRequest('GET', '/api/web/dashboard', [], [
            'HTTP_Authorization' => 'Bearer ' . $token,
        ]);

        $response = json_decode($client->getResponse()->getContent());

        $this->assertResponseIsSuccessful();
        $this->assertEquals('Welcome to dashboard. You are logged in.', $response->data->message);
        $this->assertEquals('test@example.com', $response->user->email);
    }

    public function test_soft_deleted_user_cannot_access_from_app(): void
    {
        $user = static::$userSeeder->seedUser([
            'deleted' => true,
        ], [
            ['name' => 'iPhone 15', 'expiresAfter' => null],
        ]);

        $token = $user['app_token'];

        $client = self::getReusableClient();

        $client->jsonRequest('GET', '/api/app/dashboard', [], [
            'HTTP_Authorization' => 'Bearer ' . $token,
        ]);

        $response = json_decode($client->getResponse()->getContent());

        $this->assertResponseStatusCodeSame(401);
        $this->assertEquals('User is soft-deleted', $response->message);
    }

    public function test_soft_deleted_user_cannot_access_from_web(): void
    {
        $user = static::$userSeeder->seedUser([
            'deleted' => true,
        ], [], true);

        $token = $user['jwt_token'];

        $client = self::getReusableClient();

        $client->jsonRequest('GET', '/api/web/dashboard', [], [
            'HTTP_Authorization' => 'Bearer ' . $token,
        ]);

        $response = json_decode($client->getResponse()->getContent());

        $this->assertResponseStatusCodeSame(401);
        $this->assertEquals('Invalid credentials.', $response->message);
    }

    public function test_we_cannot_access_private_page_when_unauthorized(): void
    {
        $client = self::getReusableClient();

        $client->jsonRequest('GET', '/api/app/dashboard', [], [
            'HTTP_Authorization' => 'Bearer wrong_token',
        ]);

        $this->assertResponseStatusCodeSame(401);
    }

    public function test_we_cannot_access_private_page_when_token_expired(): void
    {
        $user = static::$userSeeder->seedUser([], [
            ['name' => 'web', 'isExpired' => true],
        ]);

        $token = $user['app_token'];

        $client = self::getReusableClient();

        $client->jsonRequest('GET', '/api/app/dashboard', [], [
            'HTTP_Authorization' => 'Bearer ' . $token,
        ]);

        $this->assertResponseStatusCodeSame(401);
    }
}
