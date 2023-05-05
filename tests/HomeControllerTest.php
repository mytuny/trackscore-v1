<?php

namespace App\Tests;

use App\Entity\Page;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class HomeControllerTest extends WebTestCase
{
    public function testHomePage(): void
    {
        $client = static::createClient();

        $client->request('GET', '/');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextSame('h1', 'It\'s time to track your competition progress');
        $this->assertSelectorExists('a', 'Create Leaderboard');
        $this->assertSelectorExists('a', 'See Examples');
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

    public function testPage(): void
    {
        $kernel = self::bootKernel();
        $em = $kernel->getContainer()->get('doctrine')->getManager();

        // Create Fake Page 
        $permalink = 'test-page';
        $title = 'Test Page';

        $page = new Page();
        $page->setTitle($title);
        $page->setPermalink($permalink);
        $page->setPublished(true);

        $em->persist($page);
        $em->flush();

        self::ensureKernelShutdown();

        $client = static::createClient();

        $client->request('GET', '/page/' . $permalink);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextSame('title', $title);
    }

    /**
     * @group page
     */
    public function testPageNotFound(): void
    {
        $client = static::createClient();
        
        $client->request('GET', '/page/page-not-exist');
        $responseCode = $client->getResponse()->getStatusCode();

        $this->assertSame(404, $responseCode);
    }

    public function testContactUs(): void
    {
        $client = static::createClient();
        
        $crawler = $client->request('GET', '/contact');

        $this->assertResponseIsSuccessful();

        $form = $crawler->selectButton('Send Message')->form();

        $form['form[name]'] = 'Sofien NAAS';
        $form['form[email]'] = 'sofien.naas@gmail.com';
        $form['form[subject]'] = 'Test Message';
        $form['form[message]'] = 'This is a test message!';

        $client->submit($form);

        $this->assertResponseRedirects();
        $client->followRedirect();
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('div.alert.alert-success');
    }
}
