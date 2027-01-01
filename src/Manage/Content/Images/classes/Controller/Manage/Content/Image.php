<?php /** @noinspection PhpMultipleClassDeclarationsInspection */

use CeusMedia\Common\ADT\Collection\Dictionary;
use CeusMedia\Common\FS\File\Reader as FileReader;
use CeusMedia\Common\FS\Folder\Editor as FolderEditor;
use CeusMedia\Common\FS\Folder\RecursiveLister as RecursiveFolderLister;
use CeusMedia\Common\Net\HTTP\Request as HttpRequest;
use CeusMedia\Common\Net\HTTP\Status as HttpStatus;
use CeusMedia\Common\Net\HTTP\UploadErrorHandler;
use CeusMedia\Common\UI\HTML\PageFrame as HtmlPage;
use CeusMedia\Common\UI\HTML\Tag as HtmlTag;
use CeusMedia\Common\UI\Image;
use CeusMedia\Common\UI\Image\Processing as ImageProcessing;
use CeusMedia\Common\UI\Image\ThumbnailCreator as ImageThumbnailCreator;
use CeusMedia\HydrogenFramework\Controller;
use CeusMedia\HydrogenFramework\Environment\Resource\Messenger as MessengerResource;

class Controller_Manage_Content_Image extends Controller
{
	protected string $basePath;
	protected string $baseUri;

	protected array $extensions;
	protected array $folders			= [];
	protected Logic_Frontend $frontend;
	protected MessengerResource $messenger;
	protected Dictionary $moduleConfig;
	protected HttpRequest $request;
	protected Dictionary $session;
	protected View_Helper_Thumbnailer $thumbnailer;
	protected string $imagePath			= '';

	/**
	 *	@param		?string		$folderHash
	 *	@return		void
	 *	@throws		\Psr\SimpleCache\InvalidArgumentException
	 */
	public function addFolder( ?string $folderHash = NULL ): void
	{
		$this->setPathFromHash( $folderHash ?? '' );
		if( $this->request->has( 'save' ) ){
			$words		= (object) $this->getWords( 'msg' );
			$folderPath	= $this->imagePath;//trim( $this->request->get( 'path' ) );
			$folder		= trim( $this->request->get( 'folder' ) );
			$name		= trim( $this->request->get( 'name' ) );
			$folder		= str_replace( "../", "", $folder );							//  security
			$folder		= ( strlen( $folder ) && $folder != "." ) ? $folder.'/' : "";
			$name		= str_replace( "../", "", $name );								//  security
			if( !strlen( $name ) )
				$this->messenger->noteError( $words->errorFolderNameMissing );
			else{
				if( !$this->isAllowedPath( $folder.$name ) ){
					$this->messenger->noteError( $words->errorPathNotAllowed );
					$this->restart( 'addFolder', TRUE );
				}
				$target		= $this->basePath.$folder.$name;
				try{
					FolderEditor::createFolder( $target, 0775 );
					$this->env->getCache()->delete( 'ManageContentImages.list.static' );
					$this->messenger->noteSuccess( $words->successFolderCreated, $folder.$name );
					$this->restart( base64_encode( $folder.$name ), TRUE );
				}
				catch( Exception $e ){
					$this->messenger->noteFailure( $e->getMessage() );
				}
			}
		}
		$this->addData( 'imagePath', $this->imagePath );
	}

