<?php

use CeusMedia\HydrogenFramework\Logic;
use CeusMedia\Mail\Mailbox as Mailbox;
use CeusMedia\Mail\Mailbox\Connection as MailboxConnection;
use CeusMedia\Mail\Mailbox\Mail;
use CeusMedia\Mail\Mailbox\Search as MailboxSearch;
use CeusMedia\Mail\Message as MailMessage;

class Logic_Mail_Sent extends Logic
{
	protected MailboxConnection $connection;

	protected string $folder;

	/**
	 *	Checks connection to server and existence of configured folder.
	 *	@return		void
	 *	@throws		RuntimeException		if connection failed or folder is not existing
	 */
	public function checkFolder(): void
	{
		$reference	= $this->connection->renderReference( FALSE );
		$list		= imap_list( $this->connection->getResource( TRUE ), $reference, $this->folder );
		if( [] === ( $list ?: [] ) )
			throw new RuntimeException( 'IMAP folder "'.$this->folder.'" is not existing' );
	}

	/**
	 *	Returns list of mail objects, holding a mail ID and a connection.
	 *	A mail object is a container to lazy load parts of the original mail from server.
	 *	@access		public
	 *	@param		array|NULL		$criteria		List of IMAP search criteria, not supported atm.
	 *	@param		int				$limit			...
	 *	@param		int				$offset			...
	 *	@return		array<int|string,Mail>			List of mail IDs and objects
	 */
	public function getAll( ?array $criteria = NULL, int $limit = 10, int $offset = 0 ): array
	{
		$search		= new MailboxSearch();
		$search->setLimit( min( 1000, max( 1, abs( $limit ) ) ) );
		$search->setOffset( abs( $offset ) );

		$mailbox	= new Mailbox( $this->connection );
		return $mailbox->performSearch( $search );
	}

	public function getConnection(): MailboxConnection
	{
		return $this->connection;
	}

	public function getFolder(): string
	{
		return $this->folder;
	}

	protected function __onInit(): void
	{
		$config		= $this->env->getModules()->get( 'Resource_Mail_Sent' )->getConfigAsDictionary();
		$connect	= $config->getAll( 'connect.', TRUE );

		$this->folder		= $connect->get( 'folder' );
		$this->connection	= MailboxConnection::getInstance( $connect->get( 'hostname' ) )
			->setAuth( $connect->get( 'username' ), $connect->get( 'password' ) )
			->setSecure( $connect->get( 'secure' ) );
	}
}
