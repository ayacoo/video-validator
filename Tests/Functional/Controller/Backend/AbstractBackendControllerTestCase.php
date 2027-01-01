<?php

declare(strict_types=1);

namespace Ayacoo\VideoValidator\Tests\Functional\Controller\Backend;

use TYPO3\CMS\Backend\Module\ModuleProvider;
use TYPO3\CMS\Backend\Routing\Route;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Http\NormalizedParams;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Provides a storage with one video inside and one video outside of the file mount of a regular user.
 */
abstract class AbstractBackendControllerTestCase extends FunctionalTestCase
{
    protected const USER_ADMIN = 1;
    protected const USER_MOUNTED = 2;
    protected const USER_WITHOUT_MOUNT = 3;
    protected const USER_WITH_BROKEN_MOUNT = 4;

    protected array $testExtensionsToLoad = ['video_validator'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['allowed/one', 'forbidden/two'] as $file) {
            $path = $this->instancePath . '/fileadmin/' . $file . '.youtube';
            if (!is_dir(dirname($path))) {
                mkdir(dirname($path), 0777, true);
            }
            // No media id, so that the validation never triggers an external request
            file_put_contents($path, '');
        }
        $this->get(StorageRepository::class)->createLocalStorage('Test', 'fileadmin/', 'relative', '', true);
        $this->importCSVDataSet(__DIR__ . '/Fixtures/BackendUsers.csv');
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['TYPO3_REQUEST'], $GLOBALS['LANG']);
        parent::tearDown();
    }

    protected function createBackendRequest(int $userUid, string $method = 'GET'): ServerRequest
    {
        $module = $this->get(ModuleProvider::class)->getModule('file_videovalidator');
        $route = new Route('/module/file/videovalidator', [
            '_identifier' => 'file_videovalidator',
            'packageName' => 'ayacoo/video-validator',
            'module' => $module,
        ]);
        $request = new ServerRequest('https://example.com/typo3/module/file/videovalidator', $method);
        $request = $request
            ->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_BE)
            ->withAttribute('normalizedParams', NormalizedParams::createFromServerParams([
                'HTTP_HOST' => 'example.com',
                'HTTPS' => 'on',
                'SCRIPT_NAME' => '/index.php',
            ]))
            ->withAttribute('module', $module)
            ->withAttribute('route', $route);

        $backendUser = $this->setUpBackendUser($userUid);
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->createFromUserPreferences($backendUser);
        $GLOBALS['TYPO3_REQUEST'] = $request;
        // Storages have to be created within the backend request to respect the file mounts
        $this->get(StorageRepository::class)->flush();

        return $request;
    }
}
