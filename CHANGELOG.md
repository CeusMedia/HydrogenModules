# HydrogenModules — Changelog

All notable changes to this project are documented in this file.

---

## [1.1.2] — Unreleased

### PHP 8.5

- Fixed: deprecations of PHP 8.4 and 8.5 in several modules: implicitly nullable parameters, casts `(boolean)` and `(integer)`, `case` followed by semicolon and `curl_close()`

### Admin:Log:Exception (0.7.1 → 0.7.2), Server:Log:Exception (0.6.4 → 0.6.5)

- Security: action `stats` is not public anymore, since it shows the message of the latest exception. Monitoring clients without login cannot use it anymore, users need the right on this action

### Admin:Log:Requests (0.1.0) — New Module

- Dashboard with number of requests, HTTP status codes, errors and response times for periods from 1 day up to 12 months, search and view of requests logged by Server:Log:Request (0.2.10)
- Numbers are summed up by hour, contain no personal data and are kept longer than the logged requests (`statistics.months`, default: 25). Job `Admin.Log.Request.aggregate` should be executed regularly, to not lose numbers if the dashboard is not in use

### Admin:Mail (1.0.8 → 1.0.9)

- Fixed: editor of mail templates did not support older, comma separated lists of images and styles
- Fixed: export of mail templates without images or styles led to warnings

### Admin:Routes (0.2.5 → 0.5.1)

- Security: routes can be changed by own forms only, input is validated and output is escaped
- Added: migration of routes from XML file to database. The XML file is kept
- Added: filter, pagination, test of addresses and fields for HTTP methods and AJAX
- Added: number of hits and latest hit of routes, to find routes not needed anymore
- Fixed: comments, attributes and routes with equal source got lost on saving the XML file
- Module needs Server:Router (0.4) and Resource:Frontend

### Base:User:Provision (0.2.2 → 0.2.3), Manage:Projects (0.7.7 → 0.7.8)

- Password of user entities is set to NULL instead of unsetting the property, since reading an unset property leads to an error

### Catalog (0.6.6 → 0.6.7)

- Security: fixed SQL injection in search by term, author and category

### Catalog:Bookstore (0.8.2 → 0.8.4), Manage:Catalog:Bookstore (0.7.9 → 0.7.11)

- Security: fixed SQL injection in search by term, author and category
- Fixed: RSS feed failed, since the environment has no title, now `app.name` of the configuration is used
- Fixed: RSS feed of a category used a model of module Catalog
- Fixed: slider of related articles was only shown with request parameter `testing123`
- Fixed: `check()` of the shop bridge threw an exception for removed articles in non-strict mode, too
- Fixed: uploading a cover did nothing
- Fixed: prices entered with decimal comma were stored as entered and lost their cents on calculation
- Fixed: filter by author had no effect, filters without match showed all articles

### Info:Events (0.2.7 → 0.2.8)

- Removed needless check in calendar

### Info:Newsletter (0.7.7 → 0.7.9)

- Fixed: showing a received newsletter in browser failed if an external style could not be loaded
- Fixed: job `Newsletter.send` always failed, since queues were ordered by the unknown column `toBeSent`, so no newsletter has been sent

### Info:Relocation (0.3.2 → 0.3.3)

- Changed: redirects are temporary (302) by default, instead of permanent (308), since browsers store permanent redirects, so later changes had no effect and views were not counted. Status codes 302, 303 and 307 are configurable, too
- Changed: table of relocations is kept on uninstalling the module
- Security: only valid HTTP(S) addresses are used as target
- Fixed: parallel requests could get lost on counting views
- Fixed: shortcut route is added to the configured source of Server:Router (XML file or database) and its default pattern matches at the beginning of the path, only

### JS:JQuery (3.7.1 → 3.8.0)

- Added: jQuery 3.8.0 with jquery-migrate 3.6.0, now used by default
- Fixed: jquery-migrate 1.4.1 is used for jQuery below version 3, since newer versions do not work with it

### Manage:Content:Documents (0.5.8 → 0.5.9)

- Security: executable files (like PHP) and hidden files cannot be uploaded anymore, neither can documents be renamed this way
- Security: paths are not accepted anymore on replacing, renaming and removing documents
- Fixed: renaming documents used a wrong path. Users need the right on action `rename`

### Manage:Content:Images (0.5.2 → 0.5.3)

- Security: only images with configured extensions can be uploaded, executable files (like PHP) cannot be uploaded or created by renaming images or folders anymore
- Security: paths outside of the image folder are not accepted anymore
- Module needs Resource:Upload (0.3.11)

### Manage:Content:Locales (0.6.6 → 0.6.7)

- Fixed: saving texts by shortcut (Ctrl+S) in CodeMirror used a wrong address and failed

### Manage:Galleries (0.6.1 → 0.6.2)

- Fixed: removing a gallery failed
- Fixed: galleries could not be edited if an image file is missing

### Manage:Jobs (0.3.5 → 0.3.6)

