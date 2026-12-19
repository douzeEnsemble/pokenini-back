<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service\Api;

use App\Service\Api\GetTypesApiService;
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
#[CoversClass(GetTypesApiService::class)]
final class GetTypesApiServiceTest extends TestCase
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

        $this->assertCount(18, $types);

        /** @var string $value */
        $value = $this->cache->getItem('types')->get();
        $this->assertNotEmpty($value);
        $this->assertJson($value);
    }

    #[Test]
    public function getInALanguage(): void
    {
        $result = $this->getService('fr')->get('fr');

        $this->assertNotEmpty($result);
        $this->assertTrue($this->cache->hasItem('types_fr'));
        $this->assertFalse($this->cache->hasItem('types'));
    }

    private function getService(?string $lang = null): GetTypesApiService
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger
            ->expects($this->exactly(2))
            ->method('info')
        ;

        $client = $this->createMock(HttpClientInterface::class);
        $langOptions = null === $lang ? [] : ['query' => ['lang' => $lang]];

        $json = (string) file_get_contents('/app/tests/resources/unit/service/api/types.json');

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
                'https://api.domain/types',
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

        return new GetTypesApiService(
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
