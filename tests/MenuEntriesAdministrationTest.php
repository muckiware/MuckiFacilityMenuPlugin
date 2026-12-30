<?php declare(strict_types=1);

namespace MuckiFacilityMenuPlugin\tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Checks the admin sources: every connection tab of MuckiFacilityPlugin has a sub entry in the
 * "Facility" menu and a card on the overview page, with texts in both snippet files.
 */
class MenuEntriesAdministrationTest extends TestCase
{
    private const MODULE_DIR = __DIR__ . '/../src/Resources/app/administration/src/module/muwa-facility-menu';

    /**
     * @return array<string, array{string, string}>
     */
    public static function connectionTabProvider(): array
    {
        return [
            'database' => ['databaseConnectionList', 'databaseConnections'],
            's3' => ['s3ConnectionList', 's3Connections'],
            'ssh' => ['sshConnectionList', 'sshConnections'],
        ];
    }

    #[DataProvider('connectionTabProvider')]
    public function testMenuHasSubEntryForConnectionTab(string $tab, string $snippetKey): void
    {
        $module = (string) file_get_contents(self::MODULE_DIR . '/index.js');

        static::assertStringContainsString("params: { tab: '" . $tab . "' }", $module);
        static::assertStringContainsString("label: 'muwa-facility-menu.navigation." . $snippetKey . "'", $module);
    }

    #[DataProvider('connectionTabProvider')]
    public function testOverviewHasCardForConnectionTab(string $tab, string $snippetKey): void
    {
        $page = (string) file_get_contents(self::MODULE_DIR . '/page/muwa-facility-menu-index/index.js');

        static::assertStringContainsString("key: '" . $snippetKey . "'", $page);
        static::assertStringContainsString("params: { tab: '" . $tab . "' }", $page);
    }

    #[DataProvider('connectionTabProvider')]
    public function testSnippetsExistInBothLanguages(string $tab, string $snippetKey): void
    {
        foreach (['de-DE', 'en-GB'] as $locale) {
            $snippets = json_decode(
                (string) file_get_contents(self::MODULE_DIR . '/snippet/' . $locale . '.json'),
                true,
                512,
                JSON_THROW_ON_ERROR
            )['muwa-facility-menu'];

            static::assertNotEmpty($snippets['navigation'][$snippetKey] ?? null, $locale . ' navigation');
            static::assertNotEmpty($snippets['index'][$snippetKey]['text'] ?? null, $locale . ' text');
            static::assertNotEmpty($snippets['index'][$snippetKey]['items'] ?? null, $locale . ' items');
        }
    }

    public function testSshCardItemsHaveTextsInBothLanguages(): void
    {
        $page = (string) file_get_contents(self::MODULE_DIR . '/page/muwa-facility-menu-index/index.js');
        static::assertMatchesRegularExpression("/key: 'sshConnections',\\s*items: \\[([^\\]]+)\\]/", $page);
        preg_match("/key: 'sshConnections',\\s*items: \\[([^\\]]+)\\]/", $page, $match);
        preg_match_all("/'([^']+)'/", $match[1], $items);

        foreach (['de-DE', 'en-GB'] as $locale) {
            $snippets = json_decode(
                (string) file_get_contents(self::MODULE_DIR . '/snippet/' . $locale . '.json'),
                true,
                512,
                JSON_THROW_ON_ERROR
            )['muwa-facility-menu'];

            foreach ($items[1] as $item) {
                static::assertNotEmpty($snippets['index']['sshConnections']['items'][$item] ?? null, $locale . ' ' . $item);
            }
        }
    }
}
