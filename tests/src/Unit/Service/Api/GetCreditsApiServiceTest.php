<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service\Api;

use App\Service\Api\GetCreditsApiService;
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
#[CoversClass(GetCreditsApiService::class)]
final class GetCreditsApiServiceTest extends TestCase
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
        $credits = $this->getService()->get();

        self::assertCount(2, $credits);
        self::assertSame('bulbasaur', $credits[0]['pokemon_slug']);
        $smallRegularCredit = $credits[0]['small_regular_credit'];
        self::assertNotNull($smallRegularCredit);
        self::assertSame('PokéSprite - https://github.com/msikma/pokesprite', $smallRegularCredit['credit']);
        self::assertNull($credits[1]['small_regular_credit']);

        /** @var string $value */
        $value = $this->cache->getItem('credits_v2')->get();
        self::assertNotEmpty($value);
        self::assertJson($value);
    }

    #[Test]
    public function getInALanguage(): void
    {
        $credits = $this->getService('fr')->get('fr');

        self::assertCount(2, $credits);
        self::assertTrue($this->cache->hasItem('credits_v2_fr'));
        self::assertFalse($this->cache->hasItem('credits_v2'));
    }

    private function getService(?string $lang = null): GetCreditsApiService
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger
            ->expects($this->exactly(2))
            ->method('info')
        ;

        $client = $this->createMock(HttpClientInterface::class);
        $langOptions = null === $lang ? [] : ['query' => ['lang' => $lang]];

        $json = (string) file_get_contents('/app/tests/resources/unit/service/api/credits.json');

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
                'https://api.domain/credits',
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

        return new GetCreditsApiService(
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