- Fixed: weekday got lost on editing weekly schedules
- Fixed: removing schedules did nothing
- Removed: view button in list of schedules, which had no target

### Manage:My:Orders (0.2.1 → 0.2.2)

- Fixed: buttons to change quantity and remove articles are not shown on finished orders

### Manage:News (0.6.2 → 0.6.3)

- Fixed: form to add news called a removed JavaScript and did not show given dates

### Manage:Pages (1.3.2 → 1.3.3)

- Fixed: adding pages failed, since creation date was missing and full path was updated in the wrong app

### Manage:Relocation (0.3.5 → 0.3.6)

- Security: relocations can be changed and removed by own forms only, output is escaped
- Security: values in CSV export are escaped and cannot be executed as formula by spreadsheet applications
- Added: title, address and status are validated, only HTTP(S) addresses are accepted
- Fixed: shown service and shortcut addresses are those of the frontend
- Fixed: filters could not be emptied
- Module needs Info:Relocation

### Manage:Shop (0.5.1 → 0.6)

- Fixed: statistics failed on every first of January (division by zero) and without orders, trend of finished years was extrapolated
- Fixed: filter by customer had no effect, now customer addresses and user accounts are searched
- Fixed: last pages of order list could not be reached
- Fixed: orders without customer (aborted carts) could not be opened
- Fixed: adding a shipping zone without countries led to a warning
- Security: orders, positions and shipping settings can be changed by own forms only. Orders can only be set to a status following the current one
- Changed: reworked dashboard, order list and statistics. Charts are rendered without Google service
- Added: orders can be found by order number and institution, too
- Fixed: turnover did not contain orders of user accounts
- Fixed: opening the statistics changed prices of orders stored without price
- Fixed: sorting by modification, filter without selected status and handling of invalid order IDs
- Fixed: articles removed from catalog are shown in orders, instead of being left out
- Fixed: weights, prices and countries of shipping are validated, prices can be entered with decimal comma everywhere
- Removed: classes existing in Resource:Shop and Resource:Shop:Shipping. Module UI:Map is not needed anymore

### Manage:Shop:Specials (0.2.2 → 0.2.4)

- Fixed: adding specials failed, since style columns were not set
- Added: specials can be removed

### Manage:Users (0.8.4 → 0.8.5)

- Fixed: adding users failed, since the form had no CSRF token
- Fixed: removing users did nothing, since a link was used instead of a form. The current user is logged out only on removing the own account
- Fixed: description of new roles was replaced by the title

### Resource:Database (0.4.3 → 0.4.5)

- Fixed: connecting failed on PHP 8.5, since constants like `PDO::MYSQL_ATTR_INIT_COMMAND` are deprecated, now `Pdo\Mysql::ATTR_INIT_COMMAND` is used if available
- Changed: allow all versions of `ceus-media/database` compatible to 0.6.7 or 0.7.1, instead of these two versions only

### Resource:Authentication (1.0.6 → 1.0.8)

- Security: users which have been disabled, banned or removed are logged out on next request, before they could go on working until end of session
- Security: a changed role of a user is applied on next request, before it was applied on next login only
- Fixed: denied access without login redirects to login again, instead of showing an error page. Needs hook `App:onHttpException` of Hydrogen Framework, available in versions after 1.1.2. The requested page is carried including its query parameters, on GET requests only
- Changed: AJAX requests without login are responded with status 401 instead of 403
- Changed: open pages go to login after session has expired and return to the same path after login, even if done in another tab. Also checked on returning to a tab and after sleep mode of computer
- Added: `ajax/auth/isAuthenticated` returns ID of current user

### Resource:Authentication:Backend:Local (0.6.6 → 0.6.7)

- Fixed: query parameters of requested page have been lost or mixed up on redirects during login
- Security: escape requested page in link to registration on login page

### Resource:FileBucket (0.2.9 → 0.2.10)

- Fixed: creation time of stored files has been replaced by current time on reading

### Resource:Mail (1.2.5 → 1.2.8)

- Fixed: jobs for migrating and regenerating mails ignored the mail status, since the condition was a comparison (`>`) instead of an array assignment (`=>`)
- Fixed: images and styles of mail templates were missing in mails sent by a backend, now files of the frontend are found, too
- Job `Mail.Archive.migrate` converts mails stored by CeusMedia/Mail v1, which could not be read anymore, use `--limit` to convert more than 1000 mails
- Fixed: job `Mail.Archive.migrate` failed on mails with empty columns and changed mail templates in dry mode

### Resource:Mail:Sent (0.1.1 → 0.1.2)

- Added: mails stored by CeusMedia/Mail v1 can be transferred
- Fixed: the IMAP folder is checked before transfer. If it is missing, no mail is transferred and the job ends regularly
- Fixed: mails were not found if no mail class was given
- Fixed: date of mails without sending time
- Fixed: reading sent mails failed, since a wrong module name was used

### Resource:Newsletter (0.6.3 → 0.6.5)

