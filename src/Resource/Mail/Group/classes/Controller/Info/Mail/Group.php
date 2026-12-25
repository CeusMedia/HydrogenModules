<?php

use CeusMedia\Common\Net\HTTP\Request as HttpRequest;
use CeusMedia\Common\Net\HTTP\PartitionSession as HttpPartitionSession;
use CeusMedia\HydrogenFramework\Controller;
use CeusMedia\HydrogenFramework\Environment\Resource\Messenger as MessengerResource;

class Controller_Info_Mail_Group extends Controller
{
	protected HttpRequest $request;
	protected HttpPartitionSession $session;
	protected MessengerResource $messenger;
	protected Logic_Mail_Group $logic;
	protected Logic_Mail $logicMail;
	protected Model_Mail_Group $modelGroup;
	protected Model_Mail_Group_Member $modelMember;
	protected Model_Mail_Group_Action $modelAction;
	protected Model_User $modelUser;
	protected string $filterPrefix		= 'filter_info_mail_group_';
	protected int $defaultLimit		= 10;

	/**
	 *	@param		string		$actionId
	 *	@param		string		$hash
	 *	@return		void
	 */
	public function completeMemberAction( string $actionId, string $hash ): void
	{
		$action		= NULL;
		$uuidPattern	= '/^[0-9A-F]{8}-[0-9A-F]{4}-[0-9A-F]{4}-[0-9A-F]{4}-[0-9A-F]{12}$/i';
		if( ctype_digit( $actionId ) && 1 === preg_match( $uuidPattern, $hash ) ){				//  no lookup by hash: query builder would treat wildcards and operators in values
			$action	= $this->modelAction->get( (int) $actionId );
			if( $action && !hash_equals( strtoupper( $action->uuid ), strtoupper( $hash ) ) )
				$action	= NULL;
		}
		if( !$action ){
			$this->messenger->noteError( $this->getWords( 'msg' )['errorInvalidAction'] );
			$this->restart( );
		}
		if( Model_Mail_Group_Action::STATUS_REGISTERED !== (int) $action->status ){			//  handled or failed before
			$this->messenger->noteError( $this->getWords( 'msg' )['errorLinkExpired'] );
			$this->restart();
		}
		try{
			$payload	= ['action' => $action];
			$result		= $this->env->getModules()->callHookWithPayload(
				'MailGroupAction',
				$action->action,
				$this,
				$payload
			);
			if( $result )
				$this->modelAction->edit( $action->mailGroupActionId, [
					'status'		=> Model_Mail_Group_Action::STATUS_HANDLED,
					'modifiedAt'	=> time(),
				] );
			if( is_string( $result ) )
				$this->restart( $result );
		}
		catch( Exception $e ){
			$this->messenger->noteFailure( $e->getMessage() );
			$this->modelAction->edit( $action->mailGroupActionId, [
				'status'		=> Model_Mail_Group_Action::STATUS_FAILED,
				'modifiedAt'	=> time(),
			] );
		}
		$this->restart( NULL, TRUE );
	}

	public function filter( $reset = NULL ): void
	{
		if( $reset ){
			$this->session->remove( $this->filterPrefix.'page' );
			$this->session->remove( $this->filterPrefix.'limit' );
			$this->session->remove( $this->filterPrefix.'type' );
		}
		$this->session->remove( $this->filterPrefix.'page' );
		$this->session->set( $this->filterPrefix.'type', $this->request->get( 'type' ) );
		$this->restart( NULL, TRUE );
	}

