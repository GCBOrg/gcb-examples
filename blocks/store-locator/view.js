/* Store locator: filter the list as the visitor types. With no script, every store shows. */
document.querySelectorAll( '.store-locator' ).forEach( ( locator ) => {
	const input = locator.querySelector( '.store-locator__search' );
	const stores = locator.querySelectorAll( '.store-locator__store' );
	const none = locator.querySelector( '.store-locator__none' );
	if ( ! input ) {
		return;
	}
	input.addEventListener( 'input', () => {
		const term = input.value.toLowerCase().trim();
		let shown = 0;
		stores.forEach( ( store ) => {
			const match = ( store.dataset.storeSearch || '' ).includes( term );
			store.hidden = ! match;
			shown += match ? 1 : 0;
		} );
		if ( none ) {
			none.hidden = shown > 0;
		}
	} );
} );
