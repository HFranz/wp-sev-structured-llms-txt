<?php

declare( strict_types=1 );

use PHPUnit\Framework\TestCase;
use SevStructuredLlmsTxt\Page_Order;

final class PageOrderTest extends TestCase {

	protected function setUp(): void {
		WPTestStub::reset();
	}

	public function test_order_returns_pages_unchanged_when_menu_order_was_never_set(): void {
		$pages = array(
			new WP_Post( array( 'ID' => 1, 'post_title' => 'A', 'post_modified' => '2026-01-01' ) ),
			new WP_Post( array( 'ID' => 2, 'post_title' => 'B', 'post_modified' => '2026-02-01' ) ),
		);

		$this->assertSame( $pages, ( new Page_Order() )->order( $pages ) );
	}

	public function test_order_sorts_by_menu_order_ascending_when_at_least_one_page_has_it_set(): void {
		$pages = array(
			new WP_Post( array( 'ID' => 1, 'post_title' => 'Second', 'menu_order' => 2 ) ),
			new WP_Post( array( 'ID' => 2, 'post_title' => 'First', 'menu_order' => 1 ) ),
		);

		$titles = array_map( static fn ( $p ) => $p->post_title, ( new Page_Order() )->order( $pages ) );

		$this->assertSame( array( 'First', 'Second' ), $titles );
	}

	public function test_order_appends_unset_pages_after_explicitly_ordered_ones(): void {
		$pages = array(
			new WP_Post( array( 'ID' => 1, 'post_title' => 'Unset, older', 'menu_order' => 0, 'post_modified' => '2026-01-01' ) ),
			new WP_Post( array( 'ID' => 2, 'post_title' => 'Ordered second', 'menu_order' => 2 ) ),
			new WP_Post( array( 'ID' => 3, 'post_title' => 'Unset, newer', 'menu_order' => 0, 'post_modified' => '2026-03-01' ) ),
			new WP_Post( array( 'ID' => 4, 'post_title' => 'Ordered first', 'menu_order' => 1 ) ),
		);

		$titles = array_map( static fn ( $p ) => $p->post_title, ( new Page_Order() )->order( $pages ) );

		$this->assertSame(
			array( 'Ordered first', 'Ordered second', 'Unset, older', 'Unset, newer' ),
			$titles
		);
	}