	/**
	 *	@return		void
	 */
	public function addImage(): void
	{
		$path		= $this->imagePath;
		$folder		= trim( $this->request->get( 'folder' ) );
		$file		= $this->request->get( 'file' );
		$folder		= str_replace( "../", "", $folder );				//  security
		$folder		= strlen( $folder ) ? $folder.'/' : "";
		$types		= [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_GIF];
		$words		= (object) $this->getWords( 'msg' );

		if( $this->request->has( 'save' ) ){
			if( $file['error'] ){
				$handler	= new UploadErrorHandler();
				$this->messenger->noteError( $handler->getErrorMessage( $file['error'] ) );
			}
			else{
				try{
					$image	= new Image( $file['tmp_name'] );
					$type	= $image->getType();
					if( !in_array( $type, $types ) ){
						$this->messenger->noteError( $words->errorTypeNotSupported, $type );
					}
					else if( !$this->isAllowedFileName( $file['name'] ) ){
						$this->messenger->noteError( $words->errorFileNameNotAllowed, join( ', ', $this->extensions ) );
					}
					else if( !$this->isAllowedPath( $folder ) ){
						$this->messenger->noteError( $words->errorPathNotAllowed );
					}
					else{
						$target	= $this->basePath.$folder.$file['name'];
						if( !@move_uploaded_file( $file['tmp_name'], $target ) ){
							$this->messenger->noteFailure( $words->errorUploadFailed );
						}
						else{
							$this->env->getCache()->delete( 'ManageContentImages.list.static' );
							$this->messenger->noteSuccess( $words->successImageAdded, $file['name'] );				//  @todo apply security!
							$this->restart( '?path='.$this->request->get( 'folder' ), TRUE );
						}
					}
				}
				catch( Throwable ){
					$this->messenger->noteError( $words->errorNoSupportedImage, $file['name'] );
				}
			}
		}
		$this->addData( 'imagePath', trim( $this->request->get( 'path' ) ) );
	}

	/**
	 *	@param		?string		$folderHash
	 *	@return		void
	 *	@throws		\Psr\SimpleCache\InvalidArgumentException
	 */
	public function editFolder( ?string $folderHash = NULL ): void
	{
		$words		= (object) $this->getWords( 'msg' );
		$folderPath	= $this->setPathFromHash( $folderHash ?? '' );
		if( $this->request->has( 'save' ) ){
			$folder		= trim( $this->request->get( 'folder' ) );
			$name		= trim( $this->request->get( 'name' ) );
			$folder		= str_replace( "../", "", $folder );							//  security
			$folder		= ( strlen( $folder ) && $folder != "." ) ? $folder.'/' : "";
			$name		= str_replace( "../", "", $name );								//  security
			$source		= $this->basePath.$folderPath;
			if( !strlen( $name ) )
				$this->messenger->noteError( $words->errorFolderNameMissing );
			else{
				if( !$this->isAllowedPath( $folder.$name ) ){
					$this->messenger->noteError( $words->errorPathNotAllowed );
					$this->restart( 'editFolder', TRUE );
				}
				if( !is_dir( $source ) ){																//  security: folders, only
					$this->messenger->noteError( $words->errorFolderNotExisting, $folderPath );
					$this->restart( NULL, TRUE );
				}
				$target		= $this->basePath.$folder.$name;
				if( $source == $target ){
					$this->messenger->noteNotice( $words->noticeNoChanges );
					$this->restart( NULL, TRUE );
				}
				if( !file_exists( $this->basePath.$folder ) ){
					$this->messenger->noteError( $words->errorTargetFolderInvalid );
					$this->restart( 'editFolder', TRUE );
				}
				if( file_exists( $target ) ){
					$this->messenger->noteError( $words->errorTargetFolderExisting, $folder.$name );
					$this->restart( 'editFolder', TRUE );
				}
				if( @rename( $source, $target ) ){
					$this->messenger->noteSuccess( $words->successFolderMoved, $folderPath, $folder.$name );
					$this->thumbnailer->uncacheFolder( $this->basePath.$folderPath );
					$this->env->getCache()->delete( 'ManageContentImages.list.static' );
					$this->restart( base64_encode( $folder.$name ), TRUE );
				}
				$this->messenger->noteFailure( $words->errorMovingFolderFailed, $folderPath );
			}
		}
		$this->addData( 'folderPath', dirname( $folderPath ) );
		$this->addData( 'folderName', basename( $folderPath ) );
	}

