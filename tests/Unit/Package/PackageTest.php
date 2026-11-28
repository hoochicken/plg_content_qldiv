<?php

/**
 * @package        plg_content_qldiv
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 *
 * Consistency checks between manifest, code and language files,
 * i.e. the things that break silently on install or update.
 */

namespace Hoochicken\Plugin\Content\Qldiv\Tests\Unit\Package;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversNothing]
final class PackageTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../..';
    private const LANGUAGES = ['en-GB', 'de-DE'];

    private static function manifest(): \SimpleXMLElement
    {
        $xml = simplexml_load_file(self::ROOT . '/qldiv.xml');
        self::assertInstanceOf(\SimpleXMLElement::class, $xml, 'qldiv.xml is not valid XML');

        return $xml;
    }

    /** @return array<string, string> */
    private static function ini(string $tag, string $file): array
    {
        $strings = parse_ini_file(self::ROOT . "/language/$tag/$file", false, INI_SCANNER_RAW);
        self::assertIsArray($strings, "$tag/$file is not a valid ini file");

        return $strings;
    }

    public function testManifestIsAJoomla6ContentPlugin(): void
    {
        $xml = self::manifest();

        $this->assertSame('plugin', (string) $xml['type']);
        $this->assertSame('content', (string) $xml['group']);
        $this->assertSame('upgrade', (string) $xml['method']);
        $this->assertSame('Hoochicken\Plugin\Content\Qldiv', (string) $xml->namespace);
        $this->assertSame('src', (string) $xml->namespace['path']);
        $this->assertSame('services', (string) $xml->xpath('//files/folder[@plugin="qldiv"]')[0]);
        $this->assertFileExists(self::ROOT . '/services/provider.php');
        $this->assertFileExists(self::ROOT . '/src/Extension/Qldiv.php');
        $this->assertFileDoesNotExist(self::ROOT . '/qldiv.php', 'legacy entry file must be gone');
    }

    public function testFilesListedInManifestExist(): void
    {
        $xml = self::manifest();
        foreach ($xml->files->children() as $node) {
            $this->assertFileExists(self::ROOT . '/' . $node);
        }
        foreach ($xml->languages->language as $language) {
            $this->assertFileExists(self::ROOT . '/' . $language);
        }
    }

    public function testLegacyFilesAreGone(): void
    {
        $this->assertFileDoesNotExist(self::ROOT . '/index.html');
        foreach (self::LANGUAGES as $tag) {
            // Joomla 6 only loads language files without the tag prefix
            $this->assertSame([], glob(self::ROOT . "/language/$tag/$tag.*.ini"));
        }
    }

    public function testVersionsMatchUpdateServer(): void
    {
        $update = simplexml_load_file(self::ROOT . '/_jupdate/plg_content_qldiv.xml');
        $version = (string) self::manifest()->version;

        $this->assertSame($version, (string) $update->update->version);
        $this->assertStringContainsString("v$version.zip", (string) $update->update->downloads->downloadurl);
        $this->assertSame('qldiv', (string) $update->update->element);
        $this->assertSame('content', (string) $update->update->folder);
        $this->assertMatchesRegularExpression('/^' . $update->update->targetplatform['version'] . '$/', '6.2.0');
    }

    /** @return iterable<string, array{string}> */
    public static function languages(): iterable
    {
        foreach (self::LANGUAGES as $tag) {
            yield $tag => [$tag];
        }
    }

    #[DataProvider('languages')]
    public function testAllManifestLanguageKeysAreTranslated(string $tag): void
    {
        $xml = file_get_contents(self::ROOT . '/qldiv.xml');
        preg_match_all('/\bPLG_CONTENT_QLDIV[A-Z0-9_]*/', $xml, $matches);
        $strings = self::ini($tag, 'plg_content_qldiv.ini') + self::ini($tag, 'plg_content_qldiv.sys.ini');

        $missing = array_diff(array_unique($matches[0]), array_keys($strings));
        $this->assertSame([], array_values($missing), "keys used in the manifest but not translated in $tag");
    }

    #[DataProvider('languages')]
    public function testSysIniHasNameAndDescription(string $tag): void
    {
        $sys = self::ini($tag, 'plg_content_qldiv.sys.ini');

        $this->assertArrayHasKey('PLG_CONTENT_QLDIV', $sys);
        $this->assertArrayHasKey('PLG_CONTENT_QLDIV_DESCRIPTION', $sys);
    }

    #[DataProvider('languages')]
    public function testLanguageFilesHaveSameKeys(string $tag): void
    {
        $this->assertSame(
            array_keys(self::ini('en-GB', 'plg_content_qldiv.ini')),
            array_keys(self::ini($tag, 'plg_content_qldiv.ini'))
        );
    }

    /** @return iterable<string, array{string}> */
    public static function phpFiles(): iterable
    {
        $root = realpath(self::ROOT);
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            $relative = substr(str_replace('\\', '/', $file->getPathname()), \strlen($root) + 1);
            if ($file->getExtension() !== 'php' || preg_match('#^(vendor|\.git|tests)/#', $relative)) {
                continue;
            }
            yield $relative => [$file->getPathname()];
        }
    }

    #[DataProvider('phpFiles')]
    public function testPhpFileLints(string $path): void
    {
        exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($path) . ' 2>&1', $output, $code);
        $this->assertSame(0, $code, implode("\n", $output));
    }
}
