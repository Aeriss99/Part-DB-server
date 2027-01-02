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

namespace App\Tests\Controller\AdminPages;

use App\Entity\Base\AbstractStructuralDBElement;
use App\Entity\Parameters\AbstractParameter;
use App\Entity\Parameters\CurrencyParameter;
use App\Entity\Parameters\GroupParameter;
use App\Entity\PriceInformations\Currency;
use App\Entity\UserSystem\Group as UserGroup;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Tests the admin pages of elements, whose parameters tab is hidden.
 */
#[Group('slow')]
#[Group('DB')]
final class AdminPageParametersTabTest extends WebTestCase
{
    public static function hiddenTabProvider(): \Iterator
    {
        yield 'currency' => ['currency', (new Currency())->setIsoCode('ISK'), new CurrencyParameter()];
        yield 'group' => ['group', new UserGroup(), new GroupParameter()];
    }

    /**
     * Parameters which were added before the tab was hidden, must not get lost when the element is saved.
     */
    #[DataProvider('hiddenTabProvider')]
    public function testExistingParametersAreKept(string $route, AbstractStructuralDBElement $element, AbstractParameter $parameter): void
    {
        $client = static::createClient([], ['PHP_AUTH_USER' => 'admin', 'PHP_AUTH_PW' => 'test']);
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $element->setName('With parameter');
        $element->addParameter($parameter->setName('Existing'));
        $em->persist($element);
        $em->flush();
        $id = $element->getID();
        $em->clear();

        $crawler = $client->request('GET', '/en/'.$route.'/'.$id.'/edit');
        $this->assertSelectorNotExists('a[href="#parameters"]');

        $client->submit($crawler->filter('form[name="'.$route.'_admin_form"]')->form([$route.'_admin_form[name]' => 'Renamed']));

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->clear();
        $element = $em->find($element::class, $id);
        $this->assertSame('Renamed', $element->getName());
        $this->assertCount(1, $element->getParameters());
    }
}