	/**
	 *	...
	 *	@access		public
	 *	@param		string		$imageHash
	 *	@return		void
	 *	@throws		\Psr\SimpleCache\InvalidArgumentException
	 */
	public function editImage( string $imageHash ): void
	{
		$words		= (object) $this->getWords( 'msg' );

		$imagePath	= $this->getImagePathFromHash( $imageHash );
		if( !strlen( trim( $imagePath ) ) )
			$this->restart( NULL, TRUE );
//		if( substr( $imagePath, 0, strlen( $this->basePath ) ) == $this->basePath )
//			$imagePath	= substr( $imagePath, strlen( $this->basePath ) );
		$imageFolder	= dirname( $imagePath ).'/';
		$imageName		= basename( $imagePath );
		if( !file_exists( $this->basePath.$imagePath ) ){
			$this->messenger->noteError( $words->errorImageNotExisting, $imagePath );
			$this->restart( '?path='.dirname( $imagePath ), TRUE );
		}
		if( $this->request->has( 'save' ) ){
			$folderPath		= trim( $this->request->get( 'folderpath' ) ).'/';
			$fileName		= trim( $this->request->get( 'filename' ) );
			if( $imagePath === $folderPath.$fileName )
				$this->messenger->noteNotice( $words->noticeNoChanges );
			else{
				if( !$this->isAllowedFileName( $fileName, $fileName === $imageName ) ){
					$this->messenger->noteError( $words->errorFileNameNotAllowed, join( ', ', $this->extensions ) );
					$this->restart( 'editImage/'.$imageHash, TRUE );
				}
				if( !$this->isAllowedPath( $folderPath ) ){
					$this->messenger->noteError( $words->errorPathNotAllowed );
					$this->restart( 'editImage/'.$imageHash, TRUE );
				}
				$pathSource	= $this->basePath.$imagePath;
				$pathTarget	= $this->basePath.$folderPath.$fileName;
				rename( $pathSource, $pathTarget );
				$this->thumbnailer->uncacheFile( $pathSource );
				$this->env->getCache()->delete( 'ManageContentImages.list.static' );
				if( $imageName !== $fileName && $imageFolder !== $folderPath )			//  both name and folder changed
					$this->messenger->noteSuccess( $words->successImageRenamedAndMoved, $imageName, $fileName, $folderPath );
				else if( $imageName !== $fileName )										//  only name changed
					$this->messenger->noteSuccess( $words->successImageRenamed, $imageName, $fileName );
				else if( $imageFolder !== $folderPath )									//  only folder changed
					$this->messenger->noteSuccess( $words->successImageMoved, $fileName, $folderPath );
				$this->restart( NULL, TRUE );
			}
		}

		$image	= new Image( $this->basePath.$imagePath );
		$megapixels = $image->getWidth() * $image->getHeight() / 1024 / 1024;

		$this->addData( 'frontend', $this->frontend );
		$this->addData( 'pathImages', $this->basePath );
		$this->addData( 'imageFolder', $imageFolder );
		$this->addData( 'imagePath', $imagePath );
		$this->addData( 'imageName', $imageName );
		$this->addData( 'imageWidth', $image->getWidth() );
		$this->addData( 'imageHeight', $image->getHeight() );
		$this->addData( 'imageUri', $this->baseUri.preg_replace( "@^\.\/@", "", $imagePath ) );
		$this->addData( 'imageMimeType', image_type_to_mime_type( exif_imagetype( $this->basePath.$imagePath ) ) );
		$this->addData( 'imageFileSize', filesize( $this->basePath.$imagePath ) );
		$this->addData( 'imageFileTime', filemtime( $this->basePath.$imagePath ) );
		$this->addData( 'imageMegaPixels', round( $megapixels, $megapixels < 1 ? 2 : 1 ) );
	}

	public function index( ?string $folderHash = NULL ): void
	{
		$words		= (object) $this->getWords( 'msg' );
		$this->setPathFromHash( $folderHash ?? '' );

//		$folderPath	= $this->env->getRequest()->get( 'path' );
		$this->addData( 'folderPath', $this->imagePath );
		if( !file_exists( $this->basePath ) )
			return;
		if( !file_exists( $this->basePath.$this->imagePath ) ){
			$this->messenger->noteError( $words->errorPathNotExisting, $this->imagePath, dirname( $this->imagePath ) );
			$this->restart( base64_encode( dirname( $this->imagePath ) ), TRUE );
		}
	}

