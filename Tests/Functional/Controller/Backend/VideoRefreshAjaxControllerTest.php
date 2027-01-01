<?php

declare(strict_types=1);

namespace Ayacoo\VideoValidator\Tests\Functional\Controller\Backend;

use Ayacoo\VideoValidator\Controller\Backend\VideoRefreshAjaxController;
use Ayacoo\VideoValidator\Event\ModifyValidatorEvent;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use Symfony\Component\DependencyInjection\Container;
use TYPO3\CMS\Backend\Routing\Router;
use TYPO3\CMS\Core\EventDispatcher\ListenerProvider;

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

    #[Test]
    public function exceptionDetailsAreNotExposed(): void
    {
        /** @var Container $container */
        $container = $this->getContainer();
        $container->set('failing-listener', static function (ModifyValidatorEvent $event): void {
            throw new \RuntimeException('SQL error near secret_table', 1798800000);
        });
        $this->get(ListenerProvider::class)->addListener(ModifyValidatorEvent::class, 'failing-listener');

        $response = $this->refreshAsUser(self::USER_ADMIN, 1);

        self::assertSame(500, $response->getStatusCode());
        self::assertStringNotContainsString('secret_table', (string)$response->getBody());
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
