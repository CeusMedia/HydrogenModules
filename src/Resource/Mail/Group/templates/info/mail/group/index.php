<?php
use CeusMedia\Common\UI\HTML\Elements as HtmlElements;
use CeusMedia\Common\UI\HTML\Tag as HtmlTag;

/** @var array<array<string,string>> $words */

$wf				= (object) $words['facts'];
$w				= (object) $words['index'];

/** @var array<object> $groups */

$iconJoin		= HtmlTag::create( 'i', '', ['class' => 'fa fa-fw fa-sign-in'] );
$iconRegister	= HtmlTag::create( 'i', '', ['class' => 'fa fa-fw fa-bell-o'] );
$iconUnregister	= HtmlTag::create( 'i', '', ['class' => 'fa fa-fw fa-sign-out'] );

$list	= HtmlTag::create( 'div', $w->noEntries, ['class' => 'alert alert-info'] );
if( $groups ){
	$list	= [];
	foreach( $groups as $group ){
		$labelMessages	= sprintf( $group->messages == 1 ? $wf->messagesOne : $wf->messagesMany, $group->messages );
		$labelMembers	= sprintf( $group->members == 1 ? $wf->membersOne : $wf->membersMany, $group->members );
		$description	= $group->description ? nl2br( htmlentities( $group->description, ENT_QUOTES, 'UTF-8' ) ) : '<em class="muted">'.$wf->noDescription.'</em>';
		$participation	= HtmlTag::create( 'abbr', $words['types'][$group->type], ['title' => $words['types-description'][$group->type]] );
		$address		= HtmlTag::create( 'kbd', $group->address );
		$facts			= HtmlTag::create( 'small', join( '&nbsp;&nbsp;|&nbsp;&nbsp;', [
			$labelMessages,
			$labelMembers,
			$wf->labelParticipation.': '.$participation,
			$wf->labelAddress.': '.$address,
		] ), ['class' => "not-muted"] );

		$title		= HtmlTag::create( 'a', htmlentities( $group->title, ENT_QUOTES, 'UTF-8' ), ['href' => './info/mail/group/view/'.$group->mailGroupId] );
		$subtitle	= strlen( trim( $group->subtitle ?? '' ) ) ? HtmlTag::create( 'strong', htmlentities( $group->subtitle, ENT_QUOTES, 'UTF-8' ) ).'<br/>' : '';

		$buttons	= [];
		if( in_array( $group->type, [Model_Mail_Group::TYPE_AUTOJOIN, Model_Mail_Group::TYPE_JOIN, Model_Mail_Group::TYPE_REGISTER] ) )
			$buttons[]	= HtmlTag::create( 'a', $iconJoin.'&nbsp;'.$w->buttonJoin, [
				'href'	=> './info/mail/group/join/'.$group->mailGroupId,
				'class'	=> 'btn not-btn-small btn-primary',
			] );
		$buttons[]	= HtmlTag::create( 'a', $iconUnregister.'&nbsp;'.$w->buttonLeave, [
			'href'	=> './info/mail/group/leave/'.$group->mailGroupId,
			'class'	=> 'btn not-btn-small btn-inverse',
		] );
		$type	= HtmlTag::create( 'abbr', $words['types'][$group->type], ['title' => $words['types-description'][$group->type]] );
		$list[]	= HtmlTag::create( 'tr', [
			HtmlTag::create( 'td', $title.'<br/>'.$subtitle.$facts ),
			HtmlTag::create( 'td', join( ' ', $buttons ), ['style' => 'text-align: right'] ),
		] );
	}
	$colgroup	= HtmlElements::ColumnGroup( ['', '240px'] );
	$tbody	= HtmlTag::create(' tbody', $list );
	$list	= HtmlTag::create( 'table', [$colgroup, $tbody], ['class' => 'table table-striped table-fixed'] );
}

$buttonbar	= '';
if( $filterPages > 1 ){
	$pagination	= new \CeusMedia\Bootstrap\PageControl( './info/mail/group', $filterPage, $filterPages );
	$buttonbar	= HtmlTag::create( 'div', [
		$pagination,
	], ['class' => 'buttonbar'] );
}


$panelList	= HtmlTag::create( 'div', [
	HtmlTag::create( 'h3', $w->heading ),
	HtmlTag::create( 'div', [
		$list,
		$buttonbar,
	], ['class' => 'content-panel-inner'] ),
], ['class' => 'content-panel'] );

return $panelList;
