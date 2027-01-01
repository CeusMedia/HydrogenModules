<?php /** @noinspection PhpMultipleClassDeclarationsInspection */

use CeusMedia\Common\UI\HTML\Elements as HtmlElements;
use CeusMedia\Common\UI\HTML\Tag as HtmlTag;
use CeusMedia\HydrogenFramework\Environment\Web as WebEnvironment;

/** @var WebEnvironment $env */
/** @var array<array<string,string>> $words */
/** @var object $template */
/** @var string $appUrl */
/** @var string $appPath */
/** @var string $buttonList */

$iconOpen		= HtmlTag::create( 'i', '', ['class' => "fa fa-fw fa-folder-open"] );
$iconView		= HtmlTag::create( 'i', '', ['class' => "fa fa-fw fa-eye"] );
$iconExists		= HtmlTag::create( 'i', '', ['class' => "fa fa-fw fa-2x fa-check"] );
$iconMissing	= HtmlTag::create( 'i', '', ['class' => "fa fa-fw fa-2x fa-warning"] );
$iconRemove		= HtmlTag::create( 'i', '', ['class' => "fa fa-fw fa-remove"] );

$modalImage		= new View_Helper_Input_Resource( $env );
$modalImage->setModalId( 'modal-admin-mail-template-select-image' );
$modalImage->setInputId( 'input_template_image' );
$trigger	= new View_Helper_Input_ResourceTrigger( $env );
$trigger->setLabel( $iconOpen );
$trigger->setModalId( 'modal-admin-mail-template-select-image' );
$trigger->setInputId( 'input_template_image' );

$listImages	= '<div class="alert alert-warning"><em class="muted">'.$words['edit-image-list']['empty'].'</em></div>';
if( $template->images ){
	$list	= [];
	$items	= str_starts_with( $template->images, '[' )											//  JSON or (older) comma separated list
		? json_decode( $template->images, TRUE )
		: preg_split( '/\s*,\s*/', $template->images );
	foreach( $items as $nr => $item ){
		$image		= '';
		$rowClass	= 'error';
		$buttonOpen	= HtmlTag::create( 'button', $iconView, [
			'type'		=> 'button',
			'class'		=> 'btn btn-info disabled',
			'title'		=> $words['edit-image-list']['titleMissing'],
			'disabled'	=> 'disabled',
		] );
		if( file_exists( $appPath.$item ) ){
			$image		= HtmlTag::create(' img', NULL, [
				'src' 	=> $appUrl.$item,
				'style'	=> 'max-height: 40px',
			] );
			$image		= HtmlTag::create(' a', $image, [
				'href'		=> $appUrl.$item,
				'title'		=> $words['edit-image-list']['titleView'],
				'target'	=> '_blank',
			] );
			$rowClass	= 'success';
			$buttonOpen	= HtmlTag::create( 'a', $iconView, [
				'href'		=> $appUrl.$item,
				'class'		=> 'btn btn-info',
				'title'		=> $words['edit-image-list']['titleView'],
				'target'	=> '_blank',
			] );
		}
		$itemFile		= HtmlTag::create( 'big', pathinfo( $item, PATHINFO_BASENAME ) );
		$itemPath		= HtmlTag::create( 'small', pathinfo( $item, PATHINFO_DIRNAME ), ['class' => 'not-muted'] );
		$buttonRemove	= HtmlTag::create( 'a', $iconRemove, [
			'class'	=> 'btn btn-inverse pull-right',
			'href'	=> './admin/mail/template/removeImage/'.$template->mailTemplateId.'/'.base64_encode( $item ),
			'title'	=> $words['edit-image-list']['titleRemove'],
		] );
		$buttons	= HtmlTag::create( 'div', [
			$buttonOpen,
			$buttonRemove,
		], ['class' => 'btn-group'] );
		$list[]	= HtmlTag::create( 'tr', [
			HtmlTag::create( 'td', $image ),
			HtmlTag::create( 'td', '<strong><kbd>image'.( $nr + 1).'</kbd></strong>' ),
			HtmlTag::create( 'td', $itemFile.'<br/>'.$itemPath ),
			HtmlTag::create( 'td', $buttons, ['style' => 'text-align: right'] ),
		], ['class' => $rowClass] );
	}
	$listImages	= HtmlTag::create( 'table', [
		HtmlElements::ColumnGroup( [
			'120px',
			'100px',
			'',
			'120px'
		] ),
		HtmlTag::create( 'thead', HtmlElements::TableHeads( [
			$words['edit-image-list']['headImage'],
			$words['edit-image-list']['headId'],
			$words['edit-image-list']['headPath'],
			$words['edit-image-list']['headActions'],
		] ) ),
		HtmlTag::create( 'tbody', $list ),
	], [
		'class'	=> 'table table-fixed table-striped',
	] );
}

return '
<div class="row-fluid">
	<div class="span12">
		<div class="content-panel">
			<h4>'.$words['edit-image-list']['heading'].'</h4>
			<div class="content-panel-inner">
				'.$listImages.'
				'.HtmlTag::create( 'div', $buttonList, ['class' => 'buttonbar'] ).'
			</div>
		</div>
	</div>
</div>
<div class="row-fluid">
	<div class="span6">
		<div class="content-panel">
			<h4>'.$words['edit-image-add']['heading'].'</h4>
			<div class="content-panel-inner">
				<form action="./admin/mail/template/edit/'.$template->mailTemplateId.'" method="post" class="not-form-changes-auto">
					<div class="row-fluid">
						<div class="span8">
							<label for="input_template_image">'.$words['edit-image-add']['labelPath'].'</label>
							<input type="text" name="template_image" id="input_template_image" class="span12" required="required"/>
						</div>
						<div class="span4">
							<label>&nbsp;</label>
							<div class="btn-group">
								'.$trigger.'
								<button type="submit" name="save" class="btn btn-primary"><i class="fa fa-fw fa-check"></i> '.$words['edit-image-add']['buttonSave'].'</button>
							</div>
						</div>
					</div>
				</form>
			</div>
		</div>
	</div>
</div>'.$modalImage;
