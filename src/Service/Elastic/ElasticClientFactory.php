<?php

declare(strict_types=1);

namespace Shared\Service\Elastic;

use Elastic\Elasticsearch\ClientBuilder;
use Elastic\Elasticsearch\ClientInterface;
use Elastic\Transport\NodePool\Selector\RoundRobin;
use Elastic\Transport\NodePool\SimpleNodePool;
use GuzzleHttp\Client;
use SensitiveParameter;

use function explode;

/**
 * Creates a configured Elasticsearch client.
 */
class ElasticClientFactory
{
    public static function create(
        string $host,
        ?string $username = null,
        #[SensitiveParameter] ?string $password = null,
        ?string $mtlsCertPath = null,
        ?string $mtlsKeyPath = null,
        ?string $mtlsCAPath = null,
    ): ClientInterface {
        $builder = new ClientBuilder();
        $builder->setHttpClient(new Client([
            'timeout' => 15,
            'connect_timeout' => 5,
        ]));
        $builder->setHosts(explode(',', $host));
        $builder->setNodePool(new SimpleNodePool(new RoundRobin(), new AlwaysResurrect()));

        if ($username !== null && $username !== '') {
            $builder->setBasicAuthentication($username, $password ?? '');
        }

        if ($mtlsCertPath !== null && $mtlsCertPath !== '' && $mtlsKeyPath !== null && $mtlsKeyPath !== '') {
            $builder->setSSLCert($mtlsCertPath);
            $builder->setSSLKey($mtlsKeyPath);
        }

        if ($mtlsCAPath !== null && $mtlsCAPath !== '') {
            $builder->setCABundle($mtlsCAPath);
        }

        return $builder->build();
    }
}
