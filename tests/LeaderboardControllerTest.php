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
        $this->assertSelectorExists('#share-visit1');
        $this->assertSelectorExists('#share-visit1');

        $crawler->selectLink('Visit')->each(function  ($elem, $idx) use ($client) {
            $link = $elem->link();
            $crawler = $client->click($link);

            $this->assertResponseIsSuccessful();
        });
    }

    public function testLeaderboardShow()
    {
        $client = static::createClient();

        $leaderboardIds = $this->_createLeaderboard($client);

        $crawler = $client->request('GET', '/leaderboard/' . $leaderboardIds->public);

        $fakeLeaderboardTitle = 'Test Title';
        $fakeLeaderboardDesc = 'Test Description';
        $fakePlayerName = 'Test Player';

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1.board-title', $fakeLeaderboardTitle);
        $this->assertSelectorTextContains('p.board-description', $fakeLeaderboardDesc);
        $this->assertSelectorTextContains('div.board-row_name', $fakePlayerName);
    }

    public function testLeaderboardDeletePlayer()
    {
        $client = static::createClient();

        $leaderboardIds = $this->_createLeaderboard($client);

        $crawler = $client->request('GET', '/leaderboard/' . $leaderboardIds->admin . '/players');

        $link = $crawler->filter('.btn-delete-player')->link();
        $client->click($link);

        $fakePlayerName = 'Test Player';

        $this->assertResponseRedirects();
        $client->followRedirect();
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('div.alert.alert-success');
        $this->assertSelectorNotExists('td', $fakePlayerName);
    }

    public function testLeaderboardUpdatePlayerScore()
    {
        $client = static::createClient();

        $leaderboardIds = $this->_createLeaderboard($client);

        $crawler = $client->request('GET', '/leaderboard/' . $leaderboardIds->admin);

        $form = $crawler->selectButton('Save')->form();

        $formUri = explode('board/', $form->getUri())[1];

        $data = array();
        $data['value'] = '10';

        $crawler = $client->request('POST', '/api/board/' . $formUri, $data);

        $this->assertResponseIsSuccessful();
    }

    public function testLeaderboardManagePlayers()
    {
        $client = static::createClient();

        $leaderboardIds = $this->_createLeaderboard($client);

        $crawler = $client->request('GET', '/leaderboard/' . $leaderboardIds->admin . '/players');

        $form = $crawler->selectButton('Add')->form();

        $fakePlayerName = 'Test Player';
        $form['form[fullName]'] = $fakePlayerName;

        $crawler = $client->submit($form);

        $this->assertResponseRedirects();
        $client->followRedirect();
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('div.players-list td a', $fakePlayerName);
    }

    public function testLeaderboardEditPlayer()
    {
        $client = static::createClient();

        $leaderboardIds = $this->_createLeaderboard($client);

        $crawler = $client->request('GET', '/leaderboard/' . $leaderboardIds->admin . '/players');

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

    private function _createLeaderboard($client)
    {
        $crawler = $client->request('GET', '/leaderboard/create');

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
