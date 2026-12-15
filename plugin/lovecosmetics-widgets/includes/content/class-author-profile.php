<?php
/**
 * Author data read from a real WordPress user profile (display name, "Biographical Info",
 * website, avatar, author archive). Nothing is stored here and nothing is made up:
 * a missing profile field simply stays empty.
 */

namespace LoveCosmetics\Widgets\Content;

defined( 'ABSPATH' ) || exit;

final class Author_Profile {

	/** Most users listed in the widget picker (stores have a handful of authors). */
	private const MAX_CHOICES = 200;

	/**
	 * @return array{id:int,name:string,bio:string,website:string,posts_url:string,posts:int}|null
	 */
	public static function get( int $user_id ): ?array {
		$user = $user_id > 0 ? get_userdata( $user_id ) : false;
		if ( ! $user ) {
			return null;
		}
		$posts = (int) count_user_posts( $user_id, 'post', true );
		return array(
			'id'        => $user_id,
			'name'      => (string) $user->display_name,
			'bio'       => trim( (string) get_the_author_meta( 'description', $user_id ) ),
			'website'   => (string) esc_url_raw( (string) $user->user_url ),
			'posts_url' => $posts > 0 ? (string) get_author_posts_url( $user_id ) : '',
			'posts'     => $posts,
		);
	}

	/** Author of the post or page being viewed (0 when the view is not a single post). */
	public static function viewed_post_author(): int {
		$post = get_queried_object();
		return $post instanceof \WP_Post ? (int) $post->post_author : 0;
	}

	/**
	 * Resolves the widget setting pair source + user id to a user id.
	 *
	 * @param string $source "post" (author of the viewed post) or "user" (picked user).
	 */
	public static function resolve( string $source, int $picked ): int {
		$sources = array(
			'post' => static fn() => self::viewed_post_author(),
			'user' => static fn() => $picked,
		);
		return isset( $sources[ $source ] ) ? (int) $sources[ $source ]() : 0;
	}

	/** @return array<string,string> User id => display name, for a SELECT control. */
	public static function choices(): array {
		$users = get_users(
			array(
				'capability' => 'edit_posts',
				'orderby'    => 'display_name',
				'number'     => self::MAX_CHOICES,
				'fields'     => array( 'ID', 'display_name' ),
			)
		);
		$out = array( '' => esc_html__( '— выберите —', 'lovecosmetics-widgets' ) );
		foreach ( $users as $user ) {
			$out[ (string) $user->ID ] = (string) $user->display_name;
		}
		return $out;
	}
}
