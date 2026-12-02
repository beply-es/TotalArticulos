<?php

declare(strict_types=1);

namespace FacturaScripts\Test\Plugins;

use FacturaScripts\Core\Model\Base\PurchaseDocument;
use FacturaScripts\Core\Model\Base\SalesDocument;
use FacturaScripts\Plugins\TotalArticulos\Mod\PurchasesHeaderHTMLMod;
use FacturaScripts\Plugins\TotalArticulos\Mod\SalesHeaderHTMLMod;
use PHPUnit\Framework\TestCase;

final class TotalArticulosModTest extends TestCase
{
    public function testSalesModDeclaresOnlyTotalArticulosField(): void
    {
        $mod = new SalesHeaderHTMLMod();

        $this->assertSame(['totalArticulos'], $mod->newFields());
        $this->assertSame([], $mod->newBtnFields());
        $this->assertSame([], $mod->newModalFields());
    }

    public function testPurchasesModDeclaresOnlyTotalArticulosField(): void
    {
        $mod = new PurchasesHeaderHTMLMod();

        $this->assertSame(['totalArticulos'], $mod->newFields());
        $this->assertSame([], $mod->newBtnFields());
        $this->assertSame([], $mod->newModalFields());
    }

    public function testSalesModReturnsNullForUnknownField(): void
    {
        $mod = new SalesHeaderHTMLMod();
        $document = $this->createStub(SalesDocument::class);

        $this->assertNull($mod->renderField($document, 'otherField'));
    }

    public function testPurchasesModReturnsNullForUnknownField(): void
    {
        $mod = new PurchasesHeaderHTMLMod();
        $document = $this->createStub(PurchaseDocument::class);

        $this->assertNull($mod->renderField($document, 'otherField'));
    }

    public function testSalesModSumsZeroAndDecimalAndNegativeQuantities(): void
    {
        $mod = new SalesHeaderHTMLMod();

        $emptyDoc = $this->createStub(SalesDocument::class);
        $emptyDoc->method('getLines')->willReturn([]);
        $emptyHtml = $mod->renderField($emptyDoc, 'totalArticulos');
        $this->assertNotNull($emptyHtml);
        $this->assertStringContainsString('value="0"', $emptyHtml);
        $this->assertStringContainsString('readonly disabled', $emptyHtml);

        $doc = $this->createStub(SalesDocument::class);
        $doc->method('getLines')->willReturn([
            (object) ['cantidad' => 2],
            (object) ['cantidad' => 3.5],
            (object) ['cantidad' => -0.75],
        ]);
        $html = $mod->renderField($doc, 'totalArticulos');
        $this->assertNotNull($html);
        $this->assertStringContainsString('value="4.75"', $html);
    }

    public function testPurchasesModSumsQuantities(): void
    {
        $mod = new PurchasesHeaderHTMLMod();

        $doc = $this->createStub(PurchaseDocument::class);
        $doc->method('getLines')->willReturn([
            (object) ['cantidad' => '10'],
            (object) ['cantidad' => 2.5],
        ]);
        $html = $mod->renderField($doc, 'totalArticulos');
        $this->assertNotNull($html);
        $this->assertStringContainsString('value="12.5"', $html);
        $this->assertStringContainsString('readonly disabled', $html);
    }
}
