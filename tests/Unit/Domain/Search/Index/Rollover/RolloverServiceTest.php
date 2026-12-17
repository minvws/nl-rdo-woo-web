<?php

declare(strict_types=1);

namespace Shared\Tests\Unit\Domain\Search\Index\Rollover;

use Mockery;
use Mockery\MockInterface;
use Shared\Domain\Search\Index\ElasticConfig;
use Shared\Domain\Search\Index\Rollover\InitiateElasticRolloverCommand;
use Shared\Domain\Search\Index\Rollover\RolloverService;
use Shared\Domain\Search\Index\Rollover\SetElasticAliasCommand;
use Shared\Tests\ElasticConfigFactory;
use Shared\Tests\Unit\UnitTestCase;
use stdClass;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;

class RolloverServiceTest extends UnitTestCase
{
    private RolloverService $rolloverService;
    private MessageBusInterface&MockInterface $messageBus;
    private ElasticConfig $elasticConfig;

    protected function setUp(): void
    {
        $this->messageBus = Mockery::mock(MessageBusInterface::class);
        $this->elasticConfig = ElasticConfigFactory::default();

        $this->rolloverService = new RolloverService(
            $this->messageBus,
            $this->elasticConfig,
        );

        parent::setUp();
    }

    public function testMakeLive(): void
    {
        $name = 'new-index';

        $this->messageBus->expects('dispatch')->with(Mockery::on(
            function (SetElasticAliasCommand $message) use ($name) {
                self::assertEquals($name, $message->indexName);
                self::assertEquals($this->elasticConfig->readIndex, $message->aliasName);

                return true;
            },
        ))->andReturns(new Envelope(new stdClass()));

        $this->messageBus->expects('dispatch')->with(Mockery::on(
            function (SetElasticAliasCommand $message) use ($name) {
                self::assertEquals($name, $message->indexName);
                self::assertEquals($this->elasticConfig->writeIndex, $message->aliasName);

                return true;
            },
        ))->andReturns(new Envelope(new stdClass()));

        $this->rolloverService->makeLive($name);
    }

    public function testInitiateRollover(): void
    {
        $this->messageBus->expects('dispatch')->with(Mockery::on(
            static function (InitiateElasticRolloverCommand $message): bool {
                self::assertStringStartsWith('woopie', $message->indexName);

                return true;
            },
        ))->andReturns(new Envelope(new stdClass()));

        $this->rolloverService->initiateRollover();
    }
}
