<?php

namespace App\Entity;

use App\Repository\BlacklistedIpRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: BlacklistedIpRepository::class)]
class BlacklistedIp
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // Link directly to the IpAddress entity
    #[ORM\OneToOne(targetEntity: IpAddress::class)]
    #[ORM\JoinColumn(name: "ip", referencedColumnName: "ip", nullable: false, onDelete: "CASCADE", unique: true)]
    private IpAddress $ipAddress;
    // private ?IpAddress $ipAddress = null;

    #[ORM\Column]
    private \DateTime $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTime();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    // public function getIpAddress(): ?IpAddress
    public function getIpAddress(): IpAddress
    {
        return $this->ipAddress;
    }

    public function setIpAddress(IpAddress $ipAddress): self
    {
        $this->ipAddress = $ipAddress;
        return $this;
    }

    public function getCreatedAt(): \DateTime
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTime $createdAt): self
    {
        $this->createdAt = $createdAt;

        return $this;
    }
}
