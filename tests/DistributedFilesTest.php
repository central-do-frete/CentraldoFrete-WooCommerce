<?php

use PHPUnit\Framework\TestCase;

/**
 * The publish workflow copies into the directory's trunk exactly what `git archive` exports, so
 * a development file missing from .gitattributes is installed on every store.
 */
class DistributedFilesTest extends TestCase {

	public function test_only_the_plugin_itself_is_distributed() {
		$git = 'git -C ' . escapeshellarg( dirname( __DIR__ ) ) . ' ';
		exec( $git . 'ls-files 2>/dev/null', $files, $status );

		if ( 0 !== $status ) {
			$this->markTestSkipped( 'Needs git and a checkout.' );
		}

		$entries = array_unique(
			array_map(
				function ( $file ) {
					return explode( '/', $file )[0];
				},
				$files
			)
		);

		exec( $git . 'check-attr export-ignore -- ' . implode( ' ', array_map( 'escapeshellarg', $entries ) ), $attributes );

		$shipped = [];
		foreach ( $attributes as $line ) {
			list( $path, , $value ) = explode( ': ', $line );
			if ( 'set' !== $value ) {
				$shipped[] = $path;
			}
		}
		sort( $shipped );

		$this->assertSame(
			[ 'LICENSE', 'assets', 'includes', 'readme.txt', 'templates', 'woo-central-do-frete.php' ],
			$shipped
		);
	}
}
