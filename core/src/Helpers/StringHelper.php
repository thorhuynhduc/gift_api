<?php

namespace Core\Helpers;

class StringHelper
{
    public static string $alphabet = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    public static array  $alphabetArray
                                   = [
            '0' => 0,
            '1' => 1,
            '2' => 2,
            '3' => 3,
            '4' => 4,
            '5' => 5,
            '6' => 6,
            '7' => 7,
            '8' => 8,
            '9' => 9,
            'a' => 10,
            'b' => 11,
            'c' => 12,
            'd' => 13,
            'e' => 14,
            'f' => 15,
            'g' => 16,
            'h' => 17,
            'i' => 18,
            'j' => 19,
            'k' => 20,
            'l' => 21,
            'm' => 22,
            'n' => 23,
            'o' => 24,
            'p' => 25,
            'q' => 26,
            'r' => 27,
            's' => 28,
            't' => 29,
            'u' => 30,
            'v' => 31,
            'w' => 32,
            'x' => 33,
            'y' => 34,
            'z' => 35,
            'A' => 36,
            'B' => 37,
            'C' => 38,
            'D' => 39,
            'E' => 40,
            'F' => 41,
            'G' => 42,
            'H' => 43,
            'I' => 44,
            'J' => 45,
            'K' => 46,
            'L' => 47,
            'M' => 48,
            'N' => 49,
            'O' => 50,
            'P' => 51,
            'Q' => 52,
            'R' => 53,
            'S' => 54,
            'T' => 55,
            'U' => 56,
            'V' => 57,
            'W' => 58,
            'X' => 59,
            'Y' => 60,
            'Z' => 61,
        ];

    public static function getMiddleString($before, $after): string
    {
        $maxLength = 200; // Giới hạn độ dài chuỗi

        // Trường hợp before trống, tạo chuỗi nhỏ hơn after
        if ($before === null || $before === "") {
            return self::decrementString($after);
        }

        // Trường hợp after trống, tạo chuỗi lớn hơn before
        if ($after === null || $after === "") {
            return self::incrementString($before);
        }


        // Trường hợp before và after giống nhau, trả về chuỗi thêm ký tự
        if ($before === $after) {
            return $before . self::$alphabet[0]; // Thêm ký tự nhỏ nhất phía sau
        }

        $arrayVarcharBefore = str_split($before);
        $arrayVarcharAfter  = str_split($after);

        foreach ($arrayVarcharBefore as $key => $beforeVarchar) {
            if (isset($arrayVarcharAfter[$key])) {
                if ($arrayVarcharAfter[$key] !== $beforeVarchar) {
                    $resultGet = self::getMiddleVarcharSort($beforeVarchar, $arrayVarcharAfter[$key]);
                    if ($resultGet == 62 && $key == (strlen($before) - 1)) {
                        return $before . self::$alphabet[0];
                    } else {
                        $arrayVarcharBefore[$key] = $resultGet;
                    }
                } else {
                    if ($key == (strlen($before) - 1)) {
                        return $before . self::$alphabet[0];
                    }
                }
            } else {
                $resultGet = self::getMiddleVarcharSort($beforeVarchar, 'z');
                if ($resultGet == 36 && $key == (strlen($before) - 1)) {
                    return $before . self::$alphabet[0];
                } else {
                    $arrayVarcharBefore[$key] = $resultGet;
                }
            }
        }

        return implode('', $arrayVarcharBefore);
    }

    public static function getMiddleVarcharSort($beforeVarchar, $afterVarchar): string
    {
        $flippedArray = array_flip(self::$alphabetArray);

        $indexBeforeVarchar = self::$alphabetArray[$beforeVarchar] ?? 0;
        $indexAfterVarchar  = self::$alphabetArray[$afterVarchar] ?? 0;

        return ($indexBeforeVarchar === 61) ? 62 : $flippedArray[intdiv(($indexBeforeVarchar + $indexAfterVarchar), 2)];
    }

    public static function incrementString($str): string
    {
        $arrayVarcharString = str_split($str);
        $stringCheck        = $arrayVarcharString[strlen($str) - 1];

        $flippedArray = array_flip(self::$alphabetArray);
        $indexVarchar = self::$alphabetArray[$stringCheck] ?? 0;

        if ($indexVarchar === 61) {
            return substr($str . self::$alphabet[0], 0, 200);
        }

        $arrayVarcharString[strlen($str) - 1] = $flippedArray[$indexVarchar + 1];

        return implode('', $arrayVarcharString);
    }

    public static function decrementString($str): string
    {
        $arrayVarcharString = str_split($str);
        $stringCheck        = $arrayVarcharString[0];

        $flippedArray = array_flip(self::$alphabetArray);
        $indexVarchar = self::$alphabetArray[$stringCheck] ?? 0;

        if ($indexVarchar === 0) {
            return substr(self::$alphabet[0] . $str, 0, 200);
        }

        $arrayVarcharString[0] = $flippedArray[$indexVarchar - 1];

        return implode('', $arrayVarcharString);
    }
}