	public function index( $page = NULL, $limit = NULL ): void
	{
		if( !is_null( $page ) && $page >= 0 )
			$this->session->set( $this->filterPrefix.'page', (int) $page );
		if( !is_null( $limit ) && $limit >= $this->defaultLimit )
			$this->session->set( $this->filterPrefix.'limit', (int) $limit );
		$page		= $this->session->get( $this->filterPrefix.'page' );
		$limit		= $this->session->get( $this->filterPrefix.'limit' );
		$filterType	= $this->session->get( $this->filterPrefix.'type' );

		$visibilities	= [Model_Mail_Group::VISIBILITY_PUBLIC];
		if( NULL !== $this->getCurrentUserId() )
			$visibilities[]	= Model_Mail_Group::VISIBILITY_INSIDE;
		$conditions	= [
			'status'		=> Model_Mail_Group::STATUS_ACTIVATED,
			'visibility'	=> $visibilities,
		];
		if( $filterType )
			$conditions['type']	= $filterType;
		$orders	= ['title' => 'ASC'];
		$limits	= [$limit, $page * $limit];
		$total	= $this->modelGroup->count( $conditions );
		$groups	= $this->modelGroup->getAll( $conditions, $orders, $limits );
		foreach( $groups as $group ){
			$group->members		= $this->logic->countGroupMembers( $group->mailGroupId );
			$group->messages	= $this->logic->countGroupMessages( $group->mailGroupId );
		}
		$this->addData( 'groups', $groups );
		$this->addData( 'filterLimit', $limit );
		$this->addData( 'filterPage', $page );
		$this->addData( 'filterPages', ceil( $total / $limit ) );
	}

