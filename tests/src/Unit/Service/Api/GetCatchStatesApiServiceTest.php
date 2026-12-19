<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service\Api;

use App\Service\Api\GetCatchStatesApiService;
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
#[CoversClass(GetCatchStatesApiService::class)]
final class GetCatchStatesApiServiceTest extends TestCase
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
        $expectedResult = [
            [
                'name' => 'No',
                'french_name' => 'Non',
                'slug' => 'no',
                'color' => '#e57373',
            ],
            [
                'name' => 'To evolve',
                'french_name' => 'af. évoluer',
                'slug' => 'toevolve',
                'color' => '#9575cd',
            ],
            [
                'name' => 'To breed',
                'french_name' => 'af. reproduire',
                'slug' => 'tobreed',
                'color' => '#4fc3f7',
            ],
            [
                'name' => 'To transfer',
                'french_name' => 'à transférer',
                'slug' => 'totransfer',
                'color' => '#ffd54f',
            ],
            [
                'name' => 'To trade',
                'french_name' => 'À échanger',
                'slug' => 'totrade',
                'color' => '#ff9100',
            ],
            [
                'name' => 'Yes',
                'french_name' => 'Oui',
                'slug' => 'yes',
                'color' => '#66bb6a',
            ],
        ];

        $this->assertEquals(
            $expectedResult,
            $this->getService()->get(),
        );

        /** @var string $value */
        $value = $this->cache->getItem('catch_states')->get();

        $this->assertJsonStringEqualsJsonString(
            (string) json_encode($expectedResult),
            $value,
        );
    }

    #[Test]
    public function getInALanguage(): void
    {
        $result = $this->getService('fr')->get('fr');

        $this->assertNotEmpty($result);
        $this->assertTrue($this->cache->hasItem('catch_states_fr'));
        $this->assertFalse($this->cache->hasItem('catch_states'));
    }

    private function getService(?string $lang = null): GetCatchStatesApiService
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger
            ->expects($this->exactly(2))
            ->method('info')
        ;

        $client = $this->createMock(HttpClientInterface::class);
        $langOptions = null === $lang ? [] : ['query' => ['lang' => $lang]];

        $json = (string) file_get_contents('/app/tests/resources/unit/service/api/catch_states.json');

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
                'https://api.domain/catch_states',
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

        return new GetCatchStatesApiService(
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
