<?php

declare(strict_types=1);

namespace Ayacoo\VideoValidator\Tests\Functional\Service;

use Ayacoo\VideoValidator\Domain\Dto\ValidatorDemand;
use Ayacoo\VideoValidator\Service\VideoService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class VideoServiceTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = ['video_validator'];

    public static function untrustedTitles(): array
    {
        return [
            'invalid console style' => ['<fg=unknown>Title</>', '<fg=unknown>Title</>'],
            'hidden console style' => ['<fg=black;bg=black>Title</>', '<fg=black;bg=black>Title</>'],
            'terminal escape sequence' => ["\e[2JTitle", '[2JTitle'],
            'c1 control character' => ["\u{9B}2JÜbertitel", '2JÜbertitel'],
        ];
    }

    #[Test]
    #[DataProvider('untrustedTitles')]
    public function validatePrintsUntrustedTitleAsPlainText(string $title, string $expected): void
    {
        // No media id, so that the validation never triggers an external request
        file_put_contents($this->instancePath . '/fileadmin/one.youtube', '');
        $this->get(StorageRepository::class)->createLocalStorage('Test', 'fileadmin/', 'relative', '', true);
        $connectionPool = $this->getConnectionPool();
        $connectionPool->getConnectionForTable('sys_file')->insert('sys_file', [
            'uid' => 1,
            'storage' => 1,
            'type' => 4,
            'identifier' => '/one.youtube',
            'name' => 'one.youtube',
            'extension' => 'youtube',
        ]);
        $connectionPool->getConnectionForTable('sys_file_metadata')->insert('sys_file_metadata', [
            'file' => 1,
            'title' => $title,
        ]);

        $demand = new ValidatorDemand();
        $demand->setExtension('youtube');
        $output = new BufferedOutput();
        $subject = $this->get(VideoService::class);
        $subject->setIo(new SymfonyStyle(new ArrayInput([]), $output));
        $subject->validate($demand);

        $content = $output->fetch();
        self::assertStringContainsString('Title: ' . $expected, $content);
        self::assertStringNotContainsString("\e", $content);
        self::assertStringNotContainsString("\u{9B}", $content);
    }
}
