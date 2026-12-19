<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service\Api;

use App\Service\Api\GetElectionDexListApiService;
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
#[CoversClass(GetElectionDexListApiService::class)]
final class GetElectionDexListApiServiceTest extends TestCase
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
        $expectedSlugs = ['homeshiny'];

        $this->assertEquals(
            $expectedSlugs,
            self::extractSlugs($this->getService('election/8800088/list?count=1')->get('8800088')),
        );

        $cacheItem = $this->cache->getItem('election_dex_list_v2_8800088');

        /** @var string $value */
        $value = $cacheItem->get();

        /** @var array<int, array<string, mixed>> */
        $jsonData = json_decode($value, true);

        $this->assertEquals($expectedSlugs, self::extractSlugs($jsonData));

        $this->assertSame(
            [
                'dex' => 'dex',
                'election_dex_list_v2' => 'election_dex_list_v2',
                'trainer#8800088' => 'trainer#8800088',
            ],
            $cacheItem->getMetadata()['tags'],
        );
    }

    #[Test]
    public function getWithPremium(): void
    {
        $expectedSlugs = ['home', 'redgreenblueyellow'];

        $this->assertEquals(
            $expectedSlugs,
            self::extractSlugs(
                $this
                    ->getService('election/8800088/list?count=1&include_premium_dex=1', 'election_dex_list_premium.json')
                    ->getWithPremium('8800088'),
            ),
        );

        $cacheItem = $this->cache->getItem('election_dex_list_v2_8800088_include_premium_dex=1');

        $this->assertSame(
            [
                'dex' => 'dex',
                'election_dex_list_v2' => 'election_dex_list_v2',
                'trainer#8800088' => 'trainer#8800088',
            ],
            $cacheItem->getMetadata()['tags'],
        );
    }

    #[Test]
    public function getWithUnreleasedAndPremium(): void
    {
        $expectedSlugs = ['home', 'homeshiny', 'redgreenblueyellow', 'redgreenblueyellowshiny'];

        $this->assertEquals(
            $expectedSlugs,
            self::extractSlugs(
                $this
                    ->getService(
                        'election/8800088/list?count=1&include_unreleased_dex=1&include_premium_dex=1',
                        'election_dex_list_unreleased_and_premium.json',
                    )
                    ->getWithUnreleasedAndPremium('8800088'),
            ),
        );

        $cacheItem = $this->cache->getItem('election_dex_list_v2_8800088_include_unreleased_dex=1_include_premium_dex=1');

        $this->assertSame(
            [
                'dex' => 'dex',
                'election_dex_list_v2' => 'election_dex_list_v2',
                'trainer#8800088' => 'trainer#8800088',
            ],
            $cacheItem->getMetadata()['tags'],
        );
    }

    #[Test]
    public function getIsScopedPerTrainer(): void
    {
        $expectedSlugs = ['homeshiny'];

        $service = $this->getService('election/123/list?count=1');
        $this->assertEquals($expectedSlugs, self::extractSlugs($service->get('123')));

        $this->assertTrue($this->cache->hasItem('election_dex_list_v2_123'));
        $this->assertFalse($this->cache->hasItem('election_dex_list_v2_456'));
    }

    #[Test]
    public function getInALanguage(): void
    {
        $this->getService('election/8800088/list?count=1&lang=fr')->get('8800088', 'fr');

        $cacheItem = $this->cache->getItem('election_dex_list_v2_8800088_fr');

        $this->assertTrue($cacheItem->isHit());
        $this->assertFalse($this->cache->getItem('election_dex_list_v2_8800088')->isHit());
        $this->assertSame(
            [
                'dex' => 'dex',
                'election_dex_list_v2' => 'election_dex_list_v2',
                'trainer#8800088' => 'trainer#8800088',
            ],
            $cacheItem->getMetadata()['tags'],
        );
    }

    #[Test]
    public function getWithPremiumInALanguage(): void
    {
        $this->getService('election/8800088/list?count=1&include_premium_dex=1&lang=fr')->getWithPremium('8800088', 'fr');

        $this->assertTrue($this->cache->getItem('election_dex_list_v2_8800088_include_premium_dex=1_fr')->isHit());
    }

    #[Test]
    public function getWithUnreleasedAndPremiumInALanguage(): void
    {
        $this
            ->getService('election/8800088/list?count=1&include_unreleased_dex=1&include_premium_dex=1&lang=fr')
            ->getWithUnreleasedAndPremium('8800088', 'fr')
        ;

        $this->assertTrue($this->cache->getItem('election_dex_list_v2_8800088_include_unreleased_dex=1_include_premium_dex=1_fr')->isHit());
    }

    private function getService(
        string $endpoint,
        string $jsonFile = 'election_dex_list.json',
    ): GetElectionDexListApiService {
        $json = (string) file_get_contents(
            "/app/tests/resources/unit/service/api/{$jsonFile}"
        );

        $logger = $this->createMock(LoggerInterface::class);
        $logger
            ->expects($this->exactly(2))
            ->method('info')
        ;

        $client = $this->createMock(HttpClientInterface::class);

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
                "https://api.domain/{$endpoint}",
                [
                    'headers' => [
                        'accept' => 'application/json',
                    ],
                    'auth_basic' => [
                        'web',
                        'douze',
                    ],
                    'cafile' => './resources/certificates/cacert.pem',
                ],
            )
            ->willReturn($response)
        ;

        return new GetElectionDexListApiService(
            $logger,
            $client,
            'https://api.domain',
            './resources/certificates/cacert.pem',
            $this->cache,
            'web',
            'douze',
        );
    }

    /**
     * @param array<int, array<string, mixed>> $items
     *
     * @return string[]
     */
    private static function extractSlugs(array $items): array
    {
        $slugs = [];

        foreach ($items as $item) {
            /** @var string $slug */
            $slug = $item['slug'];
            $slugs[] = $slug;
        }

        return $slugs;
    }
}
