<?php

declare(strict_types=1);

namespace Shared\Tests\Integration;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

abstract class SharedWebTestCase extends WebTestCase
{
    use ContainerTestTrait;
    use IntegrationTestTrait;
}
