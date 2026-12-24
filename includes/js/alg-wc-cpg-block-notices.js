/**
 * alg-wc-cpg-block-notices.js
 *
 * Shows the "Additional notices" on the Checkout block.
 *
 * @version 2.7.0
 * @since   2.7.0
 *
 * @author WPFactory
 */

(function (data) {
	var context = "wc/checkout";
	var shown = [];
	var last = "[]";

	data.subscribe(function () {
		var cart = data.select("wc/store/cart");
		if (!cart || !cart.hasFinishedResolution("getCartData")) {
			return;
		}

		var extension = cart.getCartData().extensions["alg-wc-cpg"];
		var notices = (extension && extension.notices) || [];
		var current = JSON.stringify(notices);
		if (current === last) {
			return;
		}
		last = current;

		var actions = data.dispatch("core/notices");
		shown.forEach(function (id) {
			actions.removeNotice(id, context);
		});
		shown = notices.map(function (content, i) {
			var id = "alg-wc-cpg-" + i;
			actions.createNotice(window.algWcCpgNoticeStatus || "info", content, {
				id: id,
				context: context,
				isDismissible: true,
				speak: false,
			});
			return id;
		});
	});
})(window.wp.data);
