<?php
namespace CeusMedia\HydrogenModulesUnitTest\UI\TEA;


use CeusMedia\HydrogenFramework\Environment\Web as WebEnvironment;
use CeusMedia\HydrogenFramework\View;
use CeusMedia\HydrogenModulesUnitTest\BaseTestCase;
use CeusMedia\TemplateAbstraction\Factory;
use CeusMedia\TemplateEngine\Filter\Code as CodeFilter;
use CeusMedia\TemplateEngine\Plugin\Comments as CommentsPlugin;
use CeusMedia\TemplateEngine\Template as SimpleTemplateEngineTemplate;

class ModuleTest extends BaseTestCase
{
	public function testHookEnvInit(): void
	{
		$env	= $this->createEnvironment();

		/** @var Factory $tea */
		$tea		= $env->get( 'tea' );

		self::assertNotEmpty( $tea );

		$date		= date( 'Y-m-d H:i:s' );
		$adapter	= $tea->getTemplate( 'test.twig', ['date' => $date] );
		$content	= $adapter->render();

		self::assertIsString( $content );
		self::assertEquals( 'Hello Test '.$date, $content );
	}

	public function testOnViewRealizeTemplate(): void
	{
		/** @var WebEnvironment $env */
		$env	= $this->createEnvironment( NULL, TRUE );

		$date	= date( 'Y-m-d H:i:s' );
		$view	= new View( $env );
		$view->addData( 'date', $date );

		$content	= $view->loadTemplateFile( 'test.php' );
		self::assertIsString( $content );
		self::assertEquals( 'Hello Test '.$date, $content );
	}

	public function testHookEnvInit_registersFiltersAndPluginsOnce(): void
	{
		$this->createEnvironment();
		$this->createEnvironment();

		self::assertSame( ['code', 'strip'], array_keys( SimpleTemplateEngineTemplate::$filters ) );
		self::assertInstanceOf( CodeFilter::class, SimpleTemplateEngineTemplate::$filters['code'] );

		$plugins	= array_merge( ...SimpleTemplateEngineTemplate::$plugins );
		self::assertCount( 1, $plugins );
		self::assertInstanceOf( CommentsPlugin::class, $plugins[0] );
	}

	protected function setUp(): void
	{
		$templatePhp	= <<<'PHP'
<?php
/** @var string $date */
return 'Hello Test '.$date;
PHP;
		$templateTwig	= <<<'TWIG'
<!--Engine:Twig-->
Hello Test {{ date }}
TWIG;

		parent::setUp();
		SimpleTemplateEngineTemplate::clear();
		$this->installModule( 'UI:TEA', ['engine.Twig' => 'yes'] );
		if( !is_dir( $this->pathApp.'templates' ) )
			mkdir( $this->pathApp.'templates' );
		file_put_contents( $this->pathApp.'templates/test.twig', $templateTwig );
		file_put_contents( $this->pathApp.'templates/test.php', $templatePhp );
	}

	protected function tearDown(): void
	{
		unlink( $this->pathApp.'templates/test.twig' );
		unlink( $this->pathApp.'templates/test.php' );
		if( [] === array_diff( scandir( $this->pathApp.'templates' ), ['.', '..'] ) )
			rmdir( $this->pathApp.'templates' );
		$this->uninstallModule( 'UI:TEA' );
		SimpleTemplateEngineTemplate::clear();
		parent::tearDown();
	}
}