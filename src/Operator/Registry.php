<?php
/**
 * The weigh screen's panel registry and the shell's enqueue hook.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Operator;

/**
 * `window.LwwpOps` (ADR-004, docs/hooks.md). A source-less classic script, `lwwp-operator`, whose inline code defines
 * `registerWeighPanel` as a queue. It depends on WordPress's react, react-dom and react-jsx-runtime, so those print
 * first and every bundle shares one React. The app drains the queue when it starts. The plugin's own panels bundle
 * registers through it, enqueued on `lwwp_operator_enqueue`.
 */
final class Registry {

	public const HANDLE = 'lwwp-operator';

	public const JS_GLOBAL = 'LwwpOps';

	/**
	 * WordPress's React, which the app uses instead of bundling its own. WordPress 6.6+ registers all three.
	 */
	public const REACT_HANDLES = array( 'react', 'react-dom', 'react-jsx-runtime' );

	/**
	 * Registers the registry script (afresh: one request renders one shell).
	 */
	public static function register_script(): void {
		wp_deregister_script( self::HANDLE );
		wp_scripts()->done = array_values( array_diff( wp_scripts()->done, array( self::HANDLE ) ) );
		wp_register_script( self::HANDLE, false, self::REACT_HANDLES, LWWP_VERSION, false );
		wp_add_inline_script( self::HANDLE, self::bootstrap() );
	}

	/**
	 * The registry's queueing code. The global's name is JSON-encoded, so it cannot close the script tag.
	 */
	public static function bootstrap(): string {
		return '(function(w,g){var o=w[g]=w[g]||{};if(o.__queue){return;}'
			. 'var q=o.__queue={weighPanels:[]};'
			. 'o.registerWeighPanel=function(p){q.weighPanels.push(p);};'
			. 'o.React=w.React;'
			. '})(window,' . wp_json_encode( self::JS_GLOBAL ) . ');';
	}

	/**
	 * Registers the registry, lets code enqueue its bundles and styles, and returns the handles to print in order: the
	 * registry first, then what was enqueued on the action. Script modules enqueued on the action print with the app's.
	 *
	 * @return array{scripts: string[], styles: string[]}
	 */
	public static function enqueue(): array {
		self::register_script();
		$before_scripts = wp_scripts()->queue;
		$before_styles  = wp_styles()->queue;

		/**
		 * The weigh list app's shell is printing its assets: enqueue a script module or script that registers into
		 * `window.LwwpOps`. The plugin enqueues its own panels bundle here.
		 *
		 * @since 1.0.0
		 */
		do_action( 'lwwp_operator_enqueue' ); // Hooks::OPERATOR_ENQUEUE.

		return array(
			'scripts' => array_values( array_unique( array_merge( array( self::HANDLE ), array_diff( wp_scripts()->queue, $before_scripts ) ) ) ),
			'styles'  => array_values( array_diff( wp_styles()->queue, $before_styles ) ),
		);
	}

	/**
	 * Enqueues the plugin's panels bundle (apps/operator/src/panels.tsx), a script module from the app's build.
	 */
	public static function enqueue_panels(): void {
		$built = App::assets()->entry( 'operator', 'src/panels.tsx' );
		if ( null === $built ) {
			return;
		}
		$imports = array();
		foreach ( $built['preload'] as $i => $url ) {
			$import = 'lwwp-panels-import-' . $i;
			wp_deregister_script_module( $import );
			wp_register_script_module( $import, $url, array(), null );
			$imports[] = array(
				'id'     => $import,
				'import' => 'static',
			);
		}
		wp_deregister_script_module( 'lwwp-panels' );
		wp_register_script_module( 'lwwp-panels', $built['module'], $imports, null );
		wp_enqueue_script_module( 'lwwp-panels' );
	}
}
