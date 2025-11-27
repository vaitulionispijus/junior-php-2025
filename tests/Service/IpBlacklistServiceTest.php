<?php

namespace App\Tests\Service;

use App\Entity\IpAddress;
use App\Entity\BlacklistedIp;
use App\Service\IpBlacklistService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

class IpBlacklistServiceTest extends TestCase
{
    private EntityManagerInterface $em;
    private IpBlacklistService $service;

    protected function setUp(): void
    {
        $this->em = $this->createMock(EntityManagerInterface::class);
        $this->service = new IpBlacklistService($this->em);
    }

    public function testAddToBlacklist(): void
    {
        $ip = '8.8.8.8';
        $ipEntity = new IpAddress();
        $ipEntity->setIp($ip);

        $ipRepo = $this->createMock(\App\Repository\IpAddressRepository::class);
        $blacklistRepo = $this->createMock(\App\Repository\BlacklistedIpRepository::class);

        $ipRepo->expects($this->once())
            ->method('find')
            ->with($ip)
            ->willReturn($ipEntity);

        $blacklistRepo->expects($this->once())
            ->method('findOneBy')
            ->with(['ipAddress' => $ipEntity])
            ->willReturn(null);

        $this->em->expects($this->exactly(2))
            ->method('getRepository')
            ->willReturnCallback(function ($class) use ($ipRepo, $blacklistRepo) {
                if ($class === IpAddress::class) {
                    return $ipRepo;
                }
                return $blacklistRepo;
            });

        $this->em->expects($this->once())
            ->method('persist')
            ->with($this->isInstanceOf(BlacklistedIp::class));

        $this->em->expects($this->once())
            ->method('flush');

        $result = $this->service->addToBlacklist($ip);

        $this->assertInstanceOf(BlacklistedIp::class, $result);
    }

    public function testAddToBlacklistIpNotFound(): void
    {
        $ip = '8.8.8.8';
        $ipRepo = $this->createMock(\App\Repository\IpAddressRepository::class);
        $blacklistRepo = $this->createMock(\App\Repository\BlacklistedIpRepository::class);

        $ipRepo->expects($this->once())
            ->method('find')
            ->with($ip)
            ->willReturn(null);

        // Service calls both repositories before checking if IP exists
        $this->em->expects($this->exactly(2))
            ->method('getRepository')
            ->willReturnCallback(function ($class) use ($ipRepo, $blacklistRepo) {
                if ($class === IpAddress::class) {
                    return $ipRepo;
                }
                return $blacklistRepo;
            });

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('IP not found in database, cannot blacklist.');

        $this->service->addToBlacklist($ip);
    }

    public function testAddToBlacklistAlreadyBlacklisted(): void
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
        $this->expectExceptionMessage('IP is already blacklisted.');

        $this->service->addToBlacklist($ip);
    }

    public function testRemoveFromBlacklist(): void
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

        $this->em->expects($this->once())
            ->method('remove')
            ->with($blacklisted);

        $this->em->expects($this->once())
            ->method('flush');

        $this->service->removeFromBlacklist($ip);
    }

    public function testRemoveFromBlacklistIpNotFound(): void
    {
        $ip = '8.8.8.8';
        $ipRepo = $this->createMock(\App\Repository\IpAddressRepository::class);
        $blacklistRepo = $this->createMock(\App\Repository\BlacklistedIpRepository::class);

        $ipRepo->expects($this->once())
            ->method('find')
            ->with($ip)
            ->willReturn(null);

        // Service calls both repositories before checking if IP exists
        $this->em->expects($this->exactly(2))
            ->method('getRepository')
            ->willReturnCallback(function ($class) use ($ipRepo, $blacklistRepo) {
                if ($class === IpAddress::class) {
                    return $ipRepo;
                }
                return $blacklistRepo;
            });

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('IP not found in database.');

        $this->service->removeFromBlacklist($ip);
    }

    public function testRemoveFromBlacklistNotBlacklisted(): void
    {
        $ip = '8.8.8.8';
        $ipEntity = new IpAddress();
        $ipEntity->setIp($ip);

        $ipRepo = $this->createMock(\App\Repository\IpAddressRepository::class);
        $blacklistRepo = $this->createMock(\App\Repository\BlacklistedIpRepository::class);

        $ipRepo->expects($this->once())
            ->method('find')
            ->with($ip)
            ->willReturn($ipEntity);

        $blacklistRepo->expects($this->once())
            ->method('findOneBy')
            ->with(['ipAddress' => $ipEntity])
            ->willReturn(null);

        $this->em->expects($this->exactly(2))
            ->method('getRepository')
            ->willReturnCallback(function ($class) use ($ipRepo, $blacklistRepo) {
                if ($class === IpAddress::class) {
                    return $ipRepo;
                }
                return $blacklistRepo;
            });

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('IP is not blacklisted.');

        $this->service->removeFromBlacklist($ip);
    }
}

