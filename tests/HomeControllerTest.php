<?php

namespace App\Tests;

use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class HomeControllerTest extends WebTestCase
{
    public function testHomePage(): void
    {
        $client = static::createClient();

        $client->request('GET', '/');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextSame('h1', 'Simple Online Scoreboard and Leaderboard Maker');
        $this->assertSelectorExists('a', 'Create New Leaderboard');
    }

    public function testPrivacyPage(): void
    {
        $client = static::createClient();

        $client->request('GET', '/privacy');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextSame('h1', 'Our Privacy Policy');
    }

    public function testMyboardsPage(): void
    {
        $client = static::createClient();

        $client->request('GET', '/myboards');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextSame('h1', 'My Boards');
    }
}
