<?php

namespace App\Tests;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase as BaseKernelTestCase;

/**
 * Base test case for kernel-based tests
 */
class KernelTestCase extends BaseKernelTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        self::bootKernel();
    }
}

