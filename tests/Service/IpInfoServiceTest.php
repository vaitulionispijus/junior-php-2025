<?php

namespace App\Tests\Service;

use App\Entity\IpAddress;
use App\Entity\BlacklistedIp;
use App\Service\IpInfoService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

class IpInfoServiceTest extends TestCase
{
    private EntityManagerInterface $em;
    private HttpClientInterface $client;
    private IpInfoService $service;
    private string $accessKey = 'test_key';

    protected function setUp(): void
    {
        $this->em = $this->createMock(EntityManagerInterface::class);
        $this->client = $this->createMock(HttpClientInterface::class);
        $this->service = new IpInfoService($this->em, $this->client, $this->accessKey);
    }

    public function testGetIpInfoWithNewIp(): void
    {
        $ip = '8.8.8.8';
        $mockData = [
            'ip' => $ip,
            'country_name' => 'United States',
            'city' => 'Mountain View'
        ];

        // Mock repository
        $ipRepo = $this->createMock(\App\Repository\IpAddressRepository::class);
        $blacklistRepo = $this->createMock(\App\Repository\BlacklistedIpRepository::class);

        $ipRepo->expects($this->once())
            ->method('find')
            ->with($ip)
            ->willReturn(null);

        // When IP is not found, findOneBy is not called (checked only if $ipEntity exists)
        $blacklistRepo->expects($this->never())
            ->method('findOneBy');

        $this->em->expects($this->exactly(2))
            ->method('getRepository')
            ->willReturnCallback(function ($class) use ($ipRepo, $blacklistRepo) {
                if ($class === IpAddress::class) {
                    return $ipRepo;
                }
                return $blacklistRepo;
            });

        // Mock HTTP client
        $response = $this->createMock(ResponseInterface::class);
        $response->expects($this->once())
            ->method('toArray')
            ->willReturn($mockData);

        $this->client->expects($this->once())
            ->method('request')
            ->with('GET', "http://api.ipstack.com/{$ip}?access_key={$this->accessKey}")
            ->willReturn($response);

        // Mock entity manager persist and flush
        $this->em->expects($this->once())
            ->method('persist')
            ->with($this->isInstanceOf(IpAddress::class));

        $this->em->expects($this->once())
            ->method('flush');

        $result = $this->service->getIpInfo($ip);

        $this->assertEquals($mockData, $result);
    }

    public function testGetIpInfoWithCachedData(): void
    {
        $ip = '8.8.8.8';
        $cachedData = [
            'ip' => $ip,
            'country_name' => 'United States',
            'city' => 'Mountain View'
        ];

        $ipEntity = new IpAddress();
        $ipEntity->setIp($ip);
        $ipEntity->setData($cachedData);
        $ipEntity->setUpdatedAt(new \DateTime()); // Recent update

        $ipRepo = $this->createMock(\App\Repository\IpAddressRepository::class);
        $blacklistRepo = $this->createMock(\App\Repository\BlacklistedIpRepository::class);

        $ipRepo->expects($this->once())
            ->method('find')
            ->with($ip)
            ->willReturn($ipEntity);

        $blacklistRepo->expects($this->once())
            ->method('findOneBy')
            ->willReturn(null);

        $this->em->expects($this->exactly(2))
            ->method('getRepository')
            ->willReturnCallback(function ($class) use ($ipRepo, $blacklistRepo) {
                if ($class === IpAddress::class) {
                    return $ipRepo;
                }
                return $blacklistRepo;
            });

        // Should not call HTTP client for cached data
        $this->client->expects($this->never())
            ->method('request');

        $result = $this->service->getIpInfo($ip);

        $this->assertEquals($cachedData, $result);
    }

    public function testGetIpInfoWithBlacklistedIp(): void
    {
        $ip = '8.8.8.8';
        $ipEntity = new IpAddress();
        $ipEntity->setIp($ip);

        $blacklisted = new BlacklistedIp();
        $blacklisted->setIpAddress($ipEntity);

        $ipRepo = $this->createMock(\App\Repository\IpAddressRepository::class);
        $blacklistRepo = $this->createMock(\App\Repository\BlacklistedIpRepository::class);

        $ipRepo->expects($this->once())
            ->method('find')
            ->with($ip)
            ->willReturn($ipEntity);

        $blacklistRepo->expects($this->once())
            ->method('findOneBy')
            ->with(['ipAddress' => $ipEntity])
            ->willReturn($blacklisted);

        $this->em->expects($this->exactly(2))
            ->method('getRepository')
            ->willReturnCallback(function ($class) use ($ipRepo, $blacklistRepo) {
                if ($class === IpAddress::class) {
                    return $ipRepo;
                }
                return $blacklistRepo;
            });

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('This IP is blacklisted!');

        $this->service->getIpInfo($ip);
    }