	/**
	 *	@param		string|NULL		$groupId
	 *	@return		void
	 *	@throws		ReflectionException
	 */
	public function join( ?string $groupId = NULL ): void
	{
		if( $this->request->has( 'save' ) ){
			$address	= trim( $this->request->get( 'address' ) );
			$email		= trim( $this->request->get( 'email' ) );
			$name		= Logic_Mail_Group::sanitizeName( $this->request->get( 'name' ) );	//  name is used in mail headers
			$greeting	= trim( $this->request->get( 'message' ) );
			$registered	= FALSE;

			if( $groupId )
				$group		= $this->logic->getGroup( $groupId, TRUE, FALSE );
			else if( $address )
				$group		= $this->logic->getMailGroupFromAddress( $address, TRUE, FALSE );

			if( '' !== trim( $this->request->get( 'vt', '' ) ) )									//  honeypot field filled: bot, do nothing
				$this->restart( NULL, TRUE );
			if( !isset( $group ) || !$this->isGroupVisible( $group ) )							//  same message for invisible groups: do not reveal them
				$this->messenger->noteError( $this->getWords( 'msg' )['errorGroupNotFound'] );
			else if( !$this->request->get( 'accept' ) )											//  terms of use and privacy notice must be accepted
				$this->messenger->noteError( $this->getWords( 'msg' )['errorTermsNotAccepted'] );
			else if( !$this->isRequestAllowed() )
				$this->messenger->noteError( $this->getWords( 'msg' )['errorTooManyRequests'] );
			else if( Model_Mail_Group::TYPE_INVITE === (int) $group->type )						//  invite only: joining is done by manager invitation
				$this->messenger->noteError( $this->getWords( 'msg' )['errorGroupInviteOnly'] );
			else if( !Logic_Mail_Group::isValidAddress( $email ) )
				$this->messenger->noteError( $this->getWords( 'msg' )['errorEmailInvalid'] );
			else{
				$groupId 	= $group->mailGroupId;
				$member		= $this->logic->getGroupMemberByAddress( $group->mailGroupId, $email, FALSE, FALSE );
				if( !$member ){
					$memberId	= $this->modelMember->add( array(
						'mailGroupId'	=> $group->mailGroupId,
						'roleId'		=> $group->defaultRoleId,
						'status'		=> Model_Mail_Group_Member::STATUS_REGISTERED,
						'address'		=> $email,
						'title'			=> $name,
						'createdAt'		=> time(),
						'modifiedAt'	=> time(),
					) );
					$registered	= TRUE;
				}
				else{
					$memberId	= $member->mailGroupMemberId;
					if( $member->status == Model_Mail_Group_Member::STATUS_ACTIVATED )
						$this->messenger->noteError( $this->getWords( 'msg' )['errorAlreadyActive'] );
					else if( $member->status == Model_Mail_Group_Member::STATUS_CONFIRMED )
						$this->messenger->noteError( $this->getWords( 'msg' )['errorAlreadyRegistered'] );
					else if( in_array( (int) $member->status, [Model_Mail_Group_Member::STATUS_DEACTIVATED, Model_Mail_Group_Member::STATUS_ARCHIVED], TRUE ) )
						$this->messenger->noteError( $this->getWords( 'msg' )['errorAddressDeactivated'] );
					else if( Model_Mail_Group_Member::STATUS_REJECTED === (int) $member->status )
						$this->messenger->noteError( $this->getWords( 'msg' )['errorAddressRejected'] );
					else if( Model_Mail_Group_Member::STATUS_REGISTERED === (int) $member->status
						&& (int) $member->modifiedAt > time() - 3600 )									//  confirmation mail sent within last hour
						$this->messenger->noteError( $this->getWords( 'msg' )['errorJoinMailSentRecently'] );
					else if( in_array( (int) $member->status, [Model_Mail_Group_Member::STATUS_UNREGISTERED, Model_Mail_Group_Member::STATUS_REGISTERED], TRUE ) ){	//  registered: confirmation mail may be lost, send again
						$this->modelMember->edit( $memberId, [
							'roleId'		=> $group->defaultRoleId,
							'status'		=> Model_Mail_Group_Member::STATUS_REGISTERED,
							'title'			=> $name,
							'modifiedAt'	=> time(),
						] );
						$registered	= TRUE;
					}
				}
				if( $registered ){
					$action	= $this->logic->registerMemberAction( 'confirmAfterJoin', $groupId, $memberId, $greeting );

					$member	= $this->logic->getGroupMember( $memberId );
					$mail	= new Mail_Info_Mail_Group_Member_Joining( $this->env, [
						'member'	=> $member,
						'group'		=> $group,
						'action'	=> $action,
					] );
					$receiver	= (object) ['email' => $member->address];
					$language	= $this->env->getLanguage()->getLanguage();
					$this->logicMail->appendRegisteredAttachments( $mail, $language );
					$this->logicMail->sendMail( $mail, $receiver );
					$this->noteRequestMailSent();
					$this->messenger->noteSuccess( $this->getWords( 'msg' )['successJoinRequested'] );
					$this->session->set( $this->filterPrefix.'joinedMemberId', (string) $memberId );	//  allow to view joined page for this member only
					$this->restart( 'joined/'.$groupId.'/'.$memberId, TRUE );
				}
			}
		}
		$group = (int) $groupId > 0 ? $this->checkId( $groupId ) : NULL;
		$this->addData( 'group', $group );
		$this->addData( 'data', (object) $this->request->getAll() );
	}

	/**
	 *	@param		string		$groupId
	 *	@param		string		$memberId
	 *	@return		void
	 */
	public function joined( string $groupId, string $memberId ): void
	{
		$group	= $this->checkId( (int) $groupId );
		$member	= $this->logic->checkMemberId( (int) $memberId, FALSE );
		$isOwnJoin	= (string) $memberId === (string) $this->session->get( $this->filterPrefix.'joinedMemberId' );
		if( !$isOwnJoin || !$member || (int) $member->mailGroupId !== (int) $group->mailGroupId )	//  only show to user having just joined, so member addresses cannot be enumerated
			$this->restart( 'view/'.$group->mailGroupId, TRUE );
		$this->addData( 'group', $group );
		$this->addData( 'member', $member );
	}