- Fixed: preview and web view of newsletters failed if an external style could not be loaded, now these are shown without it. Sending still fails in this case, to not send letters without styles
- Fixed: numeric fields of reader entities are converted, needed for importing CSV files

### Resource:Pages (0.9.6 → 0.9.8)

- Fixed: saving pages to file removed the property `template` from page entities having the default template
- Fixed: adding pages and updating the full path failed on pages stored in a config file

### Resource:Shares (0.2.7 → 0.2.8)

- Fixed: UUID and creation time of stored shares have been replaced by new ones on reading. Since version 0.2.5, addresses and QR codes of new shares have been invalid. QR codes stored since then need to be created again

### Resource:Shop (0.1.1 → 0.1.3)

- Fixed: orders of former versions, having a customer but no user, could not be opened
- Fixed: orders with articles removed from catalog could not be opened, now a placeholder with the prices as ordered is used
- Fixed: shipping costs were never charged, since a wrong module name was checked
- Fixed: tax of shipping costs and payment fees was too high if tax is included in prices

### Resource:Shop:Shipping (0.3.3 → 0.3.4)

- Fixed: decimal weights and missing prices led to errors

### Resource:Upload (0.3.7 → 0.3.11)

- Added: `Logic_Upload::checkIsNotExecutable()` and `Logic_Upload::isExecutableFileName()`
- Security: `Logic_Upload::setUpload` accepts files uploaded by the current request, only. Faked upload data could be used to read and remove any file accessible by the web server
- Fixed: `Logic_Upload::getMaxUploadSize` failed on unlimited memory (`memory_limit = -1`), returned 0 on disabled limits and misread limits given in bytes or having lowercase units
- Fixed: `Logic_Upload::scaleImage` failed without quality and misused quality as interpolation flag, now quality is applied on saving

### Resource:Users (0.4.9 → 0.4.10)

- Fixed: adding roles failed, since `Logic_Role::hasByTitle` returned an object or NULL and dates of role entity did not accept integers

### Security:Limiter:Request (0.2.1 → 0.2.2)

- Fixed: hook failed within remote environments, used by backends for previews and mails of the frontend

### Server:IP:Lock (0.3.9 → 0.3.10)

- Fixed: adding filters failed without given status

### Server:Log:Request (0.2.8 → 0.2.10)

- Security: passwords, tokens, cookies, session data and other sensitive values are masked before storing, session IDs are hashed. Names are configurable by `mask.keys`, `mask.headers` and `mask.session.except`. Entries stored before still contain these values and should be removed
- Added: job `Server.Log.Request.clean` removes entries older than configured `retention` (default: 1 month) or given `--age`. It needs to be executed regularly
- Fixed: hooks failed within remote environments, used by backends for previews and mails of the frontend

### Server:Measurement:InfluxDB (0.2.3 → 0.2.4)

- Fixed: module could not be installed, since version 1 of `guzzlehttp/guzzle` was needed, now version 7 is used

### Server:Router (0.2.7 → 0.4.1)

- Security: visitors cannot inject a foreign host into redirects by regular expressions
- Added: hits of routes are counted, if a database is available (`hits`, default: yes). Needs update of database
- Added: entity `Entity_Route`, logic class `Logic_Server_Router` and source classes for XML file and database, shared with Admin:Routes and Info:Relocation
- Fixed: redirects lost the query parameters and did not support external targets
- Fixed: internal targets were not dispatched correctly, now these can have query parameters, too
- Fixed: a route not matching by HTTP method or AJAX prevented later routes from being used
- Fixed: invalid regular expressions are logged and skipped
- Fixed: routes of the frontend, stored in database, were applied on its administration, too

### Server:System:Exception (0.3.9 → 0.3.10)

- Fixed: the original exception has been hidden by a `TypeError` if the web server does not provide `REQUEST_SCHEME` or `HTTP_HOST`

### Shop (0.9.8 → 0.9.14)

- Fixed: guests did not receive an order confirmation, since name and email address of the billing address were not stored
- Fixed: shipping costs were missing in order, payment and mail, since a wrong module name was checked
- Fixed: tax rows did not contain the tax of shipping costs and payment fees, total price was wrong if tax is not included in prices
- Fixed: prices of order positions were stored as 0 on first save and adding articles to saved orders failed
- Fixed: orders are updated on checkout, since address or cart can have been changed
- Fixed: buttons to change quantity and remove articles were missing in cart and checkout
- Fixed: headings were missing in mails
- Added: own content at bottom of order mail for customers by locale files `mail/shop/customer/ordered.bottom.html` and `ordered.bottom.txt`

### Shop:Payment:Bank (0.4.2 → 0.4.3)

- Fixed: text of order mail showed the name of the bank instead of the order number

### Shop:Payment:PayPal (0.5.6 → 0.5.7)

- Fixed: requested amount differed from order: included tax was added again, shipping costs and payment fee were missing

### Shop:Specials (0.2.2 → 0.2.3)

