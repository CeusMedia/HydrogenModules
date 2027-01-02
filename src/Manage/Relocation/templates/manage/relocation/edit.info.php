<?php
use CeusMedia\Common\UI\HTML\Tag as HtmlTag;
use CeusMedia\HydrogenFramework\Environment\Web as WebEnvironment;

/** @var WebEnvironment $env */
/** @var array<string,array<string,string>> $words */
/** @var object $relocation */
/** @var string $urlService */
/** @var ?string $urlShortcut */

$w			= (object) $words['edit-info'];

$links		= [];

$linkTarget		= HtmlTag::create( 'a', $w->labelLinkTarget, [
	'href'		=> Model_Relocation::isValidUrl( $relocation->url ) ? $relocation->url : NULL,
	'target'	=> '_blank',
] );
$links[]	= HtmlTag::create( 'dd', $linkTarget );

$linkService	= HtmlTag::create( 'a', $w->labelLinkService, [
	'href'		=> $urlService,
	'target'	=> '_blank',
] );
$links[]	= HtmlTag::create( 'dd', $linkService );


if( $urlShortcut ){
	$linkServiceShort	= HtmlTag::create( 'a', $w->labelLinkShortcut, [
		'href'		=> $urlShortcut,
		'target'	=> '_blank',
	] );
	$links[]	= HtmlTag::create( 'dd', $linkServiceShort );
}

$links		= join( "\n", $links );

$helper		= new View_Helper_TimePhraser( $env );
$createdAt	= $helper->convert( $relocation->createdAt, TRUE, $w->prefixTimePhraser, $w->suffixTimePhraser );
$usedAt		= $helper->convert( $relocation->usedAt, TRUE, $w->prefixTimePhraser, $w->suffixTimePhraser );

return '
		<div class="content-panel">
			<h3>'.$w->heading.'</h3>
			<div class="content-panel-inner">
				<div class="row-fluid">
					<div class="span12">
						<dl class="dl-horizontal">
							<dt>'.$w->labelId.'</dt>
							<dd>'.$relocation->relocationId.'</dd>
							<dt>'.$w->labelLinks.'</dt>
							'.$links.'
							<dt>'.$w->labelViews.'</dt>
							<dd>'.$relocation->views.'</dd>
							<dt>'.$w->labelCreatedAt.'</dt>
							<dd>'.$createdAt.'</dd>
							<dt>'.$w->labelUsedAt.'</dt>
							<dd>'.$usedAt.'</dd>
						</dl>
					</div>
				</div>
			</div>
		</div>
';
