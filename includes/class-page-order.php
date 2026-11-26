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
	 * the order they currently appear in llms.txt (see order()).
	 *
	 * @return array<int, array{page_id: int, title: string}>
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
			static fn ( \WP_Post $page ) => array(
				'page_id' => $page->ID,
				'title'   => $page->post_title,
			),
			$pages
		);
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
}
