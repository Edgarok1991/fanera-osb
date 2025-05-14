var CookieThumper = {
	setCookie: function (name, value, expires, path, domain, secure) {
		var currentDate = new Date();
		currentDate.setDate(currentDate.getDate() + 365);
		var currentDateString = currentDate.toUTCString();
		document.cookie = name + "=" + escape(value) + "; expires=" + currentDateString + "; path=/" + "" + "; secure";
	},
	getCookie: function (name) {
		var cookie = " " + document.cookie;
		var search = " " + name + "=";
		var setStr = null;
		var offset = 0;
		var end = 0;
		if (cookie.length > 0) {
			offset = cookie.indexOf(search);
			if (offset != -1) {
				offset += search.length;
				end = cookie.indexOf(";", offset)
				if (end == -1) {
					end = cookie.length;
				}
				setStr = unescape(cookie.substring(offset, end));
			}
		}
		return (setStr);
	},
	delCookie: function (name) {
		document.cookie = name + "=" + "; expires=Thu, 01 Jan 1970 00:00:01 GMT";
	}
};

var topMsg = {
	init: function(){
		var userType = CookieThumper.getCookie('cookiepolicy');
		if (userType != 'passed') {
			$('.js-top-msg').css({'display': 'block', 'top': 'auto', 'bottom': 0 + 'px' });
		}
		
		$(document).on('click', '.top-msg__close', function(e){
			var $this = $(e.currentTarget);
			topMsg.hidden($this);
		});
	
		$(document).on('click', '.js-top-msg .btn', function(e){
			var $this = $(e.currentTarget);
			CookieThumper.setCookie('cookiepolicy', 'passed');
			topMsg.hidden($this);
		});

	},

	hidden: function(e){
		$(e).parents('.js-top-msg').css('display', 'none').remove();
	}
}

$(function() {
	topMsg.init();
});

