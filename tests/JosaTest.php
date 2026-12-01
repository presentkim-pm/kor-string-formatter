<?php

declare(strict_types=1);

namespace kim\present\formatter\tests;

use kim\present\formatter\Josa;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class JosaTest extends TestCase{

    /** @return iterable<string, array{string, string, string}> word, josa, expected particle */
    public static function picks() : iterable{
        // spec formats and both orders
        yield "slash batchim" => ["책", "은/는", "은"];
        yield "slash no batchim" => ["사과", "은/는", "는"];
        yield "slash reversed batchim" => ["책", "는/은", "은"];
        yield "slash reversed no batchim" => ["사과", "는/은", "는"];
        yield "eul reul batchim" => ["책", "을/를", "을"];
        yield "eul reul no batchim" => ["사과", "을/를", "를"];
        yield "reul eul no batchim" => ["사과", "를/을", "를"];
        yield "i ga batchim" => ["책", "이/가", "이"];
        yield "i ga no batchim" => ["사과", "이/가", "가"];
        yield "ga i batchim" => ["책", "가/이", "이"];
        yield "gwa wa batchim" => ["책", "과/와", "과"];
        yield "gwa wa no batchim" => ["사과", "과/와", "와"];
        yield "wa gwa batchim" => ["책", "와/과", "과"];
        yield "irang rang batchim" => ["책", "이랑/랑", "이랑"];
        yield "irang rang no batchim" => ["사과", "이랑/랑", "랑"];
        yield "a ya batchim" => ["철수", "아/야", "야"];
        yield "a ya batchim 2" => ["영민", "아/야", "아"];
        yield "ieyo yeyo batchim" => ["책", "이에요/예요", "이에요"];
        yield "ieyo yeyo no batchim" => ["사과", "이에요/예요", "예요"];
        yield "paren batchim" => ["책", "은(는)", "은"];
        yield "paren no batchim" => ["사과", "은(는)", "는"];
        yield "paren eul batchim" => ["책", "을(를)", "을"];
        yield "paren eul no batchim" => ["사과", "을(를)", "를"];
        yield "paren i ga" => ["사과", "이(가)", "가"];
        yield "paren gwa wa" => ["책", "과(와)", "과"];
        yield "leading paren batchim" => ["책", "(이)나", "이나"];
        yield "leading paren no batchim" => ["사과", "(이)나", "나"];
        yield "leading paren rang" => ["책", "(이)랑", "이랑"];
        yield "leading paren rang no batchim" => ["사과", "(이)랑", "랑"];
        yield "leading paren euro batchim" => ["집", "(으)로", "으로"];
        yield "leading paren euro no batchim" => ["바다", "(으)로", "로"];

        // invariant
        yield "invariant" => ["사과", "의", "의"];
        yield "invariant batchim" => ["책", "도", "도"];
        yield "invariant empty" => ["책", "", ""];
        yield "invariant unknown word" => ["", "의", "의"];

        // malformed
        yield "only slash" => ["책", "/", ""];
        yield "empty parens" => ["책", "()", ""];
        yield "empty right side" => ["책", "은/", "은"];
        yield "empty right side no batchim" => ["사과", "은/", ""];
        yield "empty left side" => ["사과", "/는", "는"];
        yield "empty left side batchim" => ["책", "/는", ""];

        // rieul rule
        yield "rieul seoul" => ["서울", "(으)로", "로"];
        yield "rieul seoul slash" => ["서울", "으로/로", "로"];
        yield "rieul batchim euro" => ["집", "으로/로", "으로"];
        yield "rieul no batchim euro" => ["바다", "으로/로", "로"];
        yield "rieul does not affect eun" => ["서울", "은/는", "은"];
        yield "rieul does not affect eul" => ["서울", "을/를", "을"];
        yield "rieul digit 1" => ["1", "으로/로", "로"];
        yield "digit 3 euro" => ["3", "으로/로", "으로"];
        yield "digit 10 euro" => ["10", "으로/로", "으로"];
        yield "latin l euro" => ["Bill", "(으)로", "로"];

        // digits
        yield "digit 0" => ["0", "은/는", "은"];
        yield "digit 00" => ["00", "은/는", "은"];
        yield "digit 1" => ["1", "은/는", "은"];
        yield "digit 2" => ["2", "은/는", "는"];
        yield "digit 3" => ["3", "은/는", "은"];
        yield "digit 4" => ["4", "은/는", "는"];
        yield "digit 5" => ["5", "은/는", "는"];
        yield "digit 6" => ["6", "은/는", "은"];
        yield "digit 7" => ["7", "은/는", "은"];
        yield "digit 8" => ["8", "은/는", "은"];
        yield "digit 9" => ["9", "은/는", "는"];
        yield "digit 10" => ["10", "은/는", "은"];
        yield "digit 100" => ["100", "은/는", "은"];
        yield "digit 1000" => ["1000", "은/는", "은"];
        yield "digit 10000" => ["10000", "은/는", "은"];
        yield "digit 100000000" => ["100000000", "은/는", "은"];
        yield "digit 1000000000000" => ["1000000000000", "은/는", "는"];
        yield "digit 10000000000000000" => ["10000000000000000", "은/는", "은"];
        yield "digit 1234" => ["1234", "은/는", "는"];
        yield "digit run uses last digit" => ["아이템 17", "은/는", "은"];
        yield "digit after korean number" => ["1억 2345", "이/가", "가"];
        yield "korean number" => ["1억", "이/가", "이"];

        // Latin
        yield "latin steve" => ["Steve", "은/는", "는"];
        yield "latin alex" => ["Alex", "이/가", "가"];
        yield "latin bill" => ["Bill", "은/는", "은"];
        yield "latin king" => ["King", "이/가", "이"];
        yield "latin tom" => ["Tom", "은/는", "은"];
        yield "latin john" => ["John", "은/는", "은"];
        yield "latin lowercase word" => ["tom", "은/는", "은"];
        yield "latin uppercase word of five" => ["STEVE", "은/는", "는"];
        yield "latin uppercase five ends m" => ["WATERM", "은/는", "은"];
        yield "latin mixed ending n" => ["Steven", "은/는", "은"];
        yield "acronym tnt" => ["TNT", "은/는", "는"];
        yield "acronym op" => ["OP", "이/가", "가"];
        yield "acronym l" => ["L", "은/는", "은"];
        yield "acronym m" => ["M", "은/는", "은"];
        yield "acronym n" => ["N", "은/는", "은"];
        yield "acronym r" => ["R", "은/는", "은"];
        yield "acronym a" => ["A", "은/는", "는"];
        yield "acronym ng stays acronym" => ["ONG", "은/는", "는"];
        yield "acronym after korean" => ["마인A", "은/는", "는"];

        // Hangul
        yield "hangul final consonant" => ["밥", "이/가", "이"];
        yield "hangul rieul" => ["달", "으로/로", "로"];
        yield "hangul double final" => ["닭", "은/는", "은"];
        yield "hangul last char of range" => ["힣", "은/는", "은"];
        yield "hangul first char of range" => ["가", "은/는", "는"];

        // stripping
        yield "format code" => ["§a사과§r", "을/를", "를"];
        yield "format code batchim" => ["§c§l책§r", "을/를", "을"];
        yield "format code upper" => ["§Aa책§R", "이/가", "이"];
        yield "format code on digits" => ["§e10§r", "은/는", "은"];
        yield "quotes" => ["'사과'", "을/를", "를"];
        yield "double quotes batchim" => ["\"책\"", "을/를", "을"];
        yield "brackets" => ["[사과]", "은/는", "는"];
        yield "parens" => ["책(1)", "은/는", "은"];
        yield "spaces" => ["책  ", "은/는", "은"];
        yield "punctuation" => ["사과...", "은/는", "는"];
        yield "emoji" => ["책😀", "은/는", "은"];
        yield "mixed tail" => ["§a'책' §r ", "이/가", "이"];
        yield "format code then quote" => ["'§a책§r'", "이/가", "이"];
        yield "trailing section sign" => ["책§", "이/가", "이"];

        // unknown
        yield "unknown empty" => ["", "을/를", "을(를)"];
        yield "unknown jamo" => ["ㅋㅋ", "이/가", "이(가)"];
        yield "unknown punctuation" => ["!!!", "은/는", "은(는)"];
        yield "unknown only spaces" => ["   ", "을/를", "을(를)"];
        yield "unknown only format code" => ["§a", "을/를", "을(를)"];
        yield "unknown cjk" => ["漢字", "과/와", "과(와)"];
        yield "unknown euro" => ["", "(으)로", "(으)로"];
        yield "unknown euro slash" => ["", "으로/로", "(으)로"];
        yield "unknown i na" => ["", "(이)나", "(이)나"];
        yield "unknown i rang" => ["!!!", "이랑/랑", "(이)랑"];
        yield "unknown i ga reversed" => ["", "가/이", "이(가)"];
        yield "unknown ieyo" => ["", "이에요/예요", "이에요(예요)"];
        yield "unknown gwa wa paren" => ["", "과(와)", "과(와)"];
    }

    #[DataProvider('picks')]
    public function testPick(string $word, string $josa, string $expected) : void{
        self::assertSame($expected, Josa::pick($word, $josa));
    }

    #[DataProvider('picks')]
    public function testAttach(string $word, string $josa, string $expected) : void{
        self::assertSame($word . $expected, Josa::attach($word, $josa));
    }

    public function testAttachExamples() : void{
        self::assertSame("사과를", Josa::attach("사과", "을/를"));
        self::assertSame("책을", Josa::attach("책", "을/를"));
        self::assertSame("서울로", Josa::attach("서울", "(으)로"));
        self::assertSame("1로", Josa::attach("1", "(으)로"));
        self::assertSame("'사과'를", Josa::attach("'사과'", "을/를"));
        self::assertSame("Steve는", Josa::attach("Steve", "은(는)"));
    }

    /** @return iterable<string, array{string, ?bool}> */
    public static function batchims() : iterable{
        yield "with" => ["책", true];
        yield "without" => ["사과", false];
        yield "rieul" => ["서울", true];
        yield "digit 0" => ["0", true];
        yield "digit 2" => ["2", false];
        yield "digit 10" => ["10", true];
        yield "digit 1000000000000" => ["1000000000000", false];
        yield "latin with" => ["Tom", true];
        yield "latin without" => ["Steve", false];
        yield "acronym" => ["TNT", false];
        yield "format code" => ["§a사과§r", false];
        yield "quotes" => ["'책'", true];
        yield "empty" => ["", null];
        yield "jamo" => ["ㅋㅋ", null];
        yield "punctuation" => ["!!!", null];
        yield "cjk" => ["漢字", null];
    }

    #[DataProvider('batchims')]
    public function testHasBatchim(string $word, ?bool $expected) : void{
        self::assertSame($expected, Josa::hasBatchim($word));
    }
}