- Fixed: specials were applied on pages of other catalogs and on pages of authors or categories having the same ID

### UI:Helper:Input:File (0.3.6 → 0.3.7)

- Added: method `setAccept` to restrict the file selection to file extensions or MIME types

### UI:Image:Slider (0.4.5 → 0.4.6)

- Fixed: creation time of stored sliders and timestamp of stored slides have been replaced by current time on reading

### UI:Navigation (0.6.2 → 0.6.3)

- Fixed: tables kept their scroll bar after enlarging the window, if the page has been loaded on narrow width

### UI:ContextHelp (0.3.4 → 0.3.5), Work:Bookmarks (0.2.3 → 0.2.4)

- Fixed: modules referred to version 1.7 of `paquettg/php-html-parser`, which does not work on PHP 8, now version 2.2 is required

### UI:TEA (0.3 → 0.3.1)

- Fixed: filters and plugins of Simple Template Engine, enabled in module configuration, have never been registered and led to warnings on PHP 8

### Work:Newsletter (1.5.7 → 1.5.10)

- Fixed: adding newsletters failed if the template has no sender address or name
- Fixed: list of newsletters did not support status 3 (sent), status 2 is labeled as enqueued now (de, en)
- Security: files uploaded for importing readers stayed in the web folder and could be downloaded without login, now they are removed after import. Please remove existing files `import_newsletter_group_*.dat` in installed apps
- Fixed: list of groups was empty in CSV import
- Fixed: list of received newsletters of a reader was always empty
- Fixed: mails to new readers were never sent, since the queue job of the frontend does not know their classes, now they are sent directly
- Fixed: adding a template from a theme and cancel link of template export

### Resource:Mail (1.2.0 → 1.2.1)

- New logic class `Logic_Mail_Sender`: resolves receiver, holds the configured transport and sends mails
- Mail classes only generate messages, they no longer hold a transport
- Fixed: mails sent from queue failed, since unserialized mail objects had neither environment nor transport
- Fixed: sending via `sendmail` transport failed with a type error
- Fixed: mails rejected by the transport were marked as sent, they are now retried
- Fixed: test job failed to enqueue mails in queue mode
- Fixed: a mail failing to decompress blocked the queue job, attempt is now noted before decompression
- Fixed: queue job could loop endlessly when no more mails were found, e.g. sent by parallel job run
- Fixed: counting new mails in queue ignored send date
- Fixed: queue job sent retries before new mails
- Fixed: mails stuck in status SENDING are reset to RETRY by queue job
- Fixed: registered attachments were filtered by mail status constant instead of attachment status
- Fixed: fallback to raw mail did not work on broken mail object serials, since unserialize does not throw
- Fixed: detection of compression for old mails did not recognize GZIP and plain serials
- Fixed: Base64 decoding was done twice and failures were not detected
- Fixed: mail subjects were not escaped in user relations list
- Fixed: mail language switched language of current request, too
- Fixed: cache of detected mail templates did not hit
- Fixed: status transition from RETRY to SENDING was missing
- Fixed: protecting new attachment folder failed without `.htaccess` in application classes folder
- Fixed: queued mails in status ABORTED, FAILED, PAUSED or SENDING could be sent, now only NEW or RETRY are sent unless forced
- Removed: unused stub class `PHP_Incomplete_Class` and unused mail logic in transporter
- Deprecated: `Mail_Abstract::sendTo()`, `sendToUser()`, `sendToUserId()`, `sendToAddress()` and `initTransport()`, use `Logic_Mail::sendMail()` or `handleMail()` instead
- Removed: property `Mail_Abstract::$transport`

#### Admin:Mail (1.0.6 → 1.0.7)

- Test mail is sent via mail logic instead of mail object
- Fixed: sending the queue also sent aborted, failed and future mails, now only due mails in status NEW or RETRY are sent
- Fixed: paused mails could not be cancelled, cancelling now follows the status transitions
- New locale message for mails which cannot be cancelled (de, en)

#### Resource:Mail:Sent (0.1 → 0.1.1)

- Mail logic is used as shared instance
- Fixed: transferred mails could be duplicated in IMAP folder, since all removals were done in one transaction after uploads

#### Resource:Mail:Group (0.4.6 → 0.5.28)

