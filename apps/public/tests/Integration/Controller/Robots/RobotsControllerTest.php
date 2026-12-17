<?php

declare(strict_types=1);

namespace Public\Tests\Integration\Controller\Robots;

use Public\Tests\Integration\PublicWebTestCase;

class RobotsControllerTest extends PublicWebTestCase
{
    public function testIndex(): void
    {
        $client = self::createClient();
        $client->request('GET', '/robots.txt');

        self::assertResponseIsSuccessful();
    }
}
