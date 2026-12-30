<?php
/**
 * Hook and filter registry for Share2SocialWP.
 *
 * @package Share2SocialWP\Core
 */

declare(strict_types=1);

namespace Share2SocialWP\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Loader
 *
 * Collects WordPress actions and filters from core and feature modules
 * and registers them cleanly in a single pass.
 */
final class Loader {

	/**
	 * Registered action hooks.
	 *
	 * @var array<int, array{hook: string, callback: callable, priority: int, accepted_args: int}>
	 */
	private array $actions = array();

	/**
	 * Registered filter hooks.
	 *
	 * @var array<int, array{hook: string, callback: callable, priority: int, accepted_args: int}>
	 */
	private array $filters = array();

	/**
	 * Queue an action hook.
	 *
	 * @param string   $hook          WordPress action name.
	 * @param callable $callback      Callback callable.
	 * @param int      $priority      Execution priority.
	 * @param int      $accepted_args Number of arguments passed to callback.
	 * @return void
	 */
	public function add_action( string $hook, callable $callback, int $priority = 10, int $accepted_args = 1 ): void {
		$this->actions[] = array(
			'hook'          => $hook,
			'callback'      => $callback,
			'priority'      => $priority,
			'accepted_args' => $accepted_args,
		);
	}

	/**
	 * Queue a filter hook.
	 *
	 * @param string   $hook          WordPress filter name.
	 * @param callable $callback      Callback callable.
	 * @param int      $priority      Execution priority.
	 * @param int      $accepted_args Number of arguments passed to callback.
	 * @return void
	 */
	public function add_filter( string $hook, callable $callback, int $priority = 10, int $accepted_args = 1 ): void {
		$this->filters[] = array(
			'hook'          => $hook,
			'callback'      => $callback,
			'priority'      => $priority,
			'accepted_args' => $accepted_args,
		);
	}

	/**
	 * Register all queued actions and filters with WordPress.
	 *
	 * @return void
	 */
	public function run(): void {
		foreach ( $this->filters as $item ) {
			add_filter( $item['hook'], $item['callback'], $item['priority'], $item['accepted_args'] );
		}

		foreach ( $this->actions as $item ) {
			add_action( $item['hook'], $item['callback'], $item['priority'], $item['accepted_args'] );
		}
	}
}