	/**
	 *	@param		string|NULL		$groupId
	 *	@return		void
	 *	@throws		ReflectionException
	 *	@throws		\Psr\SimpleCache\InvalidArgumentException
	 */
	public function leave( ?string $groupId = NULL ): void
	{
		if( $this->request->has( 'save' ) ){
			$address	= trim( $this->request->get( 'address', '' ) );
			$email		= trim( $this->request->get( 'email', '' ) );
			$name		= trim( $this->request->get( 'name', '' ) );
			$greeting	= trim( $this->request->get( 'message', '' ) );
			$registered	= FALSE;

			if( $groupId )
				$group		= $this->logic->getGroup( $groupId, TRUE, FALSE );
			else if( $address )
				$group		= $this->logic->getMailGroupFromAddress( $address, TRUE, FALSE );

			if( '' !== trim( $this->request->get( 'vt', '' ) ) )									//  honeypot field filled: bot, do nothing
				$this->restart( NULL, TRUE );
			if( !isset( $group ) )
				$this->messenger->noteError( $this->getWords( 'msg' )['errorGroupNotFound'] );
			else if( !$this->isRequestAllowed() )
				$this->messenger->noteError( $this->getWords( 'msg' )['errorTooManyRequests'] );
			else if( !Logic_Mail_Group::isValidAddress( $email ) )
				$this->messenger->noteError( $this->getWords( 'msg' )['errorEmailInvalid'] );
			else{
				$groupId 	= $group->mailGroupId;
				$member		= $this->logic->getGroupMemberByAddress( $group->mailGroupId, $email, FALSE, FALSE );
				$leavableStatuses	= [																//  rejected, deactivated and archived members must not leave, so they cannot join again
					Model_Mail_Group_Member::STATUS_REGISTERED,
					Model_Mail_Group_Member::STATUS_CONFIRMED,
					Model_Mail_Group_Member::STATUS_ACTIVATED,
				];
				if( $member && in_array( (int) $member->status, $leavableStatuses, TRUE ) && !$this->hasRecentLeaveRequest( $member ) ){
					$memberId	= $member->mailGroupMemberId;
					$action	= $this->logic->registerMemberAction( 'deactivateAfterLeaving', $groupId, $memberId, $greeting );

					$mail	= new Mail_Info_Mail_Group_Member_Leaving( $this->env, [
						'member'	=> $member,
						'group'		=> $group,
						'action'	=> $action,
					] );
					$receiver	= (object) [
						'email'		=> $member->address,
						'username'	=> $member->title
					];
					$language	= $this->env->getLanguage()->getLanguage();
					$this->logicMail->appendRegisteredAttachments( $mail, $language );
					$this->logicMail->handleMail( $mail, $receiver, $language );
				}
				//  same answer and throttling in every case: do not reveal membership or status of address
				$this->noteRequestMailSent();
				$this->messenger->noteSuccess( $this->getWords( 'msg' )['successLeaveRequested'] );
				$this->restart( NULL, TRUE );
			}
		}
		$group = (int) $groupId > 0 ? $this->checkId( $groupId, TRUE, FALSE ) : NULL;		//  members of all groups can leave, links are sent by mail
		$this->addData( 'group', $group );
		$this->addData( 'groupId', (int) $groupId );
		$this->addData( 'data', (object) $this->request->getAll() );
	}

	/**
	 *	@param		string		$groupId
	 *	@return		void
	 */
	public function view( string $groupId ): void
	{
		$this->addData( 'group', $this->checkId( $groupId ) );
	}

	//  --  PROTECTED  --  //

	/**
	 *	@return		void
	 *	@throws		ReflectionException
	 */
	protected function __onInit(): void
	{
		$this->request		= $this->env->getRequest();
		$this->session		= $this->env->getSession();
		$this->messenger	= $this->env->getMessenger();
		$this->logic		= new Logic_Mail_Group( $this->env );
		$this->logicMail	= Logic_Mail::getInstance( $this->env );
		$this->modelGroup	= new Model_Mail_Group( $this->env );
		$this->modelMember	= new Model_Mail_Group_Member( $this->env );
		$this->modelAction	= new Model_Mail_Group_Action( $this->env );
		$this->modelUser	= new Model_User( $this->env );
		if( $this->session->get( $this->filterPrefix.'limit' ) < $this->defaultLimit )
			$this->session->set( $this->filterPrefix.'limit', $this->defaultLimit );
	}

