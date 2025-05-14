BX.ready(function(){
	function yookassaUpdateTotal()
	{
		if (!BX('vampirus_payment_total')) {
			return;
		}
		var sum = 0;
		document.querySelectorAll('.vampirus_payment_position:checked').forEach(function(el){
			let res = BX('vampirus_payment_qty_' + el.value).value * BX('vampirus_payment_price_' + el.value).value
			sum += res.toFixed(2) - 0
		});
		BX('vampirus_payment_total').value = sum.toFixed(2);
	}
	document.querySelectorAll('.vampirus_payment_qty, .vampirus_payment_price').forEach((el) => {
		BX.bind(el, 'change', yookassaUpdateTotal);
	});
	document.querySelectorAll('.vampirus_payment_position').forEach((el) => {
		BX.bind(el, 'click', yookassaUpdateTotal);
	});
	yookassaUpdateTotal();
})