<?php

namespace App\Tests\Unitaire\Equipe;

use App\Equipe\FormatsDocument;
use PHPUnit\Framework\TestCase;

final class FormatsDocumentTest extends TestCase
{
    public function testExtensionAccepteeSansTenirCompteDeLaCasse(): void
    {
        self::assertTrue(FormatsDocument::estAccepte('pdf'));
        self::assertTrue(FormatsDocument::estAccepte('PNG'));
    }

    public function testExtensionRefusee(): void
    {
        self::assertFalse(FormatsDocument::estAccepte('exe'));
        self::assertFalse(FormatsDocument::estAccepte(''));
    }

    public function testTypeMime(): void
    {
        self::assertSame('application/pdf', FormatsDocument::typeMime('PDF'));
        self::assertSame('application/octet-stream', FormatsDocument::typeMime('inconnu'));
    }

    public function testLesListesNeContiennentQueDesExtensionsAcceptees(): void
    {
        foreach ([...FormatsDocument::COMPRESSIBLES, ...FormatsDocument::IMAGES_CONVERTIBLES] as $extension) {
            self::assertContains($extension, FormatsDocument::extensions());
        }
    }
}