- Fixed: models could not be created, since entity class was set in wrong property
- Fixed: loading groups failed on empty subtitle or description, `terms` added to group entity
- Fixed: member statuses below zero (unregistered, rejected, deactivated, archived) could not be stored, status column is signed now (SQL update)
- Fixed: messages of rejected or archived members were forwarded, now only messages of active members are forwarded
- Fixed: invite-only groups could be joined via join form
- Fixed: XSS in join and leave form and on joined page, member address is validated on join
- Fixed: member addresses could be enumerated via joined page
- Fixed: mailbox password was written to command log
- Fixed: forwarding failed for groups with bounce address
- Fixed: failing to forward to one member stopped forwarding to all following members, message status is set after all members have been tried now
- Fixed: transport results of forwarded mails were ignored, rejected mails are noted as failed now
- Fixed: one failing message blocked all following messages of the group, failed messages are listed by job and tried again on next run
- Fixed: messages of removed sender members broke handling of group
- Fixed: messages of members of another group were handled with wrong arguments, they are rejected now or autojoined in autojoin groups
- Fixed: import failed on mails without date, message ID or sender, unimportable mails are marked as read now and stay in mailbox
- Changed: forwarded mails are sent from group address with "Name via Group" as sender name and original sender in `X-Original-From`, to pass SPF and DMARC checks
- Fixed: `Reply-To` header was set twice on forwarded mails
- Fixed: member actions (join confirmation, leaving) could be completed without valid link hash by using wildcards, hash is compared exactly now
- Fixed: wildcards and operators in group IDs and e-mail addresses were used as query conditions in join, leave and mail import, addresses are validated now
- Fixed: line breaks in member names could inject headers into forwarded mails, names are sanitized and encoded now
- Fixed: bounces of forwarded mails returned into group mailbox and could be forwarded, envelope sender is bounce address now
- Fixed: bounces, auto replies and returning own mails were forwarded and could autojoin their senders, they are rejected on import now
- Fixed: autojoin failed for senders without display name
- Fixed: messages without subject could not be forwarded, they get "(no subject)" now
- Fixed: messages without content were retried on every run, they are rejected now
- Fixed: mails were marked as read on temporary import errors and got lost, only unimportable mails are marked as read now
- Fixed: mails imported but not marked as read were imported and forwarded again, they are detected by message ID now
- Fixed: import failed on message IDs longer than 100 characters
- Fixed: one failing mail fetch stopped import of all following mails
- Fixed: job reverted group status changes done during its run and fired group change hook on every run
- Fixed: hidden and non-public groups could be viewed and joined by ID or address, visibility is respected now (leaving stays possible for all groups)
- Group index shows groups visible for logged-in users to logged-in users
- Fixed: members of autojoin groups stayed registered and their further messages were stalled forever, they get a confirmation link now and their messages are forwarded after confirmation
- Fixed: activated members of register groups got activation and member mails twice, by hook and by job
- Fixed: update 0.4.1 stored negative member status before column was signed, column is changed first now
- Fixed: empty action status could not be loaded into entity, column is not nullable anymore (SQL update)
- Message ID column extended to 255 characters (SQL update)
- Fixed: actions table was not removed on uninstall
- Fixed: group terms could not be stored, since column was missing in model
- Fixed: new groups without bounce address could not be stored
- Fixed: attaching counts, sent mails or contents to group and message entities was deprecated in PHP 8.2
- Fixed: confirmation links activated deactivated, unregistered or archived members again and could be used again after failing
- New locale messages for already confirmed and no longer confirmable memberships (de, en)
- Fixed: honeypot field and acceptance of terms were not checked on server side in join and leave forms
- Join and leave mails are throttled to one per minute and session
- Fixed: join gave no feedback for registered, rejected and archived members, confirmation mail is sent again to registered members after one hour
- Fixed: stalled messages of removed, rejected, deactivated or unregistered senders were kept forever, they are rejected now
- Fixed: replies were linked to parent messages by unreliable wildcard search, `In-Reply-To` and `References` are matched exactly now
- Fixed: XSS by group title, subtitle and description on public group pages
- New locale messages for rejected addresses, recently sent confirmation mails, missing terms acceptance and too many requests (de, en)
- Fixed: mails larger than about 48 KB could not be stored, message columns are `MEDIUMBLOB` now (SQL update)
- Fixed: sender with several mails in one run got autojoin mail on every run and further mails were never forwarded
- Fixed: forged sender addresses could subscribe anyone to autojoin groups, autojoin requires confirmation of address now (double opt-in)
- Changed: autojoin mail contains confirmation link, texts and subject updated (de, en)
- Fixed: message list and view of Work:Mail:Group crashed, since mail object was assigned to string property of message entity
- Fixed: rejected, deactivated and archived members could leave and join again, leaving is possible for registered, confirmed and active members only
- Fixed: manager and members were informed about leaving of members who never were active
- Fixed: leave form revealed membership and status of any address in any group, it answers equally for all addresses now
- Fixed: leave mails could be sent to members without limit, they are limited to one per hour and address
- New locale message for members having left already, leave request message reworded (de, en)
- Fixed: job for activating confirmed members skipped approval by manager in register groups and informed nobody, it handles join groups only now and activates by logic and hook
- Fixed: job for announcing new members informed about members who were not active (yet), it waits for activation now and closes announcements of rejected or removed members
- New locale messages for invite-only groups and invalid e-mail addresses (de, en)

#### Work:Mail:Group (0.4.4 → 0.4.6)

- Fixed: XSS by HTML part of inbound mails, which was delivered from own origin without sandbox
- Fixed: XSS by text part and subject of inbound mails in message view
- Fixed: members got announcement of invited members twice, by confirmation hook and by job

