var Auth = {

	autoLogout: {
		seconds: 0,
		interval: null,
		left: 0,
		url: './auth/logout'
	},
	config: [],
	oneMinute: 60,
	userId: 0,
	session: {
		isChecking: false,
		isLeaving: false,
		lastCheck: 0,
		lastTick: 0
	},

	init: function(userId, rememberUser){
		Auth.userId = userId;
		Auth.config	= settings.Resource_Authentication;
		if(userId){
			if(!rememberUser)
				Auth.initAutoLogout();
			Auth.initSessionRefresh();
		}
	},

	/**
	 *	Leaves login page as soon as user has logged in within another tab, on returning to this tab.
	 *	@param		string		from		Requested page to go to after login
	 */
	initLogin: function(from){
		var check = function(){
			if(document.visibilityState === 'hidden')
				return;
			Auth.requestStatus(function(isAuthenticated){
				if(isAuthenticated)
					document.location.replace(Auth.getLoginUrl(from));					//  forwards to requested page
			});
		};
		document.addEventListener('visibilitychange', check);
		window.addEventListener('focus', check);
	},

	initAutoLogout: function(){
		var minutes = parseInt(Auth.config.logout_auto_minutes);
		if(!Auth.config.logout_auto || !minutes)
			return;
		Auth.autoLogout.seconds = minutes * Auth.oneMinute;
		$.ajax({
			url: './ajax/auth/isAuthenticated',
			dataType: 'json',
			success: function(status){
				if(!status)
					return;
				if(Auth.config.logout_auto_forward_controller){
					Auth.autoLogout.url += '/'+Auth.config.logout_auto_forward_controller;
					if(Auth.config.logout_auto_forward_action)
						Auth.autoLogout.url += '/'+Auth.config.logout_auto_forward_action;
				}
				Auth.autoLogout.url += '?autoLogout';
				Auth.refreshAutoLogoutInterval();
				$("body").on('click', function(){
					Auth.refreshAutoLogoutInterval();
				});
				Auth.autoLogout.left = minutes * Auth.oneMinute;
				Auth.updateAutoLogoutTimer();
				window.setInterval(Auth.updateAutoLogoutTimer, 1000);
			}
		});
	},

	initSessionRefresh:function(){
		var minutes = parseInt(Auth.config.session_refresh_minutes);
		if(!Auth.config.session_refresh || !minutes)
			return;
		window.setInterval(Auth.checkSession, minutes * Auth.oneMinute * 1000);
		Auth.session.lastCheck = Auth.session.lastTick = Date.now();
		document.addEventListener('visibilitychange', Auth.checkSessionOnReturn);
		window.addEventListener('focus', Auth.checkSessionOnReturn);
		window.addEventListener('pageshow', Auth.checkSessionOnReturn);
		window.setInterval(Auth.checkSessionOnTick, 15 * 1000);
		$(document).ajaxError(function(event, xhr){
			if(xhr.status === 401)
				Auth.checkSession();
		});
	},

	/**
	 *	Asks server whether user is logged in.
	 *	Does nothing if server is not reachable, for example right after waking up the computer.
	 */
	requestStatus: function(callback){
		if(Auth.session.isChecking)
			return;
		Auth.session.isChecking = true;
		Auth.session.lastCheck = Date.now();
		$.ajax({
			url: './ajax/auth/isAuthenticated',
			dataType: 'json',
			type: 'POST',
			global: false,
			timeout: 10 * 1000,
			success: function(json){
				if(json && json.data && typeof json.data.result !== "undefined")
					callback(json.data.result, json.data.userId);
			},
			complete: function(){
				Auth.session.isChecking = false;
			}
		});
	},

	/**
	 *	Goes to login if session has expired.
	 */
	checkSession: function(){
		Auth.requestStatus(function(isAuthenticated, userId){
			if(!isAuthenticated)
				Auth.goToLogin();
			else if(userId && String(userId) !== String(Auth.userId))
				document.location.reload();											//  another user has logged in
			else
				Auth.session.isLeaving = false;
		});
	},

	/**
	 *	Checks session if user returns to this tab, at most every 10 seconds.
	 */
	checkSessionOnReturn: function(){
		if(document.visibilityState === 'hidden')
			return;
		if(Date.now() - Auth.session.lastCheck > 10 * 1000)
			Auth.checkSession();
	},

	/**
	 *	Checks session after computer has been sleeping, recognized by missing ticks.
	 */
	checkSessionOnTick: function(){
		var gap = Date.now() - Auth.session.lastTick;
		Auth.session.lastTick = Date.now();
		if(gap > 2 * Auth.oneMinute * 1000)
			Auth.checkSession();
	},

	/**
	 *	Goes to login, carrying the current page to return to after login.
	 *	Replaces the page in browser history, so it cannot be restored by going back.
	 *	Tries only once, since user can refuse to leave a page with unsaved input.
	 */
	goToLogin: function(){
		if(Auth.session.isLeaving)
			return;
		Auth.session.isLeaving = true;
		document.location.replace(Auth.getLoginUrl(Auth.getCurrentPath()));
	},

	getLoginUrl: function(from){
		return './auth/login'+(from ? '?from='+encodeURIComponent(from) : '');
	},

	/**
	 *	Returns path of current page, relative to application and including query parameters.
	 */
	getCurrentPath: function(){
		var url = document.location.href.split('#')[0];
		if(url.indexOf(document.baseURI) !== 0)
			return '';
		var parts = url.substring(document.baseURI.length).split('?');
		var query = parts.slice(1).join('?').split('&').filter(function(pair){
			return pair && pair.split('=')[0] !== 'login';								//  without username of former login
		});
		return parts[0]+(query.length ? '?'+query.join('&') : '');
	},

	refreshAutoLogoutInterval: function(){
		if(Auth.autoLogout.interval)
			window.clearInterval(Auth.autoLogout.interval);
		Auth.autoLogout.left = Auth.autoLogout.seconds;
		Auth.autoLogout.interval = window.setInterval(function(){
			document.location.href = Auth.autoLogout.url;
		}, Auth.autoLogout.seconds * 1000);
	},

	updateAutoLogoutTimer: function(){
		if(Auth.autoLogout.left > 0){
			var factorHour		= 60 * Auth.oneMinute;
			var hours	= Math.floor(Auth.autoLogout.left / factorHour );
			var minutes = Math.floor((Auth.autoLogout.left - hours * factorHour) / Auth.oneMinute);
			var seconds = Auth.autoLogout.left - hours * factorHour - minutes * Auth.oneMinute;
			if((""+seconds).length == 1)
				seconds = "0"+seconds;
			if(hours && (""+minutes).length == 1)
				minutes = "0"+minutes;
			var label	= minutes+":"+seconds;
			if(hours)
				label	= hours+":"+label;
			if(Auth.autoLogout.left <= Auth.oneMinute)
				label	= $("<span></span>").addClass( "label label-important").html(label);
			$("#auth-auto-logout-timer").html(label);
			Auth.autoLogout.left--;
		}
	}
};

(function () {
	var authVersion = settings.Resource_Authentication._version;
	if(!authVersion || authVersion.match(/0\.[0.5]\.[0-8]/))
		Auth.init(0);
}());
