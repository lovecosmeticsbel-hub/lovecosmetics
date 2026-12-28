/**
 * Product edit screen: splits the pasted text into fields, offers characteristics, shows what is
 * still empty and makes WooCommerce's «Атрибуты» tab compact with an instant search.
 * Data comes with the page (lcwProduct); requests are sent only by the two buttons and by creating a value.
 */
( function ( $ ) {
	'use strict';

	var data = window.lcwProduct;
	var root = document.getElementById( 'lcw-product' );
	if ( ! data || ! root ) {
		return;
	}
	var t = data.i18n;
	var FIELDS = { description: 'content', composition: 'lcw_composition', usage: 'lcw_usage', short: 'excerpt' };

	/* ── Texts ─────────────────────────────────────────────────────── */

	function visual( id ) {
		var editor = window.tinymce && window.tinymce.get( id );
		return editor && ! editor.isHidden() ? editor : null;
	}

	function read( field ) {
		var editor = visual( FIELDS[ field ] );
		var area = document.getElementById( FIELDS[ field ] );
		return editor ? editor.getContent() : area ? area.value : '';
	}

	function write( field, html ) {
		var editor = visual( FIELDS[ field ] );
		var area = document.getElementById( FIELDS[ field ] );
		if ( editor ) {
			editor.setContent( window.switchEditors ? window.switchEditors.wpautop( html ) : html );
			editor.save();
			editor.fire( 'change' );
		} else if ( area ) {
			area.value = html;
		}
	}

	function hasText( html ) {
		var doc = new DOMParser().parseFromString( html, 'text/html' );
		return '' !== doc.body.textContent.replace( /[\s\u00a0\u200b]+/g, '' ) || !! doc.querySelector( 'img' );
	}

	/** Same comparison as Registry::key() on the server, enough to notice a duplicate. */
	function key( text ) {
		return text.toLowerCase().replace( /ё/g, 'е' ).replace( /[™®«»"]/g, '' ).replace( /[\s\u00a0]+/g, ' ' ).trim();
	}

	/* ── Attributes tab ────────────────────────────────────────────── */

	var $list = $( '#product_attributes .product_attributes' );

	function row( taxonomy ) {
		return $list.children( '.woocommerce_attribute' ).filter( function () {
			return this.dataset.taxonomy === taxonomy;
		} );
	}

	function values( taxonomy ) {
		return ( row( taxonomy ).find( 'select.attribute_values' ).val() || [] ).map( Number );
	}

	function forVariations( taxonomy ) {
		return 'variable' === $( '#product-type' ).val() && row( taxonomy ).find( '.woocommerce_attribute_used_for_variations' ).is( ':checked' );
	}

	function addRow( taxonomy ) {
		var template = document.querySelector( '[data-lcw-row="' + taxonomy + '"]' );
		if ( row( taxonomy ).length || ! template ) {
			return row( taxonomy );
		}
		var index = 0;
		$list.find( '[name^="attribute_names["]' ).each( function () {
			index = Math.max( index, parseInt( this.name.replace( /\D+/g, '' ), 10 ) + 1 );
		} );
		// WooCommerce leaves one empty «Новый атрибут» row in an empty list.
		$list.children( '.woocommerce_attribute' ).each( function () {
			var name = this.querySelector( 'input.attribute_name' );
			var text = this.querySelector( 'textarea' );
			if ( name && text && ! name.value && ! text.value ) {
				this.remove();
			}
		} );
		var $row = $( $.parseHTML( template.innerHTML.trim().replace( /__lcw__/g, String( index ) ) ) ).appendTo( $list );
		$row.find( '.attribute_position' ).val( $list.children( '.woocommerce_attribute' ).index( $row ) );
		$row.find( '.enable_variation' ).toggle( 'variable' === $( '#product-type' ).val() );
		$( document.body ).trigger( 'wc-enhanced-select-init' );
		$( document.body ).trigger( 'woocommerce_added_attribute' );
		return $row;
	}

	function select( taxonomy, id, name ) {
		var $select = addRow( taxonomy ).find( 'select.attribute_values' );
		if ( ! $select.length ) {
			return;
		}
		var option = $select.find( 'option[value="' + id + '"]' )[ 0 ];
		if ( ! option ) {
			option = new Option( name, id, true, true );
		}
		// Values are saved in the order of the options.
		$select.append( option );
		option.selected = true;
		$select.trigger( 'change' );
	}

	/** Our select: all values are on the page, other spellings are searched too, a missing value can be created. */
	function enhance( element ) {
		var taxonomy = element.dataset.taxonomy;
		var terms = data.terms[ taxonomy ];
		if ( ! terms || element.dataset.lcw ) {
			return;
		}
		element.dataset.lcw = '1';
		var $select = $( element );
		if ( $select.hasClass( 'select2-hidden-accessible' ) ) {
			$select.selectWoo( 'destroy' );
		}
		$select.addClass( 'enhanced' );
		var other = {};
		terms.forEach( function ( term ) {
			other[ term[ 0 ] ] = key( term[ 1 ] + ' | ' + term[ 2 ] );
			if ( ! $select.find( 'option[value="' + term[ 0 ] + '"]' ).length ) {
				$select.append( new Option( term[ 1 ], term[ 0 ], false, false ) );
			}
		} );
		$select.selectWoo( {
			width: '100%',
			placeholder: t.select,
			closeOnSelect: false,
			language: { noResults: function () { return t.noResults; } },
			tags: data.canCreate,
			createTag: function ( params ) {
				var name = ( params.term || '' ).trim();
				var same = terms.some( function ( term ) {
					return key( term[ 1 ] ) === key( name ) || ( ' | ' + key( term[ 2 ] ) + ' | ' ).indexOf( ' | ' + key( name ) + ' | ' ) > -1;
				} );
				return ! name || same ? null : { id: 'new:' + name, text: name, isNew: true };
			},
			insertTag: function ( list, tag ) {
				list.push( tag );
			},
			templateResult: function ( item ) {
				return item.isNew ? t.create + ' «' + item.text + '»' : item.text;
			},
			matcher: function ( params, item ) {
				var term = key( params.term || '' );
				return ! term || ( other[ item.id ] || key( item.text || '' ) ).indexOf( term ) > -1 ? item : null;
			},
		} );
		$select.on( 'select2:select', function ( event ) {
			var item = event.params.data;
			var option = $select.find( 'option' ).filter( function () {
				return this.value === String( item.id );
			} )[ 0 ];
			if ( 0 !== String( item.id ).indexOf( 'new:' ) ) {
				// Values are saved in the order of the options: the chosen one goes last.
				if ( option ) {
					$select.append( option ).trigger( 'change' );
				}
				return;
			}
			create( $select, taxonomy, item.text, option );
		} );
	}

	function create( $select, taxonomy, name, option ) {
		$.post( data.url, {
			action: 'woocommerce_add_new_attribute',
			taxonomy: taxonomy,
			term: name,
			security: window.woocommerce_admin_meta_boxes.add_attribute_nonce,
		} ).done( function ( response ) {
			if ( response && response.term_id ) {
				data.terms[ taxonomy ].push( [ response.term_id, response.name, '' ] );
				$( option ).remove();
				$select.append( new Option( response.name, response.term_id, true, true ) ).trigger( 'change' );
				return;
			}
			$( option ).remove();
			$select.trigger( 'change' );
			message( ( response && response.error ) || t.error, true );
		} ).fail( function () {
			$( option ).remove();
			$select.trigger( 'change' );
			message( t.error, true );
		} );
	}

	function enhanceAll() {
		$list.find( 'select.attribute_values' ).each( function () {
			enhance( this );
		} );
	}

	/* ── Rows of a new product by its categories ───────────────────── */

	function checkedCategories() {
		return $( '#product_catchecklist input:checked' ).map( function () {
			return Number( this.value );
		} ).get();
	}

	function isGift() {
		return data.gift > 0 && checkedCategories().indexOf( data.gift ) > -1;
	}

	/** Own list of a category, otherwise of the nearest parent in the checklist. */
	function categoryList( id ) {
		var $item = $( '#product_cat-' + id );
		while ( $item.length ) {
			var list = data.categories[ $item.attr( 'id' ).replace( 'product_cat-', '' ) ];
			if ( list && list.length ) {
				return list;
			}
			$item = $item.parent().closest( 'li[id^="product_cat-"]' );
		}
		return null;
	}

	function wanted() {
		if ( isGift() ) {
			return [];
		}
		var lists = checkedCategories().map( categoryList ).filter( Boolean );
		return lists.length ? Array.from( new Set( [].concat.apply( [], lists ) ) ) : data.basic;
	}

	function defaultRows() {
		if ( ! data.isNew ) {
			return;
		}
		var list = wanted();
		// Rows that were added for another category and are still empty.
		$list.children( '[data-lcw-auto]' ).each( function () {
			if ( list.indexOf( this.dataset.taxonomy ) < 0 && ! values( this.dataset.taxonomy ).length ) {
				this.remove();
			}
		} );
		list.forEach( function ( taxonomy ) {
			if ( ! row( taxonomy ).length ) {
				addRow( taxonomy ).attr( 'data-lcw-auto', '1' );
			}
		} );
		enhanceAll();
	}

	/* ── What is not filled yet ────────────────────────────────────── */

	var status = root.querySelector( '[data-lcw-status]' );
	var note = null;

	function element( tag, className, text ) {
		var node = document.createElement( tag );
		if ( className ) {
			node.className = className;
		}
		if ( text ) {
			node.textContent = text;
		}
		return node;
	}

	function textAttributes() {
		return $list.find( 'input.attribute_name' ).map( function () {
			return key( this.value );
		} ).get();
	}

	/** Fields that the chosen categories (or the «Аксессуар» mark) do not need. */
	function notNeeded() {
		var out = checkedCategories().reduce( function ( list, id ) {
			return list.concat( data.free[ id ] || [] );
		}, [] );
		var mark = root.querySelector( '[data-lcw-not-cosmetic]' );
		return mark && mark.checked ? out.concat( [ 'composition', 'usage', 'size', 'actives', 'type' ] ) : out;
	}

	function missing() {
		var out = [];
		var free = notNeeded();
		[ 'description', 'short', 'composition', 'usage' ].forEach( function ( field ) {
			if ( free.indexOf( field ) > -1 ) {
				return;
			}
			if ( ! hasText( read( field ) ) ) {
				out.push( { label: t[ field ], target: document.getElementById( 'wp-' + FIELDS[ field ] + '-wrap' ) || root } );
			}
		} );
		var brands = document.getElementById( 'product_brandchecklist' );
		if ( brands && ! isGift() && ! brands.querySelector( 'input:checked' ) ) {
			out.push( { label: t.brand, target: document.getElementById( 'product_branddiv' ) || brands } );
		}
		var texts = textAttributes();
		wanted().forEach( function ( taxonomy ) {
			var group = Object.keys( data.groups ).filter( function ( name ) {
				return data.groups[ name ].indexOf( taxonomy ) > -1;
			} )[ 0 ];
			if ( free.indexOf( group ) > -1 ) {
				return;
			}
			var same = group ? data.groups[ group ] : [ taxonomy ];
			var filled = same.some( function ( name ) {
				return values( name ).length || texts.indexOf( key( data.labels[ name ] || '' ) ) > -1;
			} );
			if ( ! filled ) {
				out.push( { label: data.labels[ taxonomy ], tab: true } );
			}
		} );
		return out;
	}

	function showStatus() {
		$( '[data-lcw-cosmetic]' ).toggle( ! isGift() );
		var list = missing();
		status.textContent = '';
		status.classList.toggle( 'is-complete', ! list.length );
		status.append( element( 'span', '', list.length ? t.missing : t.complete ) );
		list.forEach( function ( item ) {
			var button = element( 'button', 'lcw-product__chip', item.label );
			button.type = 'button';
			button.addEventListener( 'click', function () {
				if ( item.tab ) {
					$( '.attribute_options a' ).trigger( 'click' );
				}
				( item.tab ? document.getElementById( 'woocommerce-product-data' ) : item.target ).scrollIntoView( { behavior: 'smooth', block: 'start' } );
			} );
			status.append( button );
		} );
	}

	var timer = 0;
	function later() {
		clearTimeout( timer );
		timer = setTimeout( showStatus, 400 );
	}

	function message( text, isError, action ) {
		if ( note ) {
			note.remove();
		}
		note = element( 'div', 'lcw-product__note' + ( isError ? ' is-error' : '' ), text );
		note.setAttribute( 'role', isError ? 'alert' : 'status' );
		if ( action ) {
			var button = element( 'button', 'button-link', action.label );
			button.type = 'button';
			button.addEventListener( 'click', action.run );
			note.append( ' ', button );
		}
		status.before( note );
	}

	/* ── Preview ───────────────────────────────────────────────────── */

	function request( mode, button, done ) {
		button.disabled = true;
		$.post( data.url, {
			action: data.action,
			nonce: data.nonce,
			mode: mode,
			title: $( '#title' ).val() || '',
			description: read( 'description' ),
			composition: read( 'composition' ),
			usage: read( 'usage' ),
		} ).done( function ( response ) {
			if ( response && response.success ) {
				done( response.data );
			} else {
				message( ( response && response.data && response.data.message ) || t.error, true );
			}
		} ).fail( function () {
			message( t.error, true );
		} ).always( function () {
			button.disabled = false;
		} );
	}

	/** Checkbox lines of new characteristics; values already chosen and variation attributes are left out. */
	function suggestions( suggest ) {
		var items = suggest.items.filter( function ( item ) {
			return ! forVariations( item.taxonomy ) && values( item.taxonomy ).indexOf( item.id ) < 0;
		} );
		var box = element( 'div', 'lcw-dialog__suggest' );
		var groups = {};
		items.forEach( function ( item ) {
			if ( ! groups[ item.taxonomy ] ) {
				groups[ item.taxonomy ] = element( 'fieldset' );
				groups[ item.taxonomy ].append( element( 'legend', '', item.label ) );
				box.append( groups[ item.taxonomy ] );
			}
			var label = element( 'label' );
			var input = element( 'input' );
			input.type = 'checkbox';
			input.checked = item.checked;
			input.lcwItem = item;
			label.append( input, ' ' + item.name + ' ', element( 'small', '', item.reason ) );
			groups[ item.taxonomy ].append( label );
		} );
		if ( ! items.length ) {
			box.append( element( 'p', 'description', t.noSuggest ) );
		}
		if ( suggest.unknown.length ) {
			box.append( element( 'p', 'description', t.unknown + ' ' + suggest.unknown.join( '; ' ) ) );
		}
		box.lcwCount = items.length;
		return box;
	}

	function applySuggestions( box, all ) {
		box.querySelectorAll( 'input' ).forEach( function ( input ) {
			if ( input.lcwItem && ( all || input.checked ) ) {
				select( input.lcwItem.taxonomy, input.lcwItem.id, input.lcwItem.name );
			}
		} );
		enhanceAll();
	}

	function dialog( title, body, buttons ) {
		var box = element( 'dialog', 'lcw-dialog' );
		var foot = element( 'div', 'lcw-dialog__foot' );
		var heading = element( 'h2', '', title );
		heading.id = 'lcw-dialog-title';
		box.setAttribute( 'aria-labelledby', heading.id );
		buttons.concat( [ { label: t.cancel } ] ).forEach( function ( item ) {
			var button = element( 'button', 'button' + ( item.primary ? ' button-primary' : '' ), item.label );
			button.type = 'button';
			button.addEventListener( 'click', function () {
				if ( item.run ) {
					item.run();
				}
				box.close();
			} );
			foot.append( button );
		} );
		box.append( heading, body, foot );
		box.addEventListener( 'close', function () {
			box.remove();
		} );
		document.body.append( box );
		box.showModal();
	}

	/** Preview is inert: parsed apart, without scripts and handlers. */
	function preview( html ) {
		var node = element( 'div', 'lcw-dialog__text' );
		if ( ! hasText( html ) ) {
			node.append( element( 'i', '', t.empty ) );
			return node;
		}
		var doc = new DOMParser().parseFromString( window.switchEditors ? window.switchEditors.wpautop( html ) : html, 'text/html' );
		doc.querySelectorAll( 'script,style,iframe,object,embed,form' ).forEach( function ( bad ) {
			bad.remove();
		} );
		doc.querySelectorAll( '*' ).forEach( function ( tag ) {
			Array.from( tag.attributes ).forEach( function ( attribute ) {
				if ( 'href' !== attribute.name || ! /^(https?:|\/|#|mailto:)/i.test( attribute.value ) ) {
					tag.removeAttribute( attribute.name );
				}
			} );
		} );
		node.append.apply( node, Array.from( doc.body.childNodes ) );
		return node;
	}

	function showSplit( result ) {
		var split = result.split;
		if ( ! split.found.length ) {
			message( t.nothing, true );
			return;
		}
		var body = element( 'div', 'lcw-dialog__body' );
		var columns = element( 'div', 'lcw-dialog__columns' );
		var boxes = {};
		if ( split.notes.length ) {
			body.append( element( 'p', 'lcw-dialog__warn', t.check + ' ' + split.notes.join( '; ' ) ) );
		}
		split.found.forEach( function ( field ) {
			var column = element( 'section' );
			var filled = hasText( read( field ) );
			var label = element( 'label' );
			var input = element( 'input' );
			input.type = 'checkbox';
			input.checked = ! filled && hasText( split[ field ] );
			input.disabled = ! hasText( split[ field ] );
			boxes[ field ] = input;
			label.append( input, ' ', element( 'b', '', t[ field ] ) );
			column.append( label );
			if ( filled ) {
				column.append( element( 'p', 'lcw-dialog__warn', t.filled ) );
			}
			column.append( preview( split[ field ] ) );
			columns.append( column );
		} );
		var rest = element( 'section' );
		rest.append( element( 'b', '', t.description ), element( 'p', 'description', t.shortened ), preview( split.description ) );
		columns.prepend( rest );
		var chosen = suggestions( result.suggest );
		body.append( columns, element( 'h3', '', t.suggestTitle ), chosen );

		dialog( t.splitTitle, body, [ {
			label: t.apply,
			primary: true,
			run: function () {
				var before = { description: read( 'description' ), composition: read( 'composition' ), usage: read( 'usage' ) };
				var taken = split.found.filter( function ( field ) {
					return boxes[ field ].checked;
				} );
				applySuggestions( chosen, false );
				taken.forEach( function ( field ) {
					write( field, split[ field ] );
				} );
				// A section that was not accepted stays in the description, under its heading.
				if ( taken.length ) {
					write( 'description', split.found.reduce( function ( html, field ) {
						return taken.indexOf( field ) < 0 && hasText( split[ field ] ) ? html + '\n\n<p><strong>' + t[ field ] + ':</strong></p>\n\n' + split[ field ] : html;
					}, split.description ) );
				}
				showStatus();
				message( t.done, false, taken.length ? {
					label: t.undo,
					run: function () {
						Object.keys( before ).forEach( function ( field ) {
							write( field, before[ field ] );
						} );
						note.remove();
						showStatus();
					},
				} : null );
			},
		} ] );
	}

	function showSuggest( result ) {
		var box = suggestions( result.suggest );
		if ( ! box.lcwCount && ! result.suggest.unknown.length ) {
			message( t.noSuggest );
			return;
		}
		var finish = function ( all ) {
			return function () {
				applySuggestions( box, all );
				showStatus();
				message( t.done );
			};
		};
		dialog( t.suggestTitle, box, box.lcwCount ? [ { label: t.apply, primary: true, run: finish( false ) }, { label: t.applyAll, run: finish( true ) } ] : [] );
	}

	root.querySelector( '[data-lcw-split]' ).addEventListener( 'click', function () {
		if ( ! hasText( read( 'description' ) ) ) {
			message( t.noDesc, true );
			return;
		}
		request( 'split', this, showSplit );
	} );
	root.querySelector( '[data-lcw-suggest]' ).addEventListener( 'click', function () {
		request( 'suggest', this, showSuggest );
	} );

	/* ── Start ─────────────────────────────────────────────────────── */

	$( function () {
		$( '#product_attributes' ).addClass( 'lcw-attributes' );
		$( document.body ).on( 'wc-enhanced-select-init woocommerce_added_attribute', enhanceAll );
		$( document.body ).on( 'reload.lcw woocommerce_variations_loaded', later );
		$( '#woocommerce-product-data' ).on( 'change', later );
		$( '#product_catchecklist' ).on( 'change', 'input', function () {
			defaultRows();
			later();
		} );
		$( '#product_brandchecklist, [data-lcw-not-cosmetic]' ).on( 'change', later );
		$( document ).on( 'input change', '#content, #excerpt, #lcw_composition, #lcw_usage', later );
		if ( window.tinymce ) {
			var watch = function ( editor ) {
				if ( Object.values( FIELDS ).indexOf( editor.id ) > -1 ) {
					editor.on( 'input change keyup init SetContent', later );
				}
			};
			window.tinymce.editors.forEach( watch );
			window.tinymce.on( 'AddEditor', function ( event ) {
				watch( event.editor );
			} );
		}
		defaultRows();
		enhanceAll();
		showStatus();
	} );
}( jQuery ) );
