<?php
/**
 * Resolves and persists the manual order of pages in llms.txt.
 *
 * @package SevStructuredLlmsTxt
 */

namespace SevStructuredLlmsTxt;

if ( ! defined( 'ABSPATH' ) ) {
	die();
}

/**
 * Unlike Category_Order/Product_Category_Order (which store an option),
 * page order is persisted directly into each page's native "menu_order"
 * field, via the drag-and-drop list on the settings screen. This means it is
 * also visible/editable via core's own "Page Attributes" box, and that any
 * other code relying on menu_order for pages is affected too.
 */
class Page_Order {

	public const LOCKED_PASSWORD = 'password';

	public const LOCKED_NOINDEX = 'noindex';

	private Noindex_Resolver $noindex_resolver;

	public function __construct( ?Noindex_Resolver $noindex_resolver = null ) {
		$this->noindex_resolver = $noindex_resolver ?? new Noindex_Resolver();
	}

	/**
	 * Reorders a list of pages: if at least one has a non-zero "menu_order"
	 * (i.e. the admin has saved a manual order at least once), that takes
	 * precedence, ascending, with any page still at the default "0" pushed to
	 * the end (in the order the caller already provided). Otherwise, the list
	 * is returned unchanged, so the caller's own default order (modified
	 * date) applies.
	 *
	 * @param \WP_Post[] $pages Pages to reorder.
	 * @return \WP_Post[]
	 */
	public function order( array $pages ): array {
		$has_explicit_order = false;

		foreach ( $pages as $page ) {
			if ( 0 !== (int) $page->menu_order ) {
				$has_explicit_order = true;
				break;
			}
		}

		if ( ! $has_explicit_order ) {
			return $pages;
		}

		usort(
			$pages,
			static function ( \WP_Post $a, \WP_Post $b ): int {
				$a_order = 0 === (int) $a->menu_order ? PHP_INT_MAX : (int) $a->menu_order;
				$b_order = 0 === (int) $b->menu_order ? PHP_INT_MAX : (int) $b->menu_order;

				$by_menu_order = $a_order <=> $b_order;

				return 0 !== $by_menu_order ? $by_menu_order : $a->post_modified <=> $b->post_modified;
			}
		);

		return array_values( $pages );
	}

	/**
	 * Builds the rows shown on the settings screen: every published page, in
	 * the order they currently appear in llms.txt (see order()), plus whether
	 * each is currently included (i.e. not excluded via the "Exclude from
	 * llms.txt" flag also toggled from each page's own edit screen, see
	 * Post_Meta), and why it is locked, if at all (see locked_reason()) —
	 * locked pages never appear in llms.txt regardless of the include flag
	 * (see Content_Selector::is_included()), so the settings screen shows
	 * them with a disabled checkbox and a note instead of as a misleading,
	 * checked checkbox.
	 *
	 * @return array<int, array{page_id: int, title: string, included: bool, locked_reason: string|null}>
	 */
	public function admin_rows(): array {
		$pages = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'orderby'        => 'modified',
				'order'          => 'ASC',
				'posts_per_page' => -1,
				'no_found_rows'  => true,
			)
		);

		$pages = $this->order( $pages );

		return array_map(
			fn ( \WP_Post $page ) => array(
				'page_id'       => $page->ID,
				'title'         => $page->post_title,
				'included'      => '1' !== get_post_meta( $page->ID, Post_Meta::META_KEY, true ),
				'locked_reason' => $this->locked_reason( $page ),
			),
			$pages
		);
	}

	/**
	 * Why a page can never appear in llms.txt, independent of its manual
	 * include flag: self::LOCKED_PASSWORD if it is password protected,
	 * self::LOCKED_NOINDEX if an SEO plugin marked it "noindex", or null if
	 * neither applies.
	 *
	 * @param \WP_Post $page The page.
	 * @return string|null
	 */
	public function locked_reason( \WP_Post $page ): ?string {
		if ( '' !== $page->post_password ) {
			return self::LOCKED_PASSWORD;
		}

		if ( $this->noindex_resolver->is_noindex( $page ) ) {
			return self::LOCKED_NOINDEX;
		}

		return null;
	}

	/**
	 * Persists the submitted order into each page's "menu_order" field, as
	 * sequential positions starting at 1 (0 is reserved to mean "no manual
	 * order set yet", see order()). IDs that aren't an existing page are
	 * skipped.
	 *
	 * @param int[] $ordered_page_ids Page IDs in the order they should be saved.
	 * @return void
	 */
	public function save( array $ordered_page_ids ): void {
		$position = 1;

		foreach ( $ordered_page_ids as $page_id ) {
			$page_id = (int) $page_id;

			if ( $page_id <= 0 || 'page' !== get_post_type( $page_id ) ) {
				continue;
			}

			wp_update_post(
				array(
					'ID'         => $page_id,
					'menu_order' => $position,
				)
			);

			++$position;
		}
	}

	/**
	 * Persists which pages are included, toggling the same "Exclude from
	 * llms.txt" postmeta flag as the checkbox on each page's own edit screen
	 * (see Post_Meta), from the checkboxes submitted alongside the
	 * drag-and-drop order on the settings screen. Locked pages (password
	 * protected or "noindex", see locked_reason()) are skipped: their
	 * checkbox is rendered disabled (and so never submitted), and their
	 * manual flag should survive untouched in case the lock is removed
	 * later.
	 *
	 * @param int[] $all_page_ids      Every page ID shown in the admin list.
	 * @param int[] $included_page_ids Page IDs whose checkbox was checked.
	 * @return void
	 */
	public function save_included( array $all_page_ids, array $included_page_ids ): void {
		$included_page_ids = array_map( 'intval', $included_page_ids );

		foreach ( $all_page_ids as $page_id ) {
			$page_id = (int) $page_id;

			if ( $page_id <= 0 || 'page' !== get_post_type( $page_id ) ) {
				continue;
			}

			$page = get_post( $page_id );

			if ( $page instanceof \WP_Post && null !== $this->locked_reason( $page ) ) {
				continue;
			}

			if ( in_array( $page_id, $included_page_ids, true ) ) {
				delete_post_meta( $page_id, Post_Meta::META_KEY );
			} else {
				update_post_meta( $page_id, Post_Meta::META_KEY, '1' );
			}
		}
	}
}