	/**
	 *	@param		string		$imageHash
	 *	@return		void
	 *	@throws		ReflectionException
	 */
	public function process( string $imageHash ): void
	{
		$words		= (object) $this->getWords( 'msg' );

		$imagePath	= $this->getImagePathFromHash( $imageHash );
		if( !strlen( trim( $imagePath ) ) )
			$this->restart( NULL, TRUE );
//		if( substr( $imagePath, 0, strlen( $this->basePath ) ) == $this->basePath )
//			$imagePath	= substr( $imagePath, strlen( $this->basePath ) );
		$imageFolder	= dirname( $imagePath ).'/';
		$imageName		= basename( $imagePath );
		if( !file_exists( $this->basePath.$imagePath ) ){
			$this->messenger->noteError( $words->errorImageNotExisting, $imagePath );
			$this->restart( '?path='.dirname( $imagePath ), TRUE );
		}
		if( $this->request->has( 'save' ) ){
//			$image	= new \CeusMedia\Image\Image( $imagePath );
//			$processor	= new \CeusMedia\Image\Processor( $image );
			$image	= new Image( $this->basePath.$imagePath );
			$processor	= new ImageProcessing( $image );
			switch( $this->request->get( 'process' ) ){
				case 'turn':
					$degree			= (int) $this->request->get( 'turnDegree' );
					$direction	= (int) $this->request->get( 'turnDirection' );
					$degree			= $direction * $degree;
					$processor->rotate( $degree );
					$image->save();
					break;
				case 'flip':
					$direction	= $this->request->get( 'flipDirection' );
					$processor->flip( $direction );
					$image->save();
					break;
			}
		}
		$helperThumbnailer	= new View_Helper_Thumbnailer( $this->env );
		$helperThumbnailer->uncacheFile( $this->basePath.$imagePath );
		$this->restart( 'editImage/'.$imageHash, TRUE );
	}

	/**
	 *	@param		?string		$folderHash
	 *	@return		void
	 */
	public function removeFolder( ?string $folderHash = NULL ): void
	{
		$words		= (object) $this->getWords( 'msg' );
		$folderPath	= $this->setPathFromHash( $folderHash );
		$this->checkFolder( $folderPath );
		$contains	= 0;
		$index		= new DirectoryIterator( $this->basePath.$folderPath );
		foreach( $index as $entry )
			if( !$entry->isDot() )
				$contains++;
		if( 0 !== $contains )
			$this->messenger->noteFailure( $words->errorRemovingUnemptyFolder, $folderPath );
		if( !FolderEditor::removeFolder( $this->basePath.$folderPath, TRUE ) ){
			$this->messenger->noteFailure( $words->errorRemovingFolderFailed, $folderPath );
		}
		else{
			$this->messenger->noteSuccess( $words->successFolderRemoved, $folderPath );
		}
		$this->restart( base64_encode( dirname( $folderPath ) ), TRUE );
	}

	/**
	 *	@param		string		$imageHash
	 *	@return		void
	 *	@throws		\Psr\SimpleCache\InvalidArgumentException
	 */
	public function removeImage( string $imageHash ): void
	{
		$words		= (object) $this->getWords( 'msg' );
		$imagePath	= $this->getImagePathFromHash( $imageHash );
		$imageName	= basename( $imagePath );
		$this->checkFile( $imagePath );
		if( !@unlink( $this->basePath.$imagePath ) ){
			$this->messenger->noteError( $words->errorRemovingImageFailed, $imagePath );
		}
		else{
			$this->env->getCache()->delete( 'ManageContentImages.list.static' );
			$this->thumbnailer->uncacheFile( $this->basePath.$imagePath );
			$this->messenger->noteSuccess( $words->successImageRemoved, $imageName );
		}
		$this->restart( NULL, TRUE );
	}

	/**
	 * @param string $imageHash
	 * @return        void
	 * @throws        \Psr\SimpleCache\InvalidArgumentException
	 * @throws Exception
	 */
	public function scale( string $imageHash ): void
	{
		$imagePath	= $this->getImagePathFromHash( $imageHash );
		$this->checkFile( $imagePath );

		$words		= (object) $this->getWords( 'msg' );
		$width		= (int) $this->request->get( 'width' );
		$height		= (int) $this->request->get( 'height' );
		$quality	= min( 100, max( 0, (int) $this->request->get( 'quality' ) ) ) / 2 + 50;

		if( $width * $height === 0 ){
			$this->messenger->noteError( $words->errorImageDimensionsInvalid );
			$this->restart( 'editImage/'.base64_encode( $imagePath ), TRUE );
		}
		$image		= new Image( $this->basePath.$imagePath );
		if( $image->getWidth() === $width && $image->getHeight() ){
			$this->messenger->noteNotice( $words->noticeNoChanges );
			$this->restart( 'editImage/'.base64_encode( $imagePath ), TRUE );
		}

		$targetPath	= $imagePath;
		if( $this->request->get( 'copy' ) ){
			$folderPath		= dirname( $imagePath ).'/';
			$imageName		= basename( $imagePath );
			$imageExt		= pathinfo( $imageName, PATHINFO_EXTENSION );
			$imageBase		= pathinfo( $imageName, PATHINFO_FILENAME );
			$imageBase		= preg_replace( "/(_\d+x\d+)+$/", "", $imageBase );
			$targetName		= $imageBase.'_'.$width.'x'.$height.'.'.$imageExt;
			$targetPath		= $folderPath.$targetName;
		}
		$source			= $this->basePath.$imagePath;
		$target			= $this->basePath.$targetPath;
		$thumbnailer	= new ImageThumbnailCreator( $source, $target, $quality );
		$thumbnailer->thumbize( $width, $height );
		$this->env->getCache()->delete( 'ManageContentImages.list.static' );
		$this->messenger->noteSuccess( $words->successImageScaled, $imagePath );
		$this->restart( 'editImage/'.base64_encode( $imagePath ), TRUE );
	}

