<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service\Api;

use App\Service\Api\ModifyAlbumApiService;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Adapter\TagAwareAdapter;
use Symfony\Contracts\Cache\TagAwareCacheInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * @internal
 */
#[CoversClass(ModifyAlbumApiService::class)]
final class ModifyAlbumApiServiceTest extends TestCase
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
    public function modifyPatch(): void
    {
        $updatedDexSlugs = $this
            ->getService(
                'PATCH',
                'album/123/home/pikachu',
                'yes',
                '{"updatedDexSlugs":["home"]}',
            )
            ->modify(
                'PATCH',
                'home',
                'pikachu',
                'yes',
                '123',
            )
        ;

        $this->assertSame(['home'], $updatedDexSlugs);
        $this->assertEmpty($this->cachePool->getValues());
    }

    #[Test]
    public function modifyPut(): void
    {
        $updatedDexSlugs = $this
            ->getService(
                'PUT',
                'album/123/home/pikachu',
                'yes',
                '{"updatedDexSlugs":["home"]}',
            )
            ->modify(
                'PUT',
                'home',
                'pikachu',
                'yes',
                '123',
            )
        ;

        $this->assertSame(['home'], $updatedDexSlugs);
        $this->assertEmpty($this->cachePool->getValues());
    }

    #[Test]
    public function modifyReturnsUpdatedDexSlugs(): void
    {
        $response = $this->createStub(ResponseInterface::class);
        $response->method('getContent')->willReturn('{"updatedDexSlugs":["national","shiny-living"]}');

        $client = $this->createMock(HttpClientInterface::class);
        $client->expects($this->once())
            ->method('request')
            ->with(
                'PUT',
                'https://api.local/album/8800088/douze/treize',
                $this->callback(function (array $options): bool {
                    return 'yes' === $options['body'];
                }),
            )
            ->willReturn($response)
        ;

        $service = new ModifyAlbumApiService(
            $this->createStub(LoggerInterface::class),
            $client,
            'https://api.local',
            '/path/to/cafile',
            $this->createStub(TagAwareCacheInterface::class),
            'login',
            'password',
        );

        $this->assertSame(
            ['national', 'shiny-living'],
            $service->modify('PUT', 'douze', 'treize', 'yes', '8800088'),
        );
    }

    #[Test]
    public function modifyRejectsAnInvalidHttpMethod(): void
    {
        $service = new ModifyAlbumApiService(
            $this->createStub(LoggerInterface::class),
            $this->createStub(HttpClientInterface::class),
            'https://api.local',
            '/path/to/cafile',
            $this->createStub(TagAwareCacheInterface::class),
            'login',
            'password',
        );

        $this->expectException(\InvalidArgumentException::class);

        $service->modify('GET', 'douze', 'treize', 'yes', '8800088');
    }

    #[Test]
    public function modifyPost(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $logger = $this->createStub(LoggerInterface::class);

        $client = $this->createStub(HttpClientInterface::class);

        $service = new ModifyAlbumApiService(
            $logger,
            $client,
            'https://api.domain',
            './resources/certificates/cacert.pem',
            new TagAwareAdapter(new ArrayAdapter(), new ArrayAdapter()),
            'web',
            'douze',
        );

        $service->modify(
            'POST',
            'home',
            'pikachu',
            'yes',
            '123',
        );
    }

    private function getService(
        string $method,
        string $suffix,
        string $body,
        string $responseContent = '{"updatedDexSlugs":[]}',
    ): ModifyAlbumApiService {
        $logger = $this->createStub(LoggerInterface::class);

        $response = $this->createStub(ResponseInterface::class);
        $response->method('getContent')->willReturn($responseContent);

        $client = $this->createMock(HttpClientInterface::class);
        $client
            ->expects($this->once())
            ->method('request')
            ->with(
                $method,
                "https://api.domain/{$suffix}",
                [
                    'headers' => [
                        'accept' => 'application/json',
                    ],
                    'auth_basic' => [
                        'web',
                        'douze',
                    ],
                    'cafile' => './resources/certificates/cacert.pem',
                    'body' => $body,
                ],
            )
            ->willReturn($response)
        ;

        return new ModifyAlbumApiService(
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
