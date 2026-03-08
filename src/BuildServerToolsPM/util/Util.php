<?php

namespace BuildServerToolsPM\util;

use DateTime;
use Exception;

final class Util
{

    /**
     * @param int $seconds
     * @param bool $spaced
     * @return string
     */
    public static function getTimePlayed(int $seconds, bool $spaced = true) : string {
        try {
            $dtF = new DateTime('@0');
            $dtT = new DateTime("@$seconds");
            $format = $spaced ? "%ady %hhr %imn" : "%ady%hhr%imn";
            return $dtF->diff($dtT)->format($format);
        } catch (Exception) {
            return "null";
        }
    }

    /**
     * @param int $seconds
     * @return string
     */
    public static function getDetailedTimePlayed(int $seconds) : string {
        $days = intval($seconds/86400);
        $remain = $seconds%86400;
        $hours = intval($remain/3600);
        $remain = $remain%3600;
        $mins = intval($remain/60);
        $secs = $remain % 60;

        $timestring = "";
        if ($secs >= 0) $timestring = $secs."s";
        if ($mins > 0) $timestring = $mins."m".$secs."s";
        if ($hours > 0) $timestring = $hours."hr".$mins."m";
        if ($days > 0) $timestring = $days."d".$hours."u";

        return $timestring;
    }

    /**
     * @param int $timestamp
     * @return string
     */
    public static function readTimestamp(int $timestamp) : string {
        return date('d M, y H:i:s', $timestamp);
    }

}