### Resource:Shares (0.2.6 → 0.2.7)

- Security: CAPTCHA of share links could be bypassed by sending no code without having opened the page before
- Security: solved CAPTCHA codes could be used again for other share links, now each code is valid only once

### UI:Navigation (0.6.0 → 0.6.2)

- Fixed: detection of active page marked a link below the requested page, e.g. `invoice/add` on `invoice`, since partial and exact matches ranked equally
- Fixed: links matched within path segments, e.g. `manage/` for `manage/my/user`
- Fixed: containing menu of active page was not marked, if several menus have no path
- Fixed: content beside sidebar broke on tablets, since Bootstrap 2 sizes its grid for the full viewport, grid columns are now stacked from 768 to 979px
- Fixed: wide tables and long words widened the page on tablets and phones, tables now scroll within their container
- Fixed: wide button groups left their container beside sidebar, they now wrap below 1200px

### UI:Helper:Input:File (0.3.5 → 0.3.6)

- Fixed: hidden file input kept its native width and widened narrow columns, it now covers the visible field only

---

## [1.1.1] — 2026-11-13

**Period:** November 2026  
**Commits since 1.1.0:** 2

### Bugfixes

- **Resource:Database:Undo** — Refactored the `note()` method: uses `TableReader` instead of direct PDO query for more reliable data reading; renamed parameter `Model $tableWriter` to `Model $model` for correct semantics
- **Manage:Forms** — Renamed AJAX controller `Controller_Manage_Form_Fill_Receive` to `Controller_Ajax_Manage_Form_Fill_Receive`; all `respondError()` calls now use typed error codes (`'form'`, `'altcha'`, `'captcha'`, `'ip'`, `'spam'`, etc.) instead of `0`
- **Security:IP:Check** — `logRequestOfRejectedIp()` now accepts `Entity_IP_Check_Result` as a parameter instead of reading the IP from the request; controller uses entity property `$result->clean` instead of array access `$result['clean']`

---

## [1.0.2] — 2026-11-13

**Period:** October 2025 – November 2026  
**Commits since 1.0.1:** 534

### New Modules

- **Security:IP:Check** (0.9.1) — IP checking with data entities for query, source, and result
- **Security:Altcha** (0.2.1) — ALTCHA CAPTCHA integration with JS module for client-side verification
- **Security:Limiter:Request** (0.2.1) — Request rate limiting based on Server:Log:Request
- **Server:Measurement:InfluxDB** — InfluxDB metrics with SSL certificate validation, default tags, and exception hook
- **Server:Log:Request** (0.2.8) — Request logging with session ID, POST/PUT body, log file mode, and microtime comparison
- **Resource:SMB** — SMB file access via icewind/smb
- **Work:Notifications** (0.3.0) — Notification module, feature-complete to the first concept
- **Work:Meetings** (0.2.7) — Meeting management with modal view, participant management, and job scheduler

### Manage:Forms — Major Update (0.6.6 → 0.7.2)

- API import with request limits via Server:Log:Request
- SPAM check hook
- AJAX controller for form fill filters
- ALTCHA support and redirect on submit
- Fill token for confirmation
- Form fill receiver fully migrated to AJAX
- Rejected requests are logged

### Newsletter — Major Overhaul

#### Resource:Newsletter (0.5.3 → 0.6.2)

- Link click tracking for reader letters
- Tester flag in reader model
- Mail template wrapping newsletter template
- Reader letters can be sent in the future
- Theme/template snapshot with mail template ID
- Complete entity implementation
- English language file

#### Work:Newsletter (1.4.4 → 1.5.6)

- Import strategies with deduplication
- Link views and responsive design
- Queue-based sending for future reader letters
- Improved template snapshot (theme)
- Group relations support
- Module assets loaded on demand

#### Info:Newsletter (0.7.3 → 0.7.6)

- Improved preview of latest newsletter
- Link click tracking
- Queue job without limit

### Resource:Mail — Refactoring (1.1.3 → 1.2.0)

- Logic class split into `Logic_Mail_Queue`, `Logic_Mail_Compressor`, `Logic_Mail_Attacher` and `Logic_Mail_Transporter`
- Mail priority on mail object and queue
- HTML mail rendering with module-based placeholders
- Static constructor on abstract mail class
- Mail language support
- Timestamp column for sent mails
- `Mail::onSent` hook after transport
- Improved queue pagination performance

#### Admin:Mail (1.0.4 → 1.0.6)

- More bulk actions in queue list
- Autocomplete email filter in queue
- Improved columns and page handling for bulk actions
- Hard-coded texts extracted to locales (de, en), English locales completed

### Security & CSRF

- **Security:CSRF** (0.3.5) — Refresh and hints in view helper, main switch
- **Manage:My:User** (0.6.3) — CSRF protection enabled
- **UI:LanguageSelector** (0.2.7) — Main switch

### User Management

#### Resource:Users (0.4.6 → 0.4.9)

