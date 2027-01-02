let ModuleAdminLogRequests = {
	init: function(){
		let tooltip = jQuery('<div class="log-request-tooltip" role="tooltip"></div>').hide().appendTo('body');
		let hide = function(){
			tooltip.hide();
		};
		let show = function(){
			let column = jQuery(this);
			tooltip.empty().append(jQuery('<div></div>').text(column.attr('data-title')));
			JSON.parse(column.attr('data-rows')).forEach(function(row){
				jQuery('<div></div>')
					.append(jQuery('<i></i>').addClass(row[0]))
					.append(jQuery('<b></b>').text(row[2]))
					.append(document.createTextNode(row[1]))
					.appendTo(tooltip);
			});
			tooltip.css({left: 0, top: 0}).show();
			let offset = column.offset();
			let left = offset.left + column.outerWidth() + 8;
			if(left + tooltip.outerWidth() > jQuery(window).width() - 8)
				left = offset.left - tooltip.outerWidth() - 8;
			tooltip.css({left: Math.max(8, left) + 'px', top: offset.top + 'px'});
		};
		jQuery('.log-request-column').on('mouseenter focus', show).on('mouseleave blur', hide);
	}
};
