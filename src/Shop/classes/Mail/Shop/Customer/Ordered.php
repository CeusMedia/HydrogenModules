<?php /** @noinspection PhpMultipleClassDeclarationsInspection */

class Mail_Shop_Customer_Ordered extends Mail_Shop_Abstract
{
	/**
	 *	@return		static
	 *	@throws		RangeException
	 *	@throws		InvalidArgumentException
	 *	@throws		ReflectionException
	 *	@throws		\Psr\SimpleCache\InvalidArgumentException
	 */
	protected function generate(): static
	{
		$wordsMail	= (object) $this->words['mail-customer-ordered'];
		$this->setSubject( $this->renderSubject( $wordsMail->subject ) );
		$this->setText( $this->renderText() );
		$this->setHtml( $this->renderHtml() );
		return $this;
	}

	/**
	 *	Extends template data by optional content for the bottom of the mail, like legal notices.
	 *	To be provided by app modules as locale files mail/shop/customer/ordered.bottom.(html|txt).
	 *	@param		int			$outputFormat
	 *	@return		array
	 *	@throws		\Psr\SimpleCache\InvalidArgumentException
	 *	@throws		ReflectionException
	 */
	protected function getContentTemplateData( int $outputFormat ): array
	{
		$data		= parent::getContentTemplateData( $outputFormat );
		$extension	= View_Helper_Shop_CartPositions::OUTPUT_HTML === $outputFormat ? 'html' : 'txt';
		$fileBottom	= 'mail/shop/customer/ordered.bottom.'.$extension;
		$data['panelBottom']	= '';
		if( file_exists( $this->env->getLanguage()->getLanguagePath().$fileBottom ) )
			$data['panelBottom']	= $this->loadContentFile( $fileBottom, $data );
		return $data;
	}

	/**
	 *	Renders content of HTML Mail.
	 *	@return		string
	 *	@throws		RuntimeException		if collecting data for template or rendering failed
	 */
	protected function renderHtml(): string
	{
		try{
			$templateFile	= 'mail/shop/customer/ordered.html';
			$outputFormat	= View_Helper_Shop_CartPositions::OUTPUT_HTML;
			$templateData	= $this->getContentTemplateData( $outputFormat );
			return $this->loadContentFile( $templateFile, $templateData );
		}
		catch( Throwable $e ){
			$this->env->getLog()->logException( $e );
			throw new RuntimeException( 'Rendering mail template failed', 0, $e );
		}
	}

	/**
	 *	Renders content of plain text mail.
	 *	@return		string
	 *	@throws		RuntimeException		if collecting data for template or rendering failed
	 */
	public function renderText(): string
	{
		try{
			$templateFile	= 'mail/shop/customer/ordered.txt';
			$outputFormat	= View_Helper_Shop_CartPositions::OUTPUT_TEXT;
			$templateData	= $this->getContentTemplateData( $outputFormat );
			return $this->loadContentFile( $templateFile, $templateData );
		}
		catch( Throwable $e ){
			$this->env->getLog()->logException( $e );
			throw new RuntimeException( 'Rendering mail template failed', 0, $e );
		}
	}
}

class Mail_Shop_Order_Customer extends Mail_Shop_Customer_Ordered
{
}