- Logic classes for group relations and roles
- Language column in user model
- Password status "update"
- Methods: `countRoleUsers`, `getRoles`, `getRoleUsers`, `getUser`, `getGroupUsers`

#### Manage:Users (0.8.2 → 0.8.3)

- Role rights indicator on index
- Helper for module entity group relations
- Email filter

#### Manage:My:User

- Password management in separate tab
- User language changeable
- Empty email allowed

#### Resource:Authentication

- User logic extensions in all backends (Local, JSON, OAuth, OAuth2, REST)
- Password status "update"

### Admin:Log:Exception (0.6.6 → 0.7.0)

- Rights, index, and view implemented
- Public statistics (as JSON)
- ID filter
- View refactored with view helper and style
- IO and Logic exception extra data

### Shop & Catalog

- **Catalog:Bookstore** — Entities and measurements
- **Shop:Payment:PayPal** — Strategies, store payment request/response, billing address instead of user
- **Shop:Payment:Stripe** — Giropay and Sofort disabled
- Order entity, shipping view helper
- Cart positions strategies and quantity buttons extracted
- Abstract shop mail class
- Payment backend refactoring

### Resource:Jobs (0.9.0)

- Job discovery via config: by request (always) or by job call (job)
- Result entity
- Scheduler: job definition migrated from XML to module config
- Strict entity usage

### Entity Migration (widespread)

- **Catalog:\***, **Manage:Catalog:\*** — Entity migration
- **Resource:Downloads** — Model entities
- **Resource:Payment** — Payment entity
- **Resource:Sitemap** — Sitemap links entity
- **UI:Helper:Relations** — Entities for module relation
- **UI:Navigation** — Menu item and pages entities
- **Server:IP:Lock** — Entity classes with unlock and cleanup jobs
- **Resource:Address** (0.3.0) — Logic class with first methods

### Info:News / Manage:News

- New status: **outdated**

### Manage:Relocation

- CSV export

### UI & Frontend

- **UI:Bootstrap** — v4.6.2 and v5.3.3 added
- **JS:TinyMCE** — Version 8.2.2 supported
- **UI:Helper:Forms** — ALTCHA support
- **TimePhraser** — Now supports cases (dative, etc.) in addition to nominative

### Work:Mail

- **Work:Mail:Check** (0.3.7) — Database tables and primary keys renamed
- **Work:Mail:Sync** — Hook extracted

### Work:FTP (0.2.5)

- AJAX controller extracted

### Localization (widespread)

- Admin:\*, Catalog:\*, Info:\*, Manage:\*, Resource:\*, Server:\*, UI:\*, Work:\* — Localization completed

### Infrastructure & Code Quality

- Hooks changed from `App:response` to `Page::render`
- Module XML updated to new schema `module-1.0.0.xsd`
- PHPStan upgraded from 1 to 2
- Auth session keys replaced by constants
- Singleton fixes
- Deprecated modules removed
- Code style and strictness improved

---

## [1.0.1] — 2025-10-10

**Period:** February 2025 – October 2025  
**Commits:** 194

### New Modules

- **Resource:SMB** — SMB file access via icewind/smb
- **Server:Log:Request** — Request logging with session ID, POST/PUT body, log file mode
- **Server:Measurement:InfluxDB** — InfluxDB metrics with SSL certificate validation, default tags, and exception hook

### Entity Migration

- **Server:IP:Lock** — Entity classes with unlock and cleanup jobs
- **UI:Navigation** — Menu item and pages entities
- **UI:Helper:Relations** — Entities for module relation
- **Resource:Downloads** — Model entities
- **Resource:Sitemap** — Sitemap links entity
- **Resource:Payment** — Payment entity
- **Shop:Payment** — Entity for payment backend
- **Shop:Bridge** — Entities
- **Catalog:Bookstore** — Entities and measurements
- **Shop** — Order entity, order positions entity
- **Resource:Jobs** — Result entity

### Shop & Payment

- Shop modules refactored
- Payment backend handling refactored
- PayPal: strategies, store payment request/response, billing address instead of user
- Stripe: Giropay and Sofort disabled
- Abstract shop mail class
- Cart positions strategies and quantity buttons extracted
- Shipping view helper
- Payment backend register

### Resource:Jobs

- Scheduler: job definition migrated from XML to module config
- Job discovery via config (by request / by job call)
- Strict entity usage

### Work:Meetings

- Initial prototype through 0.2.4
- Job scheduler instead of crond

### Work:Notifications

- Initial commit 0.2.0 through 0.3.0 (feature-complete)

### Resource:Mail

- Improved mail queue pagination performance

### UI

- **TimePhraser** — Now supports cases (dative, etc.) in addition to nominative

### Code Quality

- Auth session keys replaced by constants
- Hooks changed from `App:response` to `Page::render`
- Code style and strictness improved
- Numerous hook extractions (Manage:Shop, Manage:Catalog, Manage:Customer, Work:Mail:Sync, etc.)

