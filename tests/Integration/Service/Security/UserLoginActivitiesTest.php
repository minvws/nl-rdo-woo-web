<?php

declare(strict_types=1);

namespace Shared\Tests\Integration\Service\Security;

use Carbon\CarbonImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Shared\Service\Security\LoginActivity\LoginActivity;
use Shared\Service\Security\User;
use Shared\Tests\Factory\UserFactory;
use Shared\Tests\Integration\AdminApplication;
use Shared\Tests\Integration\SharedWebTestCase;

use function array_map;

final class UserLoginActivitiesTest extends SharedWebTestCase
{
    use AdminApplication;

    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->entityManager = self::fromContainer(EntityManagerInterface::class);
    }

    public function testLoginActivitiesAreLoadedOrderedByLoginAt(): void
    {
        $user = UserFactory::createOne();

        $newest = new LoginActivity()->setAccount($user)->setLoginAt(new CarbonImmutable('2026-03-01 10:00:00'));
        $oldest = new LoginActivity()->setAccount($user)->setLoginAt(new CarbonImmutable('2026-01-01 10:00:00'));
        $middle = new LoginActivity()->setAccount($user)->setLoginAt(new CarbonImmutable('2026-02-01 10:00:00'));
        foreach ([$newest, $oldest, $middle] as $activity) {
            $this->entityManager->persist($activity);
        }
        $this->entityManager->flush();
        $userId = $user->getId();
        $this->entityManager->clear();

        $reloaded = $this->entityManager->find(User::class, $userId);
        $this->assertInstanceOf(User::class, $reloaded);

        $this->assertSame(
            [$oldest->getId()->toRfc4122(), $middle->getId()->toRfc4122(), $newest->getId()->toRfc4122()],
            array_map(
                static fn (LoginActivity $activity) => $activity->getId()->toRfc4122(),
                $reloaded->getLoginActivities()->toArray(),
            ),
        );
        $lastLogin = $reloaded->getLoginActivities()->last();
        $this->assertInstanceOf(LoginActivity::class, $lastLogin);
        $this->assertEquals($newest->getLoginAt(), $lastLogin->getLoginAt());
    }
}
