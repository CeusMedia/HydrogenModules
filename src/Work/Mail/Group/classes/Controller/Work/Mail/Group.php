<?php

use CeusMedia\Common\ADT\Collection\Dictionary;
use CeusMedia\Common\Net\HTTP\Request;
use CeusMedia\HydrogenFramework\Controller;
use CeusMedia\HydrogenFramework\Environment\Resource\Messenger as MessengerResource;

class Controller_Work_Mail_Group extends Controller
{
	protected Request $request;
	protected Dictionary $session;
	protected MessengerResource $messenger;
	protected Model_Mail_Group $modelGroup;
	protected Model_Mail_Group_Member $modelMember;
	protected Model_Mail_Group_Role $modelRole;
	protected Model_Mail_Group_Server $modelServer;
	protected Model_Mail_Group_Action $modelAction;
	protected Model_User $modelUser;
	protected Logic_Mail_Group $logicGroup;
	protected Logic_Mail $logicMail;
	protected object $words;

	public function add(): void
	{
		if( $this->request->has( 'save' ) ){
			$title		= trim( $this->request->get( 'title' ) );
			$address	= trim( $this->request->get( 'address' ) );
			if( $this->modelGroup->getByIndex( 'title', $title ) ){
				$this->messenger->noteError( $this->words->errorTitleExists, htmlentities( $title, ENT_QUOTES, 'UTF-8' ) );
				$this->restart( 'add', TRUE );
			}
			if( $this->modelGroup->getByIndex( 'address', $address ) ){
				$this->messenger->noteError( $this->words->errorAddressExists, htmlentities( $address, ENT_QUOTES, 'UTF-8' ) );
				$this->restart( 'add', TRUE );
			}
			$data		= [
				'mailGroupServerId'	=> 1,
				'defaultRoleId'		=> $this->request->get( 'roleId' ),
				'status'			=> $this->request->get( 'status' ),
				'managerId'			=> $this->request->get( 'managerId' ),
				'type'				=> $this->request->get( 'type' ),
				'visibility'		=> $this->request->get( 'visibility' ),
				'title'				=> $title,
				'address'			=> $address,
				'password'			=> trim( $this->request->get( 'password' ) ),
				'description'		=> $this->request->get( 'description' ),
				'bounce'			=> '',
				'createdAt'			=> time(),
				'modifiedAt'		=> time(),
			];
			$groupId	= $this->modelGroup->add( $data );
			$this->messenger->noteSuccess( $this->words->successAdded );
			$this->restart( 'edit/'.$groupId, TRUE );
		}
		$this->addData( 'servers', $this->modelServer->getAll() );
		/** @var array<Entity_User> $users */
		$users		= $this->modelUser->getAll( ['status' => '> 0'], ['username' => 'ASC'] );
		$this->addData( 'users', $users );
		$roles		= $this->modelRole->getAll( [], ['rank' => 'ASC'] );
		$this->addData( 'roles', $roles );
	}

	public function addMember( $groupId ): void
	{
		$title		= $this->request->get( 'title' );
		$address	= $this->request->get( 'address' );

		$invite		= $this->request->has( 'invite' );
		$quiet		= $this->request->has( 'quiet' );

		$status		= Model_Mail_Group_Member::STATUS_ACTIVATED;
		if( $invite )
			$status		= Model_Mail_Group_Member::STATUS_REGISTERED;

		$memberId	= $this->modelMember->add( [
			'mailGroupId'	=> $groupId,
			'roleId'		=> $this->request->get( 'roleId' ),
			'status'		=> $status,				//$this->request->get( 'status' ),
			'title'			=> $title,
			'address'		=> $address,
			'createdAt'		=> time(),
			'modifiedAt'	=> time(),
		] );
		if( !$quiet && !$invite )																//  invited members: hook of confirmation informs members
			$action	= $this->logicGroup->registerMemberAction( 'informAfterFirstActivate', $groupId, $memberId, '' );
		if( $invite ){
			$action	= $this->logicGroup->registerMemberAction( 'confirmAfterJoin', $groupId, $memberId, '' );
			$mailData	= [
				'group'		=> $this->checkGroupId( $groupId ),
				'member'	=> $this->modelMember->get( $memberId ),
				'action'	=> $action,
			];
			$mail		= new Mail_Info_Mail_Group_Member_Invited( $this->env, $mailData );
		}
		else{
			$mailData	= [
				'group'		=> $this->checkGroupId( $groupId ),
				'member'	=> $this->modelMember->get( $memberId ),
			];
			$mail		= new Mail_Info_Mail_Group_Member_Added( $this->env, $mailData );
		}
		$receiver	= (object) [
			'username'	=> $title,
			'email'		=> $address
		];
		$language	= $this->env->getLanguage()->getLanguage();
		$this->logicMail->appendRegisteredAttachments( $mail, $language );
		$this->logicMail->handleMail( $mail, $receiver, $language );
		$this->restart( 'edit/'.$groupId, TRUE );
	}