	/**
	 *	@param		string		$imageHash
	 *	@param		bool		$embeddedInHtml
	 *	@return		void
	 */
	public function view( string $imageHash, bool $embeddedInHtml = FALSE ): void
	{
		$imagePath	= $this->getImagePathFromHash( $imageHash );
//		$imagePath	= $this->env->getRequest()->get( 'path' );
		if( '' === $imagePath || !file_exists( $this->basePath.$imagePath ) ){
			HttpStatus::sendHeader( 404 );                                           //  send HTTP status code header
			die( "Invalid request" );
		}
		$image		= getimagesize( $this->basePath.$imagePath );
		$mimetype	= image_type_to_mime_type( $image[2] );
		if( $embeddedInHtml ){
			$content	= base64_encode( file_get_contents( $this->basePath.$imagePath ) );
			$source		= "data:".$mimetype.";base64,".$content;
			$page		= new HtmlPage();
			$page->addBody( HtmlTag::create( 'img', NULL, ['src' => $source] ) );
			print( $page->build() );
			exit;
		}
		header( 'Content-Type: '.$mimetype );
		print( FileReader::load( $this->basePath.$imagePath ) );
		exit;
	}

	protected function __onInit(): void
	{
		$this->request		= $this->env->getRequest();
		$this->session		= $this->env->getSession();
		$this->messenger	= $this->env->getMessenger();
		$this->frontend		= Logic_Frontend::getInstance( $this->env );
		$this->moduleConfig	= $this->env->getConfig()->getAll( 'module.manage_content_images.', TRUE );
		$this->extensions	= preg_split( "/\s*,\s*/", $this->moduleConfig->get( 'extensions' ) );
		$pathIgnore			= trim( $this->moduleConfig->get( 'path.ignore' ) );

		$words				= (object) $this->getWords( 'msg' );
		$this->basePath		= $this->frontend->getPath().$this->moduleConfig->get( 'path.images' );
		$this->baseUri		= $this->frontend->getUri().$this->moduleConfig->get( 'path.images' );
		if( $this->moduleConfig->get( 'path.images' ) === "auto" ){
			$this->basePath	= $this->frontend->getPath( 'path.images' );
//			$this->baseUri	= $this->frontend->getUri().$this->moduleConfig->get( 'path.images' );
		}
		if( !file_exists( $this->basePath ) ){
			if( realpath( $this->frontend->getPath() ) === realpath( $this->env->uri ) )
				mkdir( $this->basePath );
			else
				$this->messenger->noteFailure( $words->errorBasePathInvalid, $this->basePath );
		}
		if( file_exists( $this->basePath ) ){
			$this->folders	= ['' => '.'];
			foreach( RecursiveFolderLister::getFolderList( $this->basePath ) as $entry ){
				$path	= substr( $entry->getPathname(), strlen( $this->basePath ) );
				if( !( $pathIgnore && preg_match( $pathIgnore, $path ) ) )
					$this->folders[]	= './'.$path;
			}
			natcasesort( $this->folders );
		}
		$this->imagePath	= $this->session->get( 'filter_manage_content_image_path', '' );
		$this->thumbnailer	= new View_Helper_Thumbnailer( $this->env, 120, 80 );

//		$path	= trim( $this->env->getRequest()->get( 'path' ) );
//		$path	= str_replace( "../", "", base64_decode( $path ) );
//		$path	= strlen( trim( $path ) ) ? trim( $path ) : ".";
		$this->addData( 'path', $this->imagePath );
		$this->addData( 'basePath', $this->basePath );
		$this->addData( 'folders', $this->folders );
		$this->addData( 'extensions', $this->extensions );
		$this->addData( 'frontend', $this->frontend );
		$this->addData( 'moduleConfig', $this->moduleConfig );
		$this->addData( 'helperThumbnailer', $this->thumbnailer );

		$canActions	= [
			'addFolder',
			'addImage',
			'editFolder',
			'editImage',
			'process',
			'removeFolder',
			'removeImage',
			'scale',
		];
		$rights	= $this->env->getAcl()->getControllerActionRightsAsDictionary( 'manage/content/image', $canActions );
		foreach( $canActions as $canAction )
			$this->addData( 'can'.ucfirst( $canAction ), $rights[$canAction] );
	}