	public function test_admin_rows_reflects_the_effective_order(): void {
		WPTestStub::$posts = array(
			new WP_Post( array( 'ID' => 1, 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Second', 'menu_order' => 2 ) ),
			new WP_Post( array( 'ID' => 2, 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'First', 'menu_order' => 1 ) ),
			new WP_Post( array( 'ID' => 3, 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'Not a page' ) ),
		);

		$rows = ( new Page_Order() )->admin_rows();

		$this->assertSame(
			array(
				array( 'page_id' => 2, 'title' => 'First', 'included' => true, 'locked_reason' => null ),
				array( 'page_id' => 1, 'title' => 'Second', 'included' => true, 'locked_reason' => null ),
			),
			$rows
		);
	}

	public function test_admin_rows_reflects_excluded_pages(): void {
		WPTestStub::$posts    = array(
			new WP_Post( array( 'ID' => 1, 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Excluded' ) ),
		);
		WPTestStub::$post_meta = array( 1 => array( '_sevllms_exclude' => '1' ) );

		$rows = ( new Page_Order() )->admin_rows();

		$this->assertSame(
			array( array( 'page_id' => 1, 'title' => 'Excluded', 'included' => false, 'locked_reason' => null ) ),
			$rows
		);
	}

	public function test_admin_rows_flags_pages_set_to_noindex_by_an_seo_plugin(): void {
		WPTestStub::$posts     = array(
			new WP_Post( array( 'ID' => 1, 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Imprint' ) ),
		);
		WPTestStub::$post_meta = array( 1 => array( '_yoast_wpseo_meta-robots-noindex' => '1' ) );

		$rows = ( new Page_Order() )->admin_rows();

		$this->assertSame(
			array( array( 'page_id' => 1, 'title' => 'Imprint', 'included' => true, 'locked_reason' => 'noindex' ) ),
			$rows
		);
	}

	public function test_admin_rows_flags_password_protected_pages(): void {
		WPTestStub::$posts = array(
			new WP_Post( array( 'ID' => 1, 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Members', 'post_password' => 'secret' ) ),
		);

		$rows = ( new Page_Order() )->admin_rows();

		$this->assertSame(
			array( array( 'page_id' => 1, 'title' => 'Members', 'included' => true, 'locked_reason' => 'password' ) ),
			$rows
		);
	}

	public function test_save_included_leaves_password_protected_pages_untouched(): void {
		WPTestStub::$posts = array(
			new WP_Post( array( 'ID' => 1, 'post_type' => 'page', 'post_title' => 'Members', 'post_password' => 'secret' ) ),
		);

		( new Page_Order() )->save_included( array( 1 ), array() );

		$this->assertSame( array(), WPTestStub::$post_meta );
	}

	public function test_save_included_leaves_noindex_pages_untouched(): void {
		WPTestStub::$posts     = array(
			new WP_Post( array( 'ID' => 1, 'post_type' => 'page', 'post_title' => 'Noindex, not manually excluded' ) ),
			new WP_Post( array( 'ID' => 2, 'post_type' => 'page', 'post_title' => 'Noindex, manually excluded' ) ),
		);
		WPTestStub::$post_meta = array(
			1 => array( '_yoast_wpseo_meta-robots-noindex' => '1' ),
			2 => array( '_yoast_wpseo_meta-robots-noindex' => '1', '_sevllms_exclude' => '1' ),
		);

		// Disabled checkboxes are never submitted, so neither ID is in the included list.
		( new Page_Order() )->save_included( array( 1, 2 ), array() );

		$this->assertArrayNotHasKey( '_sevllms_exclude', WPTestStub::$post_meta[1] );
		$this->assertSame( '1', WPTestStub::$post_meta[2]['_sevllms_exclude'] );
	}

	public function test_save_writes_sequential_menu_order_starting_at_one(): void {
		WPTestStub::$posts = array(
			new WP_Post( array( 'ID' => 1, 'post_type' => 'page', 'post_title' => 'A' ) ),
			new WP_Post( array( 'ID' => 2, 'post_type' => 'page', 'post_title' => 'B' ) ),
		);

		( new Page_Order() )->save( array( 2, 1 ) );

		$this->assertSame( 2, WPTestStub::$posts[0]->menu_order );
		$this->assertSame( 1, WPTestStub::$posts[1]->menu_order );
	}

	public function test_save_skips_ids_that_are_not_an_existing_page(): void {
		WPTestStub::$posts = array(
			new WP_Post( array( 'ID' => 1, 'post_type' => 'page', 'post_title' => 'A' ) ),
			new WP_Post( array( 'ID' => 2, 'post_type' => 'post', 'post_title' => 'Not a page' ) ),
		);

		( new Page_Order() )->save( array( 999, 2, 1 ) );

		$this->assertSame( 1, WPTestStub::$posts[0]->menu_order );
		$this->assertSame( 0, WPTestStub::$posts[1]->menu_order );
	}

	public function test_save_included_excludes_unchecked_pages_and_clears_checked_ones(): void {
		WPTestStub::$posts     = array(
			new WP_Post( array( 'ID' => 1, 'post_type' => 'page', 'post_title' => 'A' ) ),
			new WP_Post( array( 'ID' => 2, 'post_type' => 'page', 'post_title' => 'B' ) ),
		);
		WPTestStub::$post_meta = array( 2 => array( '_sevllms_exclude' => '1' ) );

		( new Page_Order() )->save_included( array( 1, 2 ), array( 2 ) );

		$this->assertSame( '1', WPTestStub::$post_meta[1]['_sevllms_exclude'] );
		$this->assertArrayNotHasKey( '_sevllms_exclude', WPTestStub::$post_meta[2] );
	}

	public function test_save_included_skips_ids_that_are_not_an_existing_page(): void {
		WPTestStub::$posts = array(
			new WP_Post( array( 'ID' => 1, 'post_type' => 'post', 'post_title' => 'Not a page' ) ),
		);

		( new Page_Order() )->save_included( array( 999, 1 ), array() );

		$this->assertSame( array(), WPTestStub::$post_meta );
	}
}
