<?php

namespace tests\oihana\files\images ;

use oihana\files\enums\SvgThreat ;

use PHPUnit\Framework\Attributes\CoversFunction ;
use PHPUnit\Framework\Attributes\DataProvider ;
use PHPUnit\Framework\TestCase ;

use function oihana\files\images\getSvgThreats ;

/**
 * What makes a SVG unsafe : the code it carries, what it loads from elsewhere, and the ways both are hidden.
 */
#[CoversFunction( 'oihana\files\images\getSvgThreats' )]
final class GetSvgThreatsTest extends TestCase
{
    /**
     * A shape, the least a SVG draws.
     */
    private const string PATH = '<path d="M3 3h18v18H3z"/>' ;

    /**
     * The file each content is written in.
     */
    private string $file ;

    protected function setUp() :void
    {
        $this->file = (string) tempnam( sys_get_temp_dir() , 'get_svg_threats_' ) ;
    }

    protected function tearDown() :void
    {
        unlink( $this->file ) ;
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function safe() :array
    {
        $png = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==' ;

        return
        [
            'a shape'                              => [ self::svg( self::PATH ) ] ,
            'with its XML declaration'             => [ '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . self::svg( self::PATH ) ] ,
            'with its byte order mark'             => [ "\xEF\xBB\xBF" . self::svg( self::PATH ) ] ,
            'in UTF-16'                            => [ "\xFF\xFE" . mb_convert_encoding( '<?xml version="1.0" encoding="UTF-16"?>' . self::svg( self::PATH ) , 'UTF-16LE' , 'UTF-8' ) ] ,
            'with a comment first'                 => [ '<!-- Made with a drawing program -->' . self::svg( self::PATH ) ] ,
            'with the plain DOCTYPE'               => [ '<?xml version="1.0"?><!DOCTYPE svg PUBLIC "-//W3C//DTD SVG 1.1//EN" "http://www.w3.org/Graphics/SVG/1.1/DTD/svg11.dtd">' . self::svg( self::PATH ) ] ,
            'with a DOCTYPE that declares nothing' => [ '<!DOCTYPE svg>' . self::svg( self::PATH ) ] ,
            'with the notes of a drawing program'  => [ self::svg
            (
                '<sodipodi:namedview pagecolor="#ffffff" inkscape:zoom="2"/>'
                . '<metadata><rdf:RDF><cc:Work rdf:about=""><dc:format>image/svg+xml</dc:format><dc:type rdf:resource="http://purl.org/dc/dcmitype/StillImage"/></cc:Work></rdf:RDF></metadata>'
                . '<path d="M0 0h4" sodipodi:nodetypes="cc" inkscape:export-filename="/home/someone/arrow.png"/>' ,
                'xmlns:sodipodi="http://sodipodi.sourceforge.net/DTD/sodipodi-0.dtd" xmlns:inkscape="http://www.inkscape.org/namespaces/inkscape" xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#" xmlns:cc="http://creativecommons.org/ns#" xmlns:dc="http://purl.org/dc/elements/1.1/"'
            ) ] ,
            'a gradient named by its address'      => [ self::svg( '<defs><linearGradient id="g"><stop offset="0" stop-color="#22C55E"/></linearGradient></defs><rect width="24" height="24" fill="url(#g)"/>' ) ] ,
            'an address between quotes and spaces' => [ self::svg( '<defs><clipPath id="c"><rect width="4" height="4"/></clipPath></defs><rect width="24" height="24" clip-path="url( \'#c\' )" style="filter:url(&quot;#f&quot;)"/>' ) ] ,
            'a shape used twice'                   => [ self::svg( '<defs><path id="a" d="M0 0h4"/></defs><use href="#a"/><use xlink:href="#a"/>' , 'xmlns:xlink="http://www.w3.org/1999/xlink"' ) ] ,
            'a link inside the file'               => [ self::svg( '<a href="#top"><text>Top</text></a>' ) ] ,
            'a sheet of styles'                    => [ self::svg( '<style>.a { fill : #22C55E } .b:hover { opacity : .5 }</style><path class="a" d="M0 0h4"/>' ) ] ,
            'a sheet in a CDATA'                   => [ self::svg( '<style><![CDATA[ .a > .b { fill : url(#g) } ]]></style>' . self::PATH ) ] ,
            'a style on a shape'                   => [ self::svg( '<path d="M0 0h4" style="fill:#EF4444;stroke:rgb(0,0,0)"/>' ) ] ,
            'a transform'                          => [ self::svg( '<g transform="translate(2 2) rotate(45)">' . self::PATH . '</g>' ) ] ,
            'an animation that turns'              => [ self::svg( '<g><animateTransform attributeName="transform" type="rotate" from="0 12 12" to="360 12 12" dur="1s" repeatCount="indefinite"/>' . self::PATH . '</g>' ) ] ,
            'an animation that fades'              => [ self::svg( '<circle r="4"><animate attributeName="opacity" values="1;0;1" dur="2s"/><set attributeName="fill" to="#22C55E"/></circle>' ) ] ,
            'a picture of pixels kept in the file' => [ self::svg( '<image width="1" height="1" href="' . $png . '"/><filter id="f"><feImage href="' . $png . '"/></filter>' ) ] ,
            'a title that names a script'          => [ self::svg( '<title>javascript: the word, not the address</title><desc>onload, &lt;script&gt;</desc>' . self::PATH ) ] ,
            'an empty address'                     => [ self::svg( '<a href=""><text>Here</text></a>' ) ] ,
        ] ;
    }

    /**
     * @return array<string, array{0: string, 1: list<string>}>
     */
    public static function unsafe() :array
    {
        $laughs = '<!ENTITY a "aaaaaaaaaa">' ;

        foreach ( range( 'b' , 'j' ) as $name )
        {
            $laughs .= '<!ENTITY ' . $name . ' "' . str_repeat( '&' . chr( ord( $name ) - 1 ) . ';' , 10 ) . '">' ;
        }

        return
        [
            // Not a SVG a browser shows.
            'nothing'                               => [ ''                                                                                   , [ SvgThreat::UNREADABLE ] ] ,
            'bytes'                                 => [ "\x89PNG\r\n\x1A\n\x00\x00\x00\x0D"                                                   , [ SvgThreat::UNREADABLE ] ] ,
            'a tag left open'                       => [ self::svg( '<path d="M0 0">' )                                                       , [ SvgThreat::UNREADABLE ] ] ,
            'a page that holds a SVG'               => [ '<html><body>' . self::svg( self::PATH ) . '</body></html>'                          , [ SvgThreat::UNREADABLE ] ] ,
            'a SVG without its namespace'           => [ '<svg viewBox="0 0 24 24">' . self::PATH . '</svg>'                                  , [ SvgThreat::UNREADABLE ] ] ,
            'a prefix that is not declared'         => [ self::svg( '<x:note/>' )                                                             , [ SvgThreat::UNREADABLE ] ] ,
            'entities that unfold without end'      => [ '<!DOCTYPE svg [' . $laughs . ']>' . self::svg( '<text>&j;</text>' )                  , [ SvgThreat::UNREADABLE ] ] ,
            'a compressed SVG'                      => [ (string) gzencode( self::svg( self::PATH ) )                                         , [ SvgThreat::UNREADABLE ] ] ,

            // A DOCTYPE that declares something.
            'an entity'                             => [ '<!DOCTYPE svg [<!ENTITY ns "http://ns.example.org/">]>' . self::svg( self::PATH )    , [ SvgThreat::DOCTYPE ] ] ,
            'an entity that reads a file'           => [ '<!DOCTYPE svg [<!ENTITY x SYSTEM "file:///etc/hostname">]>' . self::svg( '<text>&x;</text>' ) , [ SvgThreat::DOCTYPE ] ] ,
            'an address hidden in an entity'        => [ '<!DOCTYPE svg [<!ENTITY j "javascript:alert(1)">]>' . self::svg( '<a href="&j;"><text>x</text></a>' ) , [ SvgThreat::DOCTYPE , SvgThreat::SCRIPT_ADDRESS ] ] ,

            // A processing instruction.
            'a sheet from elsewhere'                => [ '<?xml version="1.0"?><?xml-stylesheet type="text/xsl" href="sheet.xsl"?>' . self::svg( self::PATH ) , [ SvgThreat::PROCESSING_INSTRUCTION ] ] ,
            'an instruction inside the drawing'     => [ self::svg( '<?php echo 1 ?>' . self::PATH )                                          , [ SvgThreat::PROCESSING_INSTRUCTION ] ] ,

            // A script.
            'a script'                              => [ self::svg( '<script>alert(1)</script>' )                                             , [ SvgThreat::SCRIPT ] ] ,
            'a script from elsewhere'               => [ self::svg( '<script href="https://example.org/a.js"/>' )                             , [ SvgThreat::EXTERNAL_REFERENCE , SvgThreat::SCRIPT ] ] ,
            'a script in a group'                   => [ self::svg( '<g><g><script type="text/ecmascript"><![CDATA[ alert(1) ]]></script></g></g>' ) , [ SvgThreat::SCRIPT ] ] ,
            'a script in UTF-16'                    => [ "\xFF\xFE" . mb_convert_encoding( '<?xml version="1.0" encoding="UTF-16"?>' . self::svg( '<script>alert(1)</script>' ) , 'UTF-16LE' , 'UTF-8' ) , [ SvgThreat::SCRIPT ] ] ,
            'a script of HTML'                      => [ self::svg( '<h:script>alert(1)</h:script>' , 'xmlns:h="http://www.w3.org/1999/xhtml"' ) , [ SvgThreat::FOREIGN_CONTENT , SvgThreat::SCRIPT ] ] ,
            'a handler'                             => [ self::svg( '<handler type="application/ecmascript">alert(1)</handler>' )             , [ SvgThreat::SCRIPT ] ] ,

            // An event.
            'an event on the drawing'               => [ self::svg( self::PATH , 'onload="alert(1)"' )                                         , [ SvgThreat::EVENT ] ] ,
            'an event on a shape'                   => [ self::svg( '<path d="M0 0h4" onclick="alert(1)"/>' )                                 , [ SvgThreat::EVENT ] ] ,
            'an event on an animation'              => [ self::svg( '<animate attributeName="x" dur="1s" onbegin="alert(1)"/>' )              , [ SvgThreat::EVENT ] ] ,
            'an event in capitals'                  => [ self::svg( '<path d="M0 0h4" ONMOUSEOVER="alert(1)"/>' )                              , [ SvgThreat::EVENT ] ] ,

            // A page inside the image.
            'a foreign object'                      => [ self::svg( '<foreignObject width="10" height="10"><p>Hello</p></foreignObject>' )    , [ SvgThreat::FOREIGN_CONTENT ] ] ,
            'a frame'                               => [ self::svg( '<iframe/>' )                                                              , [ SvgThreat::FOREIGN_CONTENT ] ] ,
            'an element of HTML'                    => [ self::svg( '<h:b>Bold</h:b>' , 'xmlns:h="http://www.w3.org/1999/xhtml"' )             , [ SvgThreat::FOREIGN_CONTENT ] ] ,

            // An address that runs code.
            'a link that runs code'                 => [ self::svg( '<a href="javascript:alert(1)"><text>x</text></a>' )                      , [ SvgThreat::SCRIPT_ADDRESS ] ] ,
            'by the older attribute'                => [ self::svg( '<a xlink:href="javascript:alert(1)"><text>x</text></a>' , 'xmlns:xlink="http://www.w3.org/1999/xlink"' ) , [ SvgThreat::SCRIPT_ADDRESS ] ] ,
            'in capitals, after spaces'             => [ self::svg( '<a href="  JaVaScRiPt:alert(1)"><text>x</text></a>' )                    , [ SvgThreat::SCRIPT_ADDRESS ] ] ,
            'spelt with character references'       => [ self::svg( '<a href="&#106;ava&#x09;scr&#10;ipt:alert(1)"><text>x</text></a>' )       , [ SvgThreat::SCRIPT_ADDRESS ] ] ,
            'a page in a data address'              => [ self::svg( '<a href="data:text/html;base64,PHNjcmlwdD5hbGVydCgxKTwvc2NyaXB0Pg=="><text>x</text></a>' ) , [ SvgThreat::SCRIPT_ADDRESS ] ] ,
            'an animation that gives the address'   => [ self::svg( '<a><animate attributeName="href" values="javascript:alert(1)"/><text>x</text></a>' ) , [ SvgThreat::SCRIPT_ADDRESS ] ] ,
            'an animation that changes the address' => [ self::svg( '<a href="#a"><set attributeName="xlink:href" to="#b"/><text>x</text></a>' ) , [ SvgThreat::SCRIPT_ADDRESS ] ] ,
            'an animation that writes an event'     => [ self::svg( '<set attributeName="onclick" to="alert(1)"/>' )                           , [ SvgThreat::SCRIPT_ADDRESS ] ] ,
            'a style that runs code'                => [ self::svg( '<path d="M0 0h4" style="width:expression(alert(1))"/>' )                 , [ SvgThreat::SCRIPT_ADDRESS ] ] ,

            // An address that leaves the file.
            'a picture from elsewhere'              => [ self::svg( '<image href="https://example.org/a.png"/>' )                             , [ SvgThreat::EXTERNAL_REFERENCE ] ] ,
            'a picture beside the file'             => [ self::svg( '<image href="a.png"/>' )                                                 , [ SvgThreat::EXTERNAL_REFERENCE ] ] ,
            'an address without its scheme'         => [ self::svg( '<image href="//example.org/a.png"/>' )                                   , [ SvgThreat::EXTERNAL_REFERENCE ] ] ,
            'a SVG kept in the file'                => [ self::svg( '<image href="data:image/svg+xml;base64,PHN2Zy8+"/>' )                    , [ SvgThreat::EXTERNAL_REFERENCE ] ] ,
            'pixels given to a shape used'          => [ self::svg( '<use href="data:image/png;base64,iVBORw0KGgo="/>' )                      , [ SvgThreat::EXTERNAL_REFERENCE ] ] ,
            'a shape of another file'               => [ self::svg( '<use href="shapes.svg#arrow"/>' )                                        , [ SvgThreat::EXTERNAL_REFERENCE ] ] ,
            'a link to a site'                      => [ self::svg( '<a href="https://example.org/"><text>x</text></a>' )                     , [ SvgThreat::EXTERNAL_REFERENCE ] ] ,
            'a file of the machine'                 => [ self::svg( '<xi:include href="file:///etc/hostname" parse="text"/>' , 'xmlns:xi="http://www.w3.org/2001/XInclude"' ) , [ SvgThreat::EXTERNAL_REFERENCE ] ] ,
            'another base for the addresses'        => [ self::svg( self::PATH , 'xml:base="https://example.org/"' )                           , [ SvgThreat::EXTERNAL_REFERENCE ] ] ,
            'a sheet that imports another'          => [ self::svg( '<style>@import "https://example.org/a.css";</style>' )                   , [ SvgThreat::EXTERNAL_REFERENCE ] ] ,
            'a sheet that loads a font'             => [ self::svg( '<style>@font-face { font-family : a ; src : url( "https://example.org/a.woff2" ) }</style>' ) , [ SvgThreat::EXTERNAL_REFERENCE ] ] ,
            'a style that loads a picture'          => [ self::svg( '<path d="M0 0h4" style="fill:url(https://example.org/a.svg#g)"/>' )      , [ SvgThreat::EXTERNAL_REFERENCE ] ] ,
            'a colour that loads a picture'         => [ self::svg( '<path d="M0 0h4" fill="url(https://example.org/a.svg#g)"/>' )            , [ SvgThreat::EXTERNAL_REFERENCE ] ] ,
            'a function spelt with an escape'       => [ self::svg( '<style>.a { fill : u\72 l(https://example.org/a.svg#g) }</style>' )       , [ SvgThreat::EXTERNAL_REFERENCE ] ] ,
            'an import spelt with an escape'        => [ self::svg( '<style>@\69mport "https://example.org/a.css";</style>' )                  , [ SvgThreat::EXTERNAL_REFERENCE ] ] ,
            'a set of pictures'                     => [ self::svg( '<style>.a { background : image-set( "https://example.org/a.png" 1x ) }</style>' ) , [ SvgThreat::EXTERNAL_REFERENCE ] ] ,

            // Several reasons, each once.
            'an event and a picture from elsewhere' => [ self::svg( '<image href="https://example.org/a.png" onload="alert(1)"/><image href="https://example.org/b.png" onerror="alert(2)"/>' ) , [ SvgThreat::EVENT , SvgThreat::EXTERNAL_REFERENCE ] ] ,
            'everything but an unreadable file'     => [ '<?xml-stylesheet href="a.css"?><!DOCTYPE svg [<!ENTITY e "x">]>' . self::svg( '<script/><foreignObject/><a href="javascript:void(0)" onclick="x()"/><image href="a.png"/>' ) , array_values( array_diff( SvgThreat::enums() , [ SvgThreat::UNREADABLE ] ) ) ] ,
        ] ;
    }

    #[DataProvider( 'safe' )]
    public function testASvgThatOnlyDrawsHasNoThreat( string $content ) :void
    {
        file_put_contents( $this->file , $content ) ;

        $this->assertSame( [] , getSvgThreats( $this->file ) ) ;
    }

    /**
     * @param list<string> $expected
     */
    #[DataProvider( 'unsafe' )]
    public function testTellsEveryThreatOnce( string $content , array $expected ) :void
    {
        file_put_contents( $this->file , $content ) ;

        $this->assertSame( $expected , getSvgThreats( $this->file ) ) ;
    }

    public function testAPathThatIsNotAFileIsUnreadable() :void
    {
        $this->assertSame( [ SvgThreat::UNREADABLE ] , getSvgThreats( $this->file . '.missing' ) ) ;
        $this->assertSame( [ SvgThreat::UNREADABLE ] , getSvgThreats( sys_get_temp_dir() ) ) ;
    }

    public function testLeavesTheFileAndTheErrorsOfTheCallerAsTheyWere() :void
    {
        $content = self::svg( '<script>alert(1)</script>' ) ;

        file_put_contents( $this->file , $content ) ;

        $before = libxml_use_internal_errors( false ) ;

        getSvgThreats( $this->file ) ;

        $this->assertFalse( libxml_use_internal_errors( $before ) , 'the caller still receives the errors of libxml as warnings' ) ;
        $this->assertSame( $content , file_get_contents( $this->file ) ) ;
    }

    public function testReadsALargeSvg() :void
    {
        file_put_contents( $this->file , self::svg( str_repeat( self::PATH , 20000 ) ) ) ;

        $this->assertSame( [] , getSvgThreats( $this->file ) ) ;

        file_put_contents( $this->file , self::svg( str_repeat( self::PATH , 20000 ) . '<script/>' ) ) ;

        $this->assertSame( [ SvgThreat::SCRIPT ] , getSvgThreats( $this->file ) , 'a script at the end of the file' ) ;
    }

    /**
     * Writes a SVG.
     *
     * @param string $inner      What it draws.
     * @param string $attributes The attributes of its root, after its namespace.
     *
     * @return string
     */
    private static function svg( string $inner , string $attributes = '' ) :string
    {
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" ' . $attributes . '>' . $inner . '</svg>' ;
    }
}
