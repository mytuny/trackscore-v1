<?php

namespace App\Tests;

use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class ScoreboardControllerTest extends WebTestCase
{
    public function testScoreboardCreate()
    {
        $client = static::createClient();

        $client->request('GET', '/scoreboard/create');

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

        $crawler = $client->request('GET', '/scoreboard/create');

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

        $form = $crawler->selectButton('Add')->form();

        $fakePlayerName = 'Test Player';
        $form['form[fullName]'] = $fakePlayerName;

        $client->submit($form);

        $this->assertResponseRedirects();
        $crawler = $client->followRedirect();

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('div.alert.alert-success');
        $this->assertSelectorTextContains('td', $fakePlayerName);

        $link = $crawler->selectLink('Next')->link();
        $crawler = $client->click($link);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('input[id=form_name]');
        $this->assertSelectorTextContains('h5', 'Round name');
        $this->assertSelectorTextContains('div.round-add-player-score', $fakePlayerName);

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

    public function testScoreboardShow()
    {
        $client = static::createClient();

        $leaderboardIds = $this->_createScoreboard($client);

        $crawler = $client->request('GET', '/scoreboard/' . $leaderboardIds->public);

        $fakeLeaderboardTitle = 'Test Title';
        $fakeLeaderboardDesc = 'Test Description';

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1.board-title', $fakeLeaderboardTitle);
        $this->assertSelectorTextContains('p.board-description', $fakeLeaderboardDesc);
    }

    public function testScoreboardDeletePlayer()
    {
        $client = static::createClient();

        $leaderboardIds = $this->_createScoreboard($client);

        $crawler = $client->request('GET', '/scoreboard/' . $leaderboardIds->admin . '/players');

        $link = $crawler->filter('.btn-delete-player')->link();
        $client->click($link);

        $fakePlayerName = 'Test Player';

        $this->assertResponseRedirects();
        $client->followRedirect();

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('div.alert.alert-success');
        $this->assertSelectorNotExists('td', $fakePlayerName);
    }

    private function _createScoreboard($client)
    {
        $crawler = $client->request('GET', '/scoreboard/create');

        $form = $crawler->selectButton('Next')->form();

        $form['board[title]'] = 'Test Title';
        $form['board[description]'] = 'Test Description';
        $form['board[score_format]'] = '0';
        $form['board[score_unit]'] = 'pts';
        $form['board[public]'] = true;
        $form['board[commentable]'] = false;

        $client->submit($form);
        $crawler = $client->followRedirect();

        $form = $crawler->selectButton('Add')->form();

        $fakePlayerName = 'Test Player';
        $form['form[fullName]'] = $fakePlayerName;

        $client->submit($form);
        $crawler = $client->followRedirect();

        $link = $crawler->selectLink('Next')->link();
        $crawler = $client->click($link);

        $form = $crawler->selectButton('Add Round')->form();
        $form['form[name]'] = 'Round 1';

        $client->submit($form);
        $crawler = $client->followRedirect();

        $link = $crawler->selectLink('Next')->link();
        $crawler = $client->click($link);

        $ids = [];
        $crawler->selectLink('Visit')->each(function  ($elem) use ($client, &$ids) {
            $link = $elem->link();
            $crawler = $client->click($link);

            $ids[] = (new ArrayCollection(explode('/', $crawler->getUri())))->last();
        });

        return (object) [
            'public' => $ids[0],
            'admin' => $ids[1]
        ];
    }
}