	public function edit( $groupId ): void
	{
		$group	= $this->checkGroupId( $groupId );
		if( $this->request->has( 'save' ) ){
			$title		= trim( $this->request->get( 'title' ) );
			$address	= trim( $this->request->get( 'address' ) );
			if( $this->modelGroup->getAll( ['title' => $title, 'mailGroupId' => '!= '.$groupId] ) ){
				$this->messenger->noteError( $this->words->errorTitleExists, htmlentities( $title, ENT_QUOTES, 'UTF-8' ) );
				$this->restart( 'edit/'.$groupId, TRUE );
			}
			if( $this->modelGroup->getAll( ['address' => $address, 'mailGroupId' => '!= '.$groupId] ) ){
				$this->messenger->noteError( $this->words->errorAddressExists, htmlentities( $address, ENT_QUOTES, 'UTF-8' ) );
				$this->restart( 'edit/'.$groupId, TRUE );
			}
			$data		= [
				'mailGroupServerId'	=> 1,
				'defaultRoleId'		=> $this->request->get( 'roleId' ),
				'status'			=> $this->request->get( 'status' ),
				'managerId'			=> $this->request->get( 'managerId' ),
				'type'				=> $this->request->get( 'type' ),
				'visibility'		=> $this->request->get( 'visibility' ),
				'title'				=> $title,
				'address'			=> $address,
				'description'		=> $this->request->get( 'description' ),
				'createdAt'			=> time(),
				'modifiedAt'		=> time(),
			];
			if( strlen( trim( $this->request->get( 'password' ) ) ) )
				$data['password']	= trim( $this->request->get( 'password' ) );
			$this->modelGroup->edit( $groupId, $data );
			$this->messenger->noteSuccess( $this->words->successSaved );
			$this->restart( 'edit/'.$groupId, TRUE );
		}
		$this->addData( 'servers', $this->modelServer->getAll() );
		$this->addData( 'group', $group );
		/** @var array<Entity_User> $users */
		$users		= $this->modelUser->getAll( ['status' => '> 0'], ['username' => 'ASC'] );
		$this->addData( 'users', $users );
		$members	= $this->modelMember->getAll( ['mailGroupId' => $groupId], ['title' => 'ASC'] );
		$this->addData( 'members', $members );
		$roles		= $this->modelRole->getAll( [], ['rank' => 'ASC'] );
		$this->addData( 'roles', $roles );
	}

	public function index(): void
	{
		$groups		= $this->modelGroup->getAll();
		foreach( $groups as $group )
			$group->members		= $this->modelMember->getAll(
				 ['mailGroupId' => $group->mailGroupId],
				 [],
				 []
			);
		$this->addData( 'groups', $groups );
	}

	public function removeMember( $mailGroupId, $mailGroupMemberId ): void
	{
		$member	= $this->checkMemberId( $mailGroupMemberId );
		$this->modelMember->remove( $mailGroupMemberId );
		$this->restart( 'edit/'.$mailGroupId, TRUE );
	}

	public function editMember( $mailGroupId, $mailGroupMemberId ): void
	{
		$member	= $this->checkMemberId( $mailGroupMemberId );
		$this->modelMember->edit( $mailGroupMemberId, [
			'address'		=> $this->request->get( 'address' ),
			'title'			=> $this->request->get( 'title' ),
			'roleId'		=> $this->request->get( 'roleId' ),
			'modifiedAt'	=> time(),
		] );
		$this->restart( 'edit/'.$mailGroupId, TRUE );
	}

	public function setMemberStatus( $mailGroupId, $mailGroupMemberId, $status ): void
	{
		$group		= $this->checkGroupId( $mailGroupId );
		$member		= $this->checkMemberId( $mailGroupMemberId );
		$message	= '';
		if( $this->logicGroup->setMemberStatus( $mailGroupId, $mailGroupMemberId, $status ) ){
			if( $status == Model_Mail_Group_Member::STATUS_ACTIVATED )
				$message	= $this->words->successMemberActivated;
			else if( $status == Model_Mail_Group_Member::STATUS_DEACTIVATED )
				$message	= $this->words->successMemberDeactivated;
			else if( $status == Model_Mail_Group_Member::STATUS_REJECTED )
				$message	= $this->words->successMemberRejected;
			if( $message )
				$this->messenger->noteSuccess( $message );
		}
		$this->restart( 'edit/'.$mailGroupId, TRUE );
	}

	protected function __onInit(): void
	{
		$this->request		= $this->env->getRequest();
		$this->session		= $this->env->getSession();
		$this->messenger	= $this->env->getMessenger();
		$this->words		= (object) $this->getWords( 'msg' );

		$this->modelGroup	= new Model_Mail_Group( $this->env );
		$this->modelMember	= new Model_Mail_Group_Member( $this->env );
		$this->modelRole	= new Model_Mail_Group_Role( $this->env );
		$this->modelAction	= new Model_Mail_Group_Action( $this->env );
		$this->modelServer	= new Model_Mail_Group_Server( $this->env );
		$this->modelUser	= new Model_User( $this->env );
		$this->logicGroup	= Logic_Mail_Group::getInstance( $this->env );
		$this->logicMail	= Logic_Mail::getInstance( $this->env );
	}

	/**
	 *	@param		int|string		$groupId
	 *	@param		bool			$strict
	 *	@return object|array|bool|float|int|string|null
	 */
	protected function checkGroupId( int|string $groupId, bool $strict = TRUE ): ?object
	{
		return $this->logicGroup->checkGroupId( $groupId, $strict );
	}

	protected function checkMemberId( int|string$memberId, bool $strict = TRUE ): object
	{
		return $this->logicGroup->checkMemberId( $memberId, $strict );
	}
}
