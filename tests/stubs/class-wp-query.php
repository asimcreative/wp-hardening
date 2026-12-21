<?php
/**
 * WP_Query stand-in. Like the real one, set_404() resets the query flags but
 * keeps is_feed and the posts that were already found.
 *
 * @package AsimSaleem\WpHardening
 */

class WP_Query {

	public $is_404    = false;
	public $is_author = false;
	public $is_feed   = false;
	public $posts     = array();
	public $post;
	public $post_count  = 0;
	public $found_posts = 0;

	public function set_404() {
		$this->is_author = false;
		$this->is_404    = true;
	}
}
