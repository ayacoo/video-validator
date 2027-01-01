<?php

declare(strict_types=1);

namespace Ayacoo\VideoValidator\Tests\Functional\Controller\Backend;

use Ayacoo\VideoValidator\Controller\Backend\VideoOverviewController;
use PHPUnit\Framework\Attributes\Test;

final class VideoOverviewControllerTest extends AbstractBackendControllerTestCase
{
    #[Test]
    public function adminSeesAllVideos(): void
    {
        $content = $this->renderModuleForUser(self::USER_ADMIN);

        self::assertStringContainsString('Allowed video', $content);
        self::assertStringContainsString('Forbidden video', $content);
    }

    #[Test]
    public function userWithoutFileMountSeesNoVideos(): void
    {
        $content = $this->renderModuleForUser(self::USER_WITHOUT_MOUNT);

        self::assertStringNotContainsString('Allowed video', $content);
        self::assertStringNotContainsString('Forbidden video', $content);
    }

    #[Test]
    public function userSeesOnlyVideosWithinFileMount(): void
    {
        $content = $this->renderModuleForUser(self::USER_MOUNTED);

        self::assertStringContainsString('Allowed video', $content);
        self::assertStringNotContainsString('Forbidden video', $content);
    }

    #[Test]
    public function userWithUnresolvableFileMountSeesNoVideos(): void
    {
        $content = $this->renderModuleForUser(self::USER_WITH_BROKEN_MOUNT);

        self::assertStringNotContainsString('Allowed video', $content);
        self::assertStringNotContainsString('Forbidden video', $content);
    }

    private function renderModuleForUser(int $userUid): string
    {
        $request = $this->createBackendRequest($userUid);

        return (string)$this->get(VideoOverviewController::class)->handleRequest($request)->getBody();
    }
}