---

## [1.0.0] — 2025-02-11

**Period:** May 2023 – February 2025  
**Commits:** 355

### PHP 8.1 Migration

- Complete migration of all modules to PHP 8.1 with strict types
- PHP 8.1 minimum required (support for older versions removed)
- PHPStan Level 0 achieved, work on Level 1 begun

### New Modules

- **Resource:Mail:Sent** — Saves sent mails to IMAP server
- **Resource:Downloads** — Extracted from Info:Downloads and Info:Files

### Entity Migration (widespread)

- First model entity classes in Resource:Users and Work:Missions
- **Resource:Mail** — Entity for mail, attachment, and template models
- **Security:CSRF** — Model entity
- **UI:Image:Slider** — Model entity classes
- **Resource:Pages** — Page entity
- **Resource:Shares** — Model entity
- **Resource:FileBucket** — Model entity
- **Resource:Database:Lock** — Model entity
- **Resource:Forms** — Entities for all models
- **Resource:Import** — Model entity classes
- **Resource:Jobs** — Model entity classes
- **Manage:Projects** — Model entity classes
- **Info:Manual** — Model entities

### Shop & Payment

- Payment registration refactored
- Payment method costs supported
- Unified payment fee calculation with logic class

### Resource:Import

- Import logic extracted
- Connector model extended with type and MIME types

### UI

- **UI:Helper:StatusBadge** — Bootstrap badge for entity status information
- **UI:Bootstrap:Switch** — Hook extracted
- **UI:Bootstrap:Datepicker** — Hook extracted
- **UI:ContextHelp** — Hook extracted
- **UI:Panel** — Hook extracted
- **Manage:Content:Styles** — JS:Ace support

### Resource:Mail

- Connection separated from Resource (connection pool preparation)
- Limit and order on job Mail.Archive.dump
- Older mail libraries removed

### Infrastructure

- Common 1.0.x and HydrogenFramework 1.0.x support
- New autoloader syntax
- Database table IDs can be integer or string
- Rector: Elvis operator, null-coalescing operator
- Tool config files moved to their own folder
- Unit tests added
- HTTP links updated to HTTPS

---

## [0.9.0] — 2023-05-28

**Period:** February 2021 – May 2023  
**Commits:** 364

### Namespace Migration

- Complete migration to CeusMedia/Common 0.9 and Hydrogen 0.9 with namespaces
- All `CMF_Hydrogen_*` classes replaced by namespaced classes
- All `ADT_*` classes migrated
- File extensions changed from `.php5` to `.php`
- Module folders moved to new `src` folder

### PHP Support

- PHP 7.4 support added
- PHP 8.0 support (match is reserved)
- PHP 8.1 support in separate branch
- PHPStan added
- Short array syntax applied consistently

### New Modules

- **Resource:Import** — Import rules, transfer targets, job definition
- **Manage:Import** — Import rule management
- **Resource:Disclosure** — Privacy disclosure
- **Server:Log:Sentry** — Sentry error logging with environment and release
- **UI:Font:Muli** — Muli font
- **UI:Font:Signika** — Signika font

### Resource:Mail

- Attachment rules and attachment folders
- File path on attachments and rules
- Regenerate mail objects from raw (job)
- Show attachments in mail list
- Strict mail generation

### Resource:Forms

- Form transfer data processor alongside data mapper
- Transfer target management
- Fill filter with ID
- Multiple forms in fill filter, list, and export
- Fill transfer fail report

### UI

- Bootstrap library supported
- Font Awesome supported
- Submenu divider (via page chapters) in dropdown menu
- Module source indexer for index files

### Work:Missions

- ICal export extracted to view helper

### Infrastructure

- Migration script for transition to v0.9
- Module index as Composer scripts
- ACL handler for Hydrogen Framework 0.8.7.8
- Module XML files updated
- Composer file and PHPStan config updated, Rector added

---

## [0.8] — 2017-11-08

**First tagged version.**

### Highlights

- SVG images supported in thumbnail helper
- Thumbnailer style improved
- File browser improved

---

## Version Overview

| Version | Date | Commits | Milestone |
|---------|-------|---------|-------------|
| 0.8 | 2017-11-08 | — | First tagged version |
| 0.9.0 | 2023-05-28 | 364 | Namespace migration, PHP 7.4/8.x, new modules |
| 1.0.0 | 2025-02-11 | 355 | PHP 8.1, entity migration, Hydrogen 1.0 |
| 1.0.1 | 2025-10-10 | 194 | Resource:SMB, Server:Log:Request, InfluxDB |
| 1.0.2 | 2026-11-13 | 534 | Security modules, newsletter, shop, entity migration |
| 1.1.0 | 2026-05-01 | — | Branch split from 1.0.x, refactoring preparation |
| 1.1.1 | 2026-11-13 | 2 | Bugfixes: Undo, Forms AJAX, IP check entity |

---

*The version numbers of individual modules may differ from the repository version, as modules are versioned independently.*