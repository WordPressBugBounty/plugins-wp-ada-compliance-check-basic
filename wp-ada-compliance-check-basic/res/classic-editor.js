( function () {
	'use strict';

	var config = window.wpAdaClassicEditor || {};
	if ( ! config.postId || ! config.restUrl ) {
		return;
	}

	var i18n = config.i18n || {};
	var STORAGE_KEY = 'wpAdaShowClassicMarkers';
	var STYLE_ID = 'wp-ada-classic-tinymce-styles';

	var state = {
		errors: [],
		counts: { total: 0, error: 0, suggested: 0, theme: 0 },
		reportUrl: config.reportUrl || '',
		showMarkers: readShowMarkersPref(),
		showAllEditor: false,
		themeOpen: false,
		loading: false,
		errorMsg: '',
		announcement: '',
		isEdited: false,
		matchesByErrorId: {}, // errorId -> DOM Element (inside TinyMCE iframe) or { textIndex: number }
		matchTypeByErrorId: {}, // errorId -> 'tinymce' | 'text'
		pulseTimer: null,
	};

	var DEFAULT_VISIBLE_COUNT = 5;

	function sortBySeverity( items ) {
		var rank = { error: 0, suggested: 1 };
		return items.slice().sort( function ( a, b ) {
			var ra = rank[ a.severity ] !== undefined ? rank[ a.severity ] : 0;
			var rb = rank[ b.severity ] !== undefined ? rank[ b.severity ] : 0;
			if ( ra !== rb ) {
				return ra - rb;
			}
			return ( a.id || 0 ) - ( b.id || 0 );
		} );
	}

	function formatShowMore( count ) {
		var tpl = i18n.showMoreTemplate || 'Show %d more';
		return tpl.replace( '%d', String( count ) );
	}

	function readShowMarkersPref() {
		try {
			if ( window.localStorage.getItem( STORAGE_KEY ) === '0' ) {
				return false;
			}
		} catch ( e ) {
			// Ignore storage errors.
		}
		return true;
	}

	function saveShowMarkersPref( val ) {
		try {
			window.localStorage.setItem( STORAGE_KEY, val ? '1' : '0' );
		} catch ( e ) {
			// Ignore storage errors.
		}
	}

	function el( tag, attrs, children ) {
		var node = document.createElement( tag );
		if ( attrs ) {
			Object.keys( attrs ).forEach( function ( key ) {
				var value = attrs[ key ];
				if ( value === null || value === undefined || value === false ) {
					return;
				}
				if ( key === 'className' ) {
					node.className = value;
				} else if ( key === 'textContent' ) {
					node.textContent = value;
				} else if ( key.indexOf( 'on' ) === 0 && typeof value === 'function' ) {
					node.addEventListener( key.slice( 2 ).toLowerCase(), value );
				} else if ( value === true ) {
					node.setAttribute( key, '' );
				} else {
					node.setAttribute( key, String( value ) );
				}
			} );
		}
		if ( Array.isArray( children ) ) {
			children.forEach( function ( child ) {
				if ( child === null || child === undefined || child === false ) {
					return;
				}
				if ( typeof child === 'string' ) {
					node.appendChild( document.createTextNode( child ) );
				} else {
					node.appendChild( child );
				}
			} );
		}
		return node;
	}

	function normalizeText( str ) {
		return String( str || '' )
			.replace( /\s+/g, ' ' )
			.trim()
			.toLowerCase();
	}

	function normalizeUrl( url ) {
		if ( ! url ) {
			return '';
		}
		var clean = String( url ).trim();
		try {
			var parsed = new window.URL( clean, window.location.origin );
			return ( parsed.pathname + parsed.search ).replace( /\/+$/, '' ).toLowerCase();
		} catch ( e ) {
			return clean.replace( /^https?:\/\/[^/]+/i, '' ).replace( /\/+$/, '' ).toLowerCase();
		}
	}

	function parseObjectHints( htmlSnippet ) {
		var hints = {
			tag: '',
			id: '',
			src: '',
			href: '',
			poster: '',
			alt: '',
			text: '',
			raw: '',
		};
		if ( ! htmlSnippet ) {
			return hints;
		}
		hints.raw = String( htmlSnippet ).trim();
		try {
			var parser = new window.DOMParser();
			var doc = parser.parseFromString( '<div>' + hints.raw + '</div>', 'text/html' );
			var root = doc.body.firstChild;
			if ( ! root ) {
				return hints;
			}
			var target = root.firstElementChild || null;
			if ( target ) {
				hints.tag = ( target.tagName || '' ).toLowerCase();
				hints.id = ( target.getAttribute( 'id' ) || '' ).trim();
				hints.src = normalizeUrl( target.getAttribute( 'src' ) || '' );
				hints.href = normalizeUrl( target.getAttribute( 'href' ) || '' );
				hints.poster = normalizeUrl( target.getAttribute( 'poster' ) || '' );
				hints.alt = normalizeText( target.getAttribute( 'alt' ) || '' );
			}
			hints.text = normalizeText( root.textContent || '' );
		} catch ( e ) {
			hints.text = normalizeText( hints.raw.replace( /<[^>]+>/g, ' ' ) );
		}
		return hints;
	}

	function getTinyMCEEditor() {
		if ( window.tinymce && window.tinymce.get ) {
			var ed = window.tinymce.get( 'content' );
			if ( ed && ! ed.removed ) {
				return ed;
			}
		}
		return null;
	}

	function getTinyMCEDoc() {
		var ed = getTinyMCEEditor();
		if ( ed && ed.getDoc ) {
			var doc = ed.getDoc();
			if ( doc && doc.body ) {
				return doc;
			}
		}
		var iframe = document.getElementById( 'content_ifr' );
		if ( iframe && iframe.contentDocument && iframe.contentDocument.body ) {
			return iframe.contentDocument;
		}
		return null;
	}

	function ensureTinyMCEStyles( doc ) {
		if ( ! doc || ! doc.head || doc.getElementById( STYLE_ID ) ) {
			return;
		}
		var style = doc.createElement( 'style' );
		style.id = STYLE_ID;
		style.type = 'text/css';
		style.textContent = [
			'.wp-ada-classic-marker { outline: 2px solid #9b1c1c !important; outline-offset: 2px !important; border-radius: 2px; }',
			'.wp-ada-classic-marker.wp-ada-classic-severity-suggested { outline-color: #1e429f !important; }',
			'.wp-ada-classic-marker.wp-ada-classic-severity-stale { outline-style: dashed !important; outline-color: #4b5563 !important; }',
			'.wp-ada-classic-active { outline-width: 3px !important; outline-offset: 4px !important; box-shadow: 0 0 0 4px rgba(29, 78, 216, 0.35) !important; }',
		].join( '\n' );
		doc.head.appendChild( style );
	}

	function stripMarkersFromRoot( root ) {
		if ( ! root || ! root.querySelectorAll ) {
			return;
		}
		var nodes = root.querySelectorAll( '.wp-ada-classic-marker, .wp-ada-classic-active, [data-wp-ada-classic-severity]' );
		nodes.forEach( function ( node ) {
			node.classList.remove(
				'wp-ada-classic-marker',
				'wp-ada-classic-active',
				'wp-ada-classic-severity-error',
				'wp-ada-classic-severity-suggested',
				'wp-ada-classic-severity-stale'
			);
			node.removeAttribute( 'data-wp-ada-classic-severity' );
			if ( node.getAttribute( 'class' ) === '' ) {
				node.removeAttribute( 'class' );
			}
		} );
	}

	function clearTinyMCEMarkers() {
		var doc = getTinyMCEDoc();
		if ( doc && doc.body ) {
			stripMarkersFromRoot( doc.body );
		}
	}

	function findMatchingTinyMCEElements( error, doc ) {
		if ( ! error || error.is_theme || ! doc || ! doc.body ) {
			return [];
		}

		var hints = parseObjectHints( error.object );
		var all = Array.prototype.slice.call( doc.body.querySelectorAll( '*' ) );
		var attachmentId = Number( error.attachmentid || 0 );
		var matches = [];

		// Tier 1: WordPress attachment class or data-id.
		if ( attachmentId > 0 ) {
			matches = all.filter( function ( node ) {
				var cls = typeof node.className === 'string' ? node.className : '';
				return cls.indexOf( 'wp-image-' + attachmentId ) !== -1 ||
					node.getAttribute( 'data-id' ) === String( attachmentId );
			} );
			if ( matches.length ) {
				return matches;
			}
		}

		// Tier 2: Exact ID / SRC / HREF / POSTER match.
		if ( hints.id ) {
			matches = all.filter( function ( node ) {
				return ( node.getAttribute( 'id' ) || '' ).trim() === hints.id;
			} );
			if ( matches.length ) {
				return matches;
			}
		}

		if ( hints.src ) {
			matches = all.filter( function ( node ) {
				var u = normalizeUrl( node.getAttribute( 'src' ) || '' );
				return u && ( u === hints.src || u.indexOf( hints.src ) !== -1 || hints.src.indexOf( u ) !== -1 );
			} );
			if ( matches.length ) {
				return matches;
			}
		}

		if ( hints.href && hints.href !== '#' ) {
			matches = all.filter( function ( node ) {
				var u = normalizeUrl( node.getAttribute( 'href' ) || '' );
				return u && u === hints.href;
			} );
			if ( matches.length ) {
				return matches;
			}
		}

		if ( hints.poster ) {
			matches = all.filter( function ( node ) {
				var u = normalizeUrl( node.getAttribute( 'poster' ) || '' );
				return u && u === hints.poster;
			} );
			if ( matches.length ) {
				return matches;
			}
		}

		// Tier 3: Image alt text match.
		if ( hints.alt && hints.alt.length >= 3 ) {
			matches = all.filter( function ( node ) {
				return node.tagName.toLowerCase() === 'img' && normalizeText( node.getAttribute( 'alt' ) || '' ) === hints.alt;
			} );
			if ( matches.length ) {
				return matches;
			}
		}

		// Tier 4: Normalized visible text match (preferring deepest element).
		if ( hints.text && hints.text.length >= 4 ) {
			var snippetText = hints.text.length > 120 ? hints.text.substring( 0, 120 ) : hints.text;
			var tagFiltered = all.filter( function ( node ) {
				if ( hints.tag && node.tagName.toLowerCase() !== hints.tag ) {
					return false;
				}
				var t = normalizeText( node.textContent || '' );
				return t && t.indexOf( snippetText ) !== -1;
			} );
			if ( ! tagFiltered.length ) {
				tagFiltered = all.filter( function ( node ) {
					var t = normalizeText( node.textContent || '' );
					return t && t.indexOf( snippetText ) !== -1;
				} );
			}
			// Keep deepest matches (nodes that do not contain another matching node).
			matches = tagFiltered.filter( function ( node ) {
				return ! tagFiltered.some( function ( other ) {
					return other !== node && node.contains( other );
				} );
			} );
		}

		return matches;
	}

	function findTextTabMatch( error, textarea ) {
		if ( ! error || error.is_theme || ! textarea || ! textarea.value ) {
			return -1;
		}
		var content = textarea.value;
		var lower = content.toLowerCase();
		var hints = parseObjectHints( error.object );

		var needles = [];
		if ( hints.raw && hints.raw.length >= 4 ) {
			needles.push( hints.raw.toLowerCase() );
		}
		if ( hints.src ) {
			needles.push( hints.src );
		}
		if ( hints.href && hints.href !== '#' ) {
			needles.push( hints.href );
		}
		if ( hints.id ) {
			needles.push( 'id="' + hints.id.toLowerCase() + '"' );
		}
		if ( hints.text && hints.text.length >= 4 ) {
			needles.push( hints.text.substring( 0, 80 ) );
		}

		for ( var i = 0; i < needles.length; i++ ) {
			var idx = lower.indexOf( needles[ i ] );
			if ( idx !== -1 ) {
				return idx;
			}
		}
		return -1;
	}

	function getSeverityRank( severity ) {
		if ( severity === 'error' ) {
			return 2;
		}
		return 1;
	}

	function computeMatchesAndApplyMarkers() {
		state.matchesByErrorId = {};
		state.matchTypeByErrorId = {};

		var doc = getTinyMCEDoc();
		var textarea = document.getElementById( 'content' );
		var ordinalUsage = {};

		if ( doc && doc.body ) {
			clearTinyMCEMarkers();
			ensureTinyMCEStyles( doc );
		}

		state.errors.forEach( function ( error ) {
			var key = ( error.errorcode || '' ) + '|' + ( error.attachmentid || 0 ) + '|' + normalizeText( error.object ).substring( 0, 120 );
			var used = ordinalUsage[ key ] || 0;

			if ( doc && doc.body ) {
				var nodes = findMatchingTinyMCEElements( error, doc );
				if ( nodes.length ) {
					var picked = nodes[ Math.min( used, nodes.length - 1 ) ];
					ordinalUsage[ key ] = used + 1;
					state.matchesByErrorId[ error.id ] = picked;
					state.matchTypeByErrorId[ error.id ] = 'tinymce';

					if ( state.showMarkers ) {
						var severity = state.isEdited ? 'stale' : ( error.severity || 'error' );
						var existingSev = picked.getAttribute( 'data-wp-ada-classic-severity' ) || '';
						if ( ! existingSev || getSeverityRank( severity ) >= getSeverityRank( existingSev ) ) {
							picked.classList.add( 'wp-ada-classic-marker' );
							picked.classList.remove(
								'wp-ada-classic-severity-error',
								'wp-ada-classic-severity-suggested',
								'wp-ada-classic-severity-stale'
							);
							picked.classList.add( 'wp-ada-classic-severity-' + severity );
							picked.setAttribute( 'data-wp-ada-classic-severity', severity );
						}
					}
					return;
				}
			}

			if ( textarea ) {
				var idx = findTextTabMatch( error, textarea );
				if ( idx !== -1 ) {
					state.matchesByErrorId[ error.id ] = idx;
					state.matchTypeByErrorId[ error.id ] = 'text';
				}
			}
		} );
	}

	function isTextTabActive() {
		var wrap = document.getElementById( 'wp-content-wrap' );
		if ( wrap ) {
			return wrap.classList.contains( 'html-active' );
		}
		var ed = getTinyMCEEditor();
		return ! ed || ed.isHidden();
	}

	function locateError( error ) {
		var textarea = document.getElementById( 'content' );

		if ( isTextTabActive() && textarea ) {
			var idx = findTextTabMatch( error, textarea );
			if ( idx !== -1 ) {
				var hints = parseObjectHints( error.object );
				var len = hints.raw ? Math.min( hints.raw.length, 160 ) : 24;
				textarea.focus();
				textarea.setSelectionRange( idx, Math.min( textarea.value.length, idx + len ) );
				// Rough vertical scroll toward the match line.
				var before = textarea.value.substring( 0, idx );
				var lines = before.split( '\n' ).length;
				var approxLineHeight = 20;
				textarea.scrollTop = Math.max( 0, ( lines - 3 ) * approxLineHeight );
				announce( i18n.locatedAnnounce || 'Located issue in editor.' );
				return;
			}
			announce( i18n.notFoundTextTab || 'Could not find exact snippet in Text view.' );
			return;
		}

		// Visual tab (TinyMCE).
		var target = state.matchesByErrorId[ error.id ];
		var matchType = state.matchTypeByErrorId[ error.id ];
		var doc = getTinyMCEDoc();
		var ed = getTinyMCEEditor();

		if ( matchType === 'tinymce' && target && doc && doc.body && doc.body.contains( target ) ) {
			ensureTinyMCEStyles( doc );
			// Clear previous active highlight.
			doc.body.querySelectorAll( '.wp-ada-classic-active' ).forEach( function ( n ) {
				n.classList.remove( 'wp-ada-classic-active' );
			} );
			target.classList.add( 'wp-ada-classic-marker', 'wp-ada-classic-active' );
			if ( typeof target.scrollIntoView === 'function' ) {
				target.scrollIntoView( { behavior: 'smooth', block: 'center' } );
			}
			if ( ed && ed.selection && ed.selection.select ) {
				try {
					ed.selection.select( target );
				} catch ( e ) {
					// Ignore selection errors on non-selectable elements.
				}
			}
			if ( state.pulseTimer ) {
				window.clearTimeout( state.pulseTimer );
			}
			state.pulseTimer = window.setTimeout( function () {
				if ( target ) {
					target.classList.remove( 'wp-ada-classic-active' );
					if ( ! state.showMarkers ) {
						stripMarkersFromRoot( doc.body );
					}
				}
			}, 3000 );
			announce( i18n.locatedAnnounce || 'Located issue in editor.' );
			return;
		}

		// Recompute once if DOM changed.
		computeMatchesAndApplyMarkers();
		if ( state.matchTypeByErrorId[ error.id ] === 'tinymce' ) {
			locateError( error );
		}
	}

	function announce( message ) {
		state.announcement = message;
		var live = document.getElementById( 'wp-ada-classic-live' );
		if ( live ) {
			live.textContent = message;
		}
	}

	function getSeverityLabel( severity ) {
		if ( severity === 'suggested' ) {
			return i18n.severitySuggested || 'Suggested Improvement';
		}
		return i18n.severityError || 'Error';
	}

	function getSeveritySymbol( severity ) {
		if ( severity === 'suggested' ) {
			return 'ℹ';
		}
		return '✕';
	}

	function updateMetaboxTitleCount( total ) {
		var heading = document.querySelector( '#wp-ada-compliance-classic-markers .hndle span, #wp-ada-compliance-classic-markers h2.hndle' );
		if ( heading ) {
			var base = i18n.metaboxTitle || 'ADA Compliance';
			heading.textContent = total > 0 ? base + ' (' + total + ')' : base;
		}
	}

	function buildErrorCard( error, hasMatch ) {
		var severity = error.severity || 'error';
		var pill = el( 'span', { className: 'wp-ada-severity-pill wp-ada-pill-' + severity }, [
			el( 'span', { 'aria-hidden': 'true', textContent: getSeveritySymbol( severity ) + ' ' } ),
			getSeverityLabel( severity ),
		] );

		var refNode = null;
		if ( error.reference ) {
			if ( error.reference_url ) {
				refNode = el( 'a', {
					href: error.reference_url,
					target: '_blank',
					rel: 'noopener noreferrer',
					className: 'wp-ada-ref-link',
				}, [
					error.reference,
					el( 'span', { className: 'screen-reader-text', textContent: ' ' + ( i18n.opensNewWindow || '(opens in a new window)' ) } ),
				] );
			} else {
				refNode = el( 'span', { className: 'wp-ada-ref-text', textContent: error.reference } );
			}
		}

		var cardChildren = [
			el( 'div', { className: 'wp-ada-issue-header' }, [ pill, refNode ] ),
			el( 'p', { className: 'wp-ada-issue-title', textContent: error.title || '' } ),
		];

		if ( state.isEdited && hasMatch ) {
			cardChildren.push( el( 'p', {
				className: 'wp-ada-edited-note',
				textContent: i18n.editedNote || 'Content edited — save post to re-check',
			} ) );
		}

		if ( error.locationnotes && ! hasMatch ) {
			cardChildren.push( el( 'p', {
				className: 'wp-ada-location-note',
				textContent: error.locationnotes,
			} ) );
		}

		if ( error.object ) {
			cardChildren.push( el( 'div', { className: 'wp-ada-snippet-wrap' }, [
				el( 'span', { className: 'wp-ada-snippet-label', textContent: i18n.codeSnippetLabel || 'HTML snippet:' } ),
				el( 'code', { className: 'wp-ada-snippet', textContent: error.object } ),
			] ) );
		}

		var actionsChildren = [];
		if ( hasMatch ) {
			actionsChildren.push( el( 'button', {
				type: 'button',
				className: 'button button-secondary button-small',
				textContent: i18n.locateButton || 'Locate in editor',
				onClick: function () {
					locateError( error );
				},
			} ) );
		} else {
			actionsChildren.push( el( 'span', {
				className: 'wp-ada-unmatched-note',
				textContent: i18n.unmatchedNote || 'Not matched in editor content.',
			} ) );
		}
		cardChildren.push( el( 'div', { className: 'wp-ada-issue-actions' }, actionsChildren ) );

		return el( 'li', {
			className: 'wp-ada-issue-card wp-ada-issue-' + severity + ( state.isEdited && hasMatch ? ' wp-ada-issue-edited' : '' ),
		}, cardChildren );
	}

	function render() {
		var root = document.getElementById( 'wp-ada-classic-metabox-root' );
		if ( ! root ) {
			return;
		}
		root.textContent = '';

		updateMetaboxTitleCount( state.counts.total || 0 );

		var liveRegion = el( 'div', {
			id: 'wp-ada-classic-live',
			className: 'screen-reader-text',
			role: 'status',
			'aria-live': 'polite',
			textContent: state.announcement,
		} );

		var checkbox = el( 'input', {
			type: 'checkbox',
			id: 'wp-ada-classic-toggle-markers',
			className: 'wp-ada-classic-checkbox',
			checked: state.showMarkers ? true : false,
			onChange: function ( e ) {
				state.showMarkers = Boolean( e.target.checked );
				saveShowMarkersPref( state.showMarkers );
				computeMatchesAndApplyMarkers();
			},
		} );
		checkbox.checked = state.showMarkers;

		var controls = el( 'div', { className: 'wp-ada-controls' }, [
			el( 'div', { className: 'wp-ada-classic-toggle-row' }, [
				checkbox,
				el( 'label', {
					for: 'wp-ada-classic-toggle-markers',
					textContent: i18n.showMarkersLabel || 'Show error markers in editor',
				} ),
			] ),
			el( 'div', { className: 'wp-ada-toolbar-actions' }, [
				el( 'button', {
					type: 'button',
					className: 'button button-secondary button-small',
					disabled: state.loading,
					textContent: i18n.refreshLabel || 'Refresh issues',
					onClick: function () {
						fetchErrors( true );
					},
				} ),
				state.reportUrl
					? el( 'a', {
						href: state.reportUrl,
						target: '_blank',
						rel: 'noopener noreferrer',
						className: 'wp-ada-report-link',
					}, [
						i18n.openReport || 'Open full report',
						el( 'span', { className: 'screen-reader-text', textContent: ' ' + ( i18n.opensNewWindow || '(opens in a new window)' ) } ),
					] )
					: null,
			] ),
		] );

		var summary = el( 'div', {
			className: 'wp-ada-summary-grid',
			'aria-label': i18n.panelTitle || 'Accessibility Issues',
		}, [
			el( 'div', { className: 'wp-ada-stat wp-ada-stat-error' }, [
				el( 'strong', { textContent: String( state.counts.error || 0 ) } ),
				el( 'span', { textContent: i18n.countErrors || 'Errors' } ),
			] ),
			el( 'div', { className: 'wp-ada-stat wp-ada-stat-suggested' }, [
				el( 'strong', { textContent: String( state.counts.suggested || 0 ) } ),
				el( 'span', { textContent: i18n.countSuggested || 'Suggested Improvements' } ),
			] ),
		] );

		var body = el( 'div', { className: 'wp-ada-sidebar-body wp-ada-classic-body' }, [
			liveRegion,
			controls,
			summary,
		] );

		if ( state.loading ) {
			body.appendChild( el( 'p', {
				className: 'wp-ada-loading',
				role: 'status',
				textContent: i18n.loading || 'Loading accessibility issues…',
			} ) );
		} else if ( state.errorMsg ) {
			body.appendChild( el( 'div', {
				className: 'notice notice-error inline',
				role: 'alert',
			}, [ el( 'p', { textContent: state.errorMsg } ) ] ) );
		} else if ( state.errors.length === 0 ) {
			body.appendChild( el( 'div', { className: 'wp-ada-empty-state', role: 'status' }, [
				el( 'span', { className: 'dashicons dashicons-yes-alt', 'aria-hidden': 'true' } ),
				el( 'p', { textContent: i18n.noIssues || 'No active accessibility issues found for this post.' } ),
			] ) );
		} else {
			var inEditor = [];
			var unmatched = [];
			state.errors.forEach( function ( error ) {
				if ( state.matchTypeByErrorId[ error.id ] ) {
					inEditor.push( error );
				} else {
					unmatched.push( error );
				}
			} );

			inEditor = sortBySeverity( inEditor );
			unmatched = sortBySeverity( unmatched );

			if ( inEditor.length ) {
				var visibleEditor = state.showAllEditor ? inEditor : inEditor.slice( 0, DEFAULT_VISIBLE_COUNT );
				var hiddenCount = Math.max( 0, inEditor.length - visibleEditor.length );

				var editorList = el( 'ul', {
					className: 'wp-ada-issue-list' + ( state.showAllEditor ? ' wp-ada-classic-scroll' : '' ),
				}, visibleEditor.map( function ( err ) {
					return buildErrorCard( err, true );
				} ) );

				var editorSectionChildren = [
					el( 'h3', {
						className: 'wp-ada-section-heading',
						textContent: ( i18n.inEditorHeading || 'Located in Editor' ) + ' (' + inEditor.length + ')',
					} ),
					editorList,
				];

				if ( inEditor.length > DEFAULT_VISIBLE_COUNT ) {
					editorSectionChildren.push( el( 'div', { className: 'wp-ada-more-row' }, [
						el( 'button', {
							type: 'button',
							className: 'button button-secondary button-small',
							'aria-expanded': state.showAllEditor ? 'true' : 'false',
							textContent: state.showAllEditor ? ( i18n.showFewer || 'Show fewer' ) : formatShowMore( hiddenCount ),
							onClick: function () {
								state.showAllEditor = ! state.showAllEditor;
								render();
							},
						} ),
						state.reportUrl
							? el( 'a', {
								href: state.reportUrl,
								target: '_blank',
								rel: 'noopener noreferrer',
								className: 'wp-ada-report-link',
							}, [
								i18n.openReport || 'Open full report',
								el( 'span', { className: 'screen-reader-text', textContent: ' ' + ( i18n.opensNewWindow || '(opens in a new window)' ) } ),
							] )
							: null,
					] ) );
				}

				body.appendChild( el( 'section', {
					className: 'wp-ada-section',
					'aria-label': i18n.inEditorHeading || 'Located in Editor',
				}, editorSectionChildren ) );
			}

			if ( unmatched.length ) {
				var themeChildren = [
					el( 'button', {
						type: 'button',
						className: 'wp-ada-section-toggle',
						'aria-expanded': state.themeOpen ? 'true' : 'false',
						onClick: function () {
							state.themeOpen = ! state.themeOpen;
							render();
						},
					}, [
						el( 'span', { textContent: ( i18n.unmatchedHeading || 'Theme / Outside Editor' ) + ' (' + unmatched.length + ')' } ),
						el( 'span', { 'aria-hidden': 'true', textContent: state.themeOpen ? '▾' : '▸' } ),
					] ),
				];

				if ( state.themeOpen ) {
					themeChildren.push( el( 'ul', {
						className: 'wp-ada-issue-list wp-ada-classic-scroll',
					}, unmatched.map( function ( err ) {
						return buildErrorCard( err, false );
					} ) ) );
				}

				body.appendChild( el( 'section', {
					className: 'wp-ada-section',
					'aria-label': i18n.unmatchedHeading || 'Theme / Outside Editor',
				}, themeChildren ) );
			}
		}

		if ( config.waveUrl || config.validatorUrl ) {
			var toolLinks = [];
			if ( config.waveUrl ) {
				toolLinks.push( el( 'a', {
					href: config.waveUrl,
					target: '_blank',
					rel: 'noopener noreferrer',
				}, [
					i18n.evaluateWave || 'Evaluate with WAVE',
					el( 'span', { className: 'screen-reader-text', textContent: ' ' + ( i18n.opensNewWindow || '(opens in a new window)' ) } ),
				] ) );
			}
			if ( config.validatorUrl ) {
				toolLinks.push( el( 'a', {
					href: config.validatorUrl,
					target: '_blank',
					rel: 'noopener noreferrer',
				}, [
					i18n.validateHtml || 'Validate HTML',
					el( 'span', { className: 'screen-reader-text', textContent: ' ' + ( i18n.opensNewWindow || '(opens in a new window)' ) } ),
				] ) );
			}
			body.appendChild( el( 'div', { className: 'wp-ada-external-tools' }, [
				el( 'p', { className: 'wp-ada-external-tools-heading', textContent: i18n.externalTools || 'External checks' } ),
				el( 'div', { className: 'wp-ada-external-tools-links' }, toolLinks ),
			] ) );
		}

		root.appendChild( body );
	}

	function fetchErrors( announceUpdate ) {
		state.loading = true;
		state.errorMsg = '';
		render();

		var sep = config.restUrl.indexOf( '?' ) !== -1 ? '&' : '?';
		var url = config.restUrl + sep + '_wpnonce=' + encodeURIComponent( config.nonce );

		window.fetch( url, {
			method: 'GET',
			credentials: 'same-origin',
			headers: {
				'X-WP-Nonce': config.nonce,
				Accept: 'application/json',
			},
		} )
			.then( function ( response ) {
				if ( ! response.ok ) {
					throw new Error( 'HTTP ' + response.status );
				}
				return response.json();
			} )
			.then( function ( data ) {
				state.loading = false;
				state.isEdited = false;
				state.errors = Array.isArray( data.errors ) ? data.errors : [];
				state.counts = data.counts || { total: 0, error: 0, suggested: 0, theme: 0 };
				if ( data.report_url ) {
					state.reportUrl = data.report_url;
				}
				computeMatchesAndApplyMarkers();
				render();
				if ( announceUpdate ) {
					announce( ( i18n.updatedAnnounce || 'Accessibility issues updated.' ) + ' ' + state.counts.total + '.' );
				}
			} )
			.catch( function () {
				state.loading = false;
				state.errorMsg = i18n.loadError || 'Could not load accessibility issues. Please try refreshing.';
				render();
			} );
	}

	function bindTinyMCEHooks( editor ) {
		if ( ! editor || editor.__wpAdaBound ) {
			return;
		}
		editor.__wpAdaBound = true;

		// Ensure marker attributes/classes are NEVER saved into post_content.
		editor.on( 'BeforeGetContent SaveContent', function ( e ) {
			if ( e && e.content && e.content.indexOf( 'wp-ada-classic-' ) !== -1 ) {
				var parser = new window.DOMParser();
				var parsedDoc = parser.parseFromString( '<div>' + e.content + '</div>', 'text/html' );
				var wrapper = parsedDoc.body.firstChild;
				if ( wrapper ) {
					stripMarkersFromRoot( wrapper );
					e.content = wrapper.innerHTML;
				}
			}
			clearTinyMCEMarkers();
		} );

		editor.on( 'GetContent', function () {
			if ( state.showMarkers ) {
				window.setTimeout( computeMatchesAndApplyMarkers, 0 );
			}
		} );

		editor.on( 'init', function () {
			computeMatchesAndApplyMarkers();
			render();
		} );

		editor.on( 'change KeyUp', function () {
			if ( ! state.isEdited && state.errors.length > 0 ) {
				state.isEdited = true;
				computeMatchesAndApplyMarkers();
				render();
			}
		} );
	}

	function init() {
		// Hook TinyMCE if already initialized or when it initializes later.
		var ed = getTinyMCEEditor();
		if ( ed ) {
			bindTinyMCEHooks( ed );
		} else if ( window.jQuery ) {
			window.jQuery( document ).on( 'tinymce-editor-init', function ( event, editor ) {
				if ( editor && editor.id === 'content' ) {
					bindTinyMCEHooks( editor );
				}
			} );
		}

		// Strip markers before form submit as an extra safeguard.
		var postForm = document.getElementById( 'post' );
		if ( postForm ) {
			postForm.addEventListener( 'submit', function () {
				clearTinyMCEMarkers();
			} );
		}

		var textarea = document.getElementById( 'content' );
		if ( textarea ) {
			textarea.addEventListener( 'input', function () {
				if ( ! state.isEdited && state.errors.length > 0 ) {
					state.isEdited = true;
					render();
				}
			} );
		}

		fetchErrors( false );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
