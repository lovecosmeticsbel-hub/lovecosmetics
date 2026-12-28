( () => {
	const SHOP = 'https://lovecosmetics.by/';
	const CARE = SHOP + 'product-category/uhod-za-liczom/';
	const $ = ( root, sel ) => root.querySelector( sel );
	const el = ( html ) => {
		const t = document.createElement( 'template' );
		t.innerHTML = html.trim();
		return t.content.firstElementChild;
	};

	// соседние плитки одинаковы во всех вариантах
	document.querySelectorAll( '.hero' ).forEach( ( hero ) => {
		hero.prepend( $( document, '#left' ).content.cloneNode( true ) );
		hero.append( $( document, '#right' ).content.cloneNode( true ) );
	} );

	// 1. подбор
	const concerns = [
		[ 'Сухость', '13894.jpg', '#DCEAF3', 'Dr.Ceuracle', 'Ампула с гиалуроновой кислотой', 'Br 69.00', 'uvlazhnyayushhaya-ampulnaya-syvorotka-dlya-licza-dr-ceuracle-hyal-reyouth-ampoule-50ml' ],
		[ 'Высыпания', '13777.jpg', '#F7D6D3', 'medicube', 'Сыворотка с янтарной кислотой', 'Br 75.00', 'syvorotka-dlya-problemnoj-kozhi-s-yantarnoj-kislotoj-medicube-red-succinic-acid-serum-30-ml' ],
		[ 'Тусклость', '13834.jpg', '#E9F0D8', 'Beauty of Joseon', 'Сыворотка с витамином C', 'Br 69.00', 'osvetlyayushhaya-syvorotka-s-vitaminom-s-beauty-of-joseon-light-on-serum-centella-vita-c-30-ml' ],
		[ 'Поры', '13993.jpg', '#FBD9DF', 'numbuzin', 'Молочная сыворотка с бифидой', 'Br 82.00', 'molochnaya-syvorotka-dlya-suzheniya-por-numbuzin-no-3-bifida-bakuchiol-zero-pore-serum-30-ml' ],
		[ 'Упругость', '13875.jpg', '#E6E3E0', 'SKIN&LAB', 'Сыворотка с ретинолом и пептидами', 'Br 75.00', 'syvorotka-s-retinolom-i-peptidami-skinlab-retinol-repair-serum-30-ml' ],
		[ 'Чувствительность', '13741.webp', '#F3E4DC', 'Centellian24', 'Восстанавливающая ампула', 'Br 75.00', 'vosstanavlivayushhaya-ampula-dlya-chuvstvitelnoj-kozhi-centellian24-madeca-daily-repair-ampoule-30-ml' ],
	];
	const pick = $( document, '[data-pick]' );
	const chips = concerns.map( ( c, i ) => {
		const b = el( '<button type="button"></button>' );
		b.textContent = c[ 0 ];
		b.addEventListener( 'click', () => showConcern( i ) );
		$( pick, '[data-chips]' ).append( b );
		return b;
	} );
	function showConcern( i ) {
		const [ , img, tint, brand, name, price, slug ] = concerns[ i ];
		chips.forEach( ( b, j ) => b.setAttribute( 'aria-pressed', i === j ) );
		pick.style.backgroundColor = tint;
		$( pick, '[data-img]' ).src = 'img/' + img;
		$( pick, '[data-img]' ).alt = name;
		$( pick, '[data-brand]' ).textContent = brand;
		$( pick, '[data-name]' ).textContent = name;
		$( pick, '[data-price]' ).textContent = price;
		$( pick, '[data-link]' ).href = SHOP + 'product/' + slug + '/';
	}
	showConcern( 0 );

	// 2. ритуал
	const routines = {
		day: [
			[ '9212.jpg', 'Умывание', 'Пенка или гель', 'ochishhenie/penki-i-geli-dlya-umyvaniya/' ],
			[ '10892.jpg', 'Тонер', 'Возвращает влагу', 'tonizirovanie/tonery-i-essenczii/' ],
			[ '13834.jpg', 'Сыворотка', 'Днём — с витамином C', 'syvorotki-i-ampuly/' ],
			[ '9498.jpg', 'SPF', 'Последний шаг утром', 'zashhita-ot-solncza/' ],
		],
		night: [
			[ '14002.jpg', 'Гидрофильное масло', 'Снимает макияж и SPF', 'ochishhenie/gidrofilnye-masla-i-balzamy/' ],
			[ '9208.png', 'Умывание', 'Смывает остатки масла', 'ochishhenie/penki-i-geli-dlya-umyvaniya/' ],
			[ '13875.jpg', 'Сыворотка', 'Вечером — с ретинолом', 'syvorotki-i-ampuly/' ],
			[ '10903.jpg', 'Крем', 'Закрывает уход', 'uvlazhnenie/krema-dlya-licza/' ],
		],
	};
	const ritual = $( document, '[data-ritual]' );
	const times = ritual.querySelectorAll( '[data-time]' );
	function showTime( time ) {
		ritual.classList.toggle( 'night', 'night' === time );
		times.forEach( ( b ) => b.setAttribute( 'aria-pressed', b.dataset.time === time ) );
		$( ritual, '[data-steps]' ).innerHTML = routines[ time ].map( ( [ img, name, hint, path ], i ) => `<li><a href="${ CARE + path }"><em>${ i + 1 }</em><span class="thumb"><img src="img/${ img }" alt=""></span><span class="step"><b>${ name }</b>${ hint }</span><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17 17 7M8 7h9v9"/></svg></a></li>` ).join( '' );
	}
	times.forEach( ( b ) => b.addEventListener( 'click', () => showTime( b.dataset.time ) ) );
	showTime( 'day' );

	// 4. сторис
	const frames = [
		[ 'l-cleansing.webp', '50% 50%', 'Ритуал очищения', 'Пенки и гели для умывания', 'ochishhenie/penki-i-geli-dlya-umyvaniya/', 'Девушка умывается пенкой' ],
		[ 'l-routine.webp', '50% 50%', 'Капля в ладонь', 'Сыворотки и ампулы', 'syvorotki-i-ampuly/', 'Сыворотка капает из пипетки в ладонь' ],
		[ 'l-sheetmask.webp', '72% 50%', 'Вечер с маской', 'Тканевые маски', 'maski/tkanevye-maski/', 'Девушка в тканевой маске с чашкой чая' ],
	];
	const FRAME_MS = 5000;
	const stories = $( document, '[data-stories]' );
	const still = window.matchMedia( '(prefers-reduced-motion: reduce)' );
	const photos = frames.map( ( [ img, pos, , , , alt ] ) => {
		const i = el( `<img src="img/${ img }" alt="${ alt }" style="object-position:${ pos }">` );
		$( stories, '[data-frames]' ).append( i );
		return i;
	} );
	const bars = frames.map( () => {
		const b = el( '<span><i></i></span>' );
		$( stories, '[data-bars]' ).append( b );
		return b.firstElementChild;
	} );
	let frame = 0, elapsed = 0, paused = false, last = 0;
	function drawBars() {
		bars.forEach( ( b, i ) => {
			b.style.width = ( i < frame ? 100 : i > frame ? 0 : still.matches ? 100 : 100 * elapsed / FRAME_MS ) + '%';
		} );
	}
	function showFrame( i ) {
		frame = ( i + frames.length ) % frames.length;
		elapsed = 0;
		photos.forEach( ( p, j ) => {
			p.classList.toggle( 'on', j === frame );
			p.setAttribute( 'aria-hidden', j !== frame );
		} );
		$( stories, '[data-title]' ).textContent = frames[ frame ][ 2 ];
		$( stories, '[data-sub]' ).textContent = frames[ frame ][ 3 ];
		$( stories, '[data-link]' ).href = CARE + frames[ frame ][ 4 ];
		drawBars();
	}
	$( stories, '.tap-prev' ).addEventListener( 'click', () => showFrame( frame - 1 ) );
	$( stories, '.tap-next' ).addEventListener( 'click', () => showFrame( frame + 1 ) );
	$( stories, '.pause' ).addEventListener( 'click', ( e ) => {
		paused = ! paused;
		e.currentTarget.setAttribute( 'aria-label', paused ? 'Продолжить' : 'Пауза' );
		$( stories, '.pause path' ).setAttribute( 'd', paused ? 'M7 4l13 8-13 8z' : 'M6 4h4v16H6zM14 4h4v16h-4z' );
	} );
	showFrame( 0 );
	requestAnimationFrame( function tick( now ) {
		const dt = Math.min( now - ( last || now ), 100 );
		last = now;
		if ( ! paused && ! still.matches ) {
			elapsed += dt;
			if ( elapsed >= FRAME_MS ) {
				showFrame( frame + 1 );
			} else {
				drawBars();
			}
		}
		requestAnimationFrame( tick );
	} );

	// 5. колода
	const masks = [
		[ '9833.jpg', 'С коллагеном и пептидами', 'Br 6.00', 'uvlazhnyayushhaya-maska-s-kollagenom-i-peptidami-jmsolution-water-luminous-sos-ringer-collagen-mask' ],
		[ '9816.jpg', 'С гиалуроновой кислотой', 'Br 6.00', 'uvlazhnyayushhaya-vitaminnaya-maska-s-gialuronovoj-kislotoj-jmsolution-derma-care-vita-moisture-jelly-mask' ],
		[ '9888.jpg', 'С протеинами шёлка', 'Br 6.00', 'tkanevaya-maska-s-proteinami-kokona-zolotogo-shelkopryada-jmsolution-water-luminous-golden-cocoon-mask-plus' ],
		[ '9893.jpg', 'Ультраувлажняющая', 'Br 6.00', 'ultrauvlazhnyayushhaya-tkanevaya-maska-jmsolution-water-luminous-s-o-s-ringer-mask-plus' ],
		[ '9821.jpg', 'С ниацинамидом', 'Br 6.00', 'osvetlyayushhaya-vitaminnaya-maska-c-niaczinamidom-jmsolution-derma-care-vita-whitening-jelly-mask' ],
		[ '9883.jpg', 'С золотом и икрой', 'Br 4.00', 'ultratonkaya-tkanevaya-maska-s-zolotom-i-ikroj-jmsolution-active-golden-caviar-nourishing-mask-prime' ],
	];
	// место карты в веере: [ сдвиг x, сдвиг y, поворот, слой ]; первая — вытянутая
	const fan = [ [ 0, 0, -2, 6 ], [ 46, 6, 9, 5 ], [ 78, 22, 18, 3 ], [ 0, 4, 3, 1 ], [ -78, 22, -20, 2 ], [ -46, 6, -11, 4 ] ];
	const deck = $( document, '[data-deck]' );
	const cards = masks.map( ( [ img ] ) => {
		const c = el( `<div><img src="img/${ img }" alt=""></div>` );
		$( deck, '[data-fan]' ).append( c );
		return c;
	} );
	let top = 0;
	function showMask( i ) {
		top = i;
		cards.forEach( ( c, j ) => {
			const [ x, y, r, z ] = fan[ ( j - top + cards.length ) % cards.length ];
			c.style.transform = `translate(${ x }px,${ y }px) rotate(${ r }deg)`;
			c.style.zIndex = z;
		} );
		$( deck, '[data-name]' ).textContent = masks[ i ][ 1 ];
		$( deck, '[data-price]' ).textContent = masks[ i ][ 2 ];
		$( deck, '[data-link]' ).href = SHOP + 'product/' + masks[ i ][ 3 ] + '/';
	}
	$( deck, '[data-draw]' ).addEventListener( 'click', () => showMask( ( top + 1 + Math.floor( Math.random() * ( masks.length - 1 ) ) ) % masks.length ) );
	showMask( 0 );
} )();