	/**
	 *	Redirects to folder if file is not existing.
	 *	@param		string		$filePath
	 *	@return		void
	 */
	protected function checkFile( string $filePath ): void
	{
		if( '' === $filePath || !is_file( $this->basePath.$filePath ) ){
			$words		= (object) $this->getWords( 'msg' );
			$this->messenger->noteError( $words->errorImageNotExisting, $filePath );
			$this->restart( '?path='.dirname( $filePath ), TRUE );
		}
	}

	/**
	 *	Redirects to index if folder is not existing.
	 *	@param		string		$folderPath
	 *	@return		void
	 */
	protected function checkFolder( string $folderPath ): void
	{
		if( !file_exists( $this->basePath.$folderPath ) ){
			$words		= (object) $this->getWords( 'msg' );
			$this->messenger->noteError( $words->errorFolderNotExisting, $folderPath );

			if( $folderPath === $this->imagePath )
				$this->setPathFromHash( base64_encode( './' ) );
			$this->restart( NULL, TRUE );
		}
	}

	/**
	 *	Returns decoded path of image or empty string if path is not allowed.
	 *	@param		string		$imageHash
	 *	@return		string
	 */
	protected function getImagePathFromHash( string $imageHash ): string
	{
		$imagePath	= base64_decode( $imageHash );
		return $this->isAllowedPath( $imagePath ) ? $imagePath : '';
	}

	/**
	 *	Indicates whether a file name is allowed for images.
	 *	The extension must be configured as accepted and the file must not be executable by the web server.
	 *	@param		string		$fileName
	 *	@param		bool		$anyExtension		Flag: accept all not executable extensions, for files already existing
	 *	@return		bool
	 */
	protected function isAllowedFileName( string $fileName, bool $anyExtension = FALSE ): bool
	{
		if( '' === $fileName || basename( $fileName ) !== $fileName || Logic_Upload::isExecutableFileName( $fileName ) )
			return FALSE;
		$extension	= strtolower( pathinfo( $fileName, PATHINFO_EXTENSION ) );
		return $anyExtension || in_array( $extension, array_map( 'strtolower', $this->extensions ), TRUE );
	}

	/**
	 *	Indicates whether a path stays within the folder of images.
	 *	Does not resolve links, since folders and images can be linked.
	 *	@param		string		$path
	 *	@return		bool
	 */
	protected function isAllowedPath( string $path ): bool
	{
		return !str_contains( $path, "\0" ) && !in_array( '..', explode( '/', str_replace( '\\', '/', $path ) ), TRUE );
	}

	/**
	 *	@param		string		$folderHash
	 *	@return		string
	 */
	protected function setPathFromHash( string $folderHash ): string
	{
		$folderHash	= trim( $folderHash );
		if( '' !== trim( $folderHash ) ){
			/** @var string $path */
			$path		= str_replace( "../", "", base64_decode( $folderHash ) );
			if( $this->isAllowedPath( $path ) && is_dir( $this->basePath.$path ) ){
				$this->session->set( 'filter_manage_content_image_path', $path );
				$this->imagePath = $path;
				$this->addData( 'path', $path );
			}
//			$this->checkFolder( $path );
/*			if( !file_exists( $this->basePath.$path ) ){
				$this->messenger->noteError( $words->errorPathNotExisting, $this->imagePath, dirname( $path ) );
				$this->restart( NULL, TRUE );
			}*/
		}
		return $this->imagePath;
	}
}
