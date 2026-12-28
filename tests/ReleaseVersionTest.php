<?php

use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__ ) . '/.github/release-version.php';

/**
 * The publish workflow asks this before anything reaches the WordPress.org directory. The
 * directory renders whatever `Stable tag` names, so a version that was bumped in one place and
 * not the others ships a release the store either never receives or receives mislabelled.
 */
class ReleaseVersionTest extends TestCase {

	private function plugin( $header = '3.4.0', $constant = '3.4.0' ) {
		return "<?php\n/**\n * Plugin Name: Central do Frete\n * Version: {$header}\n"
			. " * Requires at least: 5.6\n */\ndefine( 'CDFRETE_VERSION', '{$constant}' );\n";
	}

	private function readme( $stable = '3.4.0' ) {
		return "=== Central do Frete ===\nRequires at least: 5.6\nStable tag: {$stable}\n\n== Changelog ==\n";
	}

	public function test_returns_the_version_all_three_places_agree_on() {
		$this->assertSame( '3.4.0', cdfrete_release_version( $this->plugin(), $this->readme() ) );
	}

	public function test_accepts_a_tag_that_names_that_version() {
		$this->assertSame( '3.4.0', cdfrete_release_version( $this->plugin(), $this->readme(), '3.4.0' ) );
	}

	public function test_reads_files_with_windows_line_endings() {
		$crlf = str_replace( "\n", "\r\n", $this->readme() );

		$this->assertSame( '3.4.0', cdfrete_release_version( $this->plugin(), $crlf ) );
	}

	public function disagreements() {
		return [
			'tag ahead of the files'   => [ '3.4.0', '3.4.0', '3.4.0', '3.4.1' ],
			'tag with a v prefix'      => [ '3.4.0', '3.4.0', '3.4.0', 'v3.4.0' ],
			'header not bumped'        => [ '3.3.0', '3.4.0', '3.4.0', '3.4.0' ],
			'constant not bumped'      => [ '3.4.0', '3.3.0', '3.4.0', '3.4.0' ],
			'stable tag not bumped'    => [ '3.4.0', '3.4.0', '3.3.0', '3.4.0' ],
			'stable tag set to trunk'  => [ '3.4.0', '3.4.0', 'trunk', '' ],
			'header missing'           => [ '', '3.4.0', '3.4.0', '' ],
			'no version anywhere'      => [ '', '', '', '' ],
		];
	}

	/**
	 * @dataProvider disagreements
	 */
	public function test_refuses_to_name_a_version( $header, $constant, $stable, $tag ) {
		$this->expectException( RuntimeException::class );

		cdfrete_release_version( $this->plugin( $header, $constant ), $this->readme( $stable ), $tag );
	}

	public function test_publishes_a_version_the_directory_does_not_have() {
		$this->assertNull( cdfrete_assert_unpublished( '3.4.0', '404' ) );
	}

	public function answers_that_do_not_prove_the_version_is_free() {
		return [
			'already published' => [ '200' ],
			'directory down'    => [ '503' ],
			'no answer at all'  => [ '000' ],
			'redirected'        => [ '301' ],
			'empty'             => [ '' ],
		];
	}

	/**
	 * @dataProvider answers_that_do_not_prove_the_version_is_free
	 */
	public function test_stops_the_release_unless_the_directory_says_not_found( $status ) {
		$this->expectException( RuntimeException::class );

		cdfrete_assert_unpublished( '3.4.0', $status );
	}

	public function test_the_repository_itself_is_releasable() {
		$root = dirname( __DIR__ );

		$this->assertNotSame(
			'',
			cdfrete_release_version(
				file_get_contents( $root . '/woo-central-do-frete.php' ),
				file_get_contents( $root . '/readme.txt' )
			)
		);
	}
}
