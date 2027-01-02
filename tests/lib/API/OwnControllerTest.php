<?php

declare(strict_types=1);

namespace Netgen\InformationCollection\Tests\API;

use eZ\Publish\API\Repository\ContentTypeService;
use eZ\Publish\API\Repository\Values\Content\ContentInfo;
use eZ\Publish\API\Repository\Values\Content\Location;
use eZ\Publish\Core\MVC\Symfony\View\ContentView;
use eZ\Publish\Core\Repository\Values\Content\Content;
use eZ\Publish\Core\Repository\Values\Content\VersionInfo;
use eZ\Publish\Core\Repository\Values\ContentType\ContentType;
use eZ\Publish\Core\Repository\Values\ContentType\FieldDefinitionCollection;
use Netgen\Bundle\InformationCollectionBundle\Controller\CollectInformation;
use Netgen\InformationCollection\API\Events;
use Netgen\InformationCollection\API\Value\Event\InformationCollected;
use Netgen\InformationCollection\API\Value\InformationCollectionStruct;
use Netgen\InformationCollection\Handler;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\HttpFoundation\HttpFoundationRequestHandler;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\Forms;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * The bundle's own controller says whether the page thanks the visitor.
 */
final class OwnControllerTest extends TestCase
{
    public function testTheVisitorIsThankedWhenNothingWasLost(): void
    {
        self::assertTrue($this->send(static function (InformationCollected $event): void {
        }));
    }

    public function testTheVisitorIsNotThankedWhenAnActionAddsAnError(): void
    {
        self::assertFalse($this->send(static function (InformationCollected $event): void {
            $event->getAdditionalParameter('form')->addError(new FormError('The file is lost.'));
        }));
    }

    private function send(callable $action): bool
    {
        $contentType = new ContentType(['identifier' => 'trial', 'fieldDefinitions' => new FieldDefinitionCollection()]);
        $content = new Content([
            'internalFields' => [],
            'versionInfo' => new VersionInfo([
                'contentInfo' => new ContentInfo(['contentTypeId' => 7, 'mainLanguageCode' => 'eng-GB']),
            ]),
        ]);
        $location = $this->getMockForAbstractClass(Location::class);

        $form = Forms::createFormFactory()->createNamedBuilder(
            'trial',
            FormType::class,
            new InformationCollectionStruct($content, $location, $contentType, []),
            ['data_class' => InformationCollectionStruct::class]
        )->setRequestHandler(new HttpFoundationRequestHandler())->getForm();

        $formFactory = $this->createMock(FormFactoryInterface::class);
        $formFactory->method('create')->willReturn($form);
        $contentTypeService = $this->createMock(ContentTypeService::class);
        $contentTypeService->method('loadContentType')->willReturn($contentType);

        $dispatcher = new EventDispatcher();
        $sent = 0;
        $dispatcher->addListener(Events::INFORMATION_COLLECTED, static function (InformationCollected $event) use ($action, &$sent): void {
            ++$sent;
            $action($event);
        });

        $requestStack = new RequestStack();
        $requestStack->push(Request::create('/', 'POST', ['trial' => []]));

        $container = new Container();
        $container->set('request_stack', $requestStack);
        $container->set('netgen_information_collection.handler', new Handler($formFactory, $contentTypeService, $dispatcher));

        $view = new ContentView();
        $view->setContent($content);
        $view->setLocation($location);

        $controller = new CollectInformation();
        $controller->setContainer($container);
        $isValid = $controller($view)->getParameter('is_valid');

        self::assertSame(1, $sent);

        return $isValid;
    }
}