	/**
	 *	Returns ID of logged-in user, if authentication is available.
	 *	@return		string|NULL
	 */
	protected function getCurrentUserId(): ?string
	{
		if( !$this->env->getModules()->has( 'Resource_Authentication' ) )
			return NULL;
		$userId	= Logic_Authentication::getInstance( $this->env )->getCurrentUserId( FALSE );
		return $userId ? (string) $userId : NULL;
	}

	/**
	 *	Throttles join and leave requests sending mails: one mail per minute and session.
	 *	@return		bool
	 */
	protected function isRequestAllowed(): bool
	{
		return (int) $this->session->get( $this->filterPrefix.'lastMailAt' ) <= time() - 60;
	}

	/**
	 *	Notes sending of mail by join or leave request for throttling.
	 *	@return		void
	 */
	protected function noteRequestMailSent(): void
	{
		$this->session->set( $this->filterPrefix.'lastMailAt', time() );
	}

	/**
	 *	Checks whether a leave mail has been sent to member within the last hour, to avoid flooding the mailbox.
	 *	@param		object		$member
	 *	@return		bool
	 */
	protected function hasRecentLeaveRequest( object $member ): bool
	{
		return 0 < $this->modelAction->count( [											//  count, since createdAt is no index
			'mailGroupMemberId'	=> (int) $member->mailGroupMemberId,
			'action'			=> 'deactivateAfterLeaving',
			'status'			=> Model_Mail_Group_Action::STATUS_REGISTERED,
			'createdAt'			=> '> '.( time() - 3600 ),
		] );
	}

	/**
	 *	Checks whether group may be seen and joined via public pages.
	 *	Public: everyone, inside: logged-in users, manager: group manager, hidden: nobody.
	 *	@param		object		$group
	 *	@return		bool
	 */
	protected function isGroupVisible( object $group ): bool
	{
		$userId	= $this->getCurrentUserId();
		return match( (int) $group->visibility ){
			Model_Mail_Group::VISIBILITY_PUBLIC		=> TRUE,
			Model_Mail_Group::VISIBILITY_INSIDE		=> NULL !== $userId,
			Model_Mail_Group::VISIBILITY_MANAGER	=> NULL !== $userId && $userId === (string) $group->managerId,
			default									=> FALSE,
		};
	}

	/**
	 *	@param		int|string		$groupId
	 *	@param		bool			$restart
	 *	@return		object|FALSE
	 */
	protected function checkId( int|string $groupId, bool $restart = TRUE, bool $checkVisibility = TRUE ): object|FALSE
	{
		try{
 			$group				= $this->logic->getGroup( $groupId, TRUE );
			if( $checkVisibility && !$this->isGroupVisible( $group ) )
				throw new RangeException( 'Group is not visible' );
			$group->members		= $this->logic->countGroupMembers( $groupId );					//  does not scale very well
			$group->messages	= $this->logic->countGroupMessages( $groupId );					//  does not scale very well
			return $group;
		}
		catch( Exception $e ){
			$this->messenger->noteError( $this->getWords( 'msg' )['errorGroupUnavailable'] );
			if( $restart )
				$this->restart( NULL, TRUE );
		}
		return FALSE;
	}

	/**
	 *	@param		int|string|object		$idOrAddress
	 *	@param		bool					$strict
	 *	@return		Object|FALSE
	 */
	protected function checkGroupByIdOrAddress( int|string|object $idOrAddress, bool $strict = TRUE ): object|FALSE
	{
		if( is_int( $idOrAddress ) )
			return $this->checkId( $idOrAddress, $strict );
		if( ( $group = $this->logic->getMailGroupFromAddress( $idOrAddress, TRUE ) ) )
			return $group;
		$this->messenger->noteError( $this->getWords( 'msg' )['errorGroupNotFound'] );
		return FALSE;
	}
}
