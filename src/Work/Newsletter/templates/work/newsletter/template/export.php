<?php /** @noinspection PhpMultipleClassDeclarationsInspection */

use CeusMedia\Common\UI\HTML\Tag as HtmlTag;
use CeusMedia\HydrogenFramework\Environment;
use CeusMedia\HydrogenFramework\View;

/** @var Environment $env */
/** @var View $view */
/** @var object $words */
/** @var object $template */

$w		= (object) $words['export'];

$iconCancel		= HtmlTag::create( 'i', '', ['class' => 'fa fa-fw fa-arrow-left'] );
$iconExport		= HtmlTag::create( 'i', '', ['class' => 'fa fa-fw fa-download'] );

return '
<div class="content-panel">
	<h3>'.$w->heading.'</h3>
	<div class="content-panel-inner">
		<div class="row-fluid">
			<div class="span12">
				<form action="./work/newsletter/template/export/'.$template->newsletterTemplateId.'" method="post">
					<div class="row-fluid">
						<div class="span8">
							<div class="row-fluid">
								<div class="span6">
									<label for="input_title" class="mandatory">'.$w->labelTitle.'</label>
									'.HtmlTag::create( 'input', NULL, [
										'name'		=> 'title',
										'type'		=> 'text',
										'id'		=> 'input_title',
										'class'		=> 'span12',
										'value'		=> htmlentities( $template->title, ENT_QUOTES, 'UTF-8' ),
										'required'	=> 'required',
									] ).'
								</div>
								<div class="span2">
									<label for="input_version">'.$w->labelVersion.'</label>
									'.HtmlTag::create( 'input', NULL, [
										'type'		=> 'text',
										'name'		=> 'version',
										'id'		=> 'input_version',
										'class'		=> 'span12',
										'value'		=> 1,
									] ).'
								</div>
								<div class="span2">
									<label for="input_license">'.$w->labelLicense.'</label>
									'.HtmlTag::create( 'input', NULL, [
										'type'		=> 'text',
										'name'		=> 'license',
										'id'		=> 'input_license',
										'class'		=> 'span12',
										'value'		=> '',
									] ).'
								</div>
							</div>
							<hr/>
							<h4>'.$w->headingSender.'</h4>
							<div class="row-fluid">
								<div class="span6">
									<label for="input_senderName" class="mandatory">'.$w->labelSenderName.'</label>
									'.HtmlTag::create( 'input', NULL, [
										'type'		=> 'text',
										'name'		=> 'senderName',
										'id'		=> 'input_senderName',
										'class'		=> 'span12',
										'value'		=> htmlentities( $template->senderName, ENT_QUOTES, 'UTF-8' ),
										'required'	=> 'required',
									] ).'
								</div>
								<div class="span6">
									<label for="input_senderAddress" class="mandatory">'.$w->labelSenderAddress.'</label>
									'.HtmlTag::create( 'input', NULL, [
										'type'		=> 'text',
										'name'		=> 'senderAddress',
										'id'		=> 'input_senderAddress',
										'class'		=> 'span12',
										'value'		=> htmlentities( $template->senderAddress, ENT_QUOTES, 'UTF-8' ),
									] ).'
								</div>
							</div>
							<hr/>
							<h4>'.$w->headingAuthor.'</h4>
							<div class="row-fluid">
								<div class="span6">
									<label for="input_authorName">'.$w->labelAuthorName.'</label>
									'.HtmlTag::create( 'input', NULL, [
										'type'		=> 'text',
										'name'		=> 'authorName',
										'id'		=> 'input_authorName',
										'class'		=> 'span12',
										'value'		=> htmlentities( $template->authorName, ENT_QUOTES, 'UTF-8' ),
									] ).'
								</div>
								<div class="span6">
									<label for="input_authorEmail">'.$w->labelAuthorEmail.'</label>
									'.HtmlTag::create( 'input', NULL, [
										'type'		=> 'text',
										'name'		=> 'authorEmail',
										'id'		=> 'input_authorEmail',
										'class'		=> 'span12',
										'value'		=> htmlentities( $template->authorEmail, ENT_QUOTES, 'UTF-8' ),
									] ).'
								</div>
							</div>
							<div class="row-fluid">
								<div class="span6">
									<label for="input_authorCompany">'.$w->labelAuthorCompany.'</label>
									'.HtmlTag::create( 'input', NULL, [
										'type'		=> 'text',
										'name'		=> 'authorCompany',
										'id'		=> 'input_authorCompany',
										'class'		=> 'span12',
										'value'		=> htmlentities( $template->authorCompany, ENT_QUOTES, 'UTF-8' ),
									] ).'
								</div>
								<div class="span6">
									<label for="input_authorUrl">'.$w->labelAuthorUrl.'</label>
									'.HtmlTag::create( 'input', NULL, [
										'type'		=> 'text',
										'name'		=> 'authorUrl',
										'id'		=> 'input_authorUrl',
										'class'		=> 'span12',
										'value'		=> htmlentities( $template->authorUrl, ENT_QUOTES, 'UTF-8' ),
									] ).'
								</div>
							</div>
						</div>
						<div class="span4">
							<label for="input_imprint">'.$w->labelImprint.'</label>
							'.HtmlTag::create( 'textarea', htmlentities( $template->imprint, ENT_QUOTES, 'UTF-8' ), [
								'name'		=> 'imprint',
								'id'		=> 'input_imprint',
								'class'		=> 'span12',
								'rows'		=> 11,
							] ).'
						</div>
					</div>
					<div class="buttonbar">
						'.HtmlTag::create( 'a', $iconCancel.'&nbsp;'.$w->buttonCancel, [
							'href'		=> './work/newsletter/template/edit/'.$template->newsletterTemplateId,
							'class'		=> 'btn',
						] ).'
						'.HtmlTag::create( 'button', $iconExport.'&nbsp;'.$w->buttonSave, [
							'type'		=> 'submit',
							'name'		=> 'save',
							'class'		=> 'btn btn-primary',
						] ).'
					</div>
				</form>
			</div>
		</div>
	</div>
</div>';
