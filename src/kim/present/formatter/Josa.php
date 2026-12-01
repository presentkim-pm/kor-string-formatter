<?php

/**
 *
 *  ____                           _   _  ___
 * |  _ \ _ __ ___  ___  ___ _ __ | |_| |/ (_)_ __ ___
 * | |_) | '__/ _ \/ __|/ _ \ '_ \| __| ' /| | '_ ` _ \
 * |  __/| | |  __/\__ \  __/ | | | |_| . \| | | | | | |
 * |_|   |_|  \___||___/\___|_| |_|\__|_|\_\_|_| |_| |_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the MIT License. see <https://opensource.org/licenses/MIT>.
 *
 * @author       PresentKim (debe3721@gmail.com)
 * @link         https://github.com/PresentKim
 * @license      https://opensource.org/licenses/MIT MIT License
 *
 *   (\ /)
 *  ( . .) ♥
 *  c(")(")
 *
 * @noinspection PhpUnused
 */

declare(strict_types=1);

namespace kim\present\formatter;

use function mb_ord;
use function mb_strlen;
use function mb_substr;
use function preg_match;
use function preg_replace;
use function rtrim;
use function str_ends_with;
use function strlen;
use function strtolower;
use function strtoupper;
use function substr;

final class Josa{

    /** Jong index (0 = none) of the final consonants used by the readings below */
    private const int JONG_NONE = 0;
    private const int JONG_G = 1;
    private const int JONG_N = 4;
    private const int JONG_L = 8;
    private const int JONG_M = 16;
    private const int JONG_B = 17;
    private const int JONG_NG = 21;

    /** First characters that mark the form used after a final consonant */
    private const string BATCHIM_STARTS = "은을이으과아";

    private function __construct(){
        // NOOP
    }

    /**
     * 단어 뒤에 알맞은 조사를 붙여 반환한다. 예: attach("사과", "을/를") => "사과를"
     *
     * @param string $word 조사를 붙일 단어
     * @param string $josa 조사 형식. "은/는", "은(는)", "(으)로" 형식을 지원하며 구분자가 없으면 그대로 사용한다
     */
    public static function attach(string $word, string $josa) : string{
        return $word . self::pick($word, $josa);
    }

    /**
     * 단어에 알맞은 조사만 반환한다. 예: pick("사과", "을/를") => "를"
     *
     * 받침 여부를 알 수 없으면 "을(를)"처럼 두 형태를 함께 반환한다.
     *
     * @param string $word 받침을 판단할 단어
     * @param string $josa 조사 형식. "은/는", "은(는)", "(으)로" 형식을 지원하며 구분자가 없으면 그대로 사용한다
     */
    public static function pick(string $word, string $josa) : string{
        $forms = self::parse($josa);
        if($forms === null){
            return $josa;
        }
        [$batchimForm, $noBatchimForm] = $forms;

        $jong = self::jong($word);
        if($jong === null){
            if(
                $noBatchimForm !== "" &&
                ($batchimForm === "으" . $noBatchimForm || $batchimForm === "이" . $noBatchimForm)
            ){
                return "(" . mb_substr($batchimForm, 0, 1) . ")" . $noBatchimForm;
            }
            return $batchimForm . "(" . $noBatchimForm . ")";
        }
        if($jong === self::JONG_NONE){
            return $noBatchimForm;
        }
        if($jong === self::JONG_L && mb_substr($batchimForm, 0, 1) === "으"){
            return $noBatchimForm;
        }
        return $batchimForm;
    }

    /**
     * 단어의 마지막 발음에 받침이 있는지 반환한다. 알 수 없으면 null
     */
    public static function hasBatchim(string $word) : ?bool{
        $jong = self::jong($word);
        return $jong === null ? null : $jong !== self::JONG_NONE;
    }

