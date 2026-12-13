/**
 * JavaScript parts of the template fields of NExT Template Hierarchy Lens.
 *
 * The editor imports this script module through the Entity Fields API of
 * WordPress 7.2 and merges its default export, which maps field ids to the
 * properties that cannot be declared in PHP (`getValue`, `render`, `sort`),
 * into the field definitions registered in PHP.
 *
 * It is a plain ES module, without a build step: the WordPress packages are
 * read from `window.wp` when the fields render, as the editor has loaded
 * them by then.
 */

/** Statuses in display order, as NTMHL_Status_Resolver::all(). */
const STATUS_ORDER = [ 'theme', 'plugin', 'customized', 'user' ];

/** Statuses that get a badge: the templates stored in the database. */
const BADGE_STATUSES = [ 'customized', 'user' ];

/**
 * Returns the status of a template.
 *
 * @param {Object} item Template record.
 * @return {string} Status, or an empty string.
 */
function getStatus( item ) {
	return item?.ntmhl?.status ?? '';
}

/**
 * Returns the "Last modified" text of a template, for the badge tooltip.
 *
 * @param {Object} item Template record.
 * @return {string|undefined} The text, or undefined without a date.
 */
function getLastModified( item ) {
	const { date, i18n } = window.wp;
	if ( ! item?.modified || ! date?.dateI18n || ! i18n ) {
		return undefined;
	}

	const { __, sprintf } = i18n;
	const format = date.getSettings?.()?.formats?.datetime || 'Y-m-d H:i';

	// A plain `__()` call with a literal domain, so `wp i18n make-pot` finds it.
	return sprintf(
		/* translators: %s: Date and time of the last change. */
		__( 'Last modified: %s', 'next-template-hierarchy-lens' ),
		date.dateI18n( format, item.modified )
	);
}

/**
 * Renders the badge of an edited template, nothing for an unchanged one.
 *
 * @param {Object} props       Field render props.
 * @param {Object} props.item  Template record.
 * @param {Object} props.field Normalized field, with the `elements` declared in PHP.
 * @return {Element|null} The badge.
 */
function StatusBadge( { item, field } ) {
	const status = getStatus( item );
	if ( ! BADGE_STATUSES.includes( status ) ) {
		return null;
	}

	const label =
		field?.elements?.find( ( element ) => element.value === status )
			?.label ?? status;

	return window.wp.element.createElement(
		'span',
		{
			className: `ntmhl-badge is-${ status }`,
			title: getLastModified( item ),
		},
		label
	);
}

export default {
	ntmhl_status: {
		getValue: ( { item } ) => getStatus( item ),
		render: StatusBadge,
		// Receives the values of two items, not the items.
		sort: ( a, b, direction ) => {
			const difference = STATUS_ORDER.indexOf( a ) - STATUS_ORDER.indexOf( b );
			return 'desc' === direction ? -difference : difference;
		},
	},
};
