<?php

declare(strict_types=1);

namespace Ayacoo\VideoValidator\Tests\Functional\Controller\Backend;

use Ayacoo\VideoValidator\Controller\Backend\VideoRefreshAjaxController;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Backend\Routing\Router;

final class VideoRefreshAjaxControllerTest extends AbstractBackendControllerTestCase
{
    #[Test]
    public function fileWithinFileMountIsRefreshed(): void
    {
        self::assertSame(200, $this->refreshAsUser(self::USER_MOUNTED, 1)->getStatusCode());
        self::assertGreaterThan(0, $this->getValidationDate(1));
    }

    #[Test]
    public function fileOutsideOfFileMountIsDenied(): void
    {
        self::assertSame(403, $this->refreshAsUser(self::USER_MOUNTED, 2)->getStatusCode());
        self::assertSame(0, $this->getValidationDate(2));
    }

    #[Test]
    public function routeInheritsAccessFromModule(): void
    {
        $route = $this->get(Router::class)->getRoute('ajax_videovalidator_refresh');

        self::assertNotNull($route);
        self::assertSame('file_videovalidator', $route->getOption('inheritAccessFromModule'));
    }

    private function refreshAsUser(int $userUid, int $fileUid): ResponseInterface
    {
        $request = $this->createBackendRequest($userUid, 'POST')->withParsedBody(['fileUid' => $fileUid]);

        return $this->get(VideoRefreshAjaxController::class)->refresh($request);
    }

    private function getValidationDate(int $fileUid): int
    {
        return (int)$this->getConnectionPool()
            ->getConnectionForTable('sys_file')
            ->select(['validation_date'], 'sys_file', ['uid' => $fileUid])
            ->fetchOne();
    }
}
