<?php

namespace App\Tests;

use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class LeaderboardControllerTest extends WebTestCase
{
    public function testLeaderboardCreate()
    {
        $client = static::createClient();

        $client->request('GET', '/leaderboard/create');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('input[id=board_title]');
        $this->assertSelectorExists('textarea[id=board_description]');
        $this->assertSelectorExists('select[id=board_score_format]');
        $this->assertSelectorExists('input[id=board_score_unit]');
        $this->assertSelectorExists('input[id=board_public]');
        $this->assertSelectorExists('input[id=board_commentable]');
    }

    public function testLeaderboardCreateSubmit()
    {
        $client = static::createClient();

        $crawler = $client->request('GET', '/leaderboard/create');

        $form = $crawler->selectButton('Next')->form();

        $form['board[title]'] = 'Test Title';
        $form['board[description]'] = 'Test Description';
        $form['board[score_format]'] = '0';
        $form['board[score_unit]'] = 'pts';
        $form['board[public]'] = true;
        $form['board[commentable]'] = false;

        $crawler = $client->submit($form);

        $this->assertResponseRedirects();

        $crawler = $client->followRedirect();

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('div.alert.alert-success');

        return $crawler->getUri();
    }

    /**
     * @depends testLeaderboardCreateSubmit
     */
    public function testLeaderboardPlayerAdd($path)
    {
        $client = static::createClient();
        $crawler = $client->request('GET', $path);

        $form = $crawler->selectButton('Add')->form();

        $fakePlayerName = 'Test Player';
        $form['form[fullName]'] = $fakePlayerName;

        $client->submit($form);
        $crawler = $client->followRedirect();

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('div.alert.alert-success');
        $this->assertSelectorTextContains('a.players-list__fullname', $fakePlayerName);

        return $crawler->getUri();
    }

    /**
     * @depends testLeaderboardPlayerAdd
     */
    public function testLeaderboardPlayerUpdateScore($path)
    {
        $client = static::createClient();
        
        $path = explode('/players', $path)[0];

        $crawler = $client->request('GET', $path . '/scores');

        $form = $crawler->selectButton('Save')->form();

        $formUri = explode('board/', $form->getUri())[1];

        $data = array();
        $data['value'] = '10';

        $crawler = $client->request('POST', '/api/board/' . $formUri, $data);

        $this->assertResponseIsSuccessful();
    }

    /**
     * @depends testLeaderboardPlayerAdd
     */
    public function testLeaderboardPlayerDelete($path)
    {
        $client = static::createClient();
        $crawler = $client->request('GET', $path);

        $link = $crawler->filter('.btn-delete-player')->link();
        $client->click($link);

        $fakePlayerName = 'Test Player';

        $this->assertResponseRedirects();
        $client->followRedirect();
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('div.alert.alert-success');
        $this->assertSelectorNotExists('td', $fakePlayerName);
    }

    /**
     * @depends testLeaderboardCreateSubmit
     */
    public function testLeaderboardPlayerEdit($path)
    {
        $client = static::createClient();

        $crawler = $client->request('GET', $path);

        $form = $crawler->selectButton('Add')->form();

        $fakePlayerName = 'Test Player';
        $form['form[fullName]'] = $fakePlayerName;

        $client->submit($form);

        $this->assertResponseRedirects();
        $crawler = $client->followRedirect();
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('div.players-list td a', $fakePlayerName);

        $link = $crawler->selectLink($fakePlayerName)->link();
        $crawler = $client->click($link);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('.card-header h1', 'Edit Player');
        $this->assertInputValueSame('form[fullName]', $fakePlayerName);

        $form = $crawler->selectButton('Save Changes')->form();
        $client->submit($form);

        $this->assertResponseRedirects();
        $crawler = $client->followRedirect();
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('div.alert.alert-success');
    }

    /**
     * @depends testLeaderboardCreateSubmit
     */
    public function testLeaderboardUpgrade($path)
    {
        $client = static::createClient();

        $crawler = $client->request('GET', $path);

        $link = $crawler->selectLink('Upgrade')->link();
        $crawler = $client->click($link);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h2', 'Upgrade your board');
    }

    /**
     * @depends testLeaderboardCreateSubmit
     */
    public function testLeaderboardShow($path)
    {
        $client = static::createClient();

        $crawler = $client->request('GET', $path);

        $link = $crawler->selectLink('Share')->link();
        $crawler = $client->click($link);

        $link = $crawler->selectLink('View')->link();
        $crawler = $client->click($link);

        $fakeLeaderboardTitle = 'Test Title';
        $fakeLeaderboardDesc = 'Test Description';
        $fakePlayerName = 'Test Player';

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1.board-title', $fakeLeaderboardTitle);
        $this->assertSelectorTextContains('p.board-description', $fakeLeaderboardDesc);
        $this->assertSelectorTextContains('div.board-row_name', $fakePlayerName);
    }

}
