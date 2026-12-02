<?php

declare(strict_types=1);

namespace FacturaScripts\Test\Plugins;

use PHPUnit\Framework\TestCase;

final class TotalArticulosContractTest extends TestCase
{
    private const REQUIRED_LOCALES = ['es_ES', 'ca_ES', 'va_ES', 'gl_ES', 'eu_ES', 'en_EN'];

    private function pluginRoot(): string
    {
        return dirname(__DIR__);
    }

    public function testManifestIniIsValid(): void
    {
        $iniPath = $this->pluginRoot() . '/facturascripts.ini';
        $this->assertFileExists($iniPath);

        $ini = parse_ini_file($iniPath);
        $this->assertIsArray($ini);
        $this->assertSame('TotalArticulos', $ini['name'] ?? null);
        $this->assertNotEmpty($ini['description'] ?? '');
        $this->assertNotEmpty($ini['version'] ?? '');
        $this->assertNotEmpty($ini['min_version'] ?? '');
    }

    public function testCoreMatrixCoversProductionAndLatestStable(): void
    {
        $matrixPath = $this->pluginRoot() . '/.beply/facturascripts-matrix.json';
        $this->assertFileExists($matrixPath);

        $matrix = json_decode((string) file_get_contents($matrixPath), true, 512, JSON_THROW_ON_ERROR);
        $this->assertIsArray($matrix);

        $supported = [];
        foreach ($matrix['supported'] ?? [] as $entry) {
            if (is_array($entry) && isset($entry['ref'])) {
                $supported[(string) $entry['ref']] = (bool) ($entry['required'] ?? false);
            }
        }

        $this->assertTrue($supported['v2025.71'] ?? false, 'Production core v2025.71 must be required');
        $this->assertTrue($supported['v2026.72'] ?? false, 'Latest stable core v2026.72 must be required');
    }

    public function testToolsManifestFollowsV1Contract(): void
    {
        $manifestPath = $this->pluginRoot() . '/Tools/manifest.json';
        $this->assertFileExists($manifestPath);

        $manifest = json_decode((string) file_get_contents($manifestPath), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('beply.facturascripts-plugin-tools.v1', $manifest['schemaVersion'] ?? null);
        $this->assertSame('TotalArticulos', $manifest['plugin']['name'] ?? null);
        $this->assertSame('review_required', $manifest['executionPolicy']['defaultMode'] ?? null);
        $this->assertFalse($manifest['executionPolicy']['autonomousMutationsAllowed'] ?? true);
    }

    public function testSixRequiredTranslationsHaveExactKeyParity(): void
    {
        $translations = [];
        foreach (self::REQUIRED_LOCALES as $locale) {
            $path = $this->pluginRoot() . '/Translation/' . $locale . '.json';
            $this->assertFileExists($path, "Missing required translation file {$locale}.json");

            $decoded = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
            $this->assertIsArray($decoded);
            $this->assertNotEmpty($decoded, "Translation file {$locale}.json must not be empty");
            $translations[$locale] = $decoded;
        }

        $baseKeys = array_keys($translations['es_ES']);
        sort($baseKeys);

        foreach (self::REQUIRED_LOCALES as $locale) {
            $keys = array_keys($translations[$locale]);
            sort($keys);
            $this->assertSame($baseKeys, $keys, "Translation key mismatch in {$locale}.json");
            foreach ($translations[$locale] as $key => $value) {
                $this->assertIsString($value);
                $this->assertNotSame('', trim($value), "Empty translation for key '{$key}' in {$locale}.json");
            }
        }
    }

    public function testDebtLedgerExists(): void
    {
        $debtPath = $this->pluginRoot() . '/DEUDA.md';
        $this->assertFileExists($debtPath);
        $content = (string) file_get_contents($debtPath);
        $this->assertStringContainsString('TotalArticulos', $content);
    }
}
