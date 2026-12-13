<?php
/**
 * The facts about the site the hierarchy is built from.
 *
 * @package NextTemplateHierarchyLens
 */

defined( 'ABSPATH' ) || exit;

/**
 * Holds the post types, taxonomies and templates of the site.
 *
 * The hierarchy builder reads the site only through this object, so tests
 * can describe a site with plain arrays instead of registering post types.
 * {@see NTMHL_Site_Context::from_wordpress()} builds it from WordPress.
 */
final class NTMHL_Site_Context {

	/**
	 * Viewable post types (attachment excluded), keyed by name.
	 *
	 * @var array<string, array{label: string, has_archive: bool}>
	 */
	private $post_types;

	/**
	 * Viewable taxonomies, keyed by name.
	 *
	 * @var array<string, array{label: string, object_types: string[]}>
	 */
	private $taxonomies;

	/**
	 * Existing `wp_template` slugs, mapped to their titles.
	 *
	 * @var array<string, string>
	 */
	private $templates;

	/**
	 * Returns the fallback chain of a slug, like get_template_hierarchy().
	 *
	 * @var callable
	 */
	private $hierarchy;

	/**
	 * Constructor.
	 *
	 * @param array    $post_types Viewable post types, `name => [ 'label' => string, 'has_archive' => bool ]`.
	 * @param array    $taxonomies Viewable taxonomies, `name => [ 'label' => string, 'object_types' => string[] ]`.
	 * @param array    $templates  Existing template slugs, `slug => title`.
	 * @param callable $hierarchy  `function ( string $slug, bool $is_custom ): string[]`.
	 */
	public function __construct( array $post_types, array $taxonomies, array $templates, callable $hierarchy ) {
		$this->post_types = $post_types;
		$this->taxonomies = $taxonomies;
		$this->templates  = $templates;
		$this->hierarchy  = $hierarchy;
	}

	/**
	 * Builds the context of the current site.
	 *
	 * @return self
	 */
	public static function from_wordpress() {
		$post_types = array();
		foreach ( get_post_types( array(), 'objects' ) as $name => $post_type ) {
			if ( 'attachment' === $name || ! is_post_type_viewable( $post_type ) ) {
				continue;
			}
			$post_types[ $name ] = array(
				'label'       => (string) $post_type->labels->name,
				'has_archive' => 'post' === $name || ! empty( $post_type->has_archive ),
			);
		}

		$taxonomies = array();
		foreach ( get_taxonomies( array(), 'objects' ) as $name => $taxonomy ) {
			if ( ! is_taxonomy_viewable( $taxonomy ) ) {
				continue;
			}
			$taxonomies[ $name ] = array(
				'label'        => (string) $taxonomy->labels->name,
				'object_types' => array_values( (array) $taxonomy->object_type ),
			);
		}

		$templates = array();
		foreach ( get_block_templates( array(), 'wp_template' ) as $template ) {
			$templates[ $template->slug ] = (string) $template->title;
		}

		return new self(
			$post_types,
			$taxonomies,
			$templates,
			static function ( $slug, $is_custom ) {
				return get_template_hierarchy( $slug, $is_custom );
			}
		);
	}

	/**
	 * Returns the viewable post types.
	 *
	 * @return array<string, array{label: string, has_archive: bool}>
	 */
	public function post_types() {
		return $this->post_types;
	}

	/**
	 * Returns a viewable post type, or null.
	 *
	 * @param string $name Post type name.
	 * @return array{label: string, has_archive: bool}|null
	 */
	public function post_type( $name ) {
		return isset( $this->post_types[ $name ] ) ? $this->post_types[ $name ] : null;
	}

	/**
	 * Returns the viewable taxonomies.
	 *
	 * @return array<string, array{label: string, object_types: string[]}>
	 */
	public function taxonomies() {
		return $this->taxonomies;
	}

	/**
	 * Returns a viewable taxonomy, or null.
	 *
	 * @param string $name Taxonomy name.
	 * @return array{label: string, object_types: string[]}|null
	 */
	public function taxonomy( $name ) {
		return isset( $this->taxonomies[ $name ] ) ? $this->taxonomies[ $name ] : null;
	}

	/**
	 * Whether a template with this slug exists.
	 *
	 * @param string $slug Template slug.
	 * @return bool
	 */
	public function template_exists( $slug ) {
		return isset( $this->templates[ $slug ] );
	}

	/**
	 * Returns the title of an existing template, or an empty string.
	 *
	 * @param string $slug Template slug.
	 * @return string
	 */
	public function template_title( $slug ) {
		return isset( $this->templates[ $slug ] ) ? $this->templates[ $slug ] : '';
	}

	/**
	 * Returns the fallback chain of a slug, the slug itself first when the
	 * hierarchy includes it.
	 *
	 * @param string $slug      Template slug.
	 * @param bool   $is_custom Whether the template is a custom template.
	 * @return string[]
	 */
	public function hierarchy( $slug, $is_custom ) {
		return array_values( (array) call_user_func( $this->hierarchy, $slug, $is_custom ) );
	}
}
