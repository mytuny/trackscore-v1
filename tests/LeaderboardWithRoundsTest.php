<?php

namespace App\Tests;

use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class LeaderboardWithRoundsTest extends WebTestCase
{
    public function testScoreboardCreate()
    {
        $client = static::createClient();

        $client->request('GET', '/board/create');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('input[id=board_title]');
        $this->assertSelectorExists('textarea[id=board_description]');
        $this->assertSelectorExists('select[id=board_score_format]');
        $this->assertSelectorExists('input[id=board_score_unit]');
        $this->assertSelectorExists('input[id=board_public]');
        $this->assertSelectorExists('input[id=board_commentable]');
    }

    public function testScoreboardCreateSubmit()
    {
        $client = static::createClient();

        $crawler = $client->request('GET', '/board/create');

        $form = $crawler->selectButton('Next')->form();

        $form['board[type]'] = 'scoreboard';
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
     * @depends testScoreboardCreateSubmit
     */
    public function testScoreboardPlayerAdd($path)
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
     * @depends testScoreboardCreateSubmit
     */
    public function testScoreboardPlayerDelete($path)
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
     * @depends testScoreboardCreateSubmit
     */
    public function testScoreboardRounds($path)
    {
        $client = static::createClient();

        $crawler = $client->request('GET', $path);

        $link = $crawler->filter('.link-rounds')->link();
        $client->click($link);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('a#btn-add-new-round', 'Add New Round');

        return $crawler->getUri();
    }

    /**
     * @depends testScoreboardCreateSubmit
     */
    public function testScoreboardRoundsAdd($path)
    {
        $client = static::createClient();

        $crawler = $client->request('GET', $path);

        $link = $crawler->filter('.link-rounds')->link();
        $crawler = $client->click($link);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('#btn-add-new-round');

        $link = $crawler->filter('#btn-add-new-round')->link();
        $crawler = $client->click($link);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('input[id=form_name]');
        $this->assertSelectorTextContains('h5', 'Round name');

        $form = $crawler->selectButton('Add Round')->form();

        $roundName = 'Round 1';
        $form['form[name]'] = $roundName;

        $client->submit($form);

        $this->assertResponseRedirects();
        $client->followRedirect();

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('div.alert.alert-success');
        $this->assertSelectorTextContains('li.list-group-item', $roundName);
    }

    /**
     * @depends testScoreboardCreateSubmit
     */
    public function testScoreboardUpgrade($path)
    {
        $client = static::createClient();

        $crawler = $client->request('GET', $path);

        $link = $crawler->filter('.link-upgrade')->link();
        $crawler = $client->click($link);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h2', 'Upgrade your board');
    }

    /**
     * @depends testScoreboardCreateSubmit
     */
    public function testScoreboardShow($path)
    {
        $client = static::createClient();

        $crawler = $client->request('GET', $path);

        $link = $crawler->filter('.link-share')->link();
        $crawler = $client->click($link);

        $link = $crawler->selectLink('View')->link();
        $crawler = $client->click($link);

        $fakeScoreboardTitle = 'Test Title';
        $fakeScoreboardDesc = 'Test Description';

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1.board-title', $fakeScoreboardTitle);
        $this->assertSelectorTextContains('div.board-description', $fakeScoreboardDesc);
    }

}
