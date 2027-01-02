<?php
/*
 * This file is part of Part-DB (https://github.com/Part-DB/Part-DB-symfony).
 *
 *  Copyright (C) 2019 - 2027 Jan Böhmer (https://github.com/jbtronics)
 *
 *  This program is free software: you can redistribute it and/or modify
 *  it under the terms of the GNU Affero General Public License as published
 *  by the Free Software Foundation, either version 3 of the License, or
 *  (at your option) any later version.
 *
 *  This program is distributed in the hope that it will be useful,
 *  but WITHOUT ANY WARRANTY; without even the implied warranty of
 *  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 *  GNU Affero General Public License for more details.
 *
 *  You should have received a copy of the GNU Affero General Public License
 *  along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

declare(strict_types=1);

namespace App\Tests\DependencyInjection;

use App\DependencyInjection\StripProjectDirFromConfigReferencePass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Resource\FileResource;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;
use Symfony\Component\Filesystem\Filesystem;

final class StripProjectDirFromConfigReferencePassTest extends TestCase
{
    private string $projectDir;

    protected function setUp(): void
    {
        $this->projectDir = sys_get_temp_dir().'/'.uniqid('partdb_config_reference_', true);
        (new Filesystem())->mkdir($this->projectDir.'/config');
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->projectDir);
    }

    public function testStripsProjectDirAndDoesNotTrackTheFiles(): void
    {
        $reference = $this->projectDir.'/config/reference.php';
        $other = $this->projectDir.'/config/services.yaml';
        file_put_contents($reference, "'".$this->projectDir."/var'");
        file_put_contents($other, '');

        $container = new ContainerBuilder(new ParameterBag([
            'kernel.debug' => true,
            'kernel.project_dir' => $this->projectDir,
        ]));
        $container->addResource(new FileResource($reference));
        $container->addResource(new FileResource($other));

        (new StripProjectDirFromConfigReferencePass())->process($container);

        self::assertSame("'%kernel.project_dir%/var'", file_get_contents($reference));
        self::assertEquals([new FileResource($other)], $container->getResources());
    }
}
