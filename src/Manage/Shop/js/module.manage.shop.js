ModuleManageShop = {};
ModuleManageShopShipping = {
	toggleModalCountries: function(){
		if(jQuery("#input_zone_fallback").is(":checked"))
			jQuery("#modalAddZone #modal-countries").hide();
		else
			jQuery("#modalAddZone #modal-countries").show();
	},
	toggleModalWeight: function(){
		if(jQuery("#input_grade_fallback").is(":checked"))
			jQuery("#input_grade_weight").addClass("disabled").prop("disabled", true);
		else
			jQuery("#input_grade_weight").removeClass("disabled").prop("disabled", null);
	}
};
