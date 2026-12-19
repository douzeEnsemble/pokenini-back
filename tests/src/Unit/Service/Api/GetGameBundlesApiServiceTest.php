<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service\Api;

use App\Service\Api\GetGameBundlesApiService;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Adapter\TagAwareAdapter;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * @internal
 */
#[CoversClass(GetGameBundlesApiService::class)]
final class GetGameBundlesApiServiceTest extends TestCase
{
    private ArrayAdapter $cachePool;
    private TagAwareAdapter $cache;

    #[\Override]
    protected function setUp(): void
    {
        $this->cachePool = new ArrayAdapter();
        $this->cache = new TagAwareAdapter($this->cachePool, new ArrayAdapter());
    }

    #[Test]
    public function get(): void
    {
        $types = $this->getService()->get();

        $this->assertCount(20, $types);

        /** @var string $value */
        $value = $this->cache->getItem('game_bundles')->get();
        $this->assertNotEmpty($value);
        $this->assertJson($value);
    }

    #[Test]
    public function getInALanguage(): void
    {
        $result = $this->getService('fr')->get('fr');

        $this->assertNotEmpty($result);
        $this->assertTrue($this->cache->hasItem('game_bundles_fr'));
        $this->assertFalse($this->cache->hasItem('game_bundles'));
    }

    private function getService(?string $lang = null): GetGameBundlesApiService
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger
            ->expects($this->exactly(2))
            ->method('info')
        ;

        $client = $this->createMock(HttpClientInterface::class);
        $langOptions = null === $lang ? [] : ['query' => ['lang' => $lang]];

        $json = (string) file_get_contents('/app/tests/resources/unit/service/api/game_bundles.json');

        $response = $this->createMock(ResponseInterface::class);
        $response
            ->expects($this->once())
            ->method('getContent')
            ->willReturn($json)
        ;

        $client
            ->expects($this->once())
            ->method('request')
            ->with(
                'GET',
                'https://api.domain/game_bundles',
                [
                    'headers' => [
                        'accept' => 'application/json',
                    ],
                    'auth_basic' => [
                        'web',
                        'douze',
                    ],
                    'cafile' => './resources/certificates/cacert.pem',
                ] + $langOptions,
            )
            ->willReturn($response)
        ;

        return new GetGameBundlesApiService(
            $logger,
            $client,
            'https://api.domain',
            './resources/certificates/cacert.pem',
            $this->cache,
            'web',
            'douze',
        );
    }
}