    public function testGetBulkIpInfo(): void
    {
        $ips = ['8.8.8.8', '1.1.1.1'];
        $mockData = [
            [
                'ip' => '8.8.8.8',
                'country_name' => 'United States'
            ],
            [
                'ip' => '1.1.1.1',
                'country_name' => 'Australia'
            ]
        ];

        $ipRepo = $this->createMock(\App\Repository\IpAddressRepository::class);
        $blacklistRepo = $this->createMock(\App\Repository\BlacklistedIpRepository::class);

        $ipRepo->expects($this->exactly(2))
            ->method('find')
            ->willReturn(null);

        // When IPs are not found, findOneBy is not called (checked only if $entity exists)
        $blacklistRepo->expects($this->never())
            ->method('findOneBy');

        // Repository is called once per type, not per IP
        $this->em->expects($this->exactly(2))
            ->method('getRepository')
            ->willReturnCallback(function ($class) use ($ipRepo, $blacklistRepo) {
                if ($class === IpAddress::class) {
                    return $ipRepo;
                }
                return $blacklistRepo;
            });

        $response = $this->createMock(ResponseInterface::class);
        $response->expects($this->once())
            ->method('toArray')
            ->willReturn($mockData);

        $this->client->expects($this->once())
            ->method('request')
            ->with('GET', $this->stringContains('8.8.8.8,1.1.1.1'))
            ->willReturn($response);

        $this->em->expects($this->exactly(2))
            ->method('persist');

        $this->em->expects($this->once())
            ->method('flush');

        $result = $this->service->getBulkIpInfo($ips);

        $this->assertCount(2, $result);
        $this->assertArrayHasKey('8.8.8.8', $result);
        $this->assertArrayHasKey('1.1.1.1', $result);
    }

    public function testGetBulkIpInfoWithBlacklistedIp(): void
    {
        $ips = ['8.8.8.8', '1.1.1.1'];
        $ipEntity = new IpAddress();
        $ipEntity->setIp('8.8.8.8');

        $blacklisted = new BlacklistedIp();
        $blacklisted->setIpAddress($ipEntity);

        $ipRepo = $this->createMock(\App\Repository\IpAddressRepository::class);
        $blacklistRepo = $this->createMock(\App\Repository\BlacklistedIpRepository::class);

        $ipRepo->expects($this->exactly(2))
            ->method('find')
            ->willReturnCallback(function ($ip) use ($ipEntity) {
                return $ip === '8.8.8.8' ? $ipEntity : null;
            });

        // findOneBy is called only once (for 8.8.8.8 which exists), not for 1.1.1.1 (which doesn't exist)
        $blacklistRepo->expects($this->once())
            ->method('findOneBy')
            ->with(['ipAddress' => $ipEntity])
            ->willReturn($blacklisted);

        // Repository is called once per type, not per IP
        $this->em->expects($this->exactly(2))
            ->method('getRepository')
            ->willReturnCallback(function ($class) use ($ipRepo, $blacklistRepo) {
                if ($class === IpAddress::class) {
                    return $ipRepo;
                }
                return $blacklistRepo;
            });

        $result = $this->service->getBulkIpInfo($ips);

        $this->assertArrayHasKey('8.8.8.8', $result);
        $this->assertEquals('This IP is blacklisted', $result['8.8.8.8']['error']);
    }

    public function testDeleteIp(): void
    {
        $ip = '8.8.8.8';
        $ipEntity = new IpAddress();
        $ipEntity->setIp($ip);

        $ipRepo = $this->createMock(\App\Repository\IpAddressRepository::class);
        $ipRepo->expects($this->once())
            ->method('find')
            ->with($ip)
            ->willReturn($ipEntity);

        $this->em->expects($this->once())
            ->method('getRepository')
            ->with(IpAddress::class)
            ->willReturn($ipRepo);

        $this->em->expects($this->once())
            ->method('remove')
            ->with($ipEntity);

        $this->em->expects($this->once())
            ->method('flush');

        $this->service->deleteIp($ip);
    }

    public function testDeleteIpNotFound(): void
    {
        $ip = '8.8.8.8';
        $ipRepo = $this->createMock(\App\Repository\IpAddressRepository::class);
        $ipRepo->expects($this->once())
            ->method('find')
            ->with($ip)
            ->willReturn(null);

        $this->em->expects($this->once())
            ->method('getRepository')
            ->with(IpAddress::class)
            ->willReturn($ipRepo);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('IP address not found and cannot be deleted.');

        $this->service->deleteIp($ip);
    }

    public function testFetchFromIpstackException(): void
    {
        $ip = '8.8.8.8';
        $ipRepo = $this->createMock(\App\Repository\IpAddressRepository::class);
        $blacklistRepo = $this->createMock(\App\Repository\BlacklistedIpRepository::class);

        $ipRepo->expects($this->once())
            ->method('find')
            ->willReturn(null);

        // When IP is not found, findOneBy is not called (checked only if $ipEntity exists)
        $blacklistRepo->expects($this->never())
            ->method('findOneBy');

        $this->em->expects($this->exactly(2))
            ->method('getRepository')
            ->willReturnCallback(function ($class) use ($ipRepo, $blacklistRepo) {
                if ($class === IpAddress::class) {
                    return $ipRepo;
                }
                return $blacklistRepo;
            });

        $this->client->expects($this->once())
            ->method('request')
            ->willThrowException(new \Exception('Network error'));

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to fetch IP data from ipstack: Network error');

        $this->service->getIpInfo($ip);
    }
}

