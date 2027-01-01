( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.plugins || ! wp.element || ! wp.data || ! wp.components || ! wp.hooks || ! wp.blocks || ! wp.blockEditor ) {
		return;
	}

	var config = window.wpAdaBlockEditor || {};
	if ( ! config.postId || ! config.restUrl ) {
		return;
	}

	var i18n = config.i18n || {};
	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var useCallback = wp.element.useCallback;
	var useRef = wp.element.useRef;

	var registerPlugin = wp.plugins.registerPlugin;
	var editorPkg = wp.editor && wp.editor.PluginSidebar ? wp.editor : wp.editPost;
	if ( ! editorPkg || ! editorPkg.PluginSidebar ) {
		return;
	}
	var PluginSidebar = editorPkg.PluginSidebar;
	var PluginSidebarMoreMenuItem = editorPkg.PluginSidebarMoreMenuItem;

	var Button = wp.components.Button;
	var ToggleControl = wp.components.ToggleControl;
	var Spinner = wp.components.Spinner;
	var Notice = wp.components.Notice;
	var Dashicon = wp.components.Dashicon;

	var createHigherOrderComponent = wp.compose.createHigherOrderComponent;
	var addFilter = wp.hooks.addFilter;

	var STORAGE_KEY = 'wpAdaShowBlockMarkers';

	// Shared runtime store so the BlockListBlock HOC and Sidebar stay in sync without touching block attributes.
	var state = {
		errors: [],
		counts: { total: 0, error: 0, suggested: 0, theme: 0 },
		reportUrl: config.reportUrl || '',
		showMarkers: readShowMarkersPref(),
		loading: false,
		errorMsg: '',
		announcement: '',
		matchesByClientId: {},
		matchByErrorId: {},
		snapshotsByClientId: {},
		listeners: [],
	};

	function readShowMarkersPref() {
		try {
			var saved = window.localStorage.getItem( STORAGE_KEY );
			if ( saved === '0' ) {
				return false;
			}
		} catch ( e ) {
			// Ignore storage errors.
		}
		return true;
	}

	function saveShowMarkersPref( value ) {
		try {
			window.localStorage.setItem( STORAGE_KEY, value ? '1' : '0' );
		} catch ( e ) {
			// Ignore storage errors.
		}
	}

	function notify() {
		state.listeners.slice().forEach( function ( fn ) {
			fn();
		} );
	}

	function subscribe( fn ) {
		state.listeners.push( fn );
		return function () {
			state.listeners = state.listeners.filter( function ( item ) {
				return item !== fn;
			} );
		};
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
			rawSnippet: '',
		};

		if ( ! htmlSnippet ) {
			return hints;
		}

		hints.rawSnippet = String( htmlSnippet ).trim();

		try {
			var parser = new window.DOMParser();
			var doc = parser.parseFromString( '<div>' + hints.rawSnippet + '</div>', 'text/html' );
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
			hints.text = normalizeText( hints.rawSnippet.replace( /<[^>]+>/g, ' ' ) );
		}

		return hints;
	}

	function flattenBlocks( blocks, out ) {
		out = out || [];
		if ( ! Array.isArray( blocks ) ) {
			return out;
		}
		blocks.forEach( function ( block ) {
			if ( ! block || ! block.clientId ) {
				return;
			}
			out.push( block );
			if ( block.innerBlocks && block.innerBlocks.length ) {
				flattenBlocks( block.innerBlocks, out );
			}
		} );
		return out;
	}

	function getBlockSignature( block ) {
		if ( ! block ) {
			return '';
		}
		var content = '';
		try {
			content = wp.blocks.getBlockContent( block ) || '';
		} catch ( e ) {
			content = '';
		}
		var attrJson = '';
		try {
			attrJson = JSON.stringify( block.attributes || {} );
		} catch ( e ) {
			attrJson = '';
		}
		return block.name + '|' + attrJson + '|' + content;
	}

	function extractBlockIndex( blocks ) {
		return blocks.map( function ( block ) {
			var attrs = block.attributes || {};
			var html = '';
			try {
				html = wp.blocks.getBlockContent( block ) || '';
			} catch ( e ) {
				html = '';
			}

			var mediaIds = [];
			[ 'id', 'mediaId', 'imageId', 'attachmentId' ].forEach( function ( key ) {
				if ( attrs[ key ] && ! isNaN( Number( attrs[ key ] ) ) ) {
					mediaIds.push( Number( attrs[ key ] ) );
				}
			} );

			var urls = [];
			var ids = [];
			var text = '';
			var alts = [];
			var lowerHtml = html.toLowerCase();

			if ( html ) {
				try {
					var parser = new window.DOMParser();
					var doc = parser.parseFromString( '<div>' + html + '</div>', 'text/html' );
					var root = doc.body.firstChild;
					if ( root ) {
						text = normalizeText( root.textContent || '' );
						root.querySelectorAll( '[src],[href],[poster]' ).forEach( function ( node ) {
							[ 'src', 'href', 'poster' ].forEach( function ( attr ) {
								var val = node.getAttribute( attr );
								if ( val ) {
									urls.push( normalizeUrl( val ) );
								}
							} );
						} );
						root.querySelectorAll( '[id]' ).forEach( function ( node ) {
							var val = ( node.getAttribute( 'id' ) || '' ).trim();
							if ( val ) {
								ids.push( val );
							}
						} );
						root.querySelectorAll( 'img[alt]' ).forEach( function ( node ) {
							var val = normalizeText( node.getAttribute( 'alt' ) || '' );
							if ( val ) {
								alts.push( val );
							}
						} );
					}
				} catch ( e ) {
					text = normalizeText( html.replace( /<[^>]+>/g, ' ' ) );
				}
			}

			// Fallback for blocks storing url/href in attributes.
			if ( attrs.url ) {
				urls.push( normalizeUrl( attrs.url ) );
			}
			if ( attrs.href ) {
				urls.push( normalizeUrl( attrs.href ) );
			}
			if ( attrs.anchor ) {
				ids.push( String( attrs.anchor ).trim() );
			}
			if ( attrs.alt ) {
				alts.push( normalizeText( attrs.alt ) );
			}

			return {
				clientId: block.clientId,
				name: block.name || '',
				isContainer: Boolean( block.innerBlocks && block.innerBlocks.length > 0 ),
				mediaIds: mediaIds,
				urls: urls,
				ids: ids,
				alts: alts,
				text: text,
				lowerHtml: lowerHtml,
				signature: getBlockSignature( block ),
			};
		} );
	}

	function matchCandidateBlocks( error, indexedBlocks ) {
		if ( ! error || error.is_theme ) {
			return [];
		}

		var hints = parseObjectHints( error.object );
		var leafFirst = indexedBlocks.slice().sort( function ( a, b ) {
			if ( a.isContainer === b.isContainer ) {
				return 0;
			}
			return a.isContainer ? 1 : -1;
		} );

		var candidates = [];
		var attachmentId = Number( error.attachmentid || 0 );

		// Tier 1: Exact media attachment ID match.
		if ( attachmentId > 0 ) {
			candidates = leafFirst.filter( function ( entry ) {
				return entry.mediaIds.indexOf( attachmentId ) !== -1;
			} );
			if ( candidates.length ) {
				return candidates;
			}
		}

		// Tier 2: Exact ID / SRC / HREF / POSTER attribute match.
		if ( hints.id ) {
			candidates = leafFirst.filter( function ( entry ) {
				return entry.ids.indexOf( hints.id ) !== -1;
			} );
			if ( candidates.length ) {
				return candidates;
			}
		}

		if ( hints.src ) {
			candidates = leafFirst.filter( function ( entry ) {
				return entry.urls.some( function ( u ) {
					return u && ( u === hints.src || u.indexOf( hints.src ) !== -1 || hints.src.indexOf( u ) !== -1 );
				} );
			} );
			if ( candidates.length ) {
				return candidates;
			}
		}

		if ( hints.href && hints.href !== '#' ) {
			candidates = leafFirst.filter( function ( entry ) {
				return entry.urls.some( function ( u ) {
					return u && u === hints.href;
				} );
			} );
			if ( candidates.length ) {
				return candidates;
			}
		}

		if ( hints.poster ) {
			candidates = leafFirst.filter( function ( entry ) {
				return entry.urls.some( function ( u ) {
					return u && u === hints.poster;
				} );
			} );
			if ( candidates.length ) {
				return candidates;
			}
		}

		// Tier 3: Image alt text match when src wasn't present.
		if ( hints.alt && hints.alt.length >= 3 ) {
			candidates = leafFirst.filter( function ( entry ) {
				return entry.alts.indexOf( hints.alt ) !== -1;
			} );
			if ( candidates.length ) {
				return candidates;
			}
		}

		// Tier 4: Normalized visible text match (preferring leaf blocks).
		if ( hints.text && hints.text.length >= 4 ) {
			var snippetText = hints.text.length > 120 ? hints.text.substring( 0, 120 ) : hints.text;
			candidates = leafFirst.filter( function ( entry ) {
				return entry.text && entry.text.indexOf( snippetText ) !== -1;
			} );
			if ( candidates.length ) {
				return candidates;
			}
		}

		return [];
	}

	function recomputeMatches( captureSnapshots ) {
		var blockEditorSelect = wp.data.select( 'core/block-editor' );
		var allBlocks = blockEditorSelect ? flattenBlocks( blockEditorSelect.getBlocks() ) : [];
		var indexed = extractBlockIndex( allBlocks );

		var matchesByClientId = {};
		var matchByErrorId = {};
		var ordinalUsage = {};

		state.errors.forEach( function ( error ) {
			var candidates = matchCandidateBlocks( error, indexed );
			if ( ! candidates.length ) {
				return;
			}

			// Ordinal matching for duplicate snippets (e.g., two identical "click here" links).
			var matchKey = ( error.errorcode || '' ) + '|' + ( error.attachmentid || 0 ) + '|' + normalizeText( error.object ).substring( 0, 120 );
			var usedCount = ordinalUsage[ matchKey ] || 0;
			var picked = candidates[ Math.min( usedCount, candidates.length - 1 ) ];
			ordinalUsage[ matchKey ] = usedCount + 1;

			if ( picked && picked.clientId ) {
				matchByErrorId[ error.id ] = picked.clientId;
				if ( ! matchesByClientId[ picked.clientId ] ) {
					matchesByClientId[ picked.clientId ] = [];
				}
				matchesByClientId[ picked.clientId ].push( error );

				if ( captureSnapshots ) {
					state.snapshotsByClientId[ picked.clientId ] = picked.signature;
				}
			}
		} );

		state.matchesByClientId = matchesByClientId;
		state.matchByErrorId = matchByErrorId;
		notify();
	}

	function isBlockEdited( clientId ) {
		var initial = state.snapshotsByClientId[ clientId ];
		if ( ! initial ) {
			return false;
		}
		var blockEditorSelect = wp.data.select( 'core/block-editor' );
		if ( ! blockEditorSelect ) {
			return false;
		}
		var block = blockEditorSelect.getBlock( clientId );
		if ( ! block ) {
			return false;
		}
		return getBlockSignature( block ) !== initial;
	}

	function getHighestSeverity( errors ) {
		for ( var i = 0; i < errors.length; i++ ) {
			if ( errors[ i ].severity === 'error' ) {
				return 'error';
			}
		}
		return 'suggested';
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

	var SIDEBAR_ID = 'wp-ada-compliance-editor-markers/wp-ada-compliance-sidebar';
	var SAVE_NOTICE_ID = 'wp-ada-compliance-save-notice';

	function isAdaSidebarOpen() {
		try {
			var iface = wp.data.select( 'core/interface' );
			if ( iface && iface.getActiveComplementaryArea ) {
				return iface.getActiveComplementaryArea( 'core' ) === SIDEBAR_ID ||
					iface.getActiveComplementaryArea( 'core/edit-post' ) === SIDEBAR_ID;
			}
			var editPost = wp.data.select( 'core/edit-post' );
			if ( editPost && editPost.getActiveGeneralSidebarName ) {
				return editPost.getActiveGeneralSidebarName() === SIDEBAR_ID;
			}
		} catch ( e ) {
			// Ignore selector differences across WP versions.
		}
		return false;
	}

	function openAdaSidebar() {
		try {
			var iface = wp.data.dispatch( 'core/interface' );
			if ( iface && iface.enableComplementaryArea ) {
				iface.enableComplementaryArea( 'core', SIDEBAR_ID );
				return;
			}
			var editPost = wp.data.dispatch( 'core/edit-post' );
			if ( editPost && editPost.openGeneralSidebar ) {
				editPost.openGeneralSidebar( SIDEBAR_ID );
			}
		} catch ( e ) {
			// Ignore dispatch errors.
		}
	}

	function buildSaveNoticeMessage( counts ) {
		var errCount = Number( counts.error || 0 );
		var sugCount = Number( counts.suggested || 0 );
		var parts = [];
		if ( errCount > 0 ) {
			parts.push( errCount + ' ' + ( errCount === 1 ? ( i18n.errorSingular || 'error' ) : ( i18n.errorPlural || 'errors' ) ) );
		}
		if ( sugCount > 0 ) {
			parts.push( sugCount + ' ' + ( sugCount === 1 ? ( i18n.suggestedSingular || 'suggested improvement' ) : ( i18n.suggestedPlural || 'suggested improvements' ) ) );
		}
		if ( ! parts.length ) {
			return '';
		}
		return parts.join( ' and ' ) + ' ' + ( i18n.foundSuffix || 'found.' );
	}

	function updateSaveNotice( counts ) {
		var noticesDispatch = wp.data.dispatch( 'core/notices' );
		if ( ! noticesDispatch || ! noticesDispatch.createNotice ) {
			return;
		}
		if ( noticesDispatch.removeNotice ) {
			noticesDispatch.removeNotice( SAVE_NOTICE_ID );
		}

		var total = Number( counts.total || 0 );
		if ( total <= 0 || isAdaSidebarOpen() ) {
			return;
		}

		var message = buildSaveNoticeMessage( counts );
		if ( ! message ) {
			return;
		}

		var status = Number( counts.error || 0 ) > 0 ? 'error' : 'warning';
		var actions = [
			{
				label: i18n.showIssuesAction || 'Show issues',
				onClick: function () {
					openAdaSidebar();
					if ( noticesDispatch.removeNotice ) {
						noticesDispatch.removeNotice( SAVE_NOTICE_ID );
					}
				},
			},
		];
		if ( state.reportUrl ) {
			actions.push( {
				label: i18n.openReport || 'Open full report',
				url: state.reportUrl,
			} );
		}

		noticesDispatch.createNotice( status, message, {
			id: SAVE_NOTICE_ID,
			isDismissible: true,
			actions: actions,
		} );
	}

	function locateBlockInEditor( clientId ) {
		var dispatch = wp.data.dispatch( 'core/block-editor' );
		if ( dispatch && dispatch.selectBlock ) {
			dispatch.selectBlock( clientId );
		}

		// Scroll the block element into view (supporting both iframe canvas and legacy non-iframe editor).
		window.setTimeout( function () {
			var selector = '[data-block="' + clientId + '"]';
			var target = document.querySelector( selector );
			if ( ! target ) {
				var iframe = document.querySelector( 'iframe[name="editor-canvas"]' );
				if ( iframe && iframe.contentDocument ) {
					target = iframe.contentDocument.querySelector( selector );
				}
			}
			if ( target && typeof target.scrollIntoView === 'function' ) {
				target.scrollIntoView( { behavior: 'smooth', block: 'center' } );
			}
		}, 60 );
	}

	function fetchEditorErrors( announceUpdate ) {
		state.loading = true;
		state.errorMsg = '';
		notify();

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
				state.errors = Array.isArray( data.errors ) ? data.errors : [];
				state.counts = data.counts || { total: 0, error: 0, suggested: 0, theme: 0 };
				if ( data.report_url ) {
					state.reportUrl = data.report_url;
				}
				state.snapshotsByClientId = {};
				recomputeMatches( true );
				if ( announceUpdate ) {
					state.announcement = ( i18n.updatedAnnounce || 'Accessibility issues updated.' ) + ' ' + state.counts.total + '.';
					updateSaveNotice( state.counts );
					notify();
				}
			} )
			.catch( function () {
				state.loading = false;
				state.errorMsg = i18n.loadError || 'Could not load accessibility issues. Please try refreshing.';
				notify();
			} );
	}

	// Non-destructive BlockListBlock wrapper for inline canvas markers.
	var withAdaMarkers = createHigherOrderComponent( function ( BlockListBlock ) {
		return function ( props ) {
			var _tick = useState( 0 );
			var setTick = _tick[ 1 ];

			useEffect( function () {
				return subscribe( function () {
					setTick( function ( n ) {
						return n + 1;
					} );
				} );
			}, [] );

			if ( ! state.showMarkers || ! props.clientId ) {
				return el( BlockListBlock, props );
			}

			var blockErrors = state.matchesByClientId[ props.clientId ];
			if ( ! blockErrors || ! blockErrors.length ) {
				return el( BlockListBlock, props );
			}

			var edited = isBlockEdited( props.clientId );
			var severity = edited ? 'stale' : getHighestSeverity( blockErrors );
			var count = blockErrors.length;
			var badgeText;
			if ( edited ) {
				badgeText = i18n.badgeEdited || 'Edited — save to re-check';
			} else {
				var issueWord = count === 1 ? ( i18n.badgeIssueSingle || 'ADA issue' ) : ( i18n.badgeIssuePlural || 'ADA issues' );
				badgeText = getSeveritySymbol( severity ) + ' ' + count + ' ' + issueWord;
			}

			var wrapperProps = Object.assign( {}, props.wrapperProps || {} );
			var existingClass = wrapperProps.className || '';
			wrapperProps.className = ( existingClass + ' wp-ada-block-has-issue wp-ada-severity-' + severity ).trim();
			wrapperProps[ 'data-wp-ada-severity' ] = severity;
			wrapperProps[ 'data-wp-ada-badge' ] = badgeText;

			return el(
				BlockListBlock,
				Object.assign( {}, props, { wrapperProps: wrapperProps } )
			);
		};
	}, 'withAdaMarkers' );

	addFilter( 'editor.BlockListBlock', 'wp-ada-compliance/block-markers', withAdaMarkers );

	// Error Card component.
	function ErrorCard( props ) {
		var error = props.error;
		var clientId = props.clientId;
		var edited = clientId ? isBlockEdited( clientId ) : false;
		var severityLabel = getSeverityLabel( error.severity );

		return el(
			'li',
			{
				className: 'wp-ada-issue-card wp-ada-issue-' + error.severity + ( edited ? ' wp-ada-issue-edited' : '' ),
			},
			el(
				'div',
				{ className: 'wp-ada-issue-header' },
				el(
					'span',
					{ className: 'wp-ada-severity-pill wp-ada-pill-' + error.severity },
					el( 'span', { 'aria-hidden': 'true' }, getSeveritySymbol( error.severity ) + ' ' ),
					severityLabel
				),
				error.reference
					? error.reference_url
						? el(
								'a',
								{
									href: error.reference_url,
									target: '_blank',
									rel: 'noopener noreferrer',
									className: 'wp-ada-ref-link',
								},
								error.reference,
								el( 'span', { className: 'screen-reader-text' }, ' ' + ( i18n.opensNewWindow || '(opens in a new window)' ) )
						  )
						: el( 'span', { className: 'wp-ada-ref-text' }, error.reference )
					: null
			),
			el( 'p', { className: 'wp-ada-issue-title' }, error.title ),
			edited
				? el( 'p', { className: 'wp-ada-edited-note' }, i18n.editedNote || 'Block edited — save post to re-check' )
				: null,
			error.locationnotes && ! clientId
				? el( 'p', { className: 'wp-ada-location-note' }, error.locationnotes )
				: null,
			error.object
				? el(
						'div',
						{ className: 'wp-ada-snippet-wrap' },
						el( 'span', { className: 'wp-ada-snippet-label' }, i18n.codeSnippetLabel || 'HTML snippet:' ),
						el( 'code', { className: 'wp-ada-snippet' }, error.object )
				  )
				: null,
			el(
				'div',
				{ className: 'wp-ada-issue-actions' },
				clientId
					? el(
							Button,
							{
								type: 'button',
								variant: 'secondary',
								isSmall: true,
								onClick: function () {
									locateBlockInEditor( clientId );
								},
							},
							i18n.locateButton || 'Locate block'
					  )
					: el(
							'span',
							{ className: 'wp-ada-unmatched-note' },
							i18n.unmatchedNote || 'Not matched to an editor block.'
					  )
			)
		);
	}

	// Sidebar component.
	var DEFAULT_VISIBLE_COUNT = 5;

	function sortBySeverity( items ) {
		var rank = { error: 0, suggested: 1 };
		return items.slice().sort( function ( a, b ) {
			var ra = rank[ a.error.severity ] !== undefined ? rank[ a.error.severity ] : 0;
			var rb = rank[ b.error.severity ] !== undefined ? rank[ b.error.severity ] : 0;
			if ( ra !== rb ) {
				return ra - rb;
			}
			return ( a.error.id || 0 ) - ( b.error.id || 0 );
		} );
	}

	function formatShowMore( count ) {
		var tpl = i18n.showMoreTemplate || 'Show %d more';
		return tpl.replace( '%d', String( count ) );
	}

	function AdaComplianceSidebar() {
		var _tick = useState( 0 );
		var setTick = _tick[ 1 ];
		var _showAllEditor = useState( false );
		var showAllEditor = _showAllEditor[ 0 ];
		var setShowAllEditor = _showAllEditor[ 1 ];
		var _themeOpen = useState( false );
		var themeOpen = _themeOpen[ 0 ];
		var setThemeOpen = _themeOpen[ 1 ];
		var wasSavingRef = useRef( false );
		var refreshTimerRef = useRef( null );

		useEffect( function () {
			return subscribe( function () {
				setTick( function ( n ) {
					return n + 1;
				} );
			} );
		}, [] );

		// Initial fetch & save watcher.
		useEffect( function () {
			fetchEditorErrors( false );

			var unsubscribe = wp.data.subscribe( function () {
				var editor = wp.data.select( 'core/editor' );
				if ( ! editor ) {
					return;
				}
				var isSaving = editor.isSavingPost();
				var isAutosaving = editor.isAutosavingPost();

				if ( ! wasSavingRef.current && isSaving && ! isAutosaving ) {
					wasSavingRef.current = true;
				}

				if ( wasSavingRef.current && ! isSaving ) {
					wasSavingRef.current = false;
					if ( refreshTimerRef.current ) {
						window.clearTimeout( refreshTimerRef.current );
					}
					// Wait briefly for server-side post-save scan to finish updating DB.
					refreshTimerRef.current = window.setTimeout( function () {
						fetchEditorErrors( true );
					}, 1200 );
				}
			} );

			return function () {
				unsubscribe();
				if ( refreshTimerRef.current ) {
					window.clearTimeout( refreshTimerRef.current );
				}
			};
		}, [] );

		var handleToggleMarkers = useCallback( function ( value ) {
			state.showMarkers = Boolean( value );
			saveShowMarkersPref( state.showMarkers );
			notify();
		}, [] );

		var inEditor = [];
		var unmatched = [];
		state.errors.forEach( function ( error ) {
			var clientId = state.matchByErrorId[ error.id ] || '';
			if ( clientId ) {
				inEditor.push( { error: error, clientId: clientId } );
			} else {
				unmatched.push( { error: error, clientId: '' } );
			}
		} );

		inEditor = sortBySeverity( inEditor );
		unmatched = sortBySeverity( unmatched );

		var visibleInEditor = showAllEditor ? inEditor : inEditor.slice( 0, DEFAULT_VISIBLE_COUNT );
		var hiddenEditorCount = Math.max( 0, inEditor.length - visibleInEditor.length );

		var totalCount = state.counts.total || 0;
		var sidebarTitle = ( i18n.sidebarTitle || 'ADA Compliance' ) + ( totalCount > 0 ? ' (' + totalCount + ')' : '' );

		return el(
			Fragment,
			null,
			PluginSidebarMoreMenuItem
				? el(
						PluginSidebarMoreMenuItem,
						{ target: 'wp-ada-compliance-sidebar', icon: 'universal-access-alt' },
						sidebarTitle
				  )
				: null,
			el(
				PluginSidebar,
				{
					name: 'wp-ada-compliance-sidebar',
					title: sidebarTitle,
					icon: 'universal-access-alt',
				},
				el(
					'div',
					{ className: 'wp-ada-sidebar-body' },
					el(
						'div',
						{
							className: 'screen-reader-text',
							role: 'status',
							'aria-live': 'polite',
						},
						state.announcement
					),
					el(
						'div',
						{ className: 'wp-ada-controls' },
						el( ToggleControl, {
							label: i18n.showMarkersLabel || 'Show error markers on blocks',
							checked: state.showMarkers,
							onChange: handleToggleMarkers,
						} ),
						el(
							'div',
							{ className: 'wp-ada-toolbar-actions' },
							el(
								Button,
								{
									type: 'button',
									variant: 'secondary',
									isSmall: true,
									disabled: state.loading,
									onClick: function () {
										fetchEditorErrors( true );
									},
								},
								i18n.refreshLabel || 'Refresh issues'
							),
							state.reportUrl
								? el(
										'a',
										{
											href: state.reportUrl,
											target: '_blank',
											rel: 'noopener noreferrer',
											className: 'components-button is-link is-compact wp-ada-report-link',
										},
										i18n.openReport || 'Open full report',
										el( 'span', { className: 'screen-reader-text' }, ' ' + ( i18n.opensNewWindow || '(opens in a new window)' ) )
								  )
								: null
						)
					),
					el(
						'div',
						{ className: 'wp-ada-summary-grid', 'aria-label': i18n.panelTitle || 'Accessibility Issues' },
						el(
							'div',
							{ className: 'wp-ada-stat wp-ada-stat-error' },
							el( 'strong', null, String( state.counts.error || 0 ) ),
							el( 'span', null, i18n.countErrors || 'Errors' )
						),
						el(
							'div',
							{ className: 'wp-ada-stat wp-ada-stat-suggested' },
							el( 'strong', null, String( state.counts.suggested || 0 ) ),
							el( 'span', null, i18n.countSuggested || 'Suggested Improvements' )
						)
					),
					state.loading
						? el(
								'div',
								{ className: 'wp-ada-loading', role: 'status' },
								el( Spinner ),
								el( 'span', null, i18n.loading || 'Loading accessibility issues…' )
						  )
						: null,
					state.errorMsg
						? el(
								Notice,
								{ status: 'error', isDismissible: false },
								state.errorMsg
						  )
						: null,
					! state.loading && ! state.errorMsg && state.errors.length === 0
						? el(
								'div',
								{ className: 'wp-ada-empty-state', role: 'status' },
								el( Dashicon, { icon: 'yes-alt', 'aria-hidden': 'true' } ),
								el( 'p', null, i18n.noIssues || 'No active accessibility issues found for this post.' )
						  )
						: null,
					inEditor.length > 0
						? el(
								'section',
								{ className: 'wp-ada-section', 'aria-label': i18n.inEditorHeading || 'Located in Editor' },
								el(
									'h3',
									{ className: 'wp-ada-section-heading' },
									( i18n.inEditorHeading || 'Located in Editor' ) + ' (' + inEditor.length + ')'
								),
								el(
									'ul',
									{ className: 'wp-ada-issue-list' },
									visibleInEditor.map( function ( item ) {
										return el( ErrorCard, {
											key: 'ada-err-' + item.error.id,
											error: item.error,
											clientId: item.clientId,
										} );
									} )
								),
								inEditor.length > DEFAULT_VISIBLE_COUNT
									? el(
											'div',
											{ className: 'wp-ada-more-row' },
											el(
												Button,
												{
													type: 'button',
													variant: 'secondary',
													isSmall: true,
													'aria-expanded': showAllEditor ? 'true' : 'false',
													onClick: function () {
														setShowAllEditor( ! showAllEditor );
													},
												},
												showAllEditor ? ( i18n.showFewer || 'Show fewer' ) : formatShowMore( hiddenEditorCount )
											),
											state.reportUrl
												? el(
														'a',
														{
															href: state.reportUrl,
															target: '_blank',
															rel: 'noopener noreferrer',
															className: 'components-button is-link is-compact wp-ada-report-link',
														},
														i18n.openReport || 'Open full report',
														el( 'span', { className: 'screen-reader-text' }, ' ' + ( i18n.opensNewWindow || '(opens in a new window)' ) )
												  )
												: null
									  )
									: null
						  )
						: null,
					unmatched.length > 0
						? el(
								'section',
								{ className: 'wp-ada-section', 'aria-label': i18n.unmatchedHeading || 'Theme / Outside Editor' },
								el(
									'button',
									{
										type: 'button',
										className: 'wp-ada-section-toggle',
										'aria-expanded': themeOpen ? 'true' : 'false',
										onClick: function () {
											setThemeOpen( ! themeOpen );
										},
									},
									el( 'span', null, ( i18n.unmatchedHeading || 'Theme / Outside Editor' ) + ' (' + unmatched.length + ')' ),
									el( 'span', { 'aria-hidden': 'true' }, themeOpen ? '▾' : '▸' )
								),
								themeOpen
									? el(
											'ul',
											{ className: 'wp-ada-issue-list' },
											unmatched.map( function ( item ) {
												return el( ErrorCard, {
													key: 'ada-err-' + item.error.id,
													error: item.error,
													clientId: '',
												} );
											} )
									  )
									: null
						  )
						: null,
					( config.waveUrl || config.validatorUrl )
						? el(
								'div',
								{ className: 'wp-ada-external-tools' },
								el( 'p', { className: 'wp-ada-external-tools-heading' }, i18n.externalTools || 'External checks' ),
								el(
									'div',
									{ className: 'wp-ada-external-tools-links' },
									config.waveUrl
										? el(
												'a',
												{
													href: config.waveUrl,
													target: '_blank',
													rel: 'noopener noreferrer',
												},
												i18n.evaluateWave || 'Evaluate with WAVE',
												el( 'span', { className: 'screen-reader-text' }, ' ' + ( i18n.opensNewWindow || '(opens in a new window)' ) )
										  )
										: null,
									config.validatorUrl
										? el(
												'a',
												{
													href: config.validatorUrl,
													target: '_blank',
													rel: 'noopener noreferrer',
												},
												i18n.validateHtml || 'Validate HTML',
												el( 'span', { className: 'screen-reader-text' }, ' ' + ( i18n.opensNewWindow || '(opens in a new window)' ) )
										  )
										: null
								)
						  )
						: null
				)
			)
		);
	}

	registerPlugin( 'wp-ada-compliance-editor-markers', {
		render: AdaComplianceSidebar,
	} );
} )( window.wp );