    /**
     * 조사 형식을 [받침이 있을 때의 형태, 받침이 없을 때의 형태]로 분리한다. 구분자가 없으면 null
     *
     * @return array{string, string}|null
     */
    private static function parse(string $josa) : ?array{
        if(preg_match('/^([^\/]*)\/(.*)$/su', $josa, $m) === 1){
            return self::order($m[1], $m[2]);
        }
        if(preg_match('/^\(([^()]*)\)(.*)$/su', $josa, $m) === 1){
            return [$m[1] . $m[2], $m[2]];
        }
        if(preg_match('/^(.*)\(([^()]*)\)$/su', $josa, $m) === 1){
            return self::order($m[1], $m[2]);
        }
        return null;
    }

    /**
     * 작성된 두 형태 중 어느 쪽이 받침이 있을 때의 형태인지 정해 순서대로 반환한다
     *
     * @return array{string, string}
     */
    private static function order(string $first, string $second) : array{
        if(!self::isBatchimForm($first) && self::isBatchimForm($second)){
            return [$second, $first];
        }
        return [$first, $second];
    }

    private static function isBatchimForm(string $form) : bool{
        return $form !== "" && preg_match('/^[' . self::BATCHIM_STARTS . ']/u', $form) === 1;
    }

    /**
     * 단어의 마지막 발음의 종성 인덱스를 반환한다. 0은 받침 없음, 알 수 없으면 null
     */
    private static function jong(string $word) : ?int{
        $word = self::trimTail($word);
        if($word === ""){
            return null;
        }

        $last = mb_substr($word, -1);
        $code = mb_ord($last);
        if($code >= 0xAC00 && $code <= 0xD7A3){
            return ($code - 0xAC00) % 28;
        }
        if(preg_match('/[0-9]+$/', $word, $m) === 1){
            return self::digitsJong($m[0]);
        }
        if(preg_match('/[A-Za-z]+$/', $word, $m) === 1){
            return self::lettersJong($m[0]);
        }
        return null;
    }

    /**
     * 끝에서 마인크래프트 서식 코드와, 한글 음절 / 영문자 / 숫자가 아닌 문자를 제거한다
     */
    private static function trimTail(string $word) : string{
        while($word !== ""){
            $stripped = preg_replace('/§.$/su', "", $word, 1, $count);
            if($stripped !== null && $count > 0){
                $word = $stripped;
                continue;
            }
            if(preg_match('/[가-힣A-Za-z0-9]$/u', $word) === 1){
                break;
            }
            $word = mb_substr($word, 0, mb_strlen($word) - 1);
        }
        return $word;
    }

    /**
     * 끝나는 숫자의 한글 읽기에 따른 종성 인덱스
     */
    private static function digitsJong(string $digits) : int{
        $last = (int) substr($digits, -1);
        if($last !== 0){
            return match ($last) {
                1, 7, 8 => self::JONG_L,
                3 => self::JONG_M,
                6 => self::JONG_G,
                default => self::JONG_NONE
            };
        }

        $zeros = strlen($digits) - strlen(rtrim($digits, "0"));
        if($zeros === strlen($digits)){
            return self::JONG_NG; // 영
        }
        return match (true) {
            $zeros === 1 => self::JONG_B,
            $zeros === 2 => self::JONG_G,
            $zeros >= 3 && $zeros <= 7 => self::JONG_N,
            $zeros >= 8 && $zeros <= 11 => self::JONG_G,
            $zeros >= 12 && $zeros <= 15 => self::JONG_NONE,
            default => self::JONG_NG
        };
    }

    /**
     * 끝나는 영문자의 한글 읽기를 추정한 종성 인덱스
     */
    private static function lettersJong(string $letters) : int{
        if(strlen($letters) <= 4 && $letters === strtoupper($letters)){
            return match (substr($letters, -1)) {
                "L", "R" => self::JONG_L,
                "M" => self::JONG_M,
                "N" => self::JONG_N,
                default => self::JONG_NONE
            };
        }

        $lower = strtolower($letters);
        return match (true) {
            str_ends_with($lower, "ng") => self::JONG_NG,
            str_ends_with($lower, "l") => self::JONG_L,
            str_ends_with($lower, "m") => self::JONG_M,
            str_ends_with($lower, "n") => self::JONG_N,
            default => self::JONG_NONE
        };
    }
}
