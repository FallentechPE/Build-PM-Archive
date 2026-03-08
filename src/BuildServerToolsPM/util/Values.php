<?php


namespace BuildServerToolsPM\util;

use pocketmine\utils\TextFormat as TF;

interface Values
{

	/** @var string */
	public const FT_PREFIX = TF::GREEN . TF::BOLD . "[" . TF::AQUA . "FT" . TF::GREEN . "]> " . TF::RESET . TF::GOLD;

	/** @var string */
	public const BUILD_PREFIX = TF::GREEN . TF::BOLD . "[" . TF::YELLOW . "Build" . TF::GREEN . "]> " . TF::RESET . TF::GOLD;

    /** @var string */
    public const SCOREBOARD_TITLE = TF::BOLD . TF::AQUA . "F" . TF::DARK_AQUA . "T " . TF::YELLOW . "Build" . TF::RESET;

    /** @var int */
    public const MAX_WAIT_NEW_WORLD = 60;

    /** @var int */
    public const MAX_WORLDS_WITHOUT_BUILDER = 3;

    /** @var int */
    public const MAX_TAGS_PER_WORLD = 2;

    /** @var string */
    public const ALLOWED = " QWERTYUIOPASDFGHJKLZXCVBNMqwertyuiopasdfghjklzxcvbnm1234567890.:,;-_|!/?§~@`<>#$%^&*()+={}[]'" . '"';

    /** @var string */
    public const CRASH_REPORT_WEBHOOK = "https://discord.com/api/webhooks/";

    /** @var string */
    public const NUKKIT_WORLD_PATH = "/home/mcpe/build/worlds/";

    /** @var string */
    public const BUILDER_PERM = "core.builder";

    /** @var string */
    public const MANAGER_PERM = "core.manager";

    /** @var string[] */
    public const BUILDER_TOOLS_PERMS = [
        "buildertools.command.biome",
        "buildertools.command.blockinfo",
        "buildertools.command.center",
        "buildertools.command.chunk",
        "buildertools.command.clearclipboard",
        "buildertools.command.clearinventory",
        "buildertools.command.pos1",
        "buildertools.command.pos2",
        "buildertools.command.copy",
        "buildertools.command.cube",
        "buildertools.command.cut",
        "buildertools.command.cylinder",
        "buildertools.command.decoration",
        "buildertools.command.drain",
        "buildertools.command.draw",
        "buildertools.command.fill",
        "buildertools.command.hpos1",
        "buildertools.command.hpos2",
        "buildertools.command.fix",
        "buildertools.command.flip",
        "buildertools.command.help",
        "buildertools.command.hcube",
        "buildertools.command.hcylinder",
        "buildertools.command.hpyramid",
        "buildertools.command.hsphere",
        "buildertools.command.id",
        "buildertools.command.line",
        "buildertools.command.mask",
        "buildertools.command.merge",
        "buildertools.command.move",
        "buildertools.command.naturalize",
        "buildertools.command.outline",
        "buildertools.command.paste",
        "buildertools.command.pyramid",
        "buildertools.command.redo",
        "buildertools.command.replace",
        "buildertools.command.rotate",
        "buildertools.command.schematic",
        "buildertools.command.selection",
        "buildertools.command.stack",
        "buildertools.command.tree",
        "buildertools.command.undo",
        "buildertools.command.walls",
        "buildertools.command.wand",
    ];

    /** @var string[] */
    public const BLOCK_SNIPER_PERMS = [
        "blocksniper.command.brush",
        "blocksniper.command.undo",
        "blocksniper.command.redo",
        "blocksniper.command.blocksniper",
        "blocksniper.command.clone",
        "blocksniper.command.paste",
        "blocksniper.command.deselect",
        "blocksniper.clone.copy",
        "blocksniper.clone.schematic",
        "blocksniper.paste.copy",
        "blocksniper.paste.schematic",
    ];

